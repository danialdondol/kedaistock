<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = ['name', 'description'];

    // Every item that belongs to this category
    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }
}
