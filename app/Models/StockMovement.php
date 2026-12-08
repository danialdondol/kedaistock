<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    protected $fillable = ['item_id', 'user_id', 'type', 'quantity', 'note', 'purchase_order_id'];

    protected $casts = ['quantity' => 'decimal:2'];

    // The item this movement belongs to
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    // The staff member who recorded it
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // The purchase order that delivered this movement, if any
    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    // Narrow the list by the item filter
    public function scopeFilter($query, array $filters)
    {
        $query->when(filled($filters['item'] ?? null), function ($query) use ($filters) {
            $query->where('item_id', $filters['item']);
        });
    }
}
