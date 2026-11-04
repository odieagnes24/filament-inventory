<?php

use App\Filament\Resources\StockMovementResource\Pages\CreateStockMovement;
use App\Filament\Resources\StockMovementResource\Pages\ListStockMovements;
use App\Models\LowStockAlert;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Filament::setCurrentPanel('admin');

    $this->actingAs(User::factory()->admin()->create());
});

it('lists stock movements', function () {
    $movements = StockMovement::factory()->count(3)->create();

    Livewire::test(ListStockMovements::class)
        ->assertOk()
        ->assertCanSeeTableRecords($movements);
});

it('shows stock-in quantities as positive and stock-out quantities as negative', function () {
    $stockIn = StockMovement::factory()->stockIn()->create(['quantity' => 8]);
    $stockOut = StockMovement::factory()->stockOut()->create(['quantity' => 5]);

    Livewire::test(ListStockMovements::class)
        ->assertTableColumnFormattedStateSet('quantity', '+8', $stockIn)
        ->assertTableColumnFormattedStateSet('quantity', '-5', $stockOut);
});

it('formats prices in Philippine pesos', function () {
    $movement = StockMovement::factory()->create(['price' => 1250.50]);

    Livewire::test(ListStockMovements::class)
        ->assertTableColumnFormattedStateSet('price', '₱1,250.50', $movement);
});

it('filters stock movements by type', function () {
    $stockIn = StockMovement::factory()->stockIn()->create();
    $stockOut = StockMovement::factory()->stockOut()->create();

    Livewire::test(ListStockMovements::class)
        ->filterTable('type', 'IN')
        ->assertCanSeeTableRecords([$stockIn])
        ->assertCanNotSeeTableRecords([$stockOut]);
});

it('searches stock movements by product name', function () {
    $product = Product::factory()->create(['name' => 'Steel Sheet']);
    $matching = StockMovement::factory()->create(['product_id' => $product->id]);
    $other = StockMovement::factory()->create([
        'product_id' => Product::factory()->create(['name' => 'Copper Wire'])->id,
    ]);

    Livewire::test(ListStockMovements::class)
        ->searchTable('Steel Sheet')
        ->assertCanSeeTableRecords([$matching])
        ->assertCanNotSeeTableRecords([$other]);
});

it('filters stock movements by lot number', function () {
    $matching = StockMovement::factory()->create(['lot_number' => 'LOT-ALPHA']);
    $other = StockMovement::factory()->create(['lot_number' => 'LOT-BETA']);

    Livewire::test(ListStockMovements::class)
        ->filterTable('lot_number', ['lot_number' => 'LOT-ALPHA'])
        ->assertCanSeeTableRecords([$matching])
        ->assertCanNotSeeTableRecords([$other]);
});

it('records a stock-in movement and increases the product quantity', function () {
    $product = Product::factory()->create(['quantity' => 10]);

    Livewire::test(CreateStockMovement::class)
        ->fillForm([
            'product_id' => $product->id,
            'type' => 'IN',
            'quantity' => 5,
            'price' => 12.50,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $movement = StockMovement::sole();

    expect($product->refresh()->quantity)->toBe(15)
        ->and($movement->product_id)->toBe($product->id)
        ->and($movement->type)->toBe('IN')
        ->and($movement->quantity)->toBe(5)
        ->and($movement->user_id)->toBe(auth()->id());
});

it('records a stock-out movement and decreases the product quantity', function () {
    $product = Product::factory()->create(['quantity' => 10]);

    Livewire::test(CreateStockMovement::class)
        ->fillForm([
            'product_id' => $product->id,
            'type' => 'OUT',
            'quantity' => 4,
            'price' => 8.75,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect($product->refresh()->quantity)->toBe(6);
});

it('rejects a stock-out movement that exceeds the stock on hand', function () {
    $product = Product::factory()->create(['quantity' => 3]);

    Livewire::test(CreateStockMovement::class)
        ->fillForm([
            'product_id' => $product->id,
            'type' => 'OUT',
            'quantity' => 5,
            'price' => 8.75,
        ])
        ->call('create')
        ->assertHasFormErrors(['quantity' => 'max']);

    expect($product->refresh()->quantity)->toBe(3)
        ->and(StockMovement::count())->toBe(0);
});

it('prefills the price from the selected product', function () {
    $product = Product::factory()->create(['unit_price' => 42.50]);

    Livewire::test(CreateStockMovement::class)
        ->fillForm(['product_id' => $product->id])
        ->assertSchemaStateSet(['price' => '42.50']);
});

it('raises a low stock alert when a stock-out movement reaches the reorder level', function () {
    $product = Product::factory()->create(['quantity' => 12, 'reorder_level' => 10]);

    Livewire::test(CreateStockMovement::class)
        ->fillForm([
            'product_id' => $product->id,
            'type' => 'OUT',
            'quantity' => 3,
            'price' => 5,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect($product->refresh()->quantity)->toBe(9)
        ->and(LowStockAlert::query()->whereNull('resolved_at')->count())->toBe(1);
});

it('resolves the low stock alert when a stock-in movement restores stock', function () {
    $product = Product::factory()->create(['quantity' => 2, 'reorder_level' => 10]);
    $product->syncLowStockAlert();

    expect(LowStockAlert::sole()->isUnresolved())->toBeTrue();

    Livewire::test(CreateStockMovement::class)
        ->fillForm([
            'product_id' => $product->id,
            'type' => 'IN',
            'quantity' => 20,
            'price' => 5,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(LowStockAlert::sole()->isUnresolved())->toBeFalse();
});

it('deleting a stock-in movement reverses its quantity', function () {
    $product = Product::factory()->create(['quantity' => 10, 'reorder_level' => 1]);
    $movement = StockMovement::factory()->stockIn()->create([
        'product_id' => $product->id,
        'quantity' => 4,
    ]);

    Livewire::test(ListStockMovements::class)
        ->callAction(TestAction::make('delete')->table($movement))
        ->assertNotified('Stock movement deleted');

    expect($product->refresh()->quantity)->toBe(6)
        ->and(StockMovement::count())->toBe(0);
});

it('deleting a stock-out movement restores its quantity', function () {
    $product = Product::factory()->create(['quantity' => 10, 'reorder_level' => 1]);
    $movement = StockMovement::factory()->stockOut()->create([
        'product_id' => $product->id,
        'quantity' => 4,
    ]);

    Livewire::test(ListStockMovements::class)
        ->callAction(TestAction::make('delete')->table($movement))
        ->assertNotified('Stock movement deleted');

    expect($product->refresh()->quantity)->toBe(14)
        ->and(StockMovement::count())->toBe(0);
});

it('refuses to delete a stock-in movement that would push stock negative', function () {
    $product = Product::factory()->create(['quantity' => 2, 'reorder_level' => 1]);
    $movement = StockMovement::factory()->stockIn()->create([
        'product_id' => $product->id,
        'quantity' => 4,
    ]);

    Livewire::test(ListStockMovements::class)
        ->callAction(TestAction::make('delete')->table($movement))
        ->assertNotified('Cannot delete this movement');

    expect($product->refresh()->quantity)->toBe(2)
        ->and(StockMovement::count())->toBe(1);
});
