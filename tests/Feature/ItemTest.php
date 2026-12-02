<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ItemTest extends TestCase
{
    use RefreshDatabase;

    // Guests cannot see the stock list
    public function test_guest_cannot_view_items(): void
    {
        $this->get('/items')->assertRedirect('/login');
    }

    // A logged-in user can add an item
    public function test_user_can_create_an_item(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/items', [
            'name' => 'Milk',
            'unit' => 'litre',
            'quantity' => 5,
            'low_stock_level' => 2,
            'expiry_date' => now()->addDays(10)->toDateString(),
        ])->assertRedirect(route('items.index'));

        $this->assertDatabaseHas('items', ['name' => 'Milk', 'quantity' => 5]);
    }

    // Quantity at or below the low level means "low"
    public function test_low_stock_status(): void
    {
        $item = new Item(['quantity' => 1, 'low_stock_level' => 2]);

        $this->assertSame('low', $item->status);
    }

    // An expiry date in the past means "expired"
    public function test_expired_status(): void
    {
        $item = new Item([
            'quantity' => 10,
            'low_stock_level' => 2,
            'expiry_date' => now()->subDay(),
        ]);

        $this->assertSame('expired', $item->status);
    }
}
