<?php

namespace App\Filament\Resources\StockMovementResource\Schemas;

use App\Models\Product;
use Filament\Forms;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class StockMovementForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Forms\Components\Select::make('product_id')
                    ->label('Product')
                    ->required()
                    ->relationship('product', 'name')
                    ->searchable()
                    ->preload()
                    ->live()
                    ->afterStateUpdated(fn (Set $set, ?string $state) => $set(
                        'price',
                        Product::find($state)?->unit_price,
                    )),

                Forms\Components\Select::make('type')
                    ->label('Movement Type')
                    ->options([
                        'IN' => 'Stock In',
                        'OUT' => 'Stock Out',
                    ])
                    ->required()
                    ->default('IN')
                    ->live(),

                Forms\Components\TextInput::make('quantity')
                    ->numeric()
                    ->integer()
                    ->minValue(1)
                    ->maxValue(fn (Get $get): ?int => $get('type') === 'OUT'
                        ? Product::find($get('product_id'))?->quantity
                        : null)
                    ->required()
                    ->helperText(fn (Get $get): ?string => $get('type') === 'OUT'
                        ? 'Cannot exceed the current stock on hand.'
                        : null),

                Forms\Components\TextInput::make('price')
                    ->numeric()
                    ->step(0.01)
                    ->minValue(0)
                    ->prefix('₱')
                    ->required(),

                Forms\Components\TextInput::make('reference_number')
                    ->maxLength(255)
                    ->placeholder('e.g., REF-IN-001'),

                Forms\Components\Select::make('lot_number')
                    ->label('Lot Number')
                    ->options(function (Get $get): array {
                        $product = Product::find($get('product_id'));

                        if ($product === null) {
                            return [];
                        }

                        return $product->movements()
                            ->whereNotNull('lot_number')
                            ->pluck('lot_number')
                            ->push($product->lot_number)
                            ->filter()
                            ->unique()
                            ->mapWithKeys(fn (string $lot): array => [$lot => $lot])
                            ->all();
                    })
                    ->searchable()
                    ->helperText('Lots previously recorded for the selected product.'),

                Forms\Components\Textarea::make('notes')
                    ->maxLength(65535)
                    ->columnSpanFull(),
            ]);
    }
}
