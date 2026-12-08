<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    protected $fillable = ['name', 'contact_name', 'phone', 'email'];

    // Every item bought from this supplier
    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }

    // Purchase orders sent to this supplier
    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }
}
