<?php

namespace App\Services;

use App\Models\Item;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PurchaseOrderService
{
    public function __construct(private StockService $stock) {}

    // Create one Draft purchase order per supplier for everything that needs ordering
    public function generateDrafts(?int $userId = null): array
    {
        $items = Item::with('supplier')
            ->needsReorder()
            // Skip items already on a Draft or Approved order
            ->whereDoesntHave('purchaseOrderLines', function ($query) {
                $query->whereHas('purchaseOrder', function ($query) {
                    $query->whereIn('status', ['Draft', 'Approved']);
                });
            })
            ->orderBy('name')
            ->get();

        $withoutSupplier = $items->filter(fn (Item $item) => ! $item->supplier);

        $created = 0;

        DB::transaction(function () use ($items, $userId, &$created) {
            $items
                ->filter(fn (Item $item) => (bool) $item->supplier)
                ->groupBy('supplier_id')
                ->each(function (Collection $supplierItems, $supplierId) use ($userId, &$created) {
                    $this->createDraftForSupplier($supplierItems, (int) $supplierId, $userId);
                    $created++;
                });
        });

        return [
            'created' => $created,
            'without_supplier' => $withoutSupplier->pluck('name')->values(),
        ];
    }

    // Move an order from Draft to Approved
    public function approve(PurchaseOrder $po, int $userId): void
    {
        if (! $po->isDraft()) {
            throw new DomainException('Only a Draft order can be approved. This one is '.$po->status.'.');
        }

        $po->update([
            'status' => 'Approved',
            'approved_by' => $userId,
            'approved_at' => now(),
        ]);
    }

    // Receive an approved order: raise stock for every line and close the order
    public function receive(PurchaseOrder $po, array $receivedQuantities, int $userId): void
    {
        if (! $po->isApproved()) {
            throw new DomainException('Only an Approved order can be received. This one is '.$po->status.'.');
        }

        DB::transaction(function () use ($po, $receivedQuantities, $userId) {
            // Re-check under lock so a double click cannot receive twice
            $order = PurchaseOrder::with('lines')->lockForUpdate()->findOrFail($po->id);

            if (! $order->isApproved()) {
                throw new DomainException('This order has already been received.');
            }

            // Check every quantity before changing any stock; one bad line cancels all
            $toRecord = $order->lines->map(function (PurchaseOrderItem $line) use ($receivedQuantities) {
                $quantity = round((float) ($receivedQuantities[$line->id] ?? 0), 2);

                if ($quantity < 0) {
                    throw new DomainException('Received quantity cannot be negative.');
                }

                $line->quantity_received = $quantity;

                return [$line, $quantity];
            });

            foreach ($toRecord as [$line, $quantity]) {
                $line->save();

                if ($quantity > 0) {
                    $this->stock->record([
                        'item_id' => $line->item_id,
                        'type' => 'in',
                        'quantity' => $quantity,
                        'note' => 'Received on '.$order->po_number,
                        'purchase_order_id' => $order->id,
                    ], $userId);
                }
            }

            $order->update([
                'status' => 'Received',
                'received_by' => $userId,
                'received_at' => now(),
            ]);

            $po->refresh();
        });
    }

    // Suggested order quantity for one item
    public function suggestedQuantity(Item $item): float
    {
        $lowLevel = (float) $item->low_stock_level;
        $suggested = $item->expiry_date && $item->expiry_date->lt(today())
            ? $lowLevel // expired: order a straight replacement
            : max((2 * $lowLevel) - (float) $item->quantity, $lowLevel);

        // Whole units for piece-counted items, otherwise keep decimals
        return in_array(strtolower($item->unit), ['pcs', 'pack'], true)
            ? (float) ceil($suggested)
            : round($suggested, 2);
    }

    // Create the next PO number for today, e.g. PO-20261208-001
    private function nextPoNumber(): string
    {
        $prefix = 'PO-'.now()->format('Ymd').'-';

        $lastSequence = PurchaseOrder::where('po_number', 'like', $prefix.'%')
            ->pluck('po_number')
            ->map(fn (string $number) => (int) substr($number, -3))
            ->max() ?? 0;

        return $prefix.str_pad((string) ($lastSequence + 1), 3, '0', STR_PAD_LEFT);
    }

    // Build one Draft order and its lines for a single supplier
    private function createDraftForSupplier(Collection $items, int $supplierId, ?int $userId): PurchaseOrder
    {
        // Retry once if another request took the same PO number
        for ($attempt = 1; ; $attempt++) {
            try {
                return DB::transaction(function () use ($items, $supplierId, $userId) {
                    $order = PurchaseOrder::create([
                        'po_number' => $this->nextPoNumber(),
                        'supplier_id' => $supplierId,
                        'status' => 'Draft',
                        'created_by' => $userId,
                    ]);

                    foreach ($items as $item) {
                        PurchaseOrderItem::create([
                            'purchase_order_id' => $order->id,
                            'item_id' => $item->id,
                            'quantity_ordered' => $this->suggestedQuantity($item),
                        ]);
                    }

                    return $order;
                });
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt >= 2) {
                    throw $e;
                }
            }
        }
    }
}
