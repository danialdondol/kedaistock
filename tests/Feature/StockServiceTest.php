<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StockServiceTest extends TestCase
{
    use RefreshDatabase;

    // Stock in raises the item quantity
    public function test_in_raises_quantity(): void
    {
        $item = $this->makeItem(quantity: 5);
        $service = app(StockService::class);

        $movement = $service->record([
            'item_id' => $item->id,
            'type' => 'in',
            'quantity' => 3,
            'note' => 'Delivery',
        ], null);

        $this->assertEquals(8, $item->fresh()->quantity);
        $this->assertNull($movement->user_id);
        $this->assertSame('in', $movement->type);
    }

    // Stock out lowers the item quantity
    public function test_out_lowers_quantity(): void
    {
        $item = $this->makeItem(quantity: 5);
        $service = app(StockService::class);

        $service->record(['item_id' => $item->id, 'type' => 'out', 'quantity' => 2], null);

        $this->assertEquals(3, $item->fresh()->quantity);
    }

    // Stock out larger than the stock throws and changes nothing
    public function test_out_larger_than_stock_changes_nothing(): void
    {
        $item = $this->makeItem(quantity: 2);
        $service = app(StockService::class);

        try {
            $service->record(['item_id' => $item->id, 'type' => 'out', 'quantity' => 5], null);
            $this->fail('Expected a ValidationException.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('quantity', $e->errors());
        }

        $this->assertEquals(2, $item->fresh()->quantity);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    // A failed movement inside an outer transaction rolls the earlier one back too
    public function test_outer_transaction_rolls_back_first_movement(): void
    {
        $item = $this->makeItem(quantity: 2);
        $service = app(StockService::class);

        try {
            DB::transaction(function () use ($service, $item) {
                $service->record(['item_id' => $item->id, 'type' => 'in', 'quantity' => 10], null);
                $service->record(['item_id' => $item->id, 'type' => 'out', 'quantity' => 50], null);
            });
            $this->fail('Expected a ValidationException.');
        } catch (ValidationException $e) {
            // expected
        }

        $this->assertEquals(2, $item->fresh()->quantity);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    // The filter scope narrows by item
    public function test_filter_scope_by_item(): void
    {
        $milk = $this->makeItem(quantity: 5, name: 'Milk');
        $sugar = $this->makeItem(quantity: 5, name: 'Sugar');
        $service = app(StockService::class);

        $service->record(['item_id' => $milk->id, 'type' => 'in', 'quantity' => 1], null);
        $service->record(['item_id' => $sugar->id, 'type' => 'in', 'quantity' => 1], null);

        $this->assertSame(1, \App\Models\StockMovement::filter(['item' => $milk->id])->count());
        $this->assertSame(2, \App\Models\StockMovement::filter(['item' => null])->count());
    }

    // Create a test item with sensible defaults
    private function makeItem(float $quantity, string $name = 'Milk'): Item
    {
        return Item::create([
            'name' => $name,
            'unit' => 'litre',
            'quantity' => $quantity,
            'low_stock_level' => 1,
        ]);
    }
}
