<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use App\Models\Supplier;
use App\Services\ItemClassifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ItemController extends Controller
{
    // Show the stock list with a name search and status filter
    public function index(Request $request)
    {
        $items = Item::with(['category', 'supplier'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $query->where('name', 'like', '%'.$request->q.'%');
            })
            ->when($request->filled('category'), function ($query) use ($request) {
                $query->where('category_id', $request->category);
            })
            ->when($request->filled('supplier'), function ($query) use ($request) {
                $query->where('supplier_id', $request->supplier);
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
            'category' => $request->category,
            'supplier' => $request->supplier,
            'categories' => Category::orderBy('name')->get(),
            'suppliers' => Supplier::orderBy('name')->get(),
        ]);
    }

    // Show the form for adding a new item
    public function create()
    {
        return view('items.create', [
            'item' => new Item(),
            'categories' => Category::orderBy('name')->get(),
            'suppliers' => Supplier::orderBy('name')->get(),
        ]);
    }

    // Save a new item, storing the photo if one was uploaded
    public function store(Request $request)
    {
        $data = $this->validated($request);

        Item::create($this->withImage($request, $data));

        return redirect()->route('items.index')->with('success', 'Item added.');
    }

    // Show the form for editing an item
    public function edit(Item $item)
    {
        return view('items.edit', [
            'item' => $item,
            'categories' => Category::orderBy('name')->get(),
            'suppliers' => Supplier::orderBy('name')->get(),
        ]);
    }

    // Save changes to an item, replacing the photo if a new one was uploaded
    public function update(Request $request, Item $item)
    {
        $data = $this->validated($request);

        if (array_key_exists('image', $data) && $request->hasFile('image') && $item->image_path) {
            Storage::disk('public')->delete($item->image_path);
        }

        $item->update($this->withImage($request, $data));

        return redirect()->route('items.index')->with('success', 'Item updated.');
    }

    // Delete an item and its photo
    public function destroy(Item $item)
    {
        if ($item->image_path) {
            Storage::disk('public')->delete($item->image_path);
        }

        $item->delete();

        return redirect()->route('items.index')->with('success', 'Item deleted.');
    }

    // Ask the AI classifier to read an uploaded photo; nothing is saved here
    public function classify(Request $request): JsonResponse
    {
        $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $categoryNames = Category::orderBy('name')->pluck('name')->all();

        // Resolve at call time so tests can swap the driver through config
        $classifier = app(ItemClassifier::class);

        try {
            $result = $classifier->classify($request->file('image'), $categoryNames);
        } catch (RuntimeException $e) {
            Log::error('Item classification failed', ['error' => $e->getMessage()]);

            return response()->json([
                'message' => 'Sorry, the photo could not be analysed right now. You can still fill the form by hand.',
            ], 422);
        }

        return response()->json($result);
    }

    // Shared validation for add and edit
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'unit' => ['required', 'string', 'max:20'],
            'quantity' => ['required', 'numeric', 'min:0'],
            'low_stock_level' => ['required', 'numeric', 'min:0'],
            'expiry_date' => ['nullable', 'date'],
        ]);
    }

    // Move an uploaded photo into storage and add its path to the data
    private function withImage(Request $request, array $data): array
    {
        unset($data['image']);

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('items', 'public');
        }

        return $data;
    }
}
