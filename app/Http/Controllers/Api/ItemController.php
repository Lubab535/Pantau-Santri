<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndexItemHistoryRequest;
use App\Http\Requests\IndexItemRequest;
use App\Http\Requests\StoreItemRequest;
use App\Http\Requests\UpdateItemRequest;
use App\Http\Requests\UploadItemPhotoRequest;
use App\Http\Resources\ItemResource;
use App\Http\Responses\ApiResponse;
use App\Models\Attendance;
use App\Models\Grade;
use App\Models\Item;
use App\Models\Payment;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use OpenApi\Attributes as OA;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class ItemController extends Controller
{
    #[OA\Get(
        path: '/api/items',
        operationId: 'listItems',
        tags: ['Santri'],
        summary: 'Menampilkan dan mencari data santri',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1)),
            new OA\Parameter(name: 'per_page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100)),
            new OA\Parameter(name: 'search', in: 'query', description: 'Mencari nama atau NIS.', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'status_category_id', in: 'query', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'tunggakan_category_id', in: 'query', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'performa_category_id', in: 'query', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'room', in: 'query', schema: new OA\Schema(type: 'string')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Daftar santri berhasil diambil.'),
            new OA\Response(response: 401, description: 'Autentikasi diperlukan.'),
            new OA\Response(response: 403, description: 'Akses ditolak.'),
            new OA\Response(response: 404, description: 'Data tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Filter tidak valid.'),
        ],
    )]
    public function index(IndexItemRequest $request): JsonResponse
    {
        $filters = $request->validated();
        $items = Item::query()
            ->with(['statusCategory', 'tunggakanCategory', 'performaCategory'])
            ->when(
                $filters['search'] ?? null,
                function (Builder $query, string $search): void {
                    $query->where(function (Builder $query) use ($search): void {
                        $query->where('name', 'like', "%{$search}%")
                            ->orWhere('nis', 'like', "%{$search}%");
                    });
                },
            )
            ->when(
                $filters['status_category_id'] ?? null,
                fn (Builder $query, int $categoryId): Builder => $query->where('status_category_id', $categoryId),
            )
            ->when(
                $filters['tunggakan_category_id'] ?? null,
                fn (Builder $query, int $categoryId): Builder => $query->where('tunggakan_category_id', $categoryId),
            )
            ->when(
                $filters['performa_category_id'] ?? null,
                fn (Builder $query, int $categoryId): Builder => $query->where('performa_category_id', $categoryId),
            )
            ->when(
                $filters['room'] ?? null,
                fn (Builder $query, string $room): Builder => $query->where('room', $room),
            );

        if ($request->user()->role === 'wali') {
            $items->whereBelongsTo($request->user(), 'wali');
        }

        $items = $items->orderBy('name')->orderBy('id')->paginate($filters['per_page'] ?? 15);

        return ApiResponse::success(
            'Daftar santri berhasil diambil.',
            [
                'items' => $items->getCollection()
                    ->map(fn (Item $item): array => (new ItemResource($item))->resolve($request))
                    ->all(),
            ],
            200,
            [
                'current_page' => $items->currentPage(),
                'per_page' => $items->perPage(),
                'total' => $items->total(),
                'last_page' => $items->lastPage(),
            ],
        );
    }

    #[OA\Post(
        path: '/api/items',
        operationId: 'createItem',
        tags: ['Santri'],
        summary: 'Mendaftarkan data santri',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['nis', 'name', 'gender', 'status_category_id', 'tunggakan_category_id'],
                properties: [
                    new OA\Property(property: 'nis', type: 'string', maxLength: 20),
                    new OA\Property(property: 'name', type: 'string', maxLength: 100),
                    new OA\Property(property: 'gender', type: 'string', enum: ['L', 'P']),
                    new OA\Property(property: 'birth_date', type: 'string', format: 'date', nullable: true),
                    new OA\Property(property: 'room', type: 'string', maxLength: 50, nullable: true),
                    new OA\Property(property: 'father_name', type: 'string', nullable: true),
                    new OA\Property(property: 'mother_name', type: 'string', nullable: true),
                    new OA\Property(property: 'parent_phone', type: 'string', maxLength: 20, nullable: true),
                    new OA\Property(property: 'address', type: 'string', nullable: true),
                    new OA\Property(property: 'pic_id', type: 'integer', nullable: true),
                    new OA\Property(property: 'status_category_id', type: 'integer'),
                    new OA\Property(property: 'tunggakan_category_id', type: 'integer'),
                    new OA\Property(property: 'performa_category_id', type: 'integer', nullable: true),
                    new OA\Property(property: 'is_active', type: 'boolean'),
                ],
            ),
        ),
        responses: [
            new OA\Response(response: 201, description: 'Data santri berhasil dibuat; qr_code dihasilkan otomatis.'),
            new OA\Response(response: 401, description: 'Autentikasi diperlukan.'),
            new OA\Response(response: 403, description: 'Khusus admin.'),
            new OA\Response(response: 404, description: 'Data kategori tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Data santri tidak valid.'),
        ],
    )]
    public function store(StoreItemRequest $request): JsonResponse
    {
        $item = Item::query()->create($request->validated());
        $item->load(['statusCategory', 'tunggakanCategory', 'performaCategory']);

        return ApiResponse::success('Data santri berhasil dibuat.', [
            'item' => (new ItemResource($item))->resolve($request),
        ], 201);
    }

    #[OA\Get(
        path: '/api/items/{item}',
        operationId: 'showItem',
        tags: ['Santri'],
        summary: 'Menampilkan detail santri',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'item', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Detail santri berhasil diambil.'),
            new OA\Response(response: 401, description: 'Autentikasi diperlukan.'),
            new OA\Response(response: 403, description: 'Akses ditolak.'),
            new OA\Response(response: 404, description: 'Santri tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Permintaan tidak valid.'),
        ],
    )]
    public function show(Request $request, Item $item): JsonResponse
    {
        $this->authorize('view', $item);
        $item->load(['statusCategory', 'tunggakanCategory', 'performaCategory']);

        return ApiResponse::success('Detail santri berhasil diambil.', [
            'item' => (new ItemResource($item))->resolve($request),
        ]);
    }

    #[OA\Put(
        path: '/api/items/{item}',
        operationId: 'updateItem',
        tags: ['Santri'],
        summary: 'Memperbarui data santri',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'item', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'nis', type: 'string', maxLength: 20),
                new OA\Property(property: 'name', type: 'string', maxLength: 100),
                new OA\Property(property: 'gender', type: 'string', enum: ['L', 'P']),
                new OA\Property(property: 'birth_date', type: 'string', format: 'date', nullable: true),
                new OA\Property(property: 'room', type: 'string', maxLength: 50, nullable: true),
                new OA\Property(property: 'father_name', type: 'string', nullable: true),
                new OA\Property(property: 'mother_name', type: 'string', nullable: true),
                new OA\Property(property: 'parent_phone', type: 'string', maxLength: 20, nullable: true),
                new OA\Property(property: 'address', type: 'string', nullable: true),
                new OA\Property(property: 'pic_id', type: 'integer', nullable: true),
                new OA\Property(property: 'status_category_id', type: 'integer'),
                new OA\Property(property: 'tunggakan_category_id', type: 'integer'),
                new OA\Property(property: 'performa_category_id', type: 'integer', nullable: true),
                new OA\Property(property: 'is_active', type: 'boolean'),
            ]),
        ),
        responses: [
            new OA\Response(response: 200, description: 'Data santri berhasil diperbarui.'),
            new OA\Response(response: 401, description: 'Autentikasi diperlukan.'),
            new OA\Response(response: 403, description: 'Khusus admin.'),
            new OA\Response(response: 404, description: 'Santri tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Data santri tidak valid.'),
        ],
    )]
    public function update(UpdateItemRequest $request, Item $item): JsonResponse
    {
        $item->update($request->validated());

        return ApiResponse::success('Data santri berhasil diperbarui.', [
            'item' => (new ItemResource($item->refresh()->load([
                'statusCategory',
                'tunggakanCategory',
                'performaCategory',
            ])))->resolve($request),
        ]);
    }

    #[OA\Delete(
        path: '/api/items/{item}',
        operationId: 'deleteItem',
        tags: ['Santri'],
        summary: 'Menghapus lunak data santri',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'item', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Data santri berhasil dihapus.'),
            new OA\Response(response: 401, description: 'Autentikasi diperlukan.'),
            new OA\Response(response: 403, description: 'Khusus admin.'),
            new OA\Response(response: 404, description: 'Santri tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Permintaan tidak valid.'),
        ],
    )]
    public function destroy(Item $item): JsonResponse
    {
        $this->authorize('delete', $item);
        $item->delete();

        return ApiResponse::success('Data santri berhasil dihapus.', []);
    }

    #[OA\Post(
        path: '/api/items/{item}/photo',
        operationId: 'uploadItemPhoto',
        tags: ['Santri'],
        summary: 'Mengunggah foto santri',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'item', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'multipart/form-data',
                schema: new OA\Schema(properties: [
                    new OA\Property(property: 'photo', type: 'string', format: 'binary'),
                ]),
            ),
        ),
        responses: [
            new OA\Response(response: 200, description: 'Foto santri berhasil diunggah.'),
            new OA\Response(response: 401, description: 'Autentikasi diperlukan.'),
            new OA\Response(response: 403, description: 'Khusus admin.'),
            new OA\Response(response: 404, description: 'Santri tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Foto harus JPG/PNG dan berukuran maksimal 2 MB.'),
        ],
    )]
    public function uploadPhoto(UploadItemPhotoRequest $request, Item $item): JsonResponse
    {
        $oldPhoto = $item->photo;
        $newPhoto = $request->file('photo')->storePublicly('items', 'public');

        if (! is_string($newPhoto)) {
            return ApiResponse::error('Foto santri gagal disimpan.', 500);
        }

        $item->update(['photo' => $newPhoto]);

        if ($oldPhoto !== null) {
            Storage::disk('public')->delete($oldPhoto);
        }

        $item->load(['statusCategory', 'tunggakanCategory', 'performaCategory']);

        return ApiResponse::success('Foto santri berhasil diunggah.', [
            'item' => (new ItemResource($item))->resolve($request),
        ]);
    }

    #[OA\Get(
        path: '/api/items/{item}/qr',
        operationId: 'showItemQr',
        tags: ['Santri'],
        summary: 'Menghasilkan QR santri',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'item', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'QR dalam format SVG Base64 beserta token.'),
            new OA\Response(response: 401, description: 'Autentikasi diperlukan.'),
            new OA\Response(response: 403, description: 'Khusus admin.'),
            new OA\Response(response: 404, description: 'Santri tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Permintaan tidak valid.'),
        ],
    )]
    public function qr(Item $item): JsonResponse
    {
        $this->authorize('viewQr', $item);
        $svg = QrCode::format('svg')->size(300)->generate($item->qr_code);

        return ApiResponse::success('QR santri berhasil dibuat.', [
            'qr_code' => $item->qr_code,
            'image' => 'data:image/svg+xml;base64,'.base64_encode($svg),
        ]);
    }

    #[OA\Get(
        path: '/api/items/{item}/history',
        operationId: 'showItemHistory',
        tags: ['Santri'],
        summary: 'Menampilkan riwayat santri',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'item', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1)),
            new OA\Parameter(name: 'per_page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Riwayat absensi, izin, pembayaran, dan nilai santri.'),
            new OA\Response(response: 401, description: 'Autentikasi diperlukan.'),
            new OA\Response(response: 403, description: 'Akses ditolak.'),
            new OA\Response(response: 404, description: 'Santri tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Parameter pagination tidak valid.'),
        ],
    )]
    public function history(IndexItemHistoryRequest $request, Item $item): JsonResponse
    {
        $this->authorize('viewHistory', $item);

        $filters = $request->validated();
        $page = $filters['page'] ?? 1;
        $perPage = $filters['per_page'] ?? 15;

        $attendances = $item->attendances()
            ->orderByDesc('scanned_at')
            ->orderByDesc('id')
            ->paginate($perPage, ['*'], 'page', $page);
        $transactions = $item->transactions()
            ->with(['details.witness:id,name'])
            ->orderByDesc('leave_date')
            ->orderByDesc('id')
            ->paginate($perPage, ['*'], 'page', $page);
        $payments = $item->payments()
            ->orderByDesc('due_date')
            ->orderByDesc('id')
            ->paginate($perPage, ['*'], 'page', $page);
        $grades = $item->grades()
            ->orderByDesc('semester')
            ->orderByDesc('id')
            ->paginate($perPage, ['*'], 'page', $page);

        return ApiResponse::success(
            'Riwayat santri berhasil diambil.',
            [
                'attendances' => $attendances->getCollection()->map(fn (Attendance $attendance): array => [
                    'id' => $attendance->id,
                    'direction' => $attendance->direction,
                    'scanned_at' => $attendance->scanned_at->toIso8601String(),
                    'is_late' => $attendance->is_late,
                    'late_minutes' => $attendance->late_minutes,
                    'note' => $attendance->note,
                ])->all(),
                'transactions' => $transactions->getCollection()->map(fn (Transaction $transaction): array => [
                    'id' => $transaction->id,
                    'permission_number' => $transaction->permission_number,
                    'reason' => $transaction->reason,
                    'leave_date' => $transaction->leave_date->toIso8601String(),
                    'return_date' => $transaction->return_date->toIso8601String(),
                    'status' => $transaction->status,
                    'witnesses' => $transaction->details->map(fn ($detail): array => [
                        'role' => $detail->witness_role,
                        'decision' => $detail->decision,
                        'name' => $detail->witness?->name,
                    ])->all(),
                ])->all(),
                'payments' => $payments->getCollection()->map(fn (Payment $payment): array => [
                    'id' => $payment->id,
                    'title' => $payment->title,
                    'amount' => $payment->amount,
                    'due_date' => $payment->due_date->toDateString(),
                    'paid_at' => $payment->paid_at?->toIso8601String(),
                    'status' => $payment->status,
                ])->all(),
                'grades' => $grades->getCollection()->map(fn (Grade $grade): array => [
                    'id' => $grade->id,
                    'subject' => $grade->subject,
                    'assessment' => $grade->assessment,
                    'semester' => $grade->semester,
                    'score' => $grade->score,
                    'notes' => $grade->notes,
                ])->all(),
            ],
            200,
            [
                'attendances' => $this->paginationMeta($attendances),
                'transactions' => $this->paginationMeta($transactions),
                'payments' => $this->paginationMeta($payments),
                'grades' => $this->paginationMeta($grades),
            ],
        );
    }

    /**
     * @return array{current_page: int, per_page: int, total: int, last_page: int}
     */
    private function paginationMeta(LengthAwarePaginator $paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'last_page' => $paginator->lastPage(),
        ];
    }
}
