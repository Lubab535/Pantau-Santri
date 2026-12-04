<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Notification;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_wali_can_submit_an_izin_with_two_pending_witnesses_and_staff_notifications(): void
    {
        $this->travelTo('2026-12-04 08:00:00');
        $admin = $this->createUser('admin');
        $satpam = $this->createUser('satpam');
        $inactiveSatpam = $this->createUser('satpam', false);
        $wali = $this->createUser('wali');
        $item = $this->createItem($wali);

        $response = $this->actingAs($wali, 'sanctum')->postJson('/api/transactions', [
            'item_id' => $item->id,
            'reason' => 'Keperluan keluarga',
            'leave_date' => '2026-12-05 09:00:00',
            'return_date' => '2026-12-05 17:00:00',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.transaction.status', 'diajukan')
            ->assertJsonPath('data.transaction.item.id', $item->id)
            ->assertJsonPath('data.transaction.witnesses.0.decision', 'menunggu')
            ->assertJsonPath('data.transaction.witnesses.1.decision', 'menunggu')
            ->assertJsonPath(
                'data.transaction.permission_number',
                fn (string $number): bool => preg_match('/^IZN\\/2026\\/\\d{4,}$/', $number) === 1,
            );
        $transaction = Transaction::query()->firstOrFail();
        $this->assertDatabaseCount('transaction_details', 2);
        $this->assertDatabaseHas('transaction_details', [
            'transaction_id' => $transaction->id,
            'witness_role' => 'pengurus',
            'decision' => 'menunggu',
        ]);
        $this->assertDatabaseHas('transaction_details', [
            'transaction_id' => $transaction->id,
            'witness_role' => 'satpam',
            'decision' => 'menunggu',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $admin->id,
            'item_id' => $item->id,
            'type' => 'izin',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $satpam->id,
            'item_id' => $item->id,
            'type' => 'izin',
        ]);
        $this->assertDatabaseMissing('notifications', [
            'user_id' => $inactiveSatpam->id,
            'item_id' => $item->id,
        ]);
        $this->assertSame(2, Notification::query()->count());
    }

    public function test_one_witness_rejection_marks_the_izin_rejected_and_saves_the_reason(): void
    {
        $admin = $this->createUser('admin');
        $wali = $this->createUser('wali');
        $item = $this->createItem($wali);
        $transaction = $this->createTransactionWithWitnesses($item);

        $response = $this->actingAs($admin, 'sanctum')->postJson(
            "/api/transactions/{$transaction->id}/reject",
            ['note' => 'Jadwal kegiatan pondok tidak memungkinkan.'],
        );

        $response->assertOk()
            ->assertJsonPath('data.transaction.status', 'ditolak')
            ->assertJsonPath('data.transaction.reject_reason', 'Jadwal kegiatan pondok tidak memungkinkan.');
        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'status' => 'ditolak',
            'reject_reason' => 'Jadwal kegiatan pondok tidak memungkinkan.',
        ]);
        $this->assertDatabaseHas('transaction_details', [
            'transaction_id' => $transaction->id,
            'witness_role' => 'pengurus',
            'witness_id' => $admin->id,
            'decision' => 'tolak',
        ]);
        $this->assertDatabaseHas('transaction_details', [
            'transaction_id' => $transaction->id,
            'witness_role' => 'satpam',
            'decision' => 'menunggu',
        ]);

        $documentResponse = $this->actingAs($admin, 'sanctum')
            ->get("/api/transactions/{$transaction->id}/document");
        $documentResponse->assertForbidden();
    }

    public function test_wali_cannot_submit_a_permission_for_a_student_linked_to_another_wali(): void
    {
        $this->travelTo('2026-12-04 08:00:00');
        $wali = $this->createUser('wali');
        $otherWali = $this->createUser('wali');
        $otherItem = $this->createItem($otherWali);

        $response = $this->actingAs($wali, 'sanctum')->postJson('/api/transactions', [
            'item_id' => $otherItem->id,
            'reason' => 'Keperluan keluarga',
            'leave_date' => '2026-12-05 09:00:00',
            'return_date' => '2026-12-05 17:00:00',
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('errors.item_id.0', 'Santri tidak ditemukan atau bukan anak yang terhubung ke akun ini.');
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_permission_requires_both_witnesses_to_approve_before_pdf_download(): void
    {
        $admin = $this->createUser('admin');
        $satpam = $this->createUser('satpam');
        $wali = $this->createUser('wali');
        $item = $this->createItem($wali);
        $transaction = $this->createTransactionWithWitnesses($item);

        $firstApproval = $this->actingAs($admin, 'sanctum')
            ->postJson("/api/transactions/{$transaction->id}/approve");
        $firstApproval->assertOk()
            ->assertJsonPath('data.transaction.status', 'diajukan');

        $secondApproval = $this->actingAs($satpam, 'sanctum')
            ->postJson("/api/transactions/{$transaction->id}/approve");
        $secondApproval->assertOk()
            ->assertJsonPath('data.transaction.status', 'disetujui');

        $transaction = $transaction->fresh()->load(['item', 'requestedBy', 'details.witness']);
        $this->view('pdf.izin', ['transaction' => $transaction])
            ->assertSee($transaction->permission_number)
            ->assertSee('Admin Uji')
            ->assertSee('Satpam Uji');

        $documentResponse = $this->actingAs($wali, 'sanctum')
            ->get("/api/transactions/{$transaction->id}/document");
        $documentResponse->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'attachment; filename=izin-'.str_replace('/', '-', $transaction->permission_number).'.pdf');
        $this->assertStringStartsWith('%PDF-', $documentResponse->getContent());
    }

    public function test_wali_only_lists_linked_students_permissions_and_can_cancel_a_pending_request(): void
    {
        $wali = $this->createUser('wali');
        $otherWali = $this->createUser('wali');
        $ownItem = $this->createItem($wali);
        $otherItem = $this->createItem($otherWali);
        $ownTransaction = $this->createTransactionWithWitnesses($ownItem);
        $otherTransaction = $this->createTransactionWithWitnesses($otherItem);

        $listResponse = $this->actingAs($wali, 'sanctum')->getJson('/api/transactions');
        $listResponse->assertOk()
            ->assertJsonCount(1, 'data.transactions')
            ->assertJsonPath('data.transactions.0.id', $ownTransaction->id);

        $foreignDetailResponse = $this->actingAs($wali, 'sanctum')
            ->getJson("/api/transactions/{$otherTransaction->id}");
        $foreignDetailResponse->assertNotFound();

        $cancelResponse = $this->actingAs($wali, 'sanctum')
            ->patchJson("/api/transactions/{$ownTransaction->id}/cancel");
        $cancelResponse->assertOk()
            ->assertJsonPath('data.transaction.status', 'dibatalkan');
        $this->assertDatabaseHas('transactions', [
            'id' => $ownTransaction->id,
            'status' => 'dibatalkan',
        ]);
    }

    public function test_only_admin_or_satpam_can_decide_an_izin(): void
    {
        $wali = $this->createUser('wali');
        $item = $this->createItem($wali);
        $transaction = $this->createTransactionWithWitnesses($item);

        $response = $this->actingAs($wali, 'sanctum')
            ->postJson("/api/transactions/{$transaction->id}/approve");

        $response->assertForbidden();
        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'status' => 'diajukan',
        ]);
    }

    private function createUser(string $role, bool $isActive = true): User
    {
        return User::factory()->create([
            'name' => match ($role) {
                'admin' => 'Admin Uji',
                'satpam' => 'Satpam Uji',
                default => 'Wali Uji',
            },
            'role' => $role,
            'is_active' => $isActive,
        ]);
    }

    private function createItem(User $wali): Item
    {
        $insideCategory = Category::query()->firstOrCreate([
            'name' => 'Di Dalam',
            'type' => 'status_keberadaan',
        ]);
        $tunggakanCategory = Category::query()->firstOrCreate([
            'name' => 'Belum Jatuh Tempo',
            'type' => 'tunggakan',
        ]);

        return Item::query()->create([
            'nis' => 'NIS-'.fake()->unique()->numerify('#####'),
            'name' => 'Santri Uji',
            'gender' => 'L',
            'wali_id' => $wali->id,
            'status_category_id' => $insideCategory->id,
            'tunggakan_category_id' => $tunggakanCategory->id,
        ]);
    }

    private function createTransactionWithWitnesses(Item $item): Transaction
    {
        $transaction = $this->createTransaction($item);
        $transaction->details()->createMany([
            ['witness_role' => 'pengurus', 'decision' => 'menunggu'],
            ['witness_role' => 'satpam', 'decision' => 'menunggu'],
        ]);

        return $transaction;
    }

    private function createTransaction(Item $item): Transaction
    {
        return Transaction::query()->create([
            'permission_number' => sprintf('IZN/2026/%04d', Transaction::query()->count() + 1),
            'item_id' => $item->id,
            'requested_by' => $item->wali_id,
            'reason' => 'Keperluan keluarga',
            'leave_date' => '2026-12-05 09:00:00',
            'return_date' => '2026-12-05 17:00:00',
            'status' => 'diajukan',
        ]);
    }
}
