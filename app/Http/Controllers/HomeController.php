<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    // Public landing page: live stock summary read from MySQL
    public function index(Request $request)
    {
        $all = Item::all();

        $items = Item::with(['category', 'supplier'])
            ->when($request->filled('category'), function ($query) use ($request) {
                $query->where('category_id', $request->category);
            })
            ->orderBy('name')
            ->get();

        return view('home', [
            'items' => $items->take(12),
            'categories' => Category::withCount('items')->orderBy('name')->get(),
            'selectedCategory' => $request->category,
            'total' => $all->count(),
            'ok' => $all->where('status', 'ok')->count(),
            'low' => $all->where('status', 'low')->count(),
            'expiring' => $all->where('status', 'expiring')->count(),
            'expired' => $all->where('status', 'expired')->count(),
        ]);
    }
}
