<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    // List suppliers with how many items each one supplies
    public function index()
    {
        $suppliers = Supplier::withCount('items')->orderBy('name')->get();

        return view('suppliers.index', ['suppliers' => $suppliers]);
    }

    // Show the add-supplier form
    public function create()
    {
        return view('suppliers.create', ['supplier' => new Supplier()]);
    }

    // Save a new supplier
    public function store(Request $request)
    {
        Supplier::create($this->validated($request));

        return redirect()->route('suppliers.index')->with('success', 'Supplier added.');
    }

    // Show the edit form
    public function edit(Supplier $supplier)
    {
        return view('suppliers.edit', ['supplier' => $supplier]);
    }

    // Save changes to a supplier
    public function update(Request $request, Supplier $supplier)
    {
        $supplier->update($this->validated($request));

        return redirect()->route('suppliers.index')->with('success', 'Supplier updated.');
    }

    // Delete a supplier; its items stay and keep no supplier
    public function destroy(Supplier $supplier)
    {
        // Suppliers with purchase orders are kept so old orders still make sense
        if ($supplier->purchaseOrders()->exists()) {
            return redirect()->route('suppliers.index')
                ->with('error', 'This supplier has purchase orders, so it cannot be deleted.');
        }

        $supplier->delete();

        return redirect()->route('suppliers.index')->with('success', 'Supplier deleted. Its items now have no supplier.');
    }

    // Shared validation for add and edit
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
        ]);
    }
}
