<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'unit',
        'quantity',
        'low_stock_level',
        'expiry_date',
    ];

    protected $casts = [
        'expiry_date' => 'date',
        'quantity' => 'decimal:2',
        'low_stock_level' => 'decimal:2',
    ];

    // Work out the badge shown in the list: expired, expiring, low or ok
    public function getStatusAttribute(): string
    {
        if ($this->expiry_date && $this->expiry_date->lt(today())) {
            return 'expired';
        }

        if ($this->expiry_date && $this->expiry_date->lte(today()->addDays(7))) {
            return 'expiring';
        }

        if ((float) $this->quantity <= (float) $this->low_stock_level) {
            return 'low';
        }

        return 'ok';
    }
}
