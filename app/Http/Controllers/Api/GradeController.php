<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndexGradeRequest;
use App\Http\Requests\StoreGradeRequest;
use App\Http\Requests\UpdateGradeRequest;
use App\Http\Resources\GradeResource;
use App\Http\Responses\ApiResponse;
use App\Models\Grade;
use App\Services\GradeService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class GradeController extends Controller
{
    #[OA\Get(
        path: '/api/grades',
        operationId: 'listGrades',
        tags: ['Nilai'],
        summary: 'Menampilkan dan mencari daftar nilai',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1)),
            new OA\Parameter(name: 'per_page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100)),
            new OA\Parameter(name: 'search', in: 'query', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'item_id', in: 'query', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'semester', in: 'query', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'subject', in: 'query', schema: new OA\Schema(type: 'string')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Daftar nilai berhasil diambil.'),
            new OA\Response(response: 401, description: 'Autentikasi diperlukan.'),
            new OA\Response(response: 403, description: 'Akses ditolak.'),
            new OA\Response(response: 404, description: 'Santri tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Filter tidak valid.'),
        ],
    )]
    public function index(IndexGradeRequest $request): JsonResponse
    {
        $filters = $request->validated();
        $grades = Grade::query()
            ->with(['item', 'teacher'])
            ->when(
                $filters['search'] ?? null,
                function (Builder $query, string $search): void {
                    $query->where(function (Builder $query) use ($search): void {
                        $query->where('subject', 'like', "%{$search}%")
                            ->orWhere('assessment', 'like', "%{$search}%")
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
                $filters['semester'] ?? null,
                fn (Builder $query, string $semester): Builder => $query->where('semester', $semester),
            )
            ->when(
                $filters['subject'] ?? null,
                fn (Builder $query, string $subject): Builder => $query->where('subject', $subject),
            );

        if ($request->user()->role === 'wali') {
            $grades->whereHas('item', fn (Builder $query): Builder => $query->where('wali_id', $request->user()->id));
        }

        $grades = $grades
            ->orderByDesc('semester')
            ->orderBy('subject')
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 15);

        return ApiResponse::success(
            'Daftar nilai berhasil diambil.',
            [
                'grades' => $grades->getCollection()
                    ->map(fn (Grade $grade): array => (new GradeResource($grade))->resolve($request))
                    ->all(),
            ],
            200,
            [
                'current_page' => $grades->currentPage(),
                'per_page' => $grades->perPage(),
                'total' => $grades->total(),
                'last_page' => $grades->lastPage(),
            ],
        );
    }

    #[OA\Post(
        path: '/api/grades',
        operationId: 'createGrade',
        tags: ['Nilai'],
        summary: 'Mencatat nilai santri',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['item_id', 'subject', 'assessment', 'semester', 'score'],
                properties: [
                    new OA\Property(property: 'item_id', type: 'integer'),
                    new OA\Property(property: 'teacher_id', type: 'integer', description: 'Wajib diisi admin; guru otomatis menjadi pencatat.'),
                    new OA\Property(property: 'subject', type: 'string', maxLength: 100),
                    new OA\Property(property: 'assessment', type: 'string', maxLength: 50),
                    new OA\Property(property: 'semester', type: 'string', maxLength: 20),
                    new OA\Property(property: 'score', type: 'number', minimum: 0, maximum: 100),
                    new OA\Property(property: 'notes', type: 'string', nullable: true, maxLength: 255),
                ],
            ),
        ),
        responses: [
            new OA\Response(response: 201, description: 'Nilai berhasil dibuat dan rata-rata performa santri diperbarui.'),
            new OA\Response(response: 401, description: 'Autentikasi diperlukan.'),
            new OA\Response(response: 403, description: 'Khusus admin atau guru.'),
            new OA\Response(response: 404, description: 'Santri atau guru tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Data nilai tidak valid.'),
        ],
    )]
    public function store(StoreGradeRequest $request, GradeService $gradeService): JsonResponse
    {
        $data = $request->validated();

        if ($request->user()->role === 'guru') {
            $data['teacher_id'] = $request->user()->id;
        }

        $grade = $gradeService->create($data);

        return ApiResponse::success('Nilai berhasil dicatat.', [
            'grade' => (new GradeResource($grade))->resolve($request),
        ], 201);
    }

    #[OA\Get(
        path: '/api/grades/{grade}',
        operationId: 'showGrade',
        tags: ['Nilai'],
        summary: 'Menampilkan detail nilai',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'grade', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Detail nilai berhasil diambil.'),
            new OA\Response(response: 401, description: 'Autentikasi diperlukan.'),
            new OA\Response(response: 403, description: 'Akses ditolak.'),
            new OA\Response(response: 404, description: 'Nilai tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Permintaan tidak valid.'),
        ],
    )]
    public function show(Request $request, Grade $grade): JsonResponse
    {
        $this->authorize('view', $grade);
        $grade->load(['item', 'teacher']);

        return ApiResponse::success('Detail nilai berhasil diambil.', [
            'grade' => (new GradeResource($grade))->resolve($request),
        ]);
    }

    #[OA\Put(
        path: '/api/grades/{grade}',
        operationId: 'updateGrade',
        tags: ['Nilai'],
        summary: 'Memperbarui nilai',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'grade', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'teacher_id', type: 'integer'),
                new OA\Property(property: 'subject', type: 'string', maxLength: 100),
                new OA\Property(property: 'assessment', type: 'string', maxLength: 50),
                new OA\Property(property: 'semester', type: 'string', maxLength: 20),
                new OA\Property(property: 'score', type: 'number', minimum: 0, maximum: 100),
                new OA\Property(property: 'notes', type: 'string', nullable: true, maxLength: 255),
            ]),
        ),
        responses: [
            new OA\Response(response: 200, description: 'Nilai berhasil diperbarui dan rata-rata performa dihitung ulang.'),
            new OA\Response(response: 401, description: 'Autentikasi diperlukan.'),
            new OA\Response(response: 403, description: 'Guru hanya dapat mengubah nilai yang dicatatnya.'),
            new OA\Response(response: 404, description: 'Nilai tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Data nilai tidak valid.'),
        ],
    )]
    public function update(UpdateGradeRequest $request, Grade $grade, GradeService $gradeService): JsonResponse
    {
        $updated = $gradeService->update($grade, $request->validated());

        return ApiResponse::success('Nilai berhasil diperbarui.', [
            'grade' => (new GradeResource($updated))->resolve($request),
        ]);
    }

    #[OA\Delete(
        path: '/api/grades/{grade}',
        operationId: 'deleteGrade',
        tags: ['Nilai'],
        summary: 'Menghapus nilai',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'grade', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Nilai berhasil dihapus dan rata-rata performa dihitung ulang.'),
            new OA\Response(response: 401, description: 'Autentikasi diperlukan.'),
            new OA\Response(response: 403, description: 'Guru hanya dapat menghapus nilai yang dicatatnya.'),
            new OA\Response(response: 404, description: 'Nilai tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Permintaan tidak valid.'),
        ],
    )]
    public function destroy(Grade $grade, GradeService $gradeService): JsonResponse
    {
        $this->authorize('delete', $grade);
        $gradeService->delete($grade);

        return ApiResponse::success('Nilai berhasil dihapus.', []);
    }
}
