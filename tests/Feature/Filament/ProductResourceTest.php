<?php

use App\Filament\Resources\ProductResource\Pages\CreateProduct;
use App\Filament\Resources\ProductResource\Pages\EditProduct;
use App\Filament\Resources\ProductResource\Pages\ListProducts;
use App\Models\Category;
use App\Models\LowStockAlert;
use App\Models\Product;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Filament::setCurrentPanel('admin');

    $this->actingAs(User::factory()->admin()->create());
});

it('lists products', function () {
    $products = Product::factory()->count(3)->create();

    Livewire::test(ListProducts::class)
        ->assertOk()
        ->assertCanSeeTableRecords($products);
});

it('creates a product', function () {
    $category = Category::factory()->create();

    Livewire::test(CreateProduct::class)
        ->fillForm([
            'category_id' => $category->id,
            'name' => 'Wireless Mouse',
            'sku' => 'WM-001',
            'quantity' => 12,
            'reorder_level' => 3,
            'unit_price' => 24.99,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $product = Product::firstWhere('sku', 'WM-001');

    expect($product)->not->toBeNull()
        ->and($product->name)->toBe('Wireless Mouse')
        ->and($product->quantity)->toBe(12);
});

it('validates the required product fields', function () {
    Livewire::test(CreateProduct::class)
        ->fillForm([
            'name' => null,
            'sku' => null,
            'unit_price' => null,
        ])
        ->call('create')
        ->assertHasFormErrors([
            'name' => 'required',
            'sku' => 'required',
            'unit_price' => 'required',
        ]);
});

it('keeps the current sku when editing a product', function () {
    $product = Product::factory()->create(['sku' => 'UNIQ-001']);

    Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
        ->fillForm(['name' => 'Renamed product'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($product->refresh()->name)->toBe('Renamed product');
});

it('shows the record title in the edit page heading', function () {
    $product = Product::factory()->create(['name' => 'Laptop Stand']);

    Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
        ->assertOk()
        ->assertSee('Edit Laptop Stand')
        ->assertDontSee('Edit Products');
});

it('filters products that are at or below their reorder level', function () {
    $lowStock = Product::factory()->create(['quantity' => 5, 'reorder_level' => 10]);
    $healthy = Product::factory()->create(['quantity' => 50, 'reorder_level' => 10]);

    Livewire::test(ListProducts::class)
        ->filterTable('low_stock')
        ->assertCanSeeTableRecords([$lowStock])
        ->assertCanNotSeeTableRecords([$healthy]);
});

it('raises a low stock alert when a product is created below its reorder level', function () {
    $category = Category::factory()->create();

    Livewire::test(CreateProduct::class)
        ->fillForm([
            'category_id' => $category->id,
            'name' => 'Safety Gloves',
            'sku' => 'SG-001',
            'quantity' => 2,
            'reorder_level' => 10,
            'unit_price' => 8.50,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(LowStockAlert::query()->whereNull('resolved_at')->count())->toBe(1);
});

it('resolves the low stock alert when a product is restocked through the edit page', function () {
    $product = Product::factory()->create(['quantity' => 2, 'reorder_level' => 10]);
    $product->syncLowStockAlert();

    Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
        ->fillForm(['quantity' => 40])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(LowStockAlert::sole()->isUnresolved())->toBeFalse();
});
