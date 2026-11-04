<?php

namespace App\Filament\Resources\ProductResource\Tables;

use App\Models\Product;
use Filament\Actions;
use Filament\Forms;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ProductTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('sku')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('category.name')
                    ->label('Category')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('quantity')
                    ->badge()
                    ->color(fn (Product $record): string => $record->isLowStock() ? 'danger' : 'success')
                    ->tooltip(fn (Product $record): string => $record->isLowStock() ? 'Low stock!' : 'Good stock level'),

                Tables\Columns\TextColumn::make('reorder_level')
                    ->sortable(),

                Tables\Columns\TextColumn::make('unit_price')
                    ->money('PHP')
                    ->sortable(),

                Tables\Columns\TextColumn::make('lot_number')
                    ->badge()
                    ->color('info')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('expiry_date')
                    ->date()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('batch_quantity')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload(),

                Tables\Filters\Filter::make('low_stock')
                    ->label('Low stock')
                    ->query(fn (Builder $query): Builder => $query->whereColumn('quantity', '<=', 'reorder_level')),

                Tables\Filters\Filter::make('out_of_stock')
                    ->label('Out of stock')
                    ->query(fn (Builder $query): Builder => $query->where('quantity', 0)),

                Tables\Filters\Filter::make('lot_number')
                    ->schema([
                        Forms\Components\TextInput::make('lot_number')
                            ->required()
                            ->maxLength(255),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        if (blank($data['lot_number'] ?? null)) {
                            return $query;
                        }

                        return $query->where('lot_number', $data['lot_number']);
                    }),
            ])
            ->recordActions([
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->toolbarActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
