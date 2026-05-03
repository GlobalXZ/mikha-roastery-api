<?php
namespace Database\Seeders;
use App\Models\Outlet;
use App\Models\User;
use App\Models\Category;
use App\Models\Product;
use App\Models\Stock;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder {
    public function run(): void {
        // Outlet
        $outlet = Outlet::create([
            'id' => Str::uuid(),
            'name' => 'Mikha Roastery',
            'address' => 'Bandung, Jawa Barat',
            'email' => 'hello@mikharoastery.com',
            'is_active' => true,
        ]);

        // Users
        $users = [
            ['name' => 'Budi Santoso', 'email' => 'owner@mikha.com', 'role' => 'owner'],
            ['name' => 'Sari Dewi', 'email' => 'manager@mikha.com', 'role' => 'manager'],
            ['name' => 'Rini Wulandari', 'email' => 'kasir@mikha.com', 'role' => 'kasir'],
            ['name' => 'Deni Pratama', 'email' => 'admin@mikha.com', 'role' => 'admin'],
        ];

        $passwords = ['owner' => 'owner123', 'manager' => 'manager123', 'kasir' => 'kasir123', 'admin' => 'admin123'];

        foreach ($users as $u) {
            User::create([
                'id' => Str::uuid(),
                'outlet_id' => $outlet->id,
                'name' => $u['name'],
                'email' => $u['email'],
                'password' => Hash::make($passwords[$u['role']]),
                'pin' => Hash::make('1234'),
                'role' => $u['role'],
                'is_active' => true,
            ]);
        }

        // Categories
        $categories = [
            ['name' => 'Espresso', 'icon' => 'coffee'],
            ['name' => 'Manual Brew', 'icon' => 'droplets'],
            ['name' => 'Non Kopi', 'icon' => 'cup-soda'],
            ['name' => 'Makanan', 'icon' => 'utensils'],
            ['name' => 'Beans', 'icon' => 'package'],
        ];

        $categoryIds = [];
        foreach ($categories as $i => $c) {
            $cat = Category::create([
                'id' => Str::uuid(),
                'outlet_id' => $outlet->id,
                'name' => $c['name'],
                'icon' => $c['icon'],
                'sort_order' => $i + 1,
                'is_active' => true,
            ]);
            $categoryIds[$c['name']] = $cat->id;
        }

        // Products
        $products = [
            ['name' => 'Espresso', 'price' => 22000, 'cat' => 'Espresso', 'emoji' => '☕'],
            ['name' => 'Americano', 'price' => 27000, 'cat' => 'Espresso', 'emoji' => '🖤'],
            ['name' => 'Cappuccino', 'price' => 32000, 'cat' => 'Espresso', 'emoji' => '🍵'],
            ['name' => 'Latte', 'price' => 35000, 'cat' => 'Espresso', 'emoji' => '🥛'],
            ['name' => 'Flat White', 'price' => 35000, 'cat' => 'Espresso', 'emoji' => '☁️'],
            ['name' => 'V60 Pour Over', 'price' => 38000, 'cat' => 'Manual Brew', 'emoji' => '⬡'],
            ['name' => 'Aeropress', 'price' => 35000, 'cat' => 'Manual Brew', 'emoji' => '◎'],
            ['name' => 'Chocolate', 'price' => 28000, 'cat' => 'Non Kopi', 'emoji' => '🍫'],
            ['name' => 'Matcha Latte', 'price' => 33000, 'cat' => 'Non Kopi', 'emoji' => '🍃'],
            ['name' => 'Croissant', 'price' => 24000, 'cat' => 'Makanan', 'emoji' => '🥐'],
            ['name' => 'Banana Bread', 'price' => 26000, 'cat' => 'Makanan', 'emoji' => '🍞'],
            ['name' => 'Cikajang Natural 100g', 'price' => 120000, 'cat' => 'Beans', 'emoji' => '☕'],
        ];

        foreach ($products as $p) {
            $product = Product::create([
                'id' => Str::uuid(),
                'outlet_id' => $outlet->id,
                'category_id' => $categoryIds[$p['cat']],
                'name' => $p['name'],
                'base_price' => $p['price'],
                'image_emoji' => $p['emoji'],
                'is_active' => true,
                'track_stock' => true,
            ]);

            Stock::create([
                'id' => Str::uuid(),
                'outlet_id' => $outlet->id,
                'product_id' => $product->id,
                'quantity' => rand(10, 50),
                'unit' => 'pcs',
                'low_stock_threshold' => 5,
            ]);
        }

        echo "✅ Seeder selesai!\n";
        echo "Email: owner@mikha.com | Password: owner123\n";
    }
}
