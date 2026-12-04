<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_update_pay_and_delete_a_payment(): void
    {
        $this->travelTo('2026-12-04 10:00:00');
        $admin = $this->createUser('admin');
        $wali = $this->createUser('wali');
        $item = $this->createItem($wali);

        $createResponse = $this->actingAs($admin, 'sanctum')->postJson('/api/payments', [
            'item_id' => $item->id,
            'title' => 'SPP November',
            'amount' => 150000,
            'due_date' => '2026-12-10',
            'note' => 'Pembayaran bulanan',
        ]);
        $createResponse->assertCreated()
            ->assertJsonPath('data.payment.status', 'belum_bayar')
            ->assertJsonPath('data.payment.item.id', $item->id);
        $paymentId = $createResponse->json('data.payment.id');
        $this->assertSame('Belum Jatuh Tempo', $item->fresh()->tunggakanCategory->name);

        $updateResponse = $this->actingAs($admin, 'sanctum')->putJson("/api/payments/{$paymentId}", [
            'title' => 'SPP Desember',
            'amount' => 175000,
            'due_date' => '2026-12-15',
        ]);
        $updateResponse->assertOk()
            ->assertJsonPath('data.payment.title', 'SPP Desember')
            ->assertJsonPath('data.payment.amount', '175000.00');

        $listResponse = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/payments?search=Desember&status=belum_bayar&per_page=1');
        $listResponse->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('data.payments.0.id', $paymentId);

        $payResponse = $this->actingAs($admin, 'sanctum')->patchJson("/api/payments/{$paymentId}/pay");
        $payResponse->assertOk()
            ->assertJsonPath('data.payment.status', 'lunas')
            ->assertJsonPath('data.payment.recorded_by.id', $admin->id);
        $this->assertDatabaseHas('payments', [
            'id' => $paymentId,
            'status' => 'lunas',
            'recorded_by' => $admin->id,
        ]);
        $this->assertNotNull(Payment::query()->findOrFail($paymentId)->paid_at);
        $this->assertSame('Lunas', $item->fresh()->tunggakanCategory->name);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $wali->id,
            'item_id' => $item->id,
            'type' => 'pengingat_pembayaran',
        ]);

        $repeatPayResponse = $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/payments/{$paymentId}/pay");
        $repeatPayResponse->assertUnprocessable();
        $this->assertDatabaseCount('notifications', 1);

        $deleteResponse = $this->actingAs($admin, 'sanctum')->deleteJson("/api/payments/{$paymentId}");
        $deleteResponse->assertOk();
        $this->assertDatabaseMissing('payments', ['id' => $paymentId]);
    }

    public function test_wali_can_only_view_payments_for_linked_children(): void
    {
        $wali = $this->createUser('wali');
        $otherWali = $this->createUser('wali');
        $ownItem = $this->createItem($wali);
        $otherItem = $this->createItem($otherWali);
        $ownPayment = $this->createPayment($ownItem, 'SPP Anak Saya');
        $otherPayment = $this->createPayment($otherItem, 'SPP Anak Lain');

        $listResponse = $this->actingAs($wali, 'sanctum')
            ->getJson('/api/payments?search=SPP');
        $listResponse->assertOk()
            ->assertJsonCount(1, 'data.payments')
            ->assertJsonPath('data.payments.0.id', $ownPayment->id)
            ->assertJsonMissing(['title' => 'SPP Anak Lain']);

        $foreignResponse = $this->actingAs($wali, 'sanctum')
            ->getJson("/api/payments/{$otherPayment->id}");
        $foreignResponse->assertNotFound();

        $writeResponse = $this->actingAs($wali, 'sanctum')
            ->postJson('/api/payments', [
                'item_id' => $ownItem->id,
                'title' => 'Pembayaran terlarang',
                'amount' => 10000,
                'due_date' => '2026-12-10',
            ]);
        $writeResponse->assertForbidden();
    }

    public function test_admin_payment_write_rejects_invalid_amount_and_unknown_item(): void
    {
        $admin = $this->createUser('admin');
        $response = $this->actingAs($admin, 'sanctum')->postJson('/api/payments', [
            'item_id' => 999,
            'title' => 'Tagihan tidak valid',
            'amount' => 0,
            'due_date' => '2026-12-10',
        ]);

        $response->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['item_id', 'amount']]);
        $this->assertDatabaseCount('payments', 0);
    }

    private function createUser(string $role): User
    {
        return User::factory()->create([
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function createItem(User $wali): Item
    {
        $inside = Category::query()->firstOrCreate([
            'name' => 'Di Dalam',
            'type' => 'status_keberadaan',
        ]);
        Category::query()->firstOrCreate([
            'name' => 'Belum Jatuh Tempo',
            'type' => 'tunggakan',
        ]);
        Category::query()->firstOrCreate([
            'name' => 'Menunggak',
            'type' => 'tunggakan',
        ]);
        $lunasCategory = Category::query()->firstOrCreate([
            'name' => 'Lunas',
            'type' => 'tunggakan',
        ]);

        return Item::query()->create([
            'nis' => 'NIS-'.fake()->unique()->numerify('#####'),
            'name' => 'Santri Uji',
            'gender' => 'L',
            'wali_id' => $wali->id,
            'status_category_id' => $inside->id,
            'tunggakan_category_id' => $lunasCategory->id,
        ]);
    }

    private function createPayment(Item $item, string $title): Payment
    {
        return Payment::query()->create([
            'item_id' => $item->id,
            'title' => $title,
            'amount' => 100000,
            'due_date' => '2026-12-10',
        ]);
    }
}
