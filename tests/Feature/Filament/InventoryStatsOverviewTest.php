<?php

use App\Filament\Widgets\InventoryStatsOverview;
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

it('summarises inventory counts and value on the dashboard', function () {
    Product::factory()->create([
        'quantity' => 2,
        'reorder_level' => 10,
        'unit_price' => 10,
        'expiry_date' => now()->addDays(5),
    ]);

    Product::factory()->create([
        'quantity' => 50,
        'reorder_level' => 10,
        'unit_price' => 2,
        'expiry_date' => now()->addDays(90),
    ]);

    Livewire::test(InventoryStatsOverview::class)
        ->assertOk()
        ->assertSee('Products')
        ->assertSee('Low stock')
        ->assertSee('Expiring soon')
        ->assertSee('Stock value')
        ->assertSee('₱120.00');
});
