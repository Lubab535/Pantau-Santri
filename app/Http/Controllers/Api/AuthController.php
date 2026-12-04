<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiResponse;
use App\Models\Item;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use OpenApi\Attributes as OA;

class AuthController extends Controller
{
    #[OA\Post(
        path: '/api/auth/register',
        operationId: 'register',
        tags: ['Autentikasi'],
        summary: 'Mendaftarkan akun baru',
        description: 'Akun wali aktif setelah verifikasi NIS. Akun satpam dan guru menunggu aktivasi admin.',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name', 'email', 'password', 'password_confirmation', 'role'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', maxLength: 100, example: 'Ahmad'),
                    new OA\Property(property: 'email', type: 'string', format: 'email', maxLength: 150, example: 'wali@example.com'),
                    new OA\Property(property: 'phone', type: 'string', maxLength: 20, nullable: true),
                    new OA\Property(property: 'password', type: 'string', format: 'password', minLength: 8),
                    new OA\Property(property: 'password_confirmation', type: 'string', format: 'password'),
                    new OA\Property(property: 'role', type: 'string', enum: ['wali', 'satpam', 'guru']),
                    new OA\Property(property: 'nis', type: 'string', maxLength: 20, description: 'Wajib untuk role wali.'),
                ],
            ),
        ),
        responses: [
            new OA\Response(response: 201, description: 'Akun berhasil didaftarkan.'),
            new OA\Response(response: 401, description: 'Autentikasi diperlukan.'),
            new OA\Response(response: 403, description: 'Akun belum diaktifkan.'),
            new OA\Response(response: 404, description: 'Data tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Data pendaftaran tidak valid.'),
        ],
    )]
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::in(['wali', 'satpam', 'guru'])],
            'nis' => [
                Rule::requiredIf($request->input('role') === 'wali'),
                'nullable',
                'string',
                'max:20',
                Rule::prohibitedIf($request->input('role') !== 'wali'),
            ],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'name.string' => 'Nama harus berupa teks.',
            'name.max' => 'Nama maksimal 100 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 150 karakter.',
            'email.unique' => 'Email sudah terdaftar.',
            'phone.string' => 'Nomor telepon harus berupa teks.',
            'phone.max' => 'Nomor telepon maksimal 20 karakter.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.string' => 'Kata sandi harus berupa teks.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'role.required' => 'Peran wajib dipilih.',
            'role.in' => 'Peran pendaftaran tidak valid.',
            'nis.required' => 'NIS santri wajib diisi untuk pendaftaran wali.',
            'nis.string' => 'NIS harus berupa teks.',
            'nis.max' => 'NIS maksimal 20 karakter.',
            'nis.prohibited' => 'NIS hanya boleh diisi untuk pendaftaran wali.',
        ]);

        $user = DB::transaction(function () use ($validated): User {
            $item = null;

            if ($validated['role'] === 'wali') {
                $item = Item::query()
                    ->where('nis', $validated['nis'])
                    ->where('is_active', true)
                    ->whereNull('wali_id')
                    ->lockForUpdate()
                    ->first();

                if ($item === null) {
                    throw ValidationException::withMessages([
                        'nis' => ['NIS tidak ditemukan, santri tidak aktif, atau sudah terhubung ke akun wali lain.'],
                    ]);
                }
            }

            $user = User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'password' => $validated['password'],
                'role' => $validated['role'],
                'is_active' => $validated['role'] === 'wali',
            ]);

            if ($item !== null) {
                $item->wali()->associate($user);
                $item->save();
            }

            return $user;
        });

        $data = [
            'user' => (new UserResource($user))->resolve($request),
        ];

        if ($user->is_active) {
            $data['token'] = $user->createToken('Pantau Santri API')->plainTextToken;
        }

        return ApiResponse::success('Pendaftaran berhasil.', $data, 201);
    }

    #[OA\Post(
        path: '/api/auth/login',
        operationId: 'login',
        tags: ['Autentikasi'],
        summary: 'Masuk ke akun',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['email', 'password'],
                properties: [
                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'wali@example.com'),
                    new OA\Property(property: 'password', type: 'string', format: 'password'),
                ],
            ),
        ),
        responses: [
            new OA\Response(response: 200, description: 'Berhasil masuk dan menerima token.'),
            new OA\Response(response: 401, description: 'Email atau kata sandi salah.'),
            new OA\Response(response: 403, description: 'Akun belum diaktifkan.'),
            new OA\Response(response: 404, description: 'Data tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Data masuk tidak valid.'),
            new OA\Response(response: 429, description: 'Batas percobaan masuk tercapai.'),
        ],
    )]
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.string' => 'Kata sandi harus berupa teks.',
        ]);

        $user = User::query()->where('email', $validated['email'])->first();

        if ($user === null || ! Hash::check($validated['password'], $user->password)) {
            return ApiResponse::error('Email atau kata sandi salah.', 401);
        }

        if (! $user->is_active) {
            return ApiResponse::error('Akun belum diaktifkan oleh admin.', 403);
        }

        return ApiResponse::success('Berhasil masuk.', [
            'user' => (new UserResource($user))->resolve($request),
            'token' => $user->createToken('Pantau Santri API')->plainTextToken,
        ]);
    }

    #[OA\Post(
        path: '/api/auth/logout',
        operationId: 'logout',
        tags: ['Autentikasi'],
        summary: 'Keluar dan mencabut token saat ini',
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Token berhasil dicabut.'),
            new OA\Response(response: 401, description: 'Autentikasi diperlukan.'),
            new OA\Response(response: 403, description: 'Akses ditolak.'),
            new OA\Response(response: 404, description: 'Data tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Permintaan tidak valid.'),
        ],
    )]
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return ApiResponse::success('Berhasil keluar.', []);
    }

    #[OA\Get(
        path: '/api/auth/me',
        operationId: 'me',
        tags: ['Autentikasi'],
        summary: 'Melihat akun yang sedang masuk',
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Data akun saat ini.'),
            new OA\Response(response: 401, description: 'Autentikasi diperlukan.'),
            new OA\Response(response: 403, description: 'Akses ditolak.'),
            new OA\Response(response: 404, description: 'Data tidak ditemukan.'),
            new OA\Response(response: 422, description: 'Permintaan tidak valid.'),
        ],
    )]
    public function me(Request $request): JsonResponse
    {
        return ApiResponse::success('Data akun berhasil diambil.', [
            'user' => (new UserResource($request->user()))->resolve($request),
        ]);
    }
}
