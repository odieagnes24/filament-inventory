<?php

use App\Filament\Resources\ProductResource\Pages\EditProduct;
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

it('persists the batch tracking fields when editing a product', function () {
    $product = Product::factory()->create([
        'lot_number' => null,
        'expiry_date' => null,
        'batch_quantity' => null,
    ]);

    Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
        ->fillForm([
            'lot_number' => 'LOT-TEST-001',
            'expiry_date' => '2027-01-31',
            'batch_quantity' => 250,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($product->refresh())
        ->lot_number->toBe('LOT-TEST-001')
        ->batch_quantity->toBe(250)
        ->expiry_date->toDateString()->toBe('2027-01-31');
});
