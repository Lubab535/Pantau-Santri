<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Grade;
use App\Models\Item;
use App\Models\Payment;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class DashboardService
{
    /**
     * @return array<string, mixed>
     */
    public function forUser(User $user): array
    {
        return match ($user->role) {
            'admin' => $this->forAdmin(),
            'satpam' => $this->forSatpam(),
            'guru' => $this->forGuru($user),
            'wali' => $this->forWali($user),
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function forAdmin(): array
    {
        return [
            'role' => 'admin',
            'active_students' => Item::query()->where('is_active', true)->count(),
            'pending_users' => User::query()
                ->whereIn('role', ['admin', 'satpam', 'guru'])
                ->where('is_active', false)
                ->count(),
            'pending_permissions' => Transaction::query()->where('status', 'diajukan')->count(),
            'unpaid_payments' => Payment::query()->whereIn('status', ['belum_bayar', 'terlambat'])->count(),
            'overdue_payments' => Payment::query()->where('status', 'terlambat')->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function forSatpam(): array
    {
        return [
            'role' => 'satpam',
            'students_inside' => Item::query()
                ->where('is_active', true)
                ->whereHas('statusCategory', fn (Builder $query): Builder => $query->where('name', 'Di Dalam'))
                ->count(),
            'todays_attendances' => Attendance::query()->whereDate('scanned_at', today())->count(),
            'pending_witness_decisions' => TransactionDetail::query()
                ->where('witness_role', 'satpam')
                ->where('decision', 'menunggu')
                ->whereHas('transaction', fn (Builder $query): Builder => $query->where('status', 'diajukan'))
                ->count(),
            'approved_permissions' => Transaction::query()->where('status', 'disetujui')->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function forGuru(User $user): array
    {
        $grades = Grade::query()->where('teacher_id', $user->id);
        $averageScore = (clone $grades)->avg('score');

        return [
            'role' => 'guru',
            'active_students' => Item::query()->where('is_active', true)->count(),
            'my_grades_count' => (clone $grades)->count(),
            'average_score' => $averageScore === null ? null : round((float) $averageScore, 2),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function forWali(User $user): array
    {
        $children = Item::query()
            ->whereBelongsTo($user, 'wali')
            ->where('is_active', true)
            ->with('statusCategory')
            ->orderBy('name')
            ->orderBy('id')
            ->get(['id', 'nis', 'name', 'room', 'status_category_id']);

        return [
            'role' => 'wali',
            'children_count' => $children->count(),
            'pending_permissions' => Transaction::query()
                ->where('status', 'diajukan')
                ->whereHas('item', fn (Builder $query): Builder => $query->where('wali_id', $user->id))
                ->count(),
            'unpaid_payments' => Payment::query()
                ->whereIn('status', ['belum_bayar', 'terlambat'])
                ->whereHas('item', fn (Builder $query): Builder => $query->where('wali_id', $user->id))
                ->count(),
            'children' => $children->map(fn (Item $item): array => [
                'id' => $item->id,
                'nis' => $item->nis,
                'name' => $item->name,
                'room' => $item->room,
                'status' => $item->statusCategory->name,
            ])->all(),
        ];
    }
}
