<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'type', 'description', 'color'])]
class Category extends Model
{
    public function itemsWithStatus(): HasMany
    {
        return $this->hasMany(Item::class, 'status_category_id');
    }

    public function itemsWithTunggakan(): HasMany
    {
        return $this->hasMany(Item::class, 'tunggakan_category_id');
    }

    public function itemsWithPerforma(): HasMany
    {
        return $this->hasMany(Item::class, 'performa_category_id');
    }
}
