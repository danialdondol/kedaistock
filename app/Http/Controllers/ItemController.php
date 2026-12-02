<?php

namespace App\Http\Controllers;

use App\Models\Item;
use Illuminate\Http\Request;

class ItemController extends Controller
{
    // Show the stock list with a name search and status filter
    public function index(Request $request)
    {
        $items = Item::query()
            ->when($request->filled('q'), function ($query) use ($request) {
                $query->where('name', 'like', '%'.$request->q.'%');
            })
            ->orderBy('name')
            ->get();

        if ($request->filled('status')) {
            $items = $items->where('status', $request->status)->values();
        }

        return view('items.index', [
            'items' => $items,
            'q' => $request->q,
            'status' => $request->status,
        ]);
    }

    // Show the form for adding a new item
    public function create()
    {
        return view('items.create', ['item' => new Item()]);
    }

    // Save a new item
    public function store(Request $request)
    {
        Item::create($this->validated($request));

        return redirect()->route('items.index')->with('success', 'Item added.');
    }

    // Show the form for editing an item
    public function edit(Item $item)
    {
        return view('items.edit', ['item' => $item]);
    }

    // Save changes to an item
    public function update(Request $request, Item $item)
    {
        $item->update($this->validated($request));

        return redirect()->route('items.index')->with('success', 'Item updated.');
    }

    // Delete an item
    public function destroy(Item $item)
    {
        $item->delete();

        return redirect()->route('items.index')->with('success', 'Item deleted.');
    }

    // Shared validation for add and edit
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:20'],
            'quantity' => ['required', 'numeric', 'min:0'],
            'low_stock_level' => ['required', 'numeric', 'min:0'],
            'expiry_date' => ['nullable', 'date'],
        ]);
    }
}
