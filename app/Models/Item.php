<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'category_id',
        'supplier_id',
        'unit',
        'quantity',
        'low_stock_level',
        'expiry_date',
        'image_path',
        'notes',
    ];

    protected $casts = [
        'expiry_date' => 'date',
        'quantity' => 'decimal:2',
        'low_stock_level' => 'decimal:2',
    ];

    // The category this item belongs to
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    // The supplier this item is bought from
    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    // Every stock in/out record for this item
    public function movements()
    {
        return $this->hasMany(StockMovement::class);
    }

    // Lines on purchase orders that include this item
    public function purchaseOrderLines()
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    // Items that should be reordered: at or below the low level, or expired
    // Uses quantity directly – the status accessor hides "low" behind "expiring"
    public function scopeNeedsReorder($query)
    {
        return $query->where(function ($query) {
            $query->whereColumn('quantity', '<=', 'low_stock_level')
                ->orWhere(function ($query) {
                    $query->whereNotNull('expiry_date')
                        ->whereDate('expiry_date', '<', today());
                });
        });
    }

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
