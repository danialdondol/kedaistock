<?php

namespace App\Http\Controllers;

use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use App\Services\PurchaseOrderService;
use DomainException;
use Illuminate\Http\Request;

class PurchaseOrderController extends Controller
{
    public function __construct(private PurchaseOrderService $orders) {}

    // List purchase orders, newest first, with status and supplier filters
    public function index(Request $request)
    {
        $orders = PurchaseOrder::with('supplier')
            ->withCount('lines')
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
            ->when($request->filled('supplier'), fn ($query) => $query->where('supplier_id', $request->supplier))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('purchase-orders.index', [
            'orders' => $orders,
            'suppliers' => Supplier::orderBy('name')->get(),
            'statusFilter' => $request->status,
            'supplierFilter' => $request->supplier,
        ]);
    }

    // Show one order with its lines and buttons for its next step
    public function show(PurchaseOrder $purchaseOrder)
    {
        $purchaseOrder->load(['supplier', 'lines.item', 'creator', 'approver', 'receiver', 'movements']);

        return view('purchase-orders.show', ['order' => $purchaseOrder]);
    }

    // Show the edit form for a Draft order
    public function edit(PurchaseOrder $purchaseOrder)
    {
        $this->ensureDraft($purchaseOrder);
        $purchaseOrder->load('lines.item');

        return view('purchase-orders.edit', ['order' => $purchaseOrder]);
    }

    // Save changed quantities and notes on a Draft order
    public function update(Request $request, PurchaseOrder $purchaseOrder)
    {
        $this->ensureDraft($purchaseOrder);

        $data = $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
            'lines' => ['required', 'array'],
            'lines.*.quantity' => ['nullable', 'numeric', 'min:0'],
        ]);

        $purchaseOrder->load('lines');

        foreach ($purchaseOrder->lines as $line) {
            $quantity = round((float) ($data['lines'][$line->id]['quantity'] ?? 0), 2);

            // A line set to zero is removed; at least one line must remain
            if ($quantity <= 0) {
                $line->delete();
            } else {
                $line->update(['quantity_ordered' => $quantity]);
            }
        }

        if ($purchaseOrder->lines()->count() === 0) {
            $purchaseOrder->delete();

            return redirect()->route('purchase-orders.index')
                ->with('success', 'All lines were removed, so the draft was deleted.');
        }

        $purchaseOrder->update(['notes' => $data['notes'] ?? null]);

        return redirect()->route('purchase-orders.show', $purchaseOrder)->with('success', 'Draft updated.');
    }

    // Delete a Draft order
    public function destroy(PurchaseOrder $purchaseOrder)
    {
        $this->ensureDraft($purchaseOrder);

        $purchaseOrder->delete();

        return redirect()->route('purchase-orders.index')->with('success', 'Draft deleted.');
    }

    // Build supplier drafts from everything that needs reordering
    public function generate()
    {
        $result = $this->orders->generateDrafts(auth()->id());

        if ($result['created'] === 0 && $result['without_supplier']->isEmpty()) {
            return redirect()->route('purchase-orders.index')->with('success', 'Nothing needs ordering.');
        }

        $message = $result['created'] === 0
            ? 'No orders were created.'
            : "{$result['created']} draft purchase order(s) created.";

        if ($result['without_supplier']->isNotEmpty()) {
            $message .= ' '.$result['without_supplier']->count().' item(s) have no supplier: '.$result['without_supplier']->implode(', ').'.';
        }

        return redirect()->route('purchase-orders.index')->with('success', $message);
    }

    // Approve a Draft order
    public function approve(PurchaseOrder $purchaseOrder)
    {
        try {
            $this->orders->approve($purchaseOrder, auth()->id());
        } catch (DomainException $e) {
            return redirect()->route('purchase-orders.show', $purchaseOrder)->with('error', $e->getMessage());
        }

        return redirect()->route('purchase-orders.show', $purchaseOrder)->with('success', 'Order approved and ready to send.');
    }

    // Show the receive form for an Approved order
    public function receiveForm(PurchaseOrder $purchaseOrder)
    {
        if (! $purchaseOrder->isApproved()) {
            return redirect()->route('purchase-orders.show', $purchaseOrder)
                ->with('error', 'Only an Approved order can be received.');
        }

        $purchaseOrder->load('lines.item');

        return view('purchase-orders.receive', ['order' => $purchaseOrder]);
    }

    // Record what actually arrived and close the order
    public function receive(Request $request, PurchaseOrder $purchaseOrder)
    {
        $data = $request->validate([
            'received' => ['required', 'array'],
            'received.*' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $this->orders->receive($purchaseOrder, $data['received'], auth()->id());
        } catch (DomainException $e) {
            return redirect()->route('purchase-orders.show', $purchaseOrder)->with('error', $e->getMessage());
        }

        return redirect()->route('purchase-orders.show', $purchaseOrder)->with('success', 'Delivery received and stock updated.');
    }

    // Printable purchase order (used for printing or saving as PDF)
    public function pdf(PurchaseOrder $purchaseOrder)
    {
        $purchaseOrder->load(['supplier', 'lines.item', 'approver']);

        return view('purchase-orders.pdf', ['order' => $purchaseOrder]);
    }

    // Refuse edits and deletes once an order leaves Draft
    private function ensureDraft(PurchaseOrder $order): void
    {
        abort_unless($order->isDraft(), 403, 'Only a Draft order can be changed.');
    }
}
