<?php

namespace App\Services;

use App\Models\Item;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class NotificationService
{
    public function notifyUser(
        User $user,
        ?Item $item,
        string $type,
        string $title,
        string $message,
    ): Notification {
        return Notification::query()->create([
            'user_id' => $user->id,
            'item_id' => $item?->id,
            'type' => $type,
            'title' => $title,
            'message' => $message,
        ]);
    }

    /**
     * @param  list<string>  $roles
     */
    public function notifyActiveRoles(
        array $roles,
        ?Item $item,
        string $type,
        string $title,
        string $message,
    ): void {
        User::query()
            ->whereIn('role', $roles)
            ->where('is_active', true)
            ->get(['id'])
            ->each(fn (User $user) => $this->notifyUser($user, $item, $type, $title, $message));
    }

    public function notifyWali(
        Item $item,
        string $type,
        string $title,
        string $message,
    ): void {
        $wali = $item->wali;

        if ($wali !== null) {
            $this->notifyUser($wali, $item, $type, $title, $message);
        }
    }

    public function markAsRead(Notification $notification): Notification
    {
        return DB::transaction(function () use ($notification): Notification {
            $lockedNotification = Notification::query()
                ->whereKey($notification->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedNotification->is_read) {
                $lockedNotification->update([
                    'is_read' => true,
                    'read_at' => now(),
                ]);
            }

            return $lockedNotification->refresh()->load('item');
        });
    }

    public function markAllAsRead(User $user): int
    {
        return DB::transaction(function () use ($user): int {
            return $user->notifications()
                ->where('is_read', false)
                ->update([
                    'is_read' => true,
                    'read_at' => now(),
                    'updated_at' => now(),
                ]);
        });
    }
}
