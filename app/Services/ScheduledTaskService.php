<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Item;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use LogicException;

class ScheduledTaskService
{
    public function __construct(
        private NotificationService $notificationService,
        private PaymentService $paymentService,
    ) {}

    /**
     * @return array{reminders_sent: int, payments_marked_overdue: int, permissions_marked_overdue: int}
     */
    public function process(): array
    {
        $paymentsMarkedOverdue = $this->markOverduePayments();
        $remindersSent = $this->sendPaymentReminders();
        $permissionsMarkedOverdue = $this->markOverduePermissions();

        return [
            'reminders_sent' => $remindersSent,
            'payments_marked_overdue' => $paymentsMarkedOverdue,
            'permissions_marked_overdue' => $permissionsMarkedOverdue,
        ];
    }

    private function markOverduePayments(): int
    {
        $paymentsMarkedOverdue = 0;

        Item::query()
            ->whereHas('payments', function (Builder $query): void {
                $query->where('status', 'terlambat')
                    ->orWhere(function (Builder $query): void {
                        $query->where('status', 'belum_bayar')
                            ->where('due_date', '<', today()->toDateString());
                    });
            })
            ->select(['id'])
            ->chunkById(100, function (Collection $items) use (&$paymentsMarkedOverdue): void {
                foreach ($items as $item) {
                    $paymentsMarkedOverdue += $this->paymentService->markOverdueForItem($item);
                }
            });

        return $paymentsMarkedOverdue;
    }

    private function sendPaymentReminders(): int
    {
        $reminderDays = filter_var(config('pantau.payment_reminder_days', 3), FILTER_VALIDATE_INT);

        if ($reminderDays === false || $reminderDays < 0) {
            throw new LogicException('Konfigurasi hari pengingat tagihan harus berupa bilangan bulat nonnegatif.');
        }

        $today = today();
        $reminderDeadline = $today->copy()->addDays($reminderDays);
        $reminderEndExclusive = $reminderDeadline->copy()->addDay()->toDateString();
        $remindersSent = 0;

        Payment::query()
            ->where('status', 'belum_bayar')
            ->where('due_date', '>=', $today->toDateString())
            ->where('due_date', '<', $reminderEndExclusive)
            ->whereHas('item.wali')
            ->with(['item.wali'])
            ->chunkById(100, function (Collection $payments) use ($today, &$remindersSent): void {
                foreach ($payments as $payment) {
                    $item = $payment->item;

                    if ($item === null) {
                        continue;
                    }

                    $wali = $item->wali;

                    if ($wali === null) {
                        continue;
                    }

                    $title = 'Pengingat pembayaran';
                    $message = sprintf(
                        'Tagihan %s sebesar Rp %s untuk santri %s jatuh tempo pada %s.',
                        $payment->title,
                        number_format((float) $payment->amount, 2, ',', '.'),
                        $item->name,
                        $payment->due_date->format('d-m-Y'),
                    );

                    $alreadySentToday = Notification::query()
                        ->where('user_id', $wali->id)
                        ->where('item_id', $item->id)
                        ->where('type', 'pengingat_pembayaran')
                        ->where('title', $title)
                        ->where('message', $message)
                        ->whereDate('created_at', $today)
                        ->exists();

                    if ($alreadySentToday) {
                        continue;
                    }

                    $this->notificationService->notifyWali(
                        $item,
                        'pengingat_pembayaran',
                        $title,
                        $message,
                    );
                    $remindersSent++;
                }
            });

        return $remindersSent;
    }

    private function markOverduePermissions(): int
    {
        $overduePermissions = Transaction::query()
            ->where('status', 'berlangsung')
            ->where('return_date', '<', now())
            ->whereHas('item');

        if (! $overduePermissions->exists()) {
            return 0;
        }

        $outsideCategoryId = Category::query()
            ->where('type', 'status_keberadaan')
            ->where('name', 'Di Luar')
            ->value('id');

        if (! is_numeric($outsideCategoryId)) {
            throw new LogicException('Kategori status keberadaan Di Luar belum tersedia.');
        }

        $permissionsMarkedOverdue = 0;

        $overduePermissions
            ->select(['id'])
            ->chunkById(100, function (Collection $transactions) use ($outsideCategoryId, &$permissionsMarkedOverdue): void {
                foreach ($transactions as $transaction) {
                    $wasMarkedOverdue = DB::transaction(function () use ($transaction, $outsideCategoryId): bool {
                        $lockedTransaction = Transaction::query()
                            ->whereKey($transaction->id)
                            ->lockForUpdate()
                            ->first();

                        if (
                            $lockedTransaction === null
                            || $lockedTransaction->status !== 'berlangsung'
                            || $lockedTransaction->return_date->greaterThanOrEqualTo(now())
                        ) {
                            return false;
                        }

                        $item = Item::query()
                            ->whereKey($lockedTransaction->item_id)
                            ->lockForUpdate()
                            ->first();

                        if ($item === null) {
                            return false;
                        }

                        $lockedTransaction->update(['status' => 'terlambat']);
                        $item->update(['status_category_id' => $outsideCategoryId]);

                        $message = "Izin {$lockedTransaction->permission_number} untuk {$item->name} telah melewati batas waktu kembali; status santri ditetapkan Di Luar.";

                        $this->notificationService->notifyActiveRoles(
                            ['admin'],
                            $item,
                            'status_keberadaan',
                            'Santri terlambat kembali',
                            $message,
                        );
                        $this->notificationService->notifyWali(
                            $item,
                            'status_keberadaan',
                            'Status keberadaan santri berubah',
                            $message,
                        );

                        return true;
                    }, attempts: 3);

                    if ($wasMarkedOverdue) {
                        $permissionsMarkedOverdue++;
                    }
                }
            });

        return $permissionsMarkedOverdue;
    }
}
