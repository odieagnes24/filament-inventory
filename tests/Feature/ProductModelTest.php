<?php

use App\Models\LowStockAlert;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('considers a product low on stock at or below the reorder level', function () {
    expect(Product::factory()->make(['quantity' => 5, 'reorder_level' => 5])->isLowStock())->toBeTrue()
        ->and(Product::factory()->make(['quantity' => 4, 'reorder_level' => 5])->isLowStock())->toBeTrue()
        ->and(Product::factory()->make(['quantity' => 6, 'reorder_level' => 5])->isLowStock())->toBeFalse();
});

it('scopes products that are low on stock', function () {
    $low = Product::factory()->create(['quantity' => 2, 'reorder_level' => 10]);
    $exact = Product::factory()->create(['quantity' => 10, 'reorder_level' => 10]);
    $healthy = Product::factory()->create(['quantity' => 11, 'reorder_level' => 10]);

    expect(Product::query()->lowStock()->pluck('id')->all())
        ->toEqualCanonicalizing([$low->id, $exact->id])
        ->not->toContain($healthy->id);
});

it('does not treat already expired products as expiring soon', function () {
    $expired = Product::factory()->make(['expiry_date' => now()->subDay()]);

    expect($expired->isExpiringSoon())->toBeFalse();
});

it('treats products expiring within the window as expiring soon', function () {
    expect(Product::factory()->make(['expiry_date' => now()])->isExpiringSoon())->toBeTrue()
        ->and(Product::factory()->make(['expiry_date' => now()->addDays(30)])->isExpiringSoon())->toBeTrue()
        ->and(Product::factory()->make(['expiry_date' => now()->addDays(31)])->isExpiringSoon())->toBeFalse()
        ->and(Product::factory()->make(['expiry_date' => null])->isExpiringSoon())->toBeFalse();
});

it('honours a custom expiry window', function () {
    $product = Product::factory()->make(['expiry_date' => now()->addDays(10)]);

    expect($product->isExpiringSoon(7))->toBeFalse()
        ->and($product->isExpiringSoon(10))->toBeTrue();
});

it('scopes products expiring soon without including expired stock', function () {
    $expired = Product::factory()->create(['expiry_date' => now()->subDay()]);
    $soon = Product::factory()->create(['expiry_date' => now()->addDays(5)]);
    $later = Product::factory()->create(['expiry_date' => now()->addDays(60)]);
    $never = Product::factory()->create(['expiry_date' => null]);

    expect(Product::query()->expiringSoon()->pluck('id')->all())
        ->toEqual([$soon->id])
        ->not->toContain($expired->id)
        ->not->toContain($later->id)
        ->not->toContain($never->id);
});

it('calculates the stock value from quantity and unit price', function () {
    $product = Product::factory()->make(['quantity' => 7, 'unit_price' => 12.50]);

    expect($product->stockValue())->toBe(87.5);
});

it('raises a low stock alert when the product drops to the reorder level', function () {
    $product = Product::factory()->create([
        'quantity' => 4,
        'reorder_level' => 10,
        'lot_number' => 'LOT-LOW',
    ]);

    $product->syncLowStockAlert();

    $alert = LowStockAlert::sole();

    expect($alert->product_id)->toBe($product->id)
        ->and($alert->quantity)->toBe(4)
        ->and($alert->reorder_level)->toBe(10)
        ->and($alert->batch_lot)->toBe('LOT-LOW')
        ->and($alert->isUnresolved())->toBeTrue();
});

it('keeps a single unresolved alert per product while stock stays low', function () {
    $product = Product::factory()->create(['quantity' => 4, 'reorder_level' => 10]);

    $product->syncLowStockAlert();
    $product->update(['quantity' => 1]);
    $product->syncLowStockAlert();

    expect(LowStockAlert::count())->toBe(1)
        ->and(LowStockAlert::sole()->quantity)->toBe(1);
});

it('resolves an unresolved alert once stock recovers', function () {
    $product = Product::factory()->create(['quantity' => 4, 'reorder_level' => 10]);

    $product->syncLowStockAlert();
    $product->update(['quantity' => 50]);
    $product->syncLowStockAlert();

    expect(LowStockAlert::sole()->isUnresolved())->toBeFalse()
        ->and(LowStockAlert::sole()->resolved_at)->not->toBeNull();
});

it('does not create an alert while stock is healthy', function () {
    $product = Product::factory()->create(['quantity' => 50, 'reorder_level' => 10]);

    $product->syncLowStockAlert();

    expect(LowStockAlert::count())->toBe(0);
});
