<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_filter_notifications_mark_one_read_and_read_all(): void
    {
        $user = $this->createUser();
        $first = $this->createNotification($user, 'izin', 'Izin diajukan');
        $second = $this->createNotification($user, 'sistem', 'Pembaruan sistem');
        $this->createNotification($this->createUser(), 'izin', 'Notifikasi privat');

        $listResponse = $this->actingAs($user, 'sanctum')
            ->getJson('/api/notifications?type=izin&is_read=0&search=diajukan&per_page=1');
        $listResponse->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.notifications.0.id', $first->id);

        $readResponse = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/notifications/{$first->id}/read");
        $readResponse->assertOk()
            ->assertJsonPath('data.notification.is_read', true);
        $this->assertNotNull($first->fresh()->read_at);

        $readAllResponse = $this->actingAs($user, 'sanctum')->patchJson('/api/notifications/read-all');
        $readAllResponse->assertOk()
            ->assertJsonPath('data.updated_count', 1);
        $this->assertTrue($second->fresh()->is_read);
    }

    public function test_user_cannot_read_another_users_notification(): void
    {
        $owner = $this->createUser();
        $otherUser = $this->createUser();
        $notification = $this->createNotification($otherUser, 'sistem', 'Notifikasi privat');

        $response = $this->actingAs($owner, 'sanctum')
            ->patchJson("/api/notifications/{$notification->id}/read");

        $response->assertNotFound();
        $this->assertFalse($notification->fresh()->is_read);
    }

    public function test_notification_filters_reject_invalid_values(): void
    {
        $user = $this->createUser();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/notifications?type=unknown&is_read=not-a-boolean');

        $response->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['type', 'is_read']]);
    }

    private function createUser(): User
    {
        return User::factory()->create([
            'role' => 'wali',
            'is_active' => true,
        ]);
    }

    private function createNotification(User $user, string $type, string $title): Notification
    {
        return Notification::query()->create([
            'user_id' => $user->id,
            'type' => $type,
            'title' => $title,
            'message' => 'Informasi untuk pengguna.',
        ]);
    }
}
