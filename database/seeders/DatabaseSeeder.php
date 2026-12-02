<?php

namespace Database\Seeders;

use App\Models\Item;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Demo Staff',
            'email' => 'demo@kedaistock.test',
            'password' => 'kedaistock123',
        ]);

        $items = [
            ['Espresso beans', 'kg', 8, 3, today()->addDays(30)],
            ['Whole milk', 'litre', 4, 6, today()->addDays(2)],
            ['Oat milk', 'litre', 12, 4, today()->addDays(20)],
            ['Vanilla syrup', 'bottle', 1, 2, today()->addDays(90)],
            ['Caramel syrup', 'bottle', 3, 2, today()->addDays(120)],
            ['Butter croissant', 'pcs', 6, 10, today()->addDay()],
            ['Butter', 'kg', 2.5, 1, today()->subDay()],
            ['Sugar', 'kg', 15, 5, today()->addDays(200)],
            ['Cocoa powder', 'kg', 1.2, 1, today()->addDays(60)],
            ['Paper cups', 'pcs', 80, 100, null],
            ['Coffee filters', 'pcs', 40, 20, null],
            ['Chicken sandwich', 'pcs', 3, 5, today()->addDays(3)],
        ];

        foreach ($items as [$name, $unit, $quantity, $lowStockLevel, $expiryDate]) {
            Item::create([
                'name' => $name,
                'unit' => $unit,
                'quantity' => $quantity,
                'low_stock_level' => $lowStockLevel,
                'expiry_date' => $expiryDate,
            ]);
        }
    }
}
