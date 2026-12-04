<?php

namespace App\Policies;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class NotificationPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function markRead(User $user, Notification $notification): bool|Response
    {
        return $notification->user_id === $user->id ? true : Response::denyAsNotFound();
    }
}
