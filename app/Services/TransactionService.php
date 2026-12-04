<?php

namespace App\Services;

use App\Models\Item;
use App\Models\Notification as UserNotification;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TransactionService
{
    /**
     * @param  array{item_id: int, reason: string, leave_date: string, return_date: string}  $data
     */
    public function create(User $wali, array $data): Transaction
    {
        return DB::transaction(function () use ($wali, $data): Transaction {
            $item = Item::query()
                ->whereKey($data['item_id'])
                ->where('wali_id', $wali->id)
                ->where('is_active', true)
                ->lockForUpdate()
                ->firstOrFail();

            $year = now()->format('Y');
            $transaction = Transaction::query()->create([
                'permission_number' => "IZN/{$year}/T".Str::random(12),
                'item_id' => $item->id,
                'requested_by' => $wali->id,
                'reason' => $data['reason'],
                'leave_date' => $data['leave_date'],
                'return_date' => $data['return_date'],
                'status' => 'diajukan',
            ]);
            $transaction->update([
                'permission_number' => sprintf('IZN/%s/%04d', $year, $transaction->id),
            ]);

            $transaction->details()->createMany([
                ['witness_role' => 'pengurus', 'decision' => 'menunggu'],
                ['witness_role' => 'satpam', 'decision' => 'menunggu'],
            ]);

            $activeRecipients = User::query()
                ->whereIn('role', ['admin', 'satpam'])
                ->where('is_active', true)
                ->get(['id']);

            foreach ($activeRecipients as $recipient) {
                UserNotification::query()->create([
                    'user_id' => $recipient->id,
                    'item_id' => $item->id,
                    'type' => 'izin',
                    'title' => 'Permohonan izin baru',
                    'message' => "Permohonan izin {$transaction->permission_number} diajukan untuk {$item->name}.",
                ]);
            }

            return $transaction->refresh()->load(['item', 'requestedBy', 'details.witness']);
        }, attempts: 3);
    }

    public function approve(Transaction $transaction, User $witness): Transaction
    {
        return DB::transaction(function () use ($transaction, $witness): Transaction {
            $lockedTransaction = Transaction::query()
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();
            $this->ensurePending($lockedTransaction);

            $witnessRole = $witness->role === 'admin' ? 'pengurus' : 'satpam';
            $detail = $lockedTransaction->details()
                ->where('witness_role', $witnessRole)
                ->lockForUpdate()
                ->firstOrFail();

            if ($detail->decision !== 'menunggu') {
                throw ValidationException::withMessages([
                    'transaction' => 'Keputusan saksi ini sudah tercatat.',
                ]);
            }

            $detail->update([
                'witness_id' => $witness->id,
                'decision' => 'setuju',
                'decided_at' => now(),
            ]);

            if (! $lockedTransaction->details()->where('decision', '!=', 'setuju')->exists()) {
                $lockedTransaction->update([
                    'status' => 'disetujui',
                    'decided_at' => now(),
                ]);
            }

            return $lockedTransaction->refresh()->load(['item', 'requestedBy', 'details.witness']);
        }, attempts: 3);
    }

    public function reject(Transaction $transaction, User $witness, string $note): Transaction
    {
        return DB::transaction(function () use ($transaction, $witness, $note): Transaction {
            $lockedTransaction = Transaction::query()
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();
            $this->ensurePending($lockedTransaction);

            $witnessRole = $witness->role === 'admin' ? 'pengurus' : 'satpam';
            $detail = $lockedTransaction->details()
                ->where('witness_role', $witnessRole)
                ->lockForUpdate()
                ->firstOrFail();

            if ($detail->decision !== 'menunggu') {
                throw ValidationException::withMessages([
                    'transaction' => 'Keputusan saksi ini sudah tercatat.',
                ]);
            }

            $detail->update([
                'witness_id' => $witness->id,
                'decision' => 'tolak',
                'note' => $note,
                'decided_at' => now(),
            ]);
            $lockedTransaction->update([
                'status' => 'ditolak',
                'reject_reason' => $note,
                'decided_at' => now(),
            ]);

            return $lockedTransaction->refresh()->load(['item', 'requestedBy', 'details.witness']);
        }, attempts: 3);
    }

    public function cancel(Transaction $transaction, User $wali): Transaction
    {
        return DB::transaction(function () use ($transaction, $wali): Transaction {
            $lockedTransaction = Transaction::query()
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();
            $this->ensurePending($lockedTransaction);

            if ($lockedTransaction->requested_by !== $wali->id) {
                abort(404);
            }

            $lockedTransaction->update(['status' => 'dibatalkan']);

            return $lockedTransaction->refresh()->load(['item', 'requestedBy', 'details.witness']);
        }, attempts: 3);
    }

    private function ensurePending(Transaction $transaction): void
    {
        if ($transaction->status !== 'diajukan') {
            throw ValidationException::withMessages([
                'transaction' => 'Izin tidak lagi menunggu keputusan saksi.',
            ]);
        }
    }
}
