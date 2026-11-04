<?php

use App\Filament\Resources\CategoryResource\Pages\CreateCategory;
use App\Filament\Resources\CategoryResource\Pages\EditCategory;
use App\Filament\Resources\CategoryResource\Pages\ListCategories;
use App\Models\Category;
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

it('lists categories with their product count', function () {
    $category = Category::factory()->create();
    Product::factory()->count(2)->create(['category_id' => $category->id]);

    Livewire::test(ListCategories::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$category])
        ->assertTableColumnStateSet('products_count', 2, $category);
});

it('generates the slug from the name when creating a category', function () {
    Livewire::test(CreateCategory::class)
        ->fillForm(['name' => 'Office Supplies'])
        ->assertSchemaStateSet(['slug' => 'office-supplies'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Category::firstWhere('slug', 'office-supplies'))->not->toBeNull();
});

it('rejects a duplicate slug', function () {
    Category::factory()->create(['slug' => 'electronics']);

    Livewire::test(CreateCategory::class)
        ->fillForm(['name' => 'Electronics'])
        ->call('create')
        ->assertHasFormErrors(['slug' => 'unique']);
});

it('saves the slug when editing a category', function () {
    $category = Category::factory()->create(['name' => 'Old name', 'slug' => 'old-name']);

    Livewire::test(EditCategory::class, ['record' => $category->getRouteKey()])
        ->fillForm(['name' => 'New name'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($category->refresh())
        ->name->toBe('New name')
        ->slug->toBe('new-name');
});
