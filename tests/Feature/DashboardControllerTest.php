<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Category;
use App\Models\Grade;
use App\Models\Item;
use App\Models\Payment;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_reports_system_totals(): void
    {
        $admin = $this->createUser('admin');
        $this->createUser('guru', false);
        $wali = $this->createUser('wali');
        $item = $this->createItem($wali);
        $this->createTransaction($item, $wali, 'diajukan');
        Payment::query()->create([
            'item_id' => $item->id,
            'title' => 'SPP',
            'amount' => 100000,
            'due_date' => '2026-12-10',
            'status' => 'terlambat',
        ]);

        $response = $this->actingAs($admin, 'sanctum')->getJson('/api/dashboard');

        $response->assertOk()
            ->assertJsonPath('data.dashboard.role', 'admin')
            ->assertJsonPath('data.dashboard.active_students', 1)
            ->assertJsonPath('data.dashboard.pending_users', 1)
            ->assertJsonPath('data.dashboard.pending_permissions', 1)
            ->assertJsonPath('data.dashboard.overdue_payments', 1);
    }

    public function test_satpam_and_guru_dashboards_report_role_specific_data(): void
    {
        $this->travelTo('2026-12-04 10:00:00');
        $satpam = $this->createUser('satpam');
        $guru = $this->createUser('guru');
        $wali = $this->createUser('wali');
        $item = $this->createItem($wali);
        Attendance::query()->create([
            'item_id' => $item->id,
            'scanned_by' => $satpam->id,
            'direction' => 'masuk',
            'scanned_at' => now(),
        ]);
        $transaction = $this->createTransaction($item, $wali, 'diajukan');
        TransactionDetail::query()->create([
            'transaction_id' => $transaction->id,
            'witness_role' => 'satpam',
            'decision' => 'menunggu',
        ]);
        Grade::query()->create([
            'item_id' => $item->id,
            'teacher_id' => $guru->id,
            'subject' => 'Matematika',
            'assessment' => 'Harian',
            'semester' => '2026/Ganjil',
            'score' => 90,
        ]);

        $satpamResponse = $this->actingAs($satpam, 'sanctum')->getJson('/api/dashboard');
        $satpamResponse->assertOk()
            ->assertJsonPath('data.dashboard.role', 'satpam')
            ->assertJsonPath('data.dashboard.todays_attendances', 1)
            ->assertJsonPath('data.dashboard.pending_witness_decisions', 1);

        $guruResponse = $this->actingAs($guru, 'sanctum')->getJson('/api/dashboard');
        $guruResponse->assertOk()
            ->assertJsonPath('data.dashboard.role', 'guru')
            ->assertJsonPath('data.dashboard.my_grades_count', 1)
            ->assertJsonPath('data.dashboard.average_score', 90);
    }

    public function test_wali_dashboard_only_includes_owned_children_and_their_unpaid_payments(): void
    {
        $wali = $this->createUser('wali');
        $otherWali = $this->createUser('wali');
        $ownItem = $this->createItem($wali, 'Anak Wali');
        $otherItem = $this->createItem($otherWali, 'Anak Lain');
        Payment::query()->create([
            'item_id' => $ownItem->id,
            'title' => 'SPP',
            'amount' => 100000,
            'due_date' => '2026-12-10',
            'status' => 'belum_bayar',
        ]);
        Payment::query()->create([
            'item_id' => $otherItem->id,
            'title' => 'SPP',
            'amount' => 100000,
            'due_date' => '2026-12-10',
            'status' => 'belum_bayar',
        ]);

        $response = $this->actingAs($wali, 'sanctum')->getJson('/api/dashboard');

        $response->assertOk()
            ->assertJsonPath('data.dashboard.role', 'wali')
            ->assertJsonPath('data.dashboard.children_count', 1)
            ->assertJsonPath('data.dashboard.unpaid_payments', 1)
            ->assertJsonPath('data.dashboard.children.0.id', $ownItem->id)
            ->assertJsonMissing(['name' => 'Anak Lain']);
    }

    private function createUser(string $role, bool $isActive = true): User
    {
        return User::factory()->create([
            'role' => $role,
            'is_active' => $isActive,
        ]);
    }

    private function createItem(User $wali, string $name = 'Santri Uji'): Item
    {
        $inside = Category::query()->firstOrCreate([
            'name' => 'Di Dalam',
            'type' => 'status_keberadaan',
        ]);
        $tunggakan = Category::query()->firstOrCreate([
            'name' => 'Belum Jatuh Tempo',
            'type' => 'tunggakan',
        ]);

        return Item::query()->create([
            'nis' => 'NIS-'.fake()->unique()->numerify('#####'),
            'name' => $name,
            'gender' => 'L',
            'wali_id' => $wali->id,
            'status_category_id' => $inside->id,
            'tunggakan_category_id' => $tunggakan->id,
        ]);
    }

    private function createTransaction(Item $item, User $wali, string $status): Transaction
    {
        return Transaction::query()->create([
            'permission_number' => sprintf('IZN/2026/%04d', Transaction::query()->count() + 1),
            'item_id' => $item->id,
            'requested_by' => $wali->id,
            'reason' => 'Keperluan keluarga',
            'leave_date' => '2026-12-05 09:00:00',
            'return_date' => '2026-12-05 17:00:00',
            'status' => $status,
        ]);
    }
}
