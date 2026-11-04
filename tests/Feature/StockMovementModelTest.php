<?php

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('scopes stock-in and stock-out movements', function () {
    $stockIn = StockMovement::factory()->stockIn()->create();
    $stockOut = StockMovement::factory()->stockOut()->create();

    expect(StockMovement::query()->in()->pluck('id')->all())->toBe([$stockIn->id])
        ->and(StockMovement::query()->out()->pluck('id')->all())->toBe([$stockOut->id]);
});

it('scopes movements by user', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    $matching = StockMovement::factory()->create(['user_id' => $user->id]);
    $different = StockMovement::factory()->create(['user_id' => $other->id]);

    expect(StockMovement::query()->byUser($user->id)->pluck('id')->all())
        ->toBe([$matching->id])
        ->not->toContain($different->id);
});

it('scopes movements by lot number', function () {
    $matching = StockMovement::factory()->create(['lot_number' => 'LOT-A']);
    $different = StockMovement::factory()->create(['lot_number' => 'LOT-B']);

    expect(StockMovement::query()->forLot('LOT-A')->pluck('id')->all())
        ->toBe([$matching->id])
        ->not->toContain($different->id);
});

it('exposes the product and user relationships', function () {
    $product = Product::factory()->create();
    $user = User::factory()->create();
    $movement = StockMovement::factory()->create([
        'product_id' => $product->id,
        'user_id' => $user->id,
    ]);

    expect($movement->product->is($product))->toBeTrue()
        ->and($movement->user->is($user))->toBeTrue()
        ->and($product->movements()->count())->toBe(1)
        ->and($product->movementsIn()->count())->toBe($movement->type === 'IN' ? 1 : 0)
        ->and($product->movementsOut()->count())->toBe($movement->type === 'OUT' ? 1 : 0);
});
