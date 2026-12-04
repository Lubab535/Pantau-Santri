<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_user_can_log_in_and_receive_a_token(): void
    {
        $user = User::factory()->create([
            'email' => 'wali@example.com',
            'password' => 'correct-password',
            'role' => 'wali',
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'wali@example.com',
            'password' => 'correct-password',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.user.role', 'wali')
            ->assertJsonMissingPath('data.user.password')
            ->assertJsonStructure(['data' => ['token']]);
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_login_returns_401_for_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'wali@example.com',
            'password' => 'correct-password',
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'wali@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertUnauthorized()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Email atau kata sandi salah.')
            ->assertJsonPath('data', null);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_returns_403_for_inactive_accounts(): void
    {
        User::factory()->create([
            'email' => 'satpam@example.com',
            'password' => 'correct-password',
            'role' => 'satpam',
            'is_active' => false,
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'satpam@example.com',
            'password' => 'correct-password',
        ]);

        $response->assertForbidden()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Akun belum diaktifkan oleh admin.');
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_is_throttled_after_five_requests_per_email_and_ip(): void
    {
        $payload = [
            'email' => 'unknown-throttle@example.com',
            'password' => 'wrong-password',
        ];

        foreach (range(1, 5) as $attempt) {
            $this->postJson('/api/auth/login', $payload)->assertUnauthorized();
        }

        $response = $this->postJson('/api/auth/login', $payload);

        $response->assertTooManyRequests()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Terlalu banyak permintaan. Silakan coba kembali nanti.')
            ->assertHeader('Retry-After');
    }

    public function test_login_validation_rejects_non_string_email_values(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => ['wali@example.com'],
            'password' => 'password',
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Data yang dikirim tidak valid.')
            ->assertJsonStructure(['errors' => ['email']]);
    }

    public function test_authenticated_user_can_view_me_and_revoke_the_current_token(): void
    {
        $user = User::factory()->create([
            'role' => 'wali',
            'is_active' => true,
        ]);
        $token = $user->createToken('test')->plainTextToken;

        $meResponse = $this->withToken($token)->getJson('/api/auth/me');

        $meResponse->assertOk()
            ->assertJsonPath('data.user.id', $user->id);

        $logoutResponse = $this->withToken($token)->postJson('/api/auth/logout');

        $logoutResponse->assertOk()
            ->assertJsonPath('success', true);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_wali_registration_verifies_nis_and_links_the_santri(): void
    {
        $item = $this->createStudent('NIS-1001');

        $response = $this->postJson('/api/auth/register', [
            'name' => 'Wali Santri',
            'email' => 'wali@example.com',
            'password' => 'wali-password',
            'password_confirmation' => 'wali-password',
            'role' => 'wali',
            'nis' => $item->nis,
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.role', 'wali')
            ->assertJsonPath('data.user.is_active', true)
            ->assertJsonMissingPath('data.user.password')
            ->assertJsonStructure(['data' => ['token']]);

        $user = User::query()->where('email', 'wali@example.com')->firstOrFail();
        $this->assertDatabaseHas('items', [
            'id' => $item->id,
            'wali_id' => $user->id,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'role' => 'wali',
            'is_active' => true,
        ]);
    }

    public function test_wali_registration_rejects_an_unavailable_nis_without_creating_an_account(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Wali Santri',
            'email' => 'wali@example.com',
            'password' => 'wali-password',
            'password_confirmation' => 'wali-password',
            'role' => 'wali',
            'nis' => 'NIS-UNKNOWN',
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('errors.nis.0', 'NIS tidak ditemukan, santri tidak aktif, atau sudah terhubung ke akun wali lain.');
        $this->assertDatabaseMissing('users', ['email' => 'wali@example.com']);
    }

    public function test_wali_registration_cannot_claim_a_santri_already_linked_to_another_wali(): void
    {
        $item = $this->createStudent('NIS-1002');
        $existingWali = User::factory()->create([
            'role' => 'wali',
            'is_active' => true,
        ]);
        $item->wali()->associate($existingWali);
        $item->save();

        $response = $this->postJson('/api/auth/register', [
            'name' => 'Wali Kedua',
            'email' => 'wali-kedua@example.com',
            'password' => 'wali-password',
            'password_confirmation' => 'wali-password',
            'role' => 'wali',
            'nis' => $item->nis,
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('errors.nis.0', 'NIS tidak ditemukan, santri tidak aktif, atau sudah terhubung ke akun wali lain.');
        $this->assertDatabaseMissing('users', ['email' => 'wali-kedua@example.com']);
        $this->assertDatabaseHas('items', [
            'id' => $item->id,
            'wali_id' => $existingWali->id,
        ]);
    }

    public function test_staff_registration_creates_an_inactive_account_without_a_token(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Satpam Baru',
            'email' => 'satpam@example.com',
            'password' => 'satpam-password',
            'password_confirmation' => 'satpam-password',
            'role' => 'satpam',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.user.role', 'satpam')
            ->assertJsonPath('data.user.is_active', false)
            ->assertJsonMissingPath('data.token');
        $this->assertDatabaseHas('users', [
            'email' => 'satpam@example.com',
            'role' => 'satpam',
            'is_active' => false,
        ]);
    }

    public function test_public_registration_cannot_create_an_admin_account(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Admin Palsu',
            'email' => 'admin-palsu@example.com',
            'password' => 'admin-password',
            'password_confirmation' => 'admin-password',
            'role' => 'admin',
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('errors.role.0', 'Peran pendaftaran tidak valid.');
        $this->assertDatabaseMissing('users', ['email' => 'admin-palsu@example.com']);
    }

    private function createStudent(string $nis): Item
    {
        $statusCategory = Category::query()->create([
            'name' => 'Di Dalam',
            'type' => 'status_keberadaan',
        ]);
        $tunggakanCategory = Category::query()->create([
            'name' => 'Belum Jatuh Tempo',
            'type' => 'tunggakan',
        ]);

        return Item::query()->create([
            'nis' => $nis,
            'name' => 'Santri Uji',
            'gender' => 'L',
            'qr_code' => 'QR-'.$nis,
            'status_category_id' => $statusCategory->id,
            'tunggakan_category_id' => $tunggakanCategory->id,
        ]);
    }
}
