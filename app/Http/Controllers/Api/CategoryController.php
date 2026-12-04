<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndexCategoryRequest;
use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Http\Responses\ApiResponse;
use App\Models\Category;
use App\Models\Item;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class CategoryController extends Controller
{
    #[OA\Get(
        path: '/api/categories',
        operationId: 'listCategories',
        tags: ['Kategori'],
        summary: 'Menampilkan daftar kategori',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1)),
            new OA\Parameter(name: 'per_page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100)),
            new OA\Parameter(name: 'search', in: 'query', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'type', in: 'query', schema: new OA\Schema(type: 'string', enum: ['status_keberadaan', 'tunggakan', 'performa_belajar'])),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Daftar kategori berhasil diambil.'),
            new OA\Response(response: 401, description: 'Autentikasi diperlukan.'),
            new OA\Response(response: 403, description: 'Akses ditolak.'),
            new OA\Response(response: 404, description: 'Data tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Filter tidak valid.'),
        ],
    )]
    public function index(IndexCategoryRequest $request): JsonResponse
    {
        $filters = $request->validated();
        $categories = Category::query()
            ->when(
                $filters['search'] ?? null,
                fn (Builder $query, string $search): Builder => $query->where('name', 'like', "%{$search}%"),
            )
            ->when(
                $filters['type'] ?? null,
                fn (Builder $query, string $type): Builder => $query->where('type', $type),
            )
            ->orderBy('type')
            ->orderBy('name')
            ->paginate($filters['per_page'] ?? 15);

        return ApiResponse::success(
            'Daftar kategori berhasil diambil.',
            [
                'categories' => $categories->getCollection()
                    ->map(fn (Category $category): array => (new CategoryResource($category))->resolve($request))
                    ->all(),
            ],
            200,
            [
                'current_page' => $categories->currentPage(),
                'per_page' => $categories->perPage(),
                'total' => $categories->total(),
                'last_page' => $categories->lastPage(),
            ],
        );
    }

    #[OA\Post(
        path: '/api/categories',
        operationId: 'createCategory',
        tags: ['Kategori'],
        summary: 'Membuat kategori',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name', 'type'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', maxLength: 100),
                    new OA\Property(property: 'type', type: 'string', enum: ['status_keberadaan', 'tunggakan', 'performa_belajar']),
                    new OA\Property(property: 'description', type: 'string', nullable: true, maxLength: 255),
                    new OA\Property(property: 'color', type: 'string', nullable: true, maxLength: 20),
                ],
            ),
        ),
        responses: [
            new OA\Response(response: 201, description: 'Kategori berhasil dibuat.'),
            new OA\Response(response: 401, description: 'Autentikasi diperlukan.'),
            new OA\Response(response: 403, description: 'Khusus admin.'),
            new OA\Response(response: 404, description: 'Data tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Data kategori tidak valid.'),
        ],
    )]
    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $category = Category::query()->create($request->validated());

        return ApiResponse::success('Kategori berhasil dibuat.', [
            'category' => (new CategoryResource($category))->resolve($request),
        ], 201);
    }

    #[OA\Get(
        path: '/api/categories/{category}',
        operationId: 'showCategory',
        tags: ['Kategori'],
        summary: 'Menampilkan detail kategori',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'category', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Detail kategori berhasil diambil.'),
            new OA\Response(response: 401, description: 'Autentikasi diperlukan.'),
            new OA\Response(response: 403, description: 'Akses ditolak.'),
            new OA\Response(response: 404, description: 'Kategori tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Permintaan tidak valid.'),
        ],
    )]
    public function show(Request $request, Category $category): JsonResponse
    {
        $this->authorize('view', $category);

        return ApiResponse::success('Detail kategori berhasil diambil.', [
            'category' => (new CategoryResource($category))->resolve($request),
        ]);
    }

    #[OA\Put(
        path: '/api/categories/{category}',
        operationId: 'updateCategory',
        tags: ['Kategori'],
        summary: 'Memperbarui kategori',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'category', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'name', type: 'string', maxLength: 100),
                new OA\Property(property: 'type', type: 'string', enum: ['status_keberadaan', 'tunggakan', 'performa_belajar']),
                new OA\Property(property: 'description', type: 'string', nullable: true, maxLength: 255),
                new OA\Property(property: 'color', type: 'string', nullable: true, maxLength: 20),
            ]),
        ),
        responses: [
            new OA\Response(response: 200, description: 'Kategori berhasil diperbarui.'),
            new OA\Response(response: 401, description: 'Autentikasi diperlukan.'),
            new OA\Response(response: 403, description: 'Khusus admin.'),
            new OA\Response(response: 404, description: 'Kategori tidak ditemukan.'),
            new OA\Response(response: 409, description: 'Tipe kategori tidak dapat diubah karena sudah digunakan.'),
            new OA\Response(response: 422, description: 'Data kategori tidak valid.'),
        ],
    )]
    public function update(UpdateCategoryRequest $request, Category $category): JsonResponse
    {
        $validated = $request->validated();

        if (
            isset($validated['type'])
            && $validated['type'] !== $category->type
            && $this->categoryIsInUse($category)
        ) {
            return ApiResponse::error('Tipe kategori tidak dapat diubah karena sudah digunakan oleh data santri.', 409);
        }

        $category->update($validated);

        return ApiResponse::success('Kategori berhasil diperbarui.', [
            'category' => (new CategoryResource($category->refresh()))->resolve($request),
        ]);
    }

    #[OA\Delete(
        path: '/api/categories/{category}',
        operationId: 'deleteCategory',
        tags: ['Kategori'],
        summary: 'Menghapus kategori',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'category', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Kategori berhasil dihapus.'),
            new OA\Response(response: 401, description: 'Autentikasi diperlukan.'),
            new OA\Response(response: 403, description: 'Khusus admin.'),
            new OA\Response(response: 404, description: 'Kategori tidak ditemukan.'),
            new OA\Response(response: 409, description: 'Kategori masih digunakan oleh santri.'),
            new OA\Response(response: 422, description: 'Permintaan tidak valid.'),
        ],
    )]
    public function destroy(Category $category): JsonResponse
    {
        $this->authorize('delete', $category);

        if ($this->categoryIsInUse($category)) {
            return ApiResponse::error('Kategori masih digunakan oleh data santri.', 409);
        }

        $category->delete();

        return ApiResponse::success('Kategori berhasil dihapus.', []);
    }

    private function categoryIsInUse(Category $category): bool
    {
        return Item::withTrashed()
            ->where(function (Builder $query) use ($category): void {
                $query->where('status_category_id', $category->id)
                    ->orWhere('tunggakan_category_id', $category->id)
                    ->orWhere('performa_category_id', $category->id);
            })
            ->exists();
    }
}
