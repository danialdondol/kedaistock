<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PurchaseOrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseOrderTest extends TestCase
{
    use RefreshDatabase;

    // Drafts are grouped into one order per supplier
    public function test_drafts_are_grouped_by_supplier(): void
    {
        [$dairy, $bakery, $user] = $this->suppliersAndUser();

        $this->lowItem('Milk', $dairy);
        $this->lowItem('Butter', $dairy);
        $this->lowItem('Croissant', $bakery);

        $result = $this->service()->generateDrafts($user->id);

        $this->assertSame(2, $result['created']);
        $this->assertSame(2, PurchaseOrder::where('supplier_id', $dairy->id)->count()
            + PurchaseOrder::where('supplier_id', $bakery->id)->count());
        $this->assertSame(3, \App\Models\PurchaseOrderItem::count());
    }

    // An item that is expiring and low is still ordered (status says expiring, not low)
    public function test_expiring_and_low_item_is_included(): void
    {
        [$dairy, , $user] = $this->suppliersAndUser();

        $item = Item::create([
            'name' => 'Whole milk', 'supplier_id' => $dairy->id, 'unit' => 'litre',
            'quantity' => 1, 'low_stock_level' => 5, 'expiry_date' => today()->addDays(3),
        ]);

        $this->assertSame('expiring', $item->status);

        $this->service()->generateDrafts($user->id);

        $this->assertTrue($item->purchaseOrderLines()->exists());
    }

    // An item already on an open order is skipped
    public function test_item_on_open_order_is_skipped(): void
    {
        [$dairy, , $user] = $this->suppliersAndUser();
        $item = $this->lowItem('Milk', $dairy);

        $this->service()->generateDrafts($user->id);
        $result = $this->service()->generateDrafts($user->id);

        $this->assertSame(0, $result['created']);
        $this->assertSame(1, $item->purchaseOrderLines()->count());
    }

    // An item without a supplier is skipped and reported
    public function test_item_without_supplier_is_reported(): void
    {
        [, , $user] = $this->suppliersAndUser();
        $this->lowItem('Mystery powder', null);

        $result = $this->service()->generateDrafts($user->id);

        $this->assertSame(0, $result['created']);
        $this->assertSame(['Mystery powder'], $result['without_supplier']->all());
    }

    // Suggested quantity: two times the low level minus stock, rounded up for pcs
    public function test_suggested_quantity_formula(): void
    {
        $service = $this->service();

        $litres = new Item(['unit' => 'litre', 'quantity' => 2, 'low_stock_level' => 5]);
        $this->assertSame(8.0, $service->suggestedQuantity($litres));

        $pieces = new Item(['unit' => 'pcs', 'quantity' => 3, 'low_stock_level' => 5]);
        $this->assertSame(7.0, $service->suggestedQuantity($pieces));
    }

    // Approve works only from Draft
    public function test_approve_only_from_draft(): void
    {
        [$dairy, , $user] = $this->suppliersAndUser();
        $this->lowItem('Milk', $dairy);
        $this->service()->generateDrafts($user->id);

        $order = PurchaseOrder::firstOrFail();
        $this->service()->approve($order, $user->id);
        $this->assertSame('Approved', $order->fresh()->status);

        $this->expectException(\DomainException::class);
        $this->service()->approve($order, $user->id);
    }

    // Receiving raises every item quantity and links the movements to the order
    public function test_receive_raises_stock_and_links_movements(): void
    {
        [$dairy, , $user] = $this->suppliersAndUser();
        $milk = $this->lowItem('Milk', $dairy);
        $butter = $this->lowItem('Butter', $dairy);

        $this->service()->generateDrafts($user->id);
        $order = PurchaseOrder::with('lines')->firstOrFail();
        $this->service()->approve($order, $user->id);

        $received = [];
        foreach ($order->lines as $line) {
            $received[$line->id] = (float) $line->quantity_ordered;
        }

        $this->service()->receive($order, $received, $user->id);

        // Suggested quantity is 2 * 5 - 1 = 9, so 1 + 9 = 10
        $this->assertSame('Received', $order->fresh()->status);
        $this->assertEquals(10, $milk->fresh()->quantity);
        $this->assertEquals(10, $butter->fresh()->quantity);
        $this->assertSame(2, $order->movements()->where('purchase_order_id', $order->id)->count());
    }

    // Receiving the same order twice does not double the stock
    public function test_receiving_twice_does_not_double_stock(): void
    {
        [$dairy, , $user] = $this->suppliersAndUser();
        $milk = $this->lowItem('Milk', $dairy);

        $this->service()->generateDrafts($user->id);
        $order = PurchaseOrder::with('lines')->firstOrFail();
        $this->service()->approve($order, $user->id);
        $this->service()->receive($order, [$order->lines->first()->id => 3], $user->id);

        $this->expectException(\DomainException::class);

        try {
            $this->service()->receive($order, [$order->lines->first()->id => 3], $user->id);
        } finally {
            // 1 + 3 from the first receive, unchanged by the second
            $this->assertEquals(4, $milk->fresh()->quantity);
        }
    }

    // The HTTP flow: generate, approve, receive
    public function test_http_generate_approve_receive(): void
    {
        [$dairy, , $user] = $this->suppliersAndUser();
        $milk = $this->lowItem('Milk', $dairy);

        $this->actingAs($user)->post(route('purchase-orders.generate'))->assertRedirect(route('purchase-orders.index'));

        $order = PurchaseOrder::with('lines')->firstOrFail();
        $this->actingAs($user)->get(route('purchase-orders.show', $order))->assertOk();
        $this->actingAs($user)->get(route('purchase-orders.pdf', $order))->assertOk();

        $this->actingAs($user)->post(route('purchase-orders.approve', $order))->assertRedirect();
        $this->assertSame('Approved', $order->fresh()->status);

        $this->actingAs($user)->get(route('purchase-orders.receive-form', $order))->assertOk();

        $this->actingAs($user)->post(route('purchase-orders.receive', $order), [
            'received' => [$order->lines->first()->id => 4],
        ])->assertRedirect();

        $this->assertSame('Received', $order->fresh()->status);
        $this->assertEquals($milk->fresh()->quantity, 5);
    }

    // Two suppliers and a user for each test
    private function suppliersAndUser(): array
    {
        return [
            Supplier::create(['name' => 'Dairy Co']),
            Supplier::create(['name' => 'Bakery Co']),
            User::factory()->create(),
        ];
    }

    // An item at its low level
    private function lowItem(string $name, ?Supplier $supplier): Item
    {
        return Item::create([
            'name' => $name,
            'supplier_id' => $supplier?->id,
            'unit' => 'litre',
            'quantity' => 1,
            'low_stock_level' => 5,
        ]);
    }

    private function service(): PurchaseOrderService
    {
        return app(PurchaseOrderService::class);
    }
}
