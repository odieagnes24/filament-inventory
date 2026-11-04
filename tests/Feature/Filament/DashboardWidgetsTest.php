<?php

use App\Filament\Widgets\CategoryOverview;
use App\Filament\Widgets\LowStockAlertsWidget;
use App\Filament\Widgets\StockMovementSummary;
use App\Models\Category;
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

it('aggregates stock movements per day within the window', function () {
    $today = now()->startOfDay();

    StockMovement::factory()->stockIn()->create([
        'quantity' => 5,
        'created_at' => $today,
    ]);

    StockMovement::factory()->stockOut()->create([
        'quantity' => 3,
        'created_at' => $today->copy()->subDays(2),
    ]);

    StockMovement::factory()->stockIn()->create([
        'quantity' => 100,
        'created_at' => $today->copy()->subDays(20),
    ]);

    $totals = StockMovementSummary::dailyTotals(7);

    expect($totals['labels'])->toHaveCount(7)
        ->and($totals['stockIn'])->toHaveCount(7)
        ->and($totals['stockOut'])->toHaveCount(7)
        ->and(array_sum($totals['stockIn']))->toBe(5)
        ->and(array_sum($totals['stockOut']))->toBe(3)
        ->and($totals['stockIn'][6])->toBe(5)
        ->and($totals['stockOut'][4])->toBe(3);
});

it('renders the stock movement summary chart', function () {
    Livewire::test(StockMovementSummary::class)
        ->assertOk()
        ->assertSee('Stock movements');
});

it('lists only unresolved low stock alerts on the dashboard', function () {
    $unresolved = LowStockAlert::factory()->unresolved()->create();
    $resolved = LowStockAlert::factory()->resolved()->create();

    Livewire::test(LowStockAlertsWidget::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$unresolved])
        ->assertCanNotSeeTableRecords([$resolved]);
});

it('resolves a low stock alert from the dashboard widget', function () {
    $alert = LowStockAlert::factory()->unresolved()->create();

    Livewire::test(LowStockAlertsWidget::class)
        ->callAction(TestAction::make('resolve')->table($alert));

    expect($alert->refresh()->isUnresolved())->toBeFalse();
});

it('summarises products, units and stock value per category', function () {
    $category = Category::factory()->create(['name' => 'Packaging']);
    $empty = Category::factory()->create(['name' => 'Empty']);

    Product::factory()->create([
        'category_id' => $category->id,
        'quantity' => 2,
        'unit_price' => 10,
    ]);

    Product::factory()->create([
        'category_id' => $category->id,
        'quantity' => 3,
        'unit_price' => 5,
    ]);

    Livewire::test(CategoryOverview::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$category, $empty])
        ->assertTableColumnStateSet('products_count', 2, $category)
        ->assertTableColumnStateSet('total_quantity', 5, $category)
        ->assertTableColumnStateSet('stock_value', '35.00', $category);
});
