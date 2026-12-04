<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_list_users_with_filters_and_pagination(): void
    {
        $admin = $this->createAdmin();
        User::factory()->create([
            'name' => 'Wali Aktif',
            'email' => 'wali-aktif@example.com',
            'role' => 'wali',
            'is_active' => true,
        ]);
        User::factory()->create([
            'name' => 'Guru Nonaktif',
            'email' => 'guru-nonaktif@example.com',
            'role' => 'guru',
            'is_active' => false,
        ]);

        $response = $this->actingAs($admin, 'sanctum')->getJson('/api/users?role=wali&is_active=1&per_page=1');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.users.0.email', 'wali-aktif@example.com')
            ->assertJsonMissingPath('data.users.0.password');
    }

    public function test_non_admin_cannot_manage_users(): void
    {
        $satpam = User::factory()->create([
            'role' => 'satpam',
            'is_active' => true,
        ]);

        $response = $this->actingAs($satpam, 'sanctum')->getJson('/api/users');

        $response->assertForbidden()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Anda tidak memiliki hak akses untuk tindakan ini.');
    }

    public function test_unauthenticated_user_receives_a_standard_401_response(): void
    {
        $response = $this->getJson('/api/users');

        $response->assertUnauthorized()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Autentikasi diperlukan.')
            ->assertJsonPath('data', null)
            ->assertJsonPath('errors', []);
    }

    public function test_admin_can_update_and_activate_a_user(): void
    {
        $admin = $this->createAdmin();
        $user = User::factory()->create([
            'name' => 'Nama Lama',
            'email' => 'pending@example.com',
            'role' => 'guru',
            'is_active' => false,
        ]);

        $updateResponse = $this->actingAs($admin, 'sanctum')
            ->putJson("/api/users/{$user->id}", [
                'name' => 'Nama Baru',
                'phone' => '08123456789',
            ]);

        $updateResponse->assertOk()
            ->assertJsonPath('data.user.name', 'Nama Baru')
            ->assertJsonPath('data.user.phone', '08123456789');
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Nama Baru',
            'phone' => '08123456789',
            'is_active' => false,
        ]);

        $activateResponse = $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/users/{$user->id}/activate");

        $activateResponse->assertOk()
            ->assertJsonPath('data.user.is_active', true);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'is_active' => true,
        ]);
    }

    public function test_admin_can_delete_an_unreferenced_user(): void
    {
        $admin = $this->createAdmin();
        $user = User::factory()->create();

        $response = $this->actingAs($admin, 'sanctum')->deleteJson("/api/users/{$user->id}");

        $response->assertOk()
            ->assertJsonPath('success', true);
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    private function createAdmin(): User
    {
        return User::factory()->create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'role' => 'admin',
            'is_active' => true,
        ]);
    }
}
