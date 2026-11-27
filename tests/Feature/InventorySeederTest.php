<?php

use App\Models\Category;
use App\Models\LowStockAlert;
use App\Models\Product;
use Database\Seeders\InventorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('creates low stock alerts for products at or below the reorder level', function () {
    $this->seed(InventorySeeder::class);

    expect(Category::count())->toBe(4)
        ->and(Product::count())->toBe(6)
        ->and(LowStockAlert::count())->toBe(1);

    $alert = LowStockAlert::sole();

    expect($alert->product->quantity)->toBeLessThanOrEqual($alert->product->reorder_level);
});
