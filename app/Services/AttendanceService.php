<?php

namespace App\Services;

use App\Exceptions\InvalidQrCodeException;
use App\Models\Attendance;
use App\Models\Category;
use App\Models\Item;
use App\Models\Notification as UserNotification;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

class AttendanceService
{
    public function scan(User $scanner, string $qrCode): Attendance
    {
        return DB::transaction(function () use ($scanner, $qrCode): Attendance {
            $item = Item::query()
                ->where('qr_code', $qrCode)
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            if ($item === null) {
                throw new InvalidQrCodeException('QR tidak valid.');
            }

            $scannedAt = now();
            $isInside = $item->statusCategory()->value('name') === 'Di Dalam';
            $transaction = null;
            $direction = 'masuk';
            $isLate = false;
            $lateMinutes = 0;

            if ($isInside) {
                $transaction = $item->transactions()
                    ->where('status', 'disetujui')
                    ->where('leave_date', '<=', $scannedAt)
                    ->where('return_date', '>=', $scannedAt)
                    ->orderBy('leave_date')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->first();

                if ($transaction === null) {
                    throw ValidationException::withMessages([
                        'qr_code' => 'Santri tidak memiliki izin keluar yang berlaku.',
                    ]);
                }

                $direction = 'keluar';
                $item->update(['status_category_id' => $this->statusCategoryId('Izin')]);
                $transaction->update(['status' => 'berlangsung']);
            } else {
                $transaction = $item->transactions()
                    ->whereIn('status', ['berlangsung', 'terlambat'])
                    ->orderByDesc('leave_date')
                    ->orderByDesc('id')
                    ->lockForUpdate()
                    ->first();

                if ($transaction !== null && $transaction->return_date->lt($scannedAt)) {
                    $lateMinutes = max(1, (int) $transaction->return_date->diffInMinutes($scannedAt));
                    $isLate = true;
                }

                $item->update(['status_category_id' => $this->statusCategoryId('Di Dalam')]);

                if ($transaction !== null) {
                    $transaction->update(['status' => 'selesai']);
                }
            }

            $attendance = $item->attendances()->create([
                'scanned_by' => $scanner->id,
                'transaction_id' => $transaction?->id,
                'direction' => $direction,
                'scanned_at' => $scannedAt,
                'is_late' => $isLate,
                'late_minutes' => $lateMinutes,
            ]);

            if ($item->wali_id !== null) {
                UserNotification::query()->create([
                    'user_id' => $item->wali_id,
                    'item_id' => $item->id,
                    'type' => 'status_keberadaan',
                    'title' => 'Perubahan status santri',
                    'message' => "{$item->name} tercatat {$direction} dan berstatus {$item->statusCategory()->value('name')}.",
                ]);
            }

            return $attendance;
        }, attempts: 3);
    }

    private function statusCategoryId(string $name): int
    {
        $categoryId = Category::query()
            ->where('type', 'status_keberadaan')
            ->where('name', $name)
            ->value('id');

        if (! is_int($categoryId)) {
            throw new LogicException("Kategori status keberadaan {$name} belum tersedia.");
        }

        return $categoryId;
    }
}
