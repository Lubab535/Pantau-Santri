<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndexPaymentRequest;
use App\Http\Requests\StorePaymentRequest;
use App\Http\Requests\UpdatePaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Http\Responses\ApiResponse;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class PaymentController extends Controller
{
    #[OA\Get(
        path: '/api/payments',
        operationId: 'listPayments',
        tags: ['Tagihan'],
        summary: 'Menampilkan dan mencari daftar tagihan',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1)),
            new OA\Parameter(name: 'per_page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100)),
            new OA\Parameter(name: 'search', in: 'query', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'item_id', in: 'query', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'status', in: 'query', schema: new OA\Schema(type: 'string', enum: ['belum_bayar', 'terlambat', 'lunas'])),
            new OA\Parameter(name: 'due_date_from', in: 'query', schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'due_date_to', in: 'query', schema: new OA\Schema(type: 'string', format: 'date')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Daftar tagihan berhasil diambil.'),
            new OA\Response(response: 401, description: 'Autentikasi diperlukan.'),
            new OA\Response(response: 403, description: 'Akses ditolak.'),
            new OA\Response(response: 404, description: 'Santri tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Filter tidak valid.'),
        ],
    )]
    public function index(IndexPaymentRequest $request): JsonResponse
    {
        $filters = $request->validated();
        $payments = Payment::query()
            ->with(['item', 'recordedBy'])
            ->when(
                $filters['search'] ?? null,
                function (Builder $query, string $search): void {
                    $query->where(function (Builder $query) use ($search): void {
                        $query->where('title', 'like', "%{$search}%")
                            ->orWhereHas('item', function (Builder $itemQuery) use ($search): void {
                                $itemQuery->where('name', 'like', "%{$search}%")
                                    ->orWhere('nis', 'like', "%{$search}%");
                            });
                    });
                },
            )
            ->when(
                $filters['item_id'] ?? null,
                fn (Builder $query, int $itemId): Builder => $query->where('item_id', $itemId),
            )
            ->when(
                $filters['status'] ?? null,
                fn (Builder $query, string $status): Builder => $query->where('status', $status),
            )
            ->when(
                $filters['due_date_from'] ?? null,
                fn (Builder $query, string $date): Builder => $query->whereDate('due_date', '>=', $date),
            )
            ->when(
                $filters['due_date_to'] ?? null,
                fn (Builder $query, string $date): Builder => $query->whereDate('due_date', '<=', $date),
            );

        if ($request->user()->role === 'wali') {
            $payments->whereHas('item', fn (Builder $query): Builder => $query->where('wali_id', $request->user()->id));
        }

        $payments = $payments
            ->orderByDesc('due_date')
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 15);

        return ApiResponse::success(
            'Daftar tagihan berhasil diambil.',
            [
                'payments' => $payments->getCollection()
                    ->map(fn (Payment $payment): array => (new PaymentResource($payment))->resolve($request))
                    ->all(),
            ],
            200,
            [
                'current_page' => $payments->currentPage(),
                'per_page' => $payments->perPage(),
                'total' => $payments->total(),
                'last_page' => $payments->lastPage(),
            ],
        );
    }

    #[OA\Post(
        path: '/api/payments',
        operationId: 'createPayment',
        tags: ['Tagihan'],
        summary: 'Membuat tagihan santri',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['item_id', 'title', 'amount', 'due_date'],
                properties: [
                    new OA\Property(property: 'item_id', type: 'integer'),
                    new OA\Property(property: 'title', type: 'string', maxLength: 100),
                    new OA\Property(property: 'amount', type: 'number', format: 'float'),
                    new OA\Property(property: 'due_date', type: 'string', format: 'date'),
                    new OA\Property(property: 'note', type: 'string', nullable: true, maxLength: 255),
                ],
            ),
        ),
        responses: [
            new OA\Response(response: 201, description: 'Tagihan berhasil dibuat dengan status belum_bayar.'),
            new OA\Response(response: 401, description: 'Autentikasi diperlukan.'),
            new OA\Response(response: 403, description: 'Khusus admin.'),
            new OA\Response(response: 404, description: 'Santri tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Data tagihan tidak valid.'),
        ],
    )]
    public function store(StorePaymentRequest $request, PaymentService $paymentService): JsonResponse
    {
        $payment = $paymentService->create($request->validated());

        return ApiResponse::success('Tagihan berhasil dibuat.', [
            'payment' => (new PaymentResource($payment))->resolve($request),
        ], 201);
    }

    #[OA\Get(
        path: '/api/payments/{payment}',
        operationId: 'showPayment',
        tags: ['Tagihan'],
        summary: 'Menampilkan detail tagihan',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'payment', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Detail tagihan berhasil diambil.'),
            new OA\Response(response: 401, description: 'Autentikasi diperlukan.'),
            new OA\Response(response: 403, description: 'Akses ditolak.'),
            new OA\Response(response: 404, description: 'Tagihan tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Permintaan tidak valid.'),
        ],
    )]
    public function show(Request $request, Payment $payment): JsonResponse
    {
        $this->authorize('view', $payment);
        $payment->load(['item', 'recordedBy']);

        return ApiResponse::success('Detail tagihan berhasil diambil.', [
            'payment' => (new PaymentResource($payment))->resolve($request),
        ]);
    }

    #[OA\Put(
        path: '/api/payments/{payment}',
        operationId: 'updatePayment',
        tags: ['Tagihan'],
        summary: 'Memperbarui informasi tagihan',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'payment', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'title', type: 'string', maxLength: 100),
                new OA\Property(property: 'amount', type: 'number', format: 'float'),
                new OA\Property(property: 'due_date', type: 'string', format: 'date'),
                new OA\Property(property: 'note', type: 'string', nullable: true, maxLength: 255),
            ]),
        ),
        responses: [
            new OA\Response(response: 200, description: 'Tagihan berhasil diperbarui.'),
            new OA\Response(response: 401, description: 'Autentikasi diperlukan.'),
            new OA\Response(response: 403, description: 'Khusus admin.'),
            new OA\Response(response: 404, description: 'Tagihan tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Data tagihan tidak valid.'),
        ],
    )]
    public function update(UpdatePaymentRequest $request, Payment $payment, PaymentService $paymentService): JsonResponse
    {
        $updated = $paymentService->update($payment, $request->validated());

        return ApiResponse::success('Tagihan berhasil diperbarui.', [
            'payment' => (new PaymentResource($updated))->resolve($request),
        ]);
    }

    #[OA\Delete(
        path: '/api/payments/{payment}',
        operationId: 'deletePayment',
        tags: ['Tagihan'],
        summary: 'Menghapus tagihan',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'payment', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Tagihan berhasil dihapus.'),
            new OA\Response(response: 401, description: 'Autentikasi diperlukan.'),
            new OA\Response(response: 403, description: 'Khusus admin.'),
            new OA\Response(response: 404, description: 'Tagihan tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Permintaan tidak valid.'),
        ],
    )]
    public function destroy(Payment $payment, PaymentService $paymentService): JsonResponse
    {
        $this->authorize('delete', $payment);
        $paymentService->delete($payment);

        return ApiResponse::success('Tagihan berhasil dihapus.', []);
    }

    #[OA\Patch(
        path: '/api/payments/{payment}/pay',
        operationId: 'payPayment',
        tags: ['Tagihan'],
        summary: 'Mencatat pembayaran tagihan sebagai lunas',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'payment', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Tagihan berhasil dicatat lunas.'),
            new OA\Response(response: 401, description: 'Autentikasi diperlukan.'),
            new OA\Response(response: 403, description: 'Khusus admin.'),
            new OA\Response(response: 404, description: 'Tagihan tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Tagihan sudah lunas atau tidak valid.'),
        ],
    )]
    public function pay(Request $request, Payment $payment, PaymentService $paymentService): JsonResponse
    {
        $this->authorize('pay', $payment);
        $paidPayment = $paymentService->pay($payment, $request->user());

        return ApiResponse::success('Pembayaran berhasil dicatat.', [
            'payment' => (new PaymentResource($paidPayment))->resolve($request),
        ]);
    }
}
