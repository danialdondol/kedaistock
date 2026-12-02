<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    // Stock in adds to the item quantity
    public function test_stock_in_increases_quantity(): void
    {
        $user = User::factory()->create();
        $item = Item::create([
            'name' => 'Milk', 'unit' => 'litre', 'quantity' => 5, 'low_stock_level' => 2,
        ]);

        $this->actingAs($user)->post('/stock', [
            'item_id' => $item->id,
            'type' => 'in',
            'quantity' => 3,
            'note' => 'Delivery',
        ])->assertRedirect(route('stock.index'));

        $this->assertEquals(8, $item->fresh()->quantity);
        $this->assertDatabaseHas('stock_movements', [
            'item_id' => $item->id, 'type' => 'in', 'quantity' => 3, 'user_id' => $user->id,
        ]);
    }

    // Stock out cannot take the quantity below zero
    public function test_stock_out_cannot_go_negative(): void
    {
        $user = User::factory()->create();
        $item = Item::create([
            'name' => 'Milk', 'unit' => 'litre', 'quantity' => 2, 'low_stock_level' => 1,
        ]);

        $this->actingAs($user)->from('/stock')->post('/stock', [
            'item_id' => $item->id,
            'type' => 'out',
            'quantity' => 5,
        ])->assertRedirect('/stock')->assertSessionHasErrors('quantity');

        $this->assertEquals(2, $item->fresh()->quantity);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    // Category CRUD works and items can belong to one
    public function test_category_can_be_created_and_assigned(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/categories', [
            'name' => 'Dairy',
            'description' => 'Chilled goods',
        ])->assertRedirect(route('categories.index'));

        $category = Category::where('name', 'Dairy')->firstOrFail();
        $supplier = Supplier::create(['name' => 'FreshFarm']);

        $item = Item::create([
            'name' => 'Milk', 'unit' => 'litre', 'quantity' => 5, 'low_stock_level' => 2,
            'category_id' => $category->id, 'supplier_id' => $supplier->id,
        ]);

        $this->assertSame('Dairy', $item->category->name);
        $this->assertSame('FreshFarm', $item->supplier->name);
    }

    // Deleting a category leaves its items uncategorised
    public function test_deleting_a_category_keeps_its_items(): void
    {
        $user = User::factory()->create();
        $category = Category::create(['name' => 'Dairy']);
        $item = Item::create([
            'name' => 'Milk', 'unit' => 'litre', 'quantity' => 5, 'low_stock_level' => 2,
            'category_id' => $category->id,
        ]);

        $this->actingAs($user)->delete('/categories/'.$category->id)
            ->assertRedirect(route('categories.index'));

        $this->assertNull($item->fresh()->category_id);
    }
}
