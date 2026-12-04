<?php

namespace App\Policies;

use App\Models\Grade;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class GradePolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['admin', 'guru', 'wali'], true);
    }

    public function view(User $user, Grade $grade): bool|Response
    {
        return match ($user->role) {
            'admin', 'guru' => true,
            'wali' => $grade->item->wali_id === $user->id ? true : Response::denyAsNotFound(),
            default => false,
        };
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['admin', 'guru'], true);
    }

    public function update(User $user, Grade $grade): bool
    {
        return $user->role === 'admin'
            || ($user->role === 'guru' && $grade->teacher_id === $user->id);
    }

    public function delete(User $user, Grade $grade): bool
    {
        return $user->role === 'admin'
            || ($user->role === 'guru' && $grade->teacher_id === $user->id);
    }
}
