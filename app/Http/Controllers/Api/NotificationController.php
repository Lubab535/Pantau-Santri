<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndexNotificationRequest;
use App\Http\Resources\NotificationResource;
use App\Http\Responses\ApiResponse;
use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class NotificationController extends Controller
{
    #[OA\Get(
        path: '/api/notifications',
        operationId: 'listNotifications',
        tags: ['Notifikasi'],
        summary: 'Menampilkan notifikasi milik pengguna',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1)),
            new OA\Parameter(name: 'per_page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100)),
            new OA\Parameter(name: 'search', in: 'query', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'type', in: 'query', schema: new OA\Schema(type: 'string', enum: ['status_keberadaan', 'pengingat_pembayaran', 'izin', 'sistem'])),
            new OA\Parameter(name: 'is_read', in: 'query', schema: new OA\Schema(type: 'boolean')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Daftar notifikasi berhasil diambil.'),
            new OA\Response(response: 401, description: 'Autentikasi diperlukan.'),
            new OA\Response(response: 403, description: 'Akses ditolak.'),
            new OA\Response(response: 404, description: 'Data tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Filter tidak valid.'),
        ],
    )]
    public function index(IndexNotificationRequest $request): JsonResponse
    {
        $filters = $request->validated();
        $notifications = Notification::query()
            ->whereBelongsTo($request->user(), 'user')
            ->with('item')
            ->when(
                $filters['search'] ?? null,
                fn (Builder $query, string $search): Builder => $query->where(function (Builder $query) use ($search): void {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('message', 'like', "%{$search}%");
                }),
            )
            ->when(
                $filters['type'] ?? null,
                fn (Builder $query, string $type): Builder => $query->where('type', $type),
            )
            ->when(
                array_key_exists('is_read', $filters),
                fn (Builder $query): Builder => $query->where('is_read', $filters['is_read']),
            )
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 15);

        return ApiResponse::success(
            'Daftar notifikasi berhasil diambil.',
            [
                'notifications' => $notifications->getCollection()
                    ->map(fn (Notification $notification): array => (new NotificationResource($notification))->resolve($request))
                    ->all(),
            ],
            200,
            [
                'current_page' => $notifications->currentPage(),
                'per_page' => $notifications->perPage(),
                'total' => $notifications->total(),
                'last_page' => $notifications->lastPage(),
            ],
        );
    }

    #[OA\Patch(
        path: '/api/notifications/{notification}/read',
        operationId: 'markNotificationRead',
        tags: ['Notifikasi'],
        summary: 'Menandai notifikasi milik pengguna sebagai dibaca',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'notification', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Notifikasi berhasil ditandai dibaca.'),
            new OA\Response(response: 401, description: 'Autentikasi diperlukan.'),
            new OA\Response(response: 403, description: 'Akses ditolak.'),
            new OA\Response(response: 404, description: 'Notifikasi tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Permintaan tidak valid.'),
        ],
    )]
    public function markRead(
        Request $request,
        Notification $notification,
        NotificationService $notificationService,
    ): JsonResponse {
        $this->authorize('markRead', $notification);
        $updated = $notificationService->markAsRead($notification);

        return ApiResponse::success('Notifikasi ditandai telah dibaca.', [
            'notification' => (new NotificationResource($updated))->resolve($request),
        ]);
    }

    #[OA\Patch(
        path: '/api/notifications/read-all',
        operationId: 'markAllNotificationsRead',
        tags: ['Notifikasi'],
        summary: 'Menandai semua notifikasi pengguna sebagai dibaca',
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Semua notifikasi yang belum dibaca berhasil ditandai.'),
            new OA\Response(response: 401, description: 'Autentikasi diperlukan.'),
            new OA\Response(response: 403, description: 'Akses ditolak.'),
            new OA\Response(response: 404, description: 'Data tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Permintaan tidak valid.'),
        ],
    )]
    public function markAllRead(Request $request, NotificationService $notificationService): JsonResponse
    {
        $updatedCount = $notificationService->markAllAsRead($request->user());

        return ApiResponse::success('Semua notifikasi telah dibaca.', [
            'updated_count' => $updatedCount,
        ]);
    }
}
