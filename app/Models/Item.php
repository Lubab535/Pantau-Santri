<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable([
    'nis',
    'name',
    'gender',
    'birth_date',
    'room',
    'photo',
    'qr_code',
    'father_name',
    'mother_name',
    'parent_phone',
    'address',
    'wali_id',
    'pic_id',
    'status_category_id',
    'tunggakan_category_id',
    'performa_category_id',
    'is_active',
])]
class Item extends Model
{
    use HasFactory, SoftDeletes;

    protected static function booted(): void
    {
        static::creating(function (Item $item): void {
            do {
                $qrCode = 'PS-'.Str::random(61);
            } while (static::withTrashed()->where('qr_code', $qrCode)->exists());

            $item->qr_code = $qrCode;
        });
    }

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function wali(): BelongsTo
    {
        return $this->belongsTo(User::class, 'wali_id');
    }

    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_id');
    }

    public function statusCategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'status_category_id');
    }

    public function tunggakanCategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'tunggakan_category_id');
    }

    public function performaCategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'performa_category_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }
}
