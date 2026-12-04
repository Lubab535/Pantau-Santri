<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\InvalidQrCodeException;
use App\Http\Controllers\Controller;
use App\Http\Requests\IndexAttendanceRequest;
use App\Http\Requests\ScanAttendanceRequest;
use App\Http\Resources\AttendanceResource;
use App\Http\Responses\ApiResponse;
use App\Models\Attendance;
use App\Services\AttendanceService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

class AttendanceController extends Controller
{
    #[OA\Post(
        path: '/api/attendances/scan',
        operationId: 'scanAttendance',
        tags: ['Absensi'],
        summary: 'Memindai QR untuk mencatat santri masuk atau keluar',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['qr_code'],
                properties: [
                    new OA\Property(property: 'qr_code', type: 'string', maxLength: 64),
                ],
            ),
        ),
        responses: [
            new OA\Response(response: 200, description: 'Absensi berhasil dicatat.'),
            new OA\Response(response: 401, description: 'Autentikasi diperlukan.'),
            new OA\Response(response: 403, description: 'Khusus satpam.'),
            new OA\Response(response: 404, description: 'QR tidak valid.'),
            new OA\Response(response: 422, description: 'Data tidak valid atau santri tidak memiliki izin keluar yang berlaku.'),
        ],
    )]
    public function scan(ScanAttendanceRequest $request, AttendanceService $attendanceService): JsonResponse
    {
        try {
            $attendance = $attendanceService->scan(
                $request->user(),
                $request->validated()['qr_code'],
            );
        } catch (InvalidQrCodeException $exception) {
            return ApiResponse::error($exception->getMessage(), 404);
        }

        $attendance->load(['item.statusCategory', 'scannedBy', 'transaction']);

        return ApiResponse::success(
            $attendance->direction === 'keluar' ? 'Santri tercatat keluar.' : 'Santri tercatat masuk.',
            [
                'attendance' => (new AttendanceResource($attendance))->resolve($request),
            ],
        );
    }

    #[OA\Get(
        path: '/api/attendances',
        operationId: 'listAttendances',
        tags: ['Absensi'],
        summary: 'Menampilkan daftar absensi',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1)),
            new OA\Parameter(name: 'per_page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100)),
            new OA\Parameter(name: 'date', in: 'query', description: 'Filter tanggal YYYY-MM-DD.', schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'item_id', in: 'query', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'is_late', in: 'query', schema: new OA\Schema(type: 'boolean')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Daftar absensi berhasil diambil.'),
            new OA\Response(response: 401, description: 'Autentikasi diperlukan.'),
            new OA\Response(response: 403, description: 'Akses ditolak.'),
            new OA\Response(response: 404, description: 'Santri tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Filter tidak valid.'),
        ],
    )]
    public function index(IndexAttendanceRequest $request): JsonResponse
    {
        $filters = $request->validated();
        $attendances = Attendance::query()
            ->with(['item.statusCategory', 'scannedBy', 'transaction'])
            ->when(
                $filters['date'] ?? null,
                fn (Builder $query, string $date): Builder => $query->whereDate('scanned_at', $date),
            )
            ->when(
                $filters['item_id'] ?? null,
                fn (Builder $query, int $itemId): Builder => $query->where('item_id', $itemId),
            )
            ->when(
                array_key_exists('is_late', $filters),
                fn (Builder $query): Builder => $query->where('is_late', $filters['is_late']),
            )
            ->orderByDesc('scanned_at')
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 15);

        return ApiResponse::success(
            'Daftar absensi berhasil diambil.',
            [
                'attendances' => $attendances->getCollection()
                    ->map(fn (Attendance $attendance): array => (new AttendanceResource($attendance))->resolve($request))
                    ->all(),
            ],
            200,
            [
                'current_page' => $attendances->currentPage(),
                'per_page' => $attendances->perPage(),
                'total' => $attendances->total(),
                'last_page' => $attendances->lastPage(),
            ],
        );
    }
}
