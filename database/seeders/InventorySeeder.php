<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\LowStockAlert;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Seeder;

class InventorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create categories
        $categories = [
            ['name' => 'Electronics', 'slug' => 'electronics', 'description' => 'Electronic devices and accessories'],
            ['name' => 'Office Supplies', 'slug' => 'office-supplies', 'description' => 'Office and stationery items'],
            ['name' => 'Raw Materials', 'slug' => 'raw-materials', 'description' => 'Raw materials for production'],
            ['name' => 'Packaging', 'slug' => 'packaging', 'description' => 'Packaging materials'],
        ];

        foreach ($categories as $categoryData) {
            Category::create($categoryData);
        }

        // Create products
        $products = [
            [
                'category_id' => 1,
                'name' => 'Laptop Stand',
                'sku' => 'ELEC-001',
                'quantity' => 50,
                'reorder_level' => 10,
                'unit_price' => 45.99,
                'description' => 'Adjustable laptop stand for ergonomic workspace',
                'lot_number' => 'LOT-001',
                'expiry_date' => null,
                'batch_quantity' => 100,
            ],
            [
                'category_id' => 1,
                'name' => 'USB-C Hub',
                'sku' => 'ELEC-002',
                'quantity' => 25,
                'reorder_level' => 15,
                'unit_price' => 29.99,
                'description' => '7-in-1 USB-C hub with HDMI and card reader',
                'lot_number' => 'LOT-002',
                'expiry_date' => null,
                'batch_quantity' => 50,
            ],
            [
                'category_id' => 2,
                'name' => 'A4 Paper Ream',
                'sku' => 'OFF-001',
                'quantity' => 100,
                'reorder_level' => 20,
                'unit_price' => 12.50,
                'description' => '500 sheets A4 paper, 80gsm',
                'lot_number' => 'LOT-003',
                'expiry_date' => null,
                'batch_quantity' => 200,
            ],
            [
                'category_id' => 2,
                'name' => 'Ballpoint Pens',
                'sku' => 'OFF-002',
                'quantity' => 8,
                'reorder_level' => 20,
                'unit_price' => 5.99,
                'description' => 'Blue ink ballpoint pens, pack of 12',
                'lot_number' => 'LOT-004',
                'expiry_date' => null,
                'batch_quantity' => 100,
            ],
            [
                'category_id' => 3,
                'name' => 'Steel Sheet',
                'sku' => 'RAW-001',
                'quantity' => 150,
                'reorder_level' => 30,
                'unit_price' => 150.00,
                'description' => 'Steel sheet for manufacturing',
                'lot_number' => 'LOT-005',
                'expiry_date' => null,
                'batch_quantity' => 500,
            ],
            [
                'category_id' => 4,
                'name' => 'Cardboard Boxes',
                'sku' => 'PKG-001',
                'quantity' => 200,
                'reorder_level' => 50,
                'unit_price' => 8.75,
                'description' => 'Corrugated cardboard boxes, various sizes',
                'lot_number' => 'LOT-006',
                'expiry_date' => null,
                'batch_quantity' => 1000,
            ],
        ];

        foreach ($products as $productData) {
            Product::create($productData);
        }

        // Create low stock alerts for products with quantity <= reorder level
        $lowStockProducts = Product::whereColumn('quantity', '<=', 'reorder_level')->get();
        foreach ($lowStockProducts as $product) {
            LowStockAlert::create([
                'product_id' => $product->id,
                'quantity' => $product->quantity,
                'reorder_level' => $product->reorder_level,
                'batch_lot' => $product->lot_number,
            ]);
        }

        // Create a Filament user for testing
        User::create([
            'name' => 'Inventory Manager',
            'email' => 'manager@inventory.local',
            'password' => bcrypt('password'),
            'email_verified_at' => now(),
            'is_admin' => true,
        ]);

        // Create some stock movements
        $user = User::first();
        $movements = [
            [
                'product_id' => 1,
                'type' => 'IN',
                'quantity' => 100,
                'price' => 45.99,
                'reference_number' => 'REF-IN-001',
                'user_id' => $user?->id,
                'notes' => 'Initial stock-in from supplier',
                'lot_number' => 'LOT-001',
            ],
            [
                'product_id' => 1,
                'type' => 'OUT',
                'quantity' => 50,
                'price' => 45.99,
                'reference_number' => 'REF-OUT-001',
                'user_id' => $user?->id,
                'notes' => 'Stock-out for order #1234',
                'lot_number' => 'LOT-001',
            ],
            [
                'product_id' => 4,
                'type' => 'OUT',
                'quantity' => 92,
                'price' => 5.99,
                'reference_number' => 'REF-OUT-002',
                'user_id' => $user?->id,
                'notes' => 'Stock-out - urgent order',
                'lot_number' => 'LOT-004',
            ],
        ];

        foreach ($movements as $movementData) {
            StockMovement::create($movementData);
        }
    }
}
