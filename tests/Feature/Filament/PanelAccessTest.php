<?php

use App\Enums\NavigationGroup;
use App\Filament\Resources\CategoryResource;
use App\Filament\Resources\LowStockAlertResource;
use App\Filament\Resources\ProductResource;
use App\Filament\Resources\StockMovementResource;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('enables SPA navigation on the admin panel', function () {
    expect(Filament::getPanel('admin')->hasSpaMode())->toBeTrue();
});

it('makes the sidebar collapsible on desktop', function () {
    expect(Filament::getPanel('admin')->isSidebarCollapsibleOnDesktop())->toBeTrue();
});

it('uses the inventory wordmark as the panel brand', function () {
    $panel = Filament::getPanel('admin');

    expect($panel->getBrandName())->toBe('Inventory')
        ->and($panel->getBrandLogo())->toBe(asset('images/logo.svg'))
        ->and($panel->getDarkModeBrandLogo())->toBe(asset('images/logo-dark.svg'))
        ->and(file_exists(public_path('images/logo.svg')))->toBeTrue()
        ->and(file_exists(public_path('images/logo-dark.svg')))->toBeTrue();
});

it('gives each resource and navigation group a hero icon', function () {
    expect(ProductResource::getNavigationIcon())->toBe(Heroicon::OutlinedCube)
        ->and(CategoryResource::getNavigationIcon())->toBe(Heroicon::OutlinedTag)
        ->and(StockMovementResource::getNavigationIcon())->toBe(Heroicon::OutlinedArrowsRightLeft)
        ->and(LowStockAlertResource::getNavigationIcon())->toBe(Heroicon::OutlinedBellAlert)
        ->and(NavigationGroup::INVENTORY->getIcon())->toBe(Heroicon::OutlinedSquares2x2)
        ->and(NavigationGroup::SETTINGS->getIcon())->toBe(Heroicon::OutlinedCog6Tooth);
});

it('does not register the default account or Filament info widgets', function () {
    $widgets = Filament::getPanel('admin')->getWidgets();

    expect($widgets)
        ->not->toContain(AccountWidget::class)
        ->not->toContain(FilamentInfoWidget::class);
});

it('serves the panel from the root URL', function () {
    expect(Filament::getPanel('admin')->getPath())->toBe('');
});

it('redirects guests to the panel login page', function () {
    $this->get('/')->assertRedirect('/login');
});

it('allows administrators to access the panel', function () {
    $this->actingAs(User::factory()->admin()->create());

    $this->get('/')->assertOk();
});

it('forbids non-administrators from accessing the panel', function () {
    $this->actingAs(User::factory()->create());

    $this->get('/')->assertForbidden();
});

it('no longer serves the panel under /admin', function () {
    $this->actingAs(User::factory()->admin()->create());

    $this->get('/admin')->assertNotFound();
});
