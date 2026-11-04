<?php

namespace App\Filament\Widgets;

use App\Models\Category;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class CategoryOverview extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 1;

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Category::query()
                    ->leftJoin('products', 'products.category_id', '=', 'categories.id')
                    ->groupBy('categories.id', 'categories.name')
                    ->selectRaw('categories.id as id, categories.name as category_name')
                    ->selectRaw('COUNT(products.id) as products_count')
                    ->selectRaw('COALESCE(SUM(products.quantity), 0) as total_quantity')
                    ->selectRaw('COALESCE(SUM(products.quantity * products.unit_price), 0) as stock_value'),
            )
            ->columns([
                Tables\Columns\TextColumn::make('category_name')
                    ->label('Category')
                    ->sortable(),

                Tables\Columns\TextColumn::make('products_count')
                    ->label('Products')
                    ->numeric()
                    ->sortable(),

                Tables\Columns\TextColumn::make('total_quantity')
                    ->label('Units')
                    ->numeric()
                    ->sortable(),

                Tables\Columns\TextColumn::make('stock_value')
                    ->label('Stock value')
                    ->money('PHP')
                    ->sortable(),
            ])
            ->paginated(false)
            ->defaultSort('category_name');
    }
}
