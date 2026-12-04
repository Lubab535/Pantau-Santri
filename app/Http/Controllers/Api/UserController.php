<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use OpenApi\Attributes as OA;

class UserController extends Controller
{
    #[OA\Get(
        path: '/api/users',
        operationId: 'listUsers',
        tags: ['Pengguna'],
        summary: 'Menampilkan daftar pengguna',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1)),
            new OA\Parameter(name: 'per_page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100)),
            new OA\Parameter(name: 'search', in: 'query', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'role', in: 'query', schema: new OA\Schema(type: 'string', enum: ['admin', 'satpam', 'guru', 'wali'])),
            new OA\Parameter(name: 'is_active', in: 'query', schema: new OA\Schema(type: 'boolean')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Daftar pengguna beserta metadata pagination.'),
            new OA\Response(response: 401, description: 'Autentikasi diperlukan.'),
            new OA\Response(response: 403, description: 'Khusus admin.'),
            new OA\Response(response: 404, description: 'Data tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Filter tidak valid.'),
        ],
    )]
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'search' => ['sometimes', 'string', 'max:150'],
            'role' => ['sometimes', Rule::in(['admin', 'satpam', 'guru', 'wali'])],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'page.integer' => 'Nomor halaman harus berupa angka.',
            'page.min' => 'Nomor halaman minimal 1.',
            'per_page.integer' => 'Jumlah data per halaman harus berupa angka.',
            'per_page.min' => 'Jumlah data per halaman minimal 1.',
            'per_page.max' => 'Jumlah data per halaman maksimal 100.',
            'search.string' => 'Pencarian harus berupa teks.',
            'search.max' => 'Pencarian maksimal 150 karakter.',
            'role.in' => 'Filter peran tidak valid.',
            'is_active.boolean' => 'Filter status aktif harus bernilai benar atau salah.',
        ]);

        $users = User::query()
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when(
                array_key_exists('role', $filters),
                fn (Builder $query) => $query->where('role', $filters['role']),
            )
            ->when(
                array_key_exists('is_active', $filters),
                fn (Builder $query) => $query->where('is_active', $filters['is_active']),
            )
            ->orderBy('id')
            ->paginate($filters['per_page'] ?? 15);

        return ApiResponse::success(
            'Daftar pengguna berhasil diambil.',
            [
                'users' => $users->getCollection()
                    ->map(fn (User $user): array => (new UserResource($user))->resolve($request))
                    ->all(),
            ],
            200,
            [
                'current_page' => $users->currentPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
                'last_page' => $users->lastPage(),
            ],
        );
    }

    #[OA\Put(
        path: '/api/users/{user}',
        operationId: 'updateUser',
        tags: ['Pengguna'],
        summary: 'Memperbarui akun pengguna',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'user', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'name', type: 'string', maxLength: 100),
                new OA\Property(property: 'email', type: 'string', format: 'email', maxLength: 150),
                new OA\Property(property: 'phone', type: 'string', maxLength: 20, nullable: true),
                new OA\Property(property: 'role', type: 'string', enum: ['admin', 'satpam', 'guru', 'wali']),
            ]),
        ),
        responses: [
            new OA\Response(response: 200, description: 'Akun pengguna berhasil diperbarui.'),
            new OA\Response(response: 401, description: 'Autentikasi diperlukan.'),
            new OA\Response(response: 403, description: 'Khusus admin.'),
            new OA\Response(response: 404, description: 'Pengguna tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Data pengguna tidak valid.'),
        ],
    )]
    public function update(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'email' => ['sometimes', 'required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user)],
            'phone' => ['sometimes', 'nullable', 'string', 'max:20'],
            'role' => ['sometimes', 'required', Rule::in(['admin', 'satpam', 'guru', 'wali'])],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'name.string' => 'Nama harus berupa teks.',
            'name.max' => 'Nama maksimal 100 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 150 karakter.',
            'email.unique' => 'Email sudah digunakan oleh pengguna lain.',
            'phone.string' => 'Nomor telepon harus berupa teks.',
            'phone.max' => 'Nomor telepon maksimal 20 karakter.',
            'role.in' => 'Peran pengguna tidak valid.',
        ]);

        $user->update($validated);

        return ApiResponse::success('Akun pengguna berhasil diperbarui.', [
            'user' => (new UserResource($user->refresh()))->resolve($request),
        ]);
    }

    #[OA\Patch(
        path: '/api/users/{user}/activate',
        operationId: 'activateUser',
        tags: ['Pengguna'],
        summary: 'Mengaktifkan akun pengguna',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'user', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Akun berhasil diaktifkan.'),
            new OA\Response(response: 401, description: 'Autentikasi diperlukan.'),
            new OA\Response(response: 403, description: 'Khusus admin.'),
            new OA\Response(response: 404, description: 'Pengguna tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Permintaan tidak valid.'),
        ],
    )]
    public function activate(Request $request, User $user): JsonResponse
    {
        $user->update(['is_active' => true]);

        return ApiResponse::success('Akun pengguna berhasil diaktifkan.', [
            'user' => (new UserResource($user->refresh()))->resolve($request),
        ]);
    }

    #[OA\Delete(
        path: '/api/users/{user}',
        operationId: 'deleteUser',
        tags: ['Pengguna'],
        summary: 'Menghapus akun pengguna',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'user', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Akun pengguna berhasil dihapus.'),
            new OA\Response(response: 401, description: 'Autentikasi diperlukan.'),
            new OA\Response(response: 403, description: 'Khusus admin.'),
            new OA\Response(response: 404, description: 'Pengguna tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Akun sendiri tidak dapat dihapus.'),
            new OA\Response(response: 409, description: 'Akun memiliki data riwayat.'),
        ],
    )]
    public function destroy(Request $request, User $user): JsonResponse
    {
        if ($request->user()->is($user)) {
            return ApiResponse::error('Akun yang sedang digunakan tidak dapat dihapus.', 422);
        }

        if (
            $user->requestedTransactions()->exists()
            || $user->witnessDecisions()->exists()
            || $user->scannedAttendances()->exists()
            || $user->recordedPayments()->exists()
            || $user->taughtGrades()->exists()
        ) {
            return ApiResponse::error('Akun memiliki data riwayat dan tidak dapat dihapus.', 409);
        }

        $user->delete();

        return ApiResponse::success('Akun pengguna berhasil dihapus.', []);
    }
}
