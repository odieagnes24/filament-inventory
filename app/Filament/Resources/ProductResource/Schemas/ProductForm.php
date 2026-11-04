<?php

namespace App\Filament\Resources\ProductResource\Schemas;

use Filament\Forms;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Product details')
                    ->schema([
                        Forms\Components\Select::make('category_id')
                            ->label('Category')
                            ->required()
                            ->relationship('category', 'name')
                            ->searchable()
                            ->preload(),

                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('sku')
                            ->label('SKU')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255)
                            ->placeholder('e.g., ELEC-001'),

                        Forms\Components\TextInput::make('quantity')
                            ->numeric()
                            ->minValue(0)
                            ->required()
                            ->default(0),

                        Forms\Components\TextInput::make('reorder_level')
                            ->numeric()
                            ->minValue(0)
                            ->default(0),

                        Forms\Components\TextInput::make('unit_price')
                            ->numeric()
                            ->step(0.01)
                            ->minValue(0)
                            ->prefix('₱')
                            ->required(),

                        Forms\Components\Textarea::make('description')
                            ->maxLength(65535)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),

                Section::make('Batch tracking')
                    ->description('Optional lot, expiry and batch information for this product.')
                    ->schema([
                        Forms\Components\TextInput::make('lot_number')
                            ->maxLength(255),

                        Forms\Components\DatePicker::make('expiry_date'),

                        Forms\Components\TextInput::make('batch_quantity')
                            ->numeric()
                            ->minValue(0),
                    ])
                    ->columns(3),
            ]);
    }
}
