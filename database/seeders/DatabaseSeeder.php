<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Item;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::factory()->create([
            'name' => 'Demo Staff',
            'email' => 'demo@kedaistock.test',
            'password' => 'kedaistock123',
        ]);

        $categories = collect([
            'Coffee' => 'Beans, cocoa and dry bar stock.',
            'Dairy' => 'Milk, butter and anything chilled.',
            'Bakery' => 'Fresh breads and sandwiches.',
            'Syrups' => 'Flavouring bottles for drinks.',
            'Packaging' => 'Cups, filters and takeaway supplies.',
        ])->mapWithKeys(fn (string $description, string $name) => [
            $name => Category::create(['name' => $name, 'description' => $description]),
        ]);

        $suppliers = collect([
            'Kedai Roasters' => ['Aiman Rahman', '03-7788 1200', 'orders@kedairoasters.test'],
            'FreshFarm Dairy' => ['Siti Nurhaliza', '03-5544 9080', 'delivery@freshfarm.test'],
            'Bakehouse Co' => ['Lim Wei Jie', '03-6622 3411', 'hello@bakehouse.test'],
            'PackRight' => ['Priya Nair', '03-8899 7712', 'sales@packright.test'],
            'SweetLine' => ['Daniel Tan', '03-3311 8899', 'orders@sweetline.test'],
        ])->mapWithKeys(fn (array $details, string $name) => [
            $name => Supplier::create([
                'name' => $name,
                'contact_name' => $details[0],
                'phone' => $details[1],
                'email' => $details[2],
            ]),
        ]);

        // name, category, supplier, unit, quantity, low level, expiry in days (null = no expiry)
        $items = [
            ['Espresso beans', 'Coffee', 'Kedai Roasters', 'kg', 8, 3, 30],
            ['House blend beans', 'Coffee', 'Kedai Roasters', 'kg', 5, 3, 45],
            ['Sugar', 'Coffee', 'Kedai Roasters', 'kg', 15, 5, 200],
            ['Cocoa powder', 'Coffee', 'Kedai Roasters', 'kg', 1.2, 1, 60],
            ['Whole milk', 'Dairy', 'FreshFarm Dairy', 'litre', 4, 6, 2],
            ['Oat milk', 'Dairy', 'FreshFarm Dairy', 'litre', 12, 4, 20],
            ['Butter', 'Dairy', 'FreshFarm Dairy', 'kg', 2.5, 1, -1],
            ['Butter croissant', 'Bakery', 'Bakehouse Co', 'pcs', 6, 10, 1],
            ['Sourdough loaf', 'Bakery', 'Bakehouse Co', 'pcs', 4, 3, 2],
            ['Chicken sandwich', 'Bakery', 'Bakehouse Co', 'pcs', 3, 5, 3],
            ['Vanilla syrup', 'Syrups', 'SweetLine', 'bottle', 1, 2, 90],
            ['Caramel syrup', 'Syrups', 'SweetLine', 'bottle', 3, 2, 120],
            ['Hazelnut syrup', 'Syrups', 'SweetLine', 'bottle', 2, 2, 60],
            ['Paper cups', 'Packaging', 'PackRight', 'pcs', 80, 100, null],
            ['Coffee filters', 'Packaging', 'PackRight', 'pcs', 40, 20, null],
        ];

        foreach ($items as [$name, $category, $supplier, $unit, $quantity, $lowLevel, $expiryDays]) {
            Item::create([
                'name' => $name,
                'category_id' => $categories[$category]->id,
                'supplier_id' => $suppliers[$supplier]->id,
                'unit' => $unit,
                'quantity' => $quantity,
                'low_stock_level' => $lowLevel,
                'expiry_date' => $expiryDays === null ? null : today()->addDays($expiryDays),
            ]);
        }

        // item, type, quantity, note, hours ago
        $movements = [
            ['Espresso beans', 'in', 5, 'Opening stock', 240],
            ['Espresso beans', 'out', 1.5, 'Morning service', 5],
            ['Espresso beans', 'in', 3, 'Top-up delivery', 30],
            ['Whole milk', 'in', 12, 'Delivery', 26],
            ['Whole milk', 'out', 8, 'Service', 3],
            ['Oat milk', 'in', 10, 'Delivery', 50],
            ['Oat milk', 'out', 2, 'Afternoon service', 2],
            ['Butter', 'in', 1, 'Delivery', 120],
            ['Butter', 'out', 0.5, 'Kitchen prep', 20],
            ['Butter croissant', 'out', 4, 'Morning batch', 4],
            ['Sourdough loaf', 'out', 1, 'Sold', 1],
            ['Chicken sandwich', 'out', 2, 'Lunch rush', 2],
            ['Vanilla syrup', 'out', 1, 'Bar use', 96],
            ['Caramel syrup', 'in', 3, 'Delivery', 140],
            ['Hazelnut syrup', 'in', 2, 'Delivery', 70],
            ['Sugar', 'in', 10, 'Delivery', 200],
            ['Cocoa powder', 'in', 2, 'Delivery', 150],
            ['Paper cups', 'in', 200, 'Monthly order', 168],
            ['Paper cups', 'out', 120, 'Service', 24],
            ['Coffee filters', 'out', 10, 'Bar use', 72],
        ];

        $rows = [];
        foreach ($movements as [$itemName, $type, $quantity, $note, $hoursAgo]) {
            $rows[] = [
                'item_id' => Item::where('name', $itemName)->value('id'),
                'user_id' => $user->id,
                'type' => $type,
                'quantity' => $quantity,
                'note' => $note,
                'created_at' => now()->subHours($hoursAgo),
                'updated_at' => now()->subHours($hoursAgo),
            ];
        }

        StockMovement::insert($rows);
    }
}
