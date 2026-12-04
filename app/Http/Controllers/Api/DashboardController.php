<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class DashboardController extends Controller
{
    #[OA\Get(
        path: '/api/dashboard',
        operationId: 'showDashboard',
        tags: ['Dashboard'],
        summary: 'Menampilkan ringkasan sesuai peran pengguna',
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Ringkasan dashboard sesuai peran berhasil diambil.'),
            new OA\Response(response: 401, description: 'Autentikasi diperlukan.'),
            new OA\Response(response: 403, description: 'Akses ditolak.'),
            new OA\Response(response: 404, description: 'Data tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Permintaan tidak valid.'),
        ],
    )]
    public function index(Request $request, DashboardService $dashboardService): JsonResponse
    {
        return ApiResponse::success('Dashboard berhasil diambil.', [
            'dashboard' => $dashboardService->forUser($request->user()),
        ]);
    }
}
