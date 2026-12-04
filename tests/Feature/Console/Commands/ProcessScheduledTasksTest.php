<?php

namespace Tests\Feature\Console\Commands;

use App\Models\Category;
use App\Models\Item;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProcessScheduledTasksTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_sends_due_reminders_and_marks_overdue_payments(): void
    {
        $this->travelTo('2026-12-04 10:00:00');
        $wali = $this->createUser('wali');
        $upcomingItem = $this->createItem($wali);
        $farFutureItem = $this->createItem($wali);
        $overdueItem = $this->createItem($wali);
        $this->createPayment($upcomingItem, 'SPP Desember', '2026-12-07');
        $this->createPayment($farFutureItem, 'SPP Januari', '2026-12-08');
        $overduePayment = $this->createPayment($overdueItem, 'SPP November', '2026-12-03');

        $this->artisan('pantau:process-scheduled-tasks')
            ->expectsOutputToContain('Pengingat tagihan terkirim: 1')
            ->expectsOutputToContain('Tagihan ditandai terlambat: 1')
            ->assertSuccessful();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $wali->id,
            'item_id' => $upcomingItem->id,
            'type' => 'pengingat_pembayaran',
            'title' => 'Pengingat pembayaran',
        ]);
        $this->assertDatabaseMissing('notifications', [
            'item_id' => $farFutureItem->id,
            'type' => 'pengingat_pembayaran',
        ]);
        $this->assertDatabaseHas('payments', [
            'id' => $overduePayment->id,
            'status' => 'terlambat',
        ]);
        $this->assertSame('Menunggak', $overdueItem->fresh()->tunggakanCategory->name);

        $this->artisan('pantau:process-scheduled-tasks')->assertSuccessful();

        $this->assertSame(1, Notification::query()->count());
        $this->assertSame('terlambat', $overduePayment->fresh()->status);
    }

    public function test_command_marks_only_active_expired_permissions_and_notifies_admin_and_wali(): void
    {
        $this->travelTo('2026-12-04 10:00:00');
        $admin = $this->createUser('admin');
        $inactiveAdmin = $this->createUser('admin', false);
        $wali = $this->createUser('wali');
        $expiredItem = $this->createItem($wali, 'Izin');
        $futureItem = $this->createItem($wali, 'Izin');
        $approvedItem = $this->createItem($wali, 'Izin');
        $expiredTransaction = $this->createTransaction($expiredItem, 'berlangsung', '2026-12-04 09:00:00');
        $futureTransaction = $this->createTransaction($futureItem, 'berlangsung', '2026-12-04 12:00:00');
        $approvedTransaction = $this->createTransaction($approvedItem, 'disetujui', '2026-12-04 09:00:00');

        $this->artisan('pantau:process-scheduled-tasks')->assertSuccessful();

        $this->assertDatabaseHas('transactions', [
            'id' => $expiredTransaction->id,
            'status' => 'terlambat',
        ]);
        $this->assertSame('Di Luar', $expiredItem->fresh()->statusCategory->name);
        $this->assertDatabaseHas('transactions', [
            'id' => $futureTransaction->id,
            'status' => 'berlangsung',
        ]);
        $this->assertDatabaseHas('transactions', [
            'id' => $approvedTransaction->id,
            'status' => 'disetujui',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $admin->id,
            'item_id' => $expiredItem->id,
            'type' => 'status_keberadaan',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $wali->id,
            'item_id' => $expiredItem->id,
            'type' => 'status_keberadaan',
        ]);
        $this->assertDatabaseMissing('notifications', [
            'user_id' => $inactiveAdmin->id,
            'item_id' => $expiredItem->id,
        ]);

        $this->artisan('pantau:process-scheduled-tasks')->assertSuccessful();

        $this->assertSame(2, Notification::query()->count());
    }

    public function test_payment_reminder_horizon_uses_the_configured_day_count(): void
    {
        $this->travelTo('2026-12-04 10:00:00');
        config()->set('pantau.payment_reminder_days', 1);
        $wali = $this->createUser('wali');
        $dueTomorrowItem = $this->createItem($wali);
        $dueLaterItem = $this->createItem($wali);
        $this->createPayment($dueTomorrowItem, 'SPP Desember', '2026-12-05');
        $this->createPayment($dueLaterItem, 'SPP Januari', '2026-12-06');

        $this->artisan('pantau:process-scheduled-tasks')
            ->expectsOutputToContain('Pengingat tagihan terkirim: 1')
            ->assertSuccessful();

        $this->assertDatabaseHas('notifications', [
            'item_id' => $dueTomorrowItem->id,
            'type' => 'pengingat_pembayaran',
        ]);
        $this->assertDatabaseMissing('notifications', [
            'item_id' => $dueLaterItem->id,
            'type' => 'pengingat_pembayaran',
        ]);
    }

    public function test_scheduler_registers_the_daily_processing_command(): void
    {
        $this->artisan('schedule:list')
            ->assertSuccessful()
            ->expectsOutputToContain('pantau:process-scheduled-tasks');
    }

    private function createUser(string $role, bool $isActive = true): User
    {
        return User::factory()->create([
            'role' => $role,
            'is_active' => $isActive,
        ]);
    }

    private function createItem(User $wali, string $status = 'Di Dalam'): Item
    {
        $statusCategory = $this->category('status_keberadaan', $status);
        $this->category('status_keberadaan', 'Di Luar');
        $this->category('tunggakan', 'Belum Jatuh Tempo');
        $this->category('tunggakan', 'Menunggak');
        $tunggakanCategory = $this->category('tunggakan', 'Lunas');

        return Item::query()->create([
            'nis' => 'NIS-'.fake()->unique()->numerify('#####'),
            'name' => 'Santri Uji',
            'gender' => 'L',
            'wali_id' => $wali->id,
            'status_category_id' => $statusCategory->id,
            'tunggakan_category_id' => $tunggakanCategory->id,
        ]);
    }

    private function createPayment(Item $item, string $title, string $dueDate): Payment
    {
        return Payment::query()->create([
            'item_id' => $item->id,
            'title' => $title,
            'amount' => 100000,
            'due_date' => $dueDate,
            'status' => 'belum_bayar',
        ]);
    }

    private function createTransaction(Item $item, string $status, string $returnDate): Transaction
    {
        return Transaction::query()->create([
            'permission_number' => sprintf('IZN/2026/%04d', Transaction::query()->count() + 1),
            'item_id' => $item->id,
            'requested_by' => $item->wali_id,
            'reason' => 'Keperluan keluarga',
            'leave_date' => '2026-12-04 08:00:00',
            'return_date' => $returnDate,
            'status' => $status,
        ]);
    }

    private function category(string $type, string $name): Category
    {
        return Category::query()->firstOrCreate([
            'type' => $type,
            'name' => $name,
        ]);
    }
}
