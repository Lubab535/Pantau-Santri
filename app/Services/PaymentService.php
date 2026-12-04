<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Item;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

class PaymentService
{
    public function __construct(private NotificationService $notificationService) {}

    /**
     * @param  array{item_id: int, title: string, amount: int|float|string, due_date: string, note?: ?string}  $data
     */
    public function create(array $data): Payment
    {
        return DB::transaction(function () use ($data): Payment {
            $item = Item::query()
                ->whereKey($data['item_id'])
                ->lockForUpdate()
                ->firstOrFail();
            $payment = $item->payments()->create($data);
            $this->updateTunggakanCategory($item);

            return $payment->refresh()->load(['item', 'recordedBy']);
        }, attempts: 3);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Payment $payment, array $data): Payment
    {
        return DB::transaction(function () use ($payment, $data): Payment {
            $item = Item::query()->whereKey($payment->item_id)->lockForUpdate()->firstOrFail();
            $lockedPayment = Payment::query()
                ->whereKey($payment->id)
                ->lockForUpdate()
                ->firstOrFail();
            $lockedPayment->update($data);
            $this->updateTunggakanCategory($item);

            return $lockedPayment->refresh()->load(['item', 'recordedBy']);
        }, attempts: 3);
    }

    public function delete(Payment $payment): void
    {
        DB::transaction(function () use ($payment): void {
            $item = Item::query()->whereKey($payment->item_id)->lockForUpdate()->firstOrFail();
            $lockedPayment = Payment::query()
                ->whereKey($payment->id)
                ->lockForUpdate()
                ->firstOrFail();
            $lockedPayment->delete();
            $this->updateTunggakanCategory($item);
        }, attempts: 3);
    }

    public function pay(Payment $payment, User $admin): Payment
    {
        return DB::transaction(function () use ($payment, $admin): Payment {
            $item = Item::query()->whereKey($payment->item_id)->lockForUpdate()->firstOrFail();
            $lockedPayment = Payment::query()
                ->whereKey($payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPayment->status === 'lunas') {
                throw ValidationException::withMessages([
                    'payment' => 'Tagihan ini sudah tercatat lunas.',
                ]);
            }

            $lockedPayment->update([
                'status' => 'lunas',
                'paid_at' => now(),
                'recorded_by' => $admin->id,
            ]);
            $this->updateTunggakanCategory($item);
            $this->notificationService->notifyWali(
                $item,
                'pengingat_pembayaran',
                'Pembayaran berhasil dicatat',
                "Tagihan {$lockedPayment->title} untuk {$item->name} telah dicatat lunas.",
            );

            return $lockedPayment->refresh()->load(['item', 'recordedBy']);
        }, attempts: 3);
    }

    public function markOverdueForItem(Item $item): int
    {
        return DB::transaction(function () use ($item): int {
            $lockedItem = Item::query()
                ->whereKey($item->id)
                ->lockForUpdate()
                ->firstOrFail();

            $updatedPayments = $lockedItem->payments()
                ->where('status', 'belum_bayar')
                ->where('due_date', '<', today()->toDateString())
                ->update([
                    'status' => 'terlambat',
                    'updated_at' => now(),
                ]);

            $this->updateTunggakanCategory($lockedItem);

            return $updatedPayments;
        }, attempts: 3);
    }

    private function updateTunggakanCategory(Item $item): void
    {
        $hasOverduePayment = $item->payments()
            ->where(function (Builder $query): void {
                $query->where('status', 'terlambat')
                    ->orWhere(function (Builder $query): void {
                        $query->where('status', 'belum_bayar')
                            ->where('due_date', '<', today()->toDateString());
                    });
            })
            ->exists();

        if ($hasOverduePayment) {
            $categoryName = 'Menunggak';
        } elseif ($item->payments()->where('status', 'belum_bayar')->exists()) {
            $categoryName = 'Belum Jatuh Tempo';
        } else {
            $categoryName = 'Lunas';
        }

        $categoryId = Category::query()
            ->where('type', 'tunggakan')
            ->where('name', $categoryName)
            ->value('id');

        if (! is_numeric($categoryId)) {
            throw new LogicException("Kategori tunggakan {$categoryName} belum tersedia.");
        }

        $item->update(['tunggakan_category_id' => (int) $categoryId]);
    }
}
