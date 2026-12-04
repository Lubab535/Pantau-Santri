<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndexTransactionRequest;
use App\Http\Requests\RejectTransactionRequest;
use App\Http\Requests\StoreTransactionRequest;
use App\Http\Resources\TransactionResource;
use App\Http\Responses\ApiResponse;
use App\Models\Transaction;
use App\Services\TransactionService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\Response;

class TransactionController extends Controller
{
    #[OA\Post(
        path: '/api/transactions',
        operationId: 'createTransaction',
        tags: ['Izin'],
        summary: 'Mengajukan izin keluar',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['item_id', 'reason', 'leave_date', 'return_date'],
                properties: [
                    new OA\Property(property: 'item_id', type: 'integer'),
                    new OA\Property(property: 'reason', type: 'string'),
                    new OA\Property(property: 'leave_date', type: 'string', format: 'date-time'),
                    new OA\Property(property: 'return_date', type: 'string', format: 'date-time'),
                ],
            ),
        ),
        responses: [
            new OA\Response(response: 201, description: 'Izin diajukan dan dua saksi telah ditentukan.'),
            new OA\Response(response: 401, description: 'Autentikasi diperlukan.'),
            new OA\Response(response: 403, description: 'Khusus wali.'),
            new OA\Response(response: 404, description: 'Santri tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Data izin tidak valid.'),
        ],
    )]
    public function store(StoreTransactionRequest $request, TransactionService $transactionService): JsonResponse
    {
        $transaction = $transactionService->create($request->user(), $request->validated());

        return ApiResponse::success('Permohonan izin berhasil diajukan.', [
            'transaction' => (new TransactionResource($transaction))->resolve($request),
        ], 201);
    }

    #[OA\Get(
        path: '/api/transactions',
        operationId: 'listTransactions',
        tags: ['Izin'],
        summary: 'Menampilkan daftar izin',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1)),
            new OA\Parameter(name: 'per_page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100)),
            new OA\Parameter(name: 'status', in: 'query', schema: new OA\Schema(type: 'string', enum: ['diajukan', 'disetujui', 'ditolak', 'dibatalkan', 'berlangsung', 'terlambat', 'selesai'])),
            new OA\Parameter(name: 'item_id', in: 'query', schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Daftar izin berhasil diambil.'),
            new OA\Response(response: 401, description: 'Autentikasi diperlukan.'),
            new OA\Response(response: 403, description: 'Akses ditolak.'),
            new OA\Response(response: 404, description: 'Santri tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Filter tidak valid.'),
        ],
    )]
    public function index(IndexTransactionRequest $request): JsonResponse
    {
        $filters = $request->validated();
        $transactions = Transaction::query()
            ->with(['item', 'requestedBy', 'details.witness'])
            ->when(
                $filters['status'] ?? null,
                fn (Builder $query, string $status): Builder => $query->where('status', $status),
            )
            ->when(
                $filters['item_id'] ?? null,
                fn (Builder $query, int $itemId): Builder => $query->where('item_id', $itemId),
            );

        if ($request->user()->role === 'wali') {
            $transactions->whereHas('item', fn (Builder $query): Builder => $query->where('wali_id', $request->user()->id));
        }

        $transactions = $transactions
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 15);

        return ApiResponse::success(
            'Daftar izin berhasil diambil.',
            [
                'transactions' => $transactions->getCollection()
                    ->map(fn (Transaction $transaction): array => (new TransactionResource($transaction))->resolve($request))
                    ->all(),
            ],
            200,
            [
                'current_page' => $transactions->currentPage(),
                'per_page' => $transactions->perPage(),
                'total' => $transactions->total(),
                'last_page' => $transactions->lastPage(),
            ],
        );
    }

    #[OA\Get(
        path: '/api/transactions/{transaction}',
        operationId: 'showTransaction',
        tags: ['Izin'],
        summary: 'Menampilkan detail izin dan keputusan saksi',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'transaction', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Detail izin berhasil diambil.'),
            new OA\Response(response: 401, description: 'Autentikasi diperlukan.'),
            new OA\Response(response: 403, description: 'Akses ditolak.'),
            new OA\Response(response: 404, description: 'Izin tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Permintaan tidak valid.'),
        ],
    )]
    public function show(Request $request, Transaction $transaction): JsonResponse
    {
        $this->authorize('view', $transaction);
        $transaction->load(['item', 'requestedBy', 'details.witness']);

        return ApiResponse::success('Detail izin berhasil diambil.', [
            'transaction' => (new TransactionResource($transaction))->resolve($request),
        ]);
    }

    #[OA\Post(
        path: '/api/transactions/{transaction}/approve',
        operationId: 'approveTransaction',
        tags: ['Izin'],
        summary: 'Menyetujui izin sebagai saksi',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'transaction', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Keputusan saksi berhasil dicatat. Izin disetujui setelah kedua saksi setuju.'),
            new OA\Response(response: 401, description: 'Autentikasi diperlukan.'),
            new OA\Response(response: 403, description: 'Hanya admin atau satpam.'),
            new OA\Response(response: 404, description: 'Izin tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Izin tidak lagi menunggu keputusan.'),
        ],
    )]
    public function approve(Request $request, Transaction $transaction, TransactionService $transactionService): JsonResponse
    {
        $this->authorize('approve', $transaction);
        $updated = $transactionService->approve($transaction, $request->user());

        return ApiResponse::success('Keputusan setuju berhasil dicatat.', [
            'transaction' => (new TransactionResource($updated))->resolve($request),
        ]);
    }

    #[OA\Post(
        path: '/api/transactions/{transaction}/reject',
        operationId: 'rejectTransaction',
        tags: ['Izin'],
        summary: 'Menolak izin sebagai saksi',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'transaction', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['note'],
                properties: [new OA\Property(property: 'note', type: 'string', maxLength: 255)],
            ),
        ),
        responses: [
            new OA\Response(response: 200, description: 'Izin ditolak dan alasan penolakan disimpan.'),
            new OA\Response(response: 401, description: 'Autentikasi diperlukan.'),
            new OA\Response(response: 403, description: 'Hanya admin atau satpam.'),
            new OA\Response(response: 404, description: 'Izin tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Alasan tidak valid atau izin tidak lagi menunggu keputusan.'),
        ],
    )]
    public function reject(RejectTransactionRequest $request, Transaction $transaction, TransactionService $transactionService): JsonResponse
    {
        $updated = $transactionService->reject(
            $transaction,
            $request->user(),
            $request->validated()['note'],
        );

        return ApiResponse::success('Izin ditolak.', [
            'transaction' => (new TransactionResource($updated))->resolve($request),
        ]);
    }

    #[OA\Patch(
        path: '/api/transactions/{transaction}/cancel',
        operationId: 'cancelTransaction',
        tags: ['Izin'],
        summary: 'Membatalkan izin yang masih diajukan',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'transaction', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Izin berhasil dibatalkan.'),
            new OA\Response(response: 401, description: 'Autentikasi diperlukan.'),
            new OA\Response(response: 403, description: 'Hanya wali pemohon yang dapat membatalkan izin.'),
            new OA\Response(response: 404, description: 'Izin tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Izin tidak lagi dapat dibatalkan.'),
        ],
    )]
    public function cancel(Request $request, Transaction $transaction, TransactionService $transactionService): JsonResponse
    {
        $this->authorize('cancel', $transaction);
        $updated = $transactionService->cancel($transaction, $request->user());

        return ApiResponse::success('Izin berhasil dibatalkan.', [
            'transaction' => (new TransactionResource($updated))->resolve($request),
        ]);
    }

    #[OA\Get(
        path: '/api/transactions/{transaction}/document',
        operationId: 'downloadTransactionDocument',
        tags: ['Izin'],
        summary: 'Mengunduh dokumen PDF izin yang telah disetujui',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'transaction', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Dokumen izin PDF dengan nomor izin dan kedua saksi.',
                content: new OA\MediaType(
                    mediaType: 'application/pdf',
                    schema: new OA\Schema(type: 'string', format: 'binary'),
                ),
            ),
            new OA\Response(response: 401, description: 'Autentikasi diperlukan.'),
            new OA\Response(response: 403, description: 'Dokumen belum disetujui atau akses ditolak.'),
            new OA\Response(response: 404, description: 'Izin tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Permintaan tidak valid.'),
        ],
    )]
    public function document(Request $request, Transaction $transaction): Response
    {
        $this->authorize('document', $transaction);
        $transaction->load(['item', 'requestedBy', 'details.witness']);
        $filename = 'izin-'.str_replace('/', '-', $transaction->permission_number).'.pdf';

        return Pdf::loadView('pdf.izin', ['transaction' => $transaction])
            ->setPaper('a4')
            ->download($filename);
    }
}
