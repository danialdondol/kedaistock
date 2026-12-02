<?php

namespace App\Http\Controllers;

use App\Models\Item;

class HomeController extends Controller
{
    // Public landing page: live stock summary read from MySQL
    public function index()
    {
        $items = Item::orderBy('name')->get();

        return view('home', [
            'items' => $items->take(9),
            'total' => $items->count(),
            'ok' => $items->where('status', 'ok')->count(),
            'low' => $items->where('status', 'low')->count(),
            'expiring' => $items->where('status', 'expiring')->count(),
            'expired' => $items->where('status', 'expired')->count(),
        ]);
    }
}
