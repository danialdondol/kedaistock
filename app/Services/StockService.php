<?php

namespace App\Services;

use App\Models\Item;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockService
{
    // Record one stock movement and adjust the item quantity atomically
    public function record(array $data, ?int $userId): StockMovement
    {
        return DB::transaction(function () use ($data, $userId) {
            $item = Item::lockForUpdate()->findOrFail($data['item_id']);
            $quantity = (float) $data['quantity'];

            $newQuantity = $data['type'] === 'in'
                ? (float) $item->quantity + $quantity
                : (float) $item->quantity - $quantity;

            if ($newQuantity < 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'Not enough stock. Only '.$item->quantity.' '.$item->unit.' left.',
                ]);
            }

            // The only place items.quantity may be written
            $item->update(['quantity' => $newQuantity]);

            return StockMovement::create([
                'item_id' => $item->id,
                'user_id' => $userId,
                'type' => $data['type'],
                'quantity' => $quantity,
                'note' => $data['note'] ?? null,
                'purchase_order_id' => $data['purchase_order_id'] ?? null,
            ]);
        });
    }
}
