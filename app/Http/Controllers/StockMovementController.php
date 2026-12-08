<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Http\Request;

class StockMovementController extends Controller
{
    // Show the stock log and the form for recording a movement
    public function index(Request $request)
    {
        $movements = StockMovement::with(['item', 'user'])
            ->filter(['item' => $request->input('item')])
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
    public function store(Request $request, StockService $stock)
    {
        $data = $request->validate([
            'item_id' => ['required', 'exists:items,id'],
            'type' => ['required', 'in:in,out'],
            'quantity' => ['required', 'numeric', 'min:0.01'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $stock->record($data, $request->user()?->id);

        return redirect()->route('stock.index')->with('success', 'Stock movement recorded.');
    }
}
