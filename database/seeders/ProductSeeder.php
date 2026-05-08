<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            ['sku' => 'LAPTOP-001', 'name' => 'Gaming Laptop Pro', 'description' => 'High performance gaming laptop', 'price' => 1299.99, 'stock_quantity' => 10, 'is_active' => true],
            ['sku' => 'PHONE-001', 'name' => 'Smartphone X12', 'description' => 'Latest flagship smartphone', 'price' => 699.99, 'stock_quantity' => 25, 'is_active' => true],
            ['sku' => 'TABLET-001', 'name' => 'Tablet Pro 11', 'description' => 'Professional tablet for creatives', 'price' => 499.99, 'stock_quantity' => 15, 'is_active' => true],
            ['sku' => 'HEADSET-001', 'name' => 'Wireless Headset', 'description' => 'Noise cancelling headset', 'price' => 149.99, 'stock_quantity' => 50, 'is_active' => true],
            ['sku' => 'MOUSE-001', 'name' => 'Ergonomic Mouse', 'description' => 'Wireless ergonomic mouse', 'price' => 59.99, 'stock_quantity' => 100, 'is_active' => true],
            ['sku' => 'KB-001', 'name' => 'Mechanical Keyboard', 'description' => 'RGB mechanical keyboard', 'price' => 89.99, 'stock_quantity' => 30, 'is_active' => true],
            ['sku' => 'MONITOR-001', 'name' => '4K Monitor 27"', 'description' => '4K UHD display', 'price' => 399.99, 'stock_quantity' => 8, 'is_active' => true],
            ['sku' => 'WEBCAM-001', 'name' => 'HD Webcam', 'description' => '1080p webcam with mic', 'price' => 79.99, 'stock_quantity' => 0, 'is_active' => true],
            ['sku' => 'DOCK-001', 'name' => 'USB-C Docking Station', 'description' => '12-in-1 docking station', 'price' => 129.99, 'stock_quantity' => 20, 'is_active' => true],
            ['sku' => 'LEGACY-001', 'name' => 'Old Printer', 'description' => 'Discontinued printer', 'price' => 49.99, 'stock_quantity' => 5, 'is_active' => false],
        ];

        $now = now();
        foreach ($products as &$p) {
            $p['created_at'] = $now;
            $p['updated_at'] = $now;
        }

        DB::table('products')->insert($products);
    }
}
