<?php

use App\Filament\Resources\LowStockAlertResource;
use App\Filament\Resources\LowStockAlertResource\Pages\ListLowStockAlerts;
use App\Models\LowStockAlert;
use App\Models\Product;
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

it('lists low stock alerts with their product', function () {
    $product = Product::factory()->create(['name' => 'Copper Wire']);
    $alert = LowStockAlert::factory()->unresolved()->create(['product_id' => $product->id]);
    $other = LowStockAlert::factory()->unresolved()->create();

    Livewire::test(ListLowStockAlerts::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$alert, $other])
        ->searchTable('Copper Wire')
        ->assertCanSeeTableRecords([$alert])
        ->assertCanNotSeeTableRecords([$other]);
});

it('filters alerts by resolved state', function () {
    $unresolved = LowStockAlert::factory()->unresolved()->create();
    $resolved = LowStockAlert::factory()->resolved()->create();

    Livewire::test(ListLowStockAlerts::class)
        ->filterTable('resolved_at', false)
        ->assertCanSeeTableRecords([$unresolved])
        ->assertCanNotSeeTableRecords([$resolved]);
});

it('resolves an alert', function () {
    $alert = LowStockAlert::factory()->unresolved()->create();

    Livewire::test(ListLowStockAlerts::class)
        ->callAction(TestAction::make('resolve')->table($alert));

    expect($alert->refresh()->isUnresolved())->toBeFalse();
});

it('reopens a resolved alert', function () {
    $alert = LowStockAlert::factory()->resolved()->create();

    Livewire::test(ListLowStockAlerts::class)
        ->callAction(TestAction::make('reopen')->table($alert));

    expect($alert->refresh()->isUnresolved())->toBeTrue();
});

it('shows the unresolved alert count as a navigation badge', function () {
    LowStockAlert::factory()->unresolved()->count(2)->create();
    LowStockAlert::factory()->resolved()->create();

    expect(LowStockAlertResource::getNavigationBadge())->toBe('2');

    LowStockAlert::query()->update(['resolved_at' => now()]);

    expect(LowStockAlertResource::getNavigationBadge())->toBeNull();
});
