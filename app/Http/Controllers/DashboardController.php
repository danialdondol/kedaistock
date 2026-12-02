<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use App\Models\StockMovement;
use App\Models\Supplier;

class DashboardController extends Controller
{
    // Overview: totals, items needing attention and the latest movements
    public function index()
    {
        $items = Item::with(['category', 'supplier'])->get();

        $needsAttention = $items
            ->filter(fn (Item $item) => in_array($item->status, ['expired', 'expiring', 'low'], true))
            ->sortBy(fn (Item $item) => array_search($item->status, ['expired', 'expiring', 'low'], true))
            ->values();

        return view('dashboard', [
            'total' => $items->count(),
            'ok' => $items->where('status', 'ok')->count(),
            'low' => $items->where('status', 'low')->count(),
            'expiring' => $items->where('status', 'expiring')->count(),
            'expired' => $items->where('status', 'expired')->count(),
            'categories' => Category::count(),
            'suppliers' => Supplier::count(),
            'needsAttention' => $needsAttention->take(6),
            'movements' => StockMovement::with(['item', 'user'])->latest('id')->take(6)->get(),
        ]);
    }
}
