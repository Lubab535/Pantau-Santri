<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class PaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['admin', 'wali'], true);
    }

    public function view(User $user, Payment $payment): bool|Response
    {
        return match ($user->role) {
            'admin' => true,
            'wali' => $payment->item->wali_id === $user->id ? true : Response::denyAsNotFound(),
            default => false,
        };
    }

    public function create(User $user): bool
    {
        return $user->role === 'admin';
    }

    public function update(User $user, Payment $payment): bool
    {
        return $user->role === 'admin';
    }

    public function delete(User $user, Payment $payment): bool
    {
        return $user->role === 'admin';
    }

    public function pay(User $user, Payment $payment): bool
    {
        return $user->role === 'admin';
    }
}
