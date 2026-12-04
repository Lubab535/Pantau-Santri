<?php

namespace App\Policies;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TransactionPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['admin', 'satpam', 'wali'], true);
    }

    public function view(User $user, Transaction $transaction): bool|Response
    {
        return match ($user->role) {
            'admin', 'satpam' => true,
            'wali' => $transaction->item->wali_id === $user->id ? true : Response::denyAsNotFound(),
            default => false,
        };
    }

    public function create(User $user): bool
    {
        return $user->role === 'wali';
    }

    public function approve(User $user, Transaction $transaction): bool
    {
        return in_array($user->role, ['admin', 'satpam'], true);
    }

    public function reject(User $user, Transaction $transaction): bool
    {
        return in_array($user->role, ['admin', 'satpam'], true);
    }

    public function cancel(User $user, Transaction $transaction): bool
    {
        return $user->role === 'wali'
            && $transaction->requested_by === $user->id
            && $transaction->status === 'diajukan';
    }

    public function document(User $user, Transaction $transaction): bool|Response
    {
        if ($transaction->status !== 'disetujui') {
            return false;
        }

        return match ($user->role) {
            'admin', 'satpam' => true,
            'wali' => $transaction->item->wali_id === $user->id ? true : Response::denyAsNotFound(),
            default => false,
        };
    }
}
