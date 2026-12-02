<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockMovementController extends Controller
{
    // Show the stock log and the form for recording a movement
    public function index(Request $request)
    {
        $movements = StockMovement::with(['item', 'user'])
            ->when($request->filled('item'), function ($query) use ($request) {
                $query->where('item_id', $request->item);
            })
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        return view('stock.index', [
            'movements' => $movements,
            'items' => Item::orderBy('name')->get(),
            'selectedItem' => $request->item,
        ]);
    }

    // Record stock in or stock out and update the item quantity
    public function store(Request $request)
    {
        $data = $request->validate([
            'item_id' => ['required', 'exists:items,id'],
            'type' => ['required', 'in:in,out'],
            'quantity' => ['required', 'numeric', 'min:0.01'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($data) {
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

            $item->update(['quantity' => $newQuantity]);

            StockMovement::create([
                'item_id' => $item->id,
                'user_id' => auth()->id(),
                'type' => $data['type'],
                'quantity' => $quantity,
                'note' => $data['note'] ?? null,
            ]);
        });

        return redirect()->route('stock.index')->with('success', 'Stock movement recorded.');
    }
}
