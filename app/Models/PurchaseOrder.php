<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseOrder extends Model
{
    public const STATUSES = ['Draft', 'Approved', 'Received'];

    protected $fillable = [
        'po_number',
        'supplier_id',
        'status',
        'notes',
        'created_by',
        'approved_by',
        'received_by',
        'approved_at',
        'received_at',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
        'received_at' => 'datetime',
    ];

    // The supplier this order goes to
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    // The ordered items – what shows when the order is printed
    public function lines(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    // Alias so ->items works like every other model
    public function items(): HasMany
    {
        return $this->lines();
    }

    // The stock movements created when this order was received
    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    // The staff member who generated the draft
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // The staff member who approved it
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    // The staff member who received the delivery
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    // True while the order can still be edited or deleted
    public function isDraft(): bool
    {
        return $this->status === 'Draft';
    }

    // True when the order is waiting for the delivery
    public function isApproved(): bool
    {
        return $this->status === 'Approved';
    }
}
