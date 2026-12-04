<?php

namespace App\Policies;

use App\Models\Item;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ItemPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['admin', 'satpam', 'guru', 'wali'], true);
    }

    public function view(User $user, Item $item): bool|Response
    {
        return match ($user->role) {
            'admin', 'satpam', 'guru' => true,
            'wali' => $item->wali_id === $user->id ? true : Response::denyAsNotFound(),
            default => false,
        };
    }

    public function create(User $user): bool
    {
        return $user->role === 'admin';
    }

    public function update(User $user, Item $item): bool
    {
        return $user->role === 'admin';
    }

    public function delete(User $user, Item $item): bool
    {
        return $user->role === 'admin';
    }

    public function viewQr(User $user, Item $item): bool
    {
        return $user->role === 'admin';
    }

    public function viewHistory(User $user, Item $item): bool|Response
    {
        return match ($user->role) {
            'admin', 'satpam' => true,
            'wali' => $item->wali_id === $user->id ? true : Response::denyAsNotFound(),
            default => false,
        };
    }
}
