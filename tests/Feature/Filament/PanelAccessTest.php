<?php

use App\Enums\NavigationGroup;
use App\Filament\Resources\CategoryResource;
use App\Filament\Resources\LowStockAlertResource;
use App\Filament\Resources\ProductResource;
use App\Filament\Resources\StockMovementResource;
use App\Models\User;
use Filament\Facades\Filament;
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

it('gives each resource and navigation group a lucide icon', function () {
    expect(ProductResource::getNavigationIcon())->toBe('lucide-package')
        ->and(CategoryResource::getNavigationIcon())->toBe('lucide-tag')
        ->and(StockMovementResource::getNavigationIcon())->toBe('lucide-arrow-right-left')
        ->and(LowStockAlertResource::getNavigationIcon())->toBe('lucide-triangle-alert')
        ->and(NavigationGroup::INVENTORY->getIcon())->toBe('lucide-boxes')
        ->and(NavigationGroup::SETTINGS->getIcon())->toBe('lucide-settings');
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

it('offers a profile page for account updates', function () {
    $this->actingAs(User::factory()->admin()->create());

    $this->get('/profile')->assertOk();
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
