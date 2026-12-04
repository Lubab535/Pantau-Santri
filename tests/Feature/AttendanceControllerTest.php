<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Category;
use App\Models\Item;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_satpam_scan_with_an_approved_permission_records_outbound_attendance(): void
    {
        $this->travelTo('2026-12-04 10:00:00');
        $categories = $this->createCategories();
        $wali = $this->createUser('wali');
        $satpam = $this->createUser('satpam');
        $item = $this->createItem($categories, $wali->id);
        $transaction = $this->createTransaction($item, 'disetujui', '2026-12-04 09:00:00', '2026-12-04 11:00:00');

        $response = $this->actingAs($satpam, 'sanctum')->postJson('/api/attendances/scan', [
            'qr_code' => $item->qr_code,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.attendance.direction', 'keluar')
            ->assertJsonPath('data.attendance.transaction.id', $transaction->id)
            ->assertJsonPath('data.attendance.item.status', 'Izin');
        $this->assertDatabaseHas('attendances', [
            'item_id' => $item->id,
            'scanned_by' => $satpam->id,
            'transaction_id' => $transaction->id,
            'direction' => 'keluar',
        ]);
        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'status' => 'berlangsung',
        ]);
        $this->assertDatabaseHas('items', [
            'id' => $item->id,
            'status_category_id' => $categories['Izin']->id,
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $wali->id,
            'item_id' => $item->id,
            'type' => 'status_keberadaan',
        ]);
    }

    public function test_scan_without_a_current_approved_permission_returns_422_without_changes(): void
    {
        $this->travelTo('2026-12-04 10:00:00');
        $categories = $this->createCategories();
        $satpam = $this->createUser('satpam');
        $item = $this->createItem($categories);

        $response = $this->actingAs($satpam, 'sanctum')->postJson('/api/attendances/scan', [
            'qr_code' => $item->qr_code,
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('errors.qr_code.0', 'Santri tidak memiliki izin keluar yang berlaku.');
        $this->assertDatabaseCount('attendances', 0);
        $this->assertDatabaseHas('items', [
            'id' => $item->id,
            'status_category_id' => $categories['Di Dalam']->id,
        ]);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_scan_records_an_on_time_return_and_completes_the_permission(): void
    {
        $this->travelTo('2026-12-04 10:30:00');
        $categories = $this->createCategories();
        $wali = $this->createUser('wali');
        $satpam = $this->createUser('satpam');
        $item = $this->createItem($categories, $wali->id, 'Izin');
        $transaction = $this->createTransaction($item, 'berlangsung', '2026-12-04 09:00:00', '2026-12-04 10:30:00');

        $response = $this->actingAs($satpam, 'sanctum')->postJson('/api/attendances/scan', [
            'qr_code' => $item->qr_code,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.attendance.direction', 'masuk')
            ->assertJsonPath('data.attendance.is_late', false)
            ->assertJsonPath('data.attendance.late_minutes', 0)
            ->assertJsonPath('data.attendance.item.status', 'Di Dalam');
        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'status' => 'selesai',
        ]);
        $this->assertDatabaseHas('items', [
            'id' => $item->id,
            'status_category_id' => $categories['Di Dalam']->id,
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $wali->id,
            'item_id' => $item->id,
            'type' => 'status_keberadaan',
        ]);
    }

    public function test_scan_marks_a_return_late_and_calculates_minutes_past_the_deadline(): void
    {
        $this->travelTo('2026-12-04 10:17:42');
        $categories = $this->createCategories();
        $satpam = $this->createUser('satpam');
        $item = $this->createItem($categories, null, 'Izin');
        $this->createTransaction($item, 'berlangsung', '2026-12-04 09:00:00', '2026-12-04 10:00:00');

        $response = $this->actingAs($satpam, 'sanctum')->postJson('/api/attendances/scan', [
            'qr_code' => $item->qr_code,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.attendance.direction', 'masuk')
            ->assertJsonPath('data.attendance.is_late', true)
            ->assertJsonPath('data.attendance.late_minutes', 17);
        $this->assertDatabaseHas('attendances', [
            'item_id' => $item->id,
            'direction' => 'masuk',
            'is_late' => true,
            'late_minutes' => 17,
        ]);
    }

    public function test_scan_marks_a_sub_minute_delay_as_one_late_minute(): void
    {
        $this->travelTo('2026-12-04 10:00:30');
        $categories = $this->createCategories();
        $satpam = $this->createUser('satpam');
        $item = $this->createItem($categories, null, 'Izin');
        $this->createTransaction($item, 'berlangsung', '2026-12-04 09:00:00', '2026-12-04 10:00:00');

        $response = $this->actingAs($satpam, 'sanctum')->postJson('/api/attendances/scan', [
            'qr_code' => $item->qr_code,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.attendance.is_late', true)
            ->assertJsonPath('data.attendance.late_minutes', 1);
    }

    public function test_scan_returns_404_for_unknown_or_inactive_student_qr_codes(): void
    {
        $satpam = $this->createUser('satpam');
        $categories = $this->createCategories();
        $inactiveItem = $this->createItem($categories, null, 'Di Dalam', false);

        $unknownResponse = $this->actingAs($satpam, 'sanctum')->postJson('/api/attendances/scan', [
            'qr_code' => 'PS-NOT-REGISTERED',
        ]);
        $unknownResponse->assertNotFound()
            ->assertJsonPath('message', 'QR tidak valid.');

        $inactiveResponse = $this->actingAs($satpam, 'sanctum')->postJson('/api/attendances/scan', [
            'qr_code' => $inactiveItem->qr_code,
        ]);
        $inactiveResponse->assertNotFound()
            ->assertJsonPath('message', 'QR tidak valid.');
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_attendance_list_filters_by_date_item_and_lateness(): void
    {
        $this->travelTo('2026-12-04 10:00:00');
        $categories = $this->createCategories();
        $satpam = $this->createUser('satpam');
        $item = $this->createItem($categories);
        $otherItem = $this->createItem($categories);
        Attendance::query()->create([
            'item_id' => $item->id,
            'scanned_by' => $satpam->id,
            'direction' => 'masuk',
            'scanned_at' => now(),
            'is_late' => true,
            'late_minutes' => 5,
        ]);
        Attendance::query()->create([
            'item_id' => $otherItem->id,
            'scanned_by' => $satpam->id,
            'direction' => 'masuk',
            'scanned_at' => now()->subDay(),
        ]);

        $response = $this->actingAs($satpam, 'sanctum')->getJson(
            "/api/attendances?date=2026-12-04&item_id={$item->id}&is_late=1",
        );

        $response->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.attendances.0.item.id', $item->id)
            ->assertJsonPath('data.attendances.0.is_late', true);
    }

    public function test_only_satpam_can_scan_and_only_staff_can_list_attendances(): void
    {
        $categories = $this->createCategories();
        $admin = $this->createUser('admin');
        $wali = $this->createUser('wali');
        $item = $this->createItem($categories);

        $scanResponse = $this->actingAs($admin, 'sanctum')->postJson('/api/attendances/scan', [
            'qr_code' => $item->qr_code,
        ]);
        $scanResponse->assertForbidden();

        $listResponse = $this->actingAs($wali, 'sanctum')->getJson('/api/attendances');
        $listResponse->assertForbidden();
    }

    private function createUser(string $role): User
    {
        return User::factory()->create([
            'role' => $role,
            'is_active' => true,
        ]);
    }

    /**
     * @return array<string, Category>
     */
    private function createCategories(): array
    {
        $categories = [];

        foreach (['Di Dalam', 'Di Luar', 'Izin'] as $name) {
            $categories[$name] = Category::query()->create([
                'name' => $name,
                'type' => 'status_keberadaan',
            ]);
        }

        $categories['tunggakan'] = Category::query()->create([
            'name' => 'Belum Jatuh Tempo',
            'type' => 'tunggakan',
        ]);

        return $categories;
    }

    /**
     * @param  array<string, Category>  $categories
     */
    private function createItem(
        array $categories,
        ?int $waliId = null,
        string $status = 'Di Dalam',
        bool $isActive = true,
    ): Item {
        return Item::query()->create([
            'nis' => 'NIS-'.fake()->unique()->numerify('#####'),
            'name' => 'Santri Uji',
            'gender' => 'L',
            'wali_id' => $waliId,
            'is_active' => $isActive,
            'status_category_id' => $categories[$status]->id,
            'tunggakan_category_id' => $categories['tunggakan']->id,
        ]);
    }

    private function createTransaction(
        Item $item,
        string $status,
        string $leaveDate,
        string $returnDate,
    ): Transaction {
        $requestedBy = $item->wali_id === null
            ? $this->createUser('wali')
            : User::query()->findOrFail($item->wali_id);

        return Transaction::query()->create([
            'permission_number' => sprintf('IZN/2026/%04d', Transaction::query()->count() + 1),
            'item_id' => $item->id,
            'requested_by' => $requestedBy->id,
            'reason' => 'Keperluan keluarga',
            'leave_date' => $leaveDate,
            'return_date' => $returnDate,
            'status' => $status,
        ]);
    }
}
