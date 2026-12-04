<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'phone', 'password', 'role', 'is_active'])]
#[Hidden(['password'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory;

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function waliItems(): HasMany
    {
        return $this->hasMany(Item::class, 'wali_id');
    }

    public function assignedItems(): HasMany
    {
        return $this->hasMany(Item::class, 'pic_id');
    }

    public function requestedTransactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'requested_by');
    }

    public function witnessDecisions(): HasMany
    {
        return $this->hasMany(TransactionDetail::class, 'witness_id');
    }

    public function scannedAttendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'scanned_by');
    }

    public function recordedPayments(): HasMany
    {
        return $this->hasMany(Payment::class, 'recorded_by');
    }

    public function taughtGrades(): HasMany
    {
        return $this->hasMany(Grade::class, 'teacher_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }
}
