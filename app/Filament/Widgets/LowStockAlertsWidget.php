<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\LowStockAlertResource\Tables\LowStockAlertTable;
use App\Models\LowStockAlert;
use Filament\Support\Icons\Heroicon;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LowStockAlertsWidget extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 1;

    public function table(Table $table): Table
    {
        return $table
            ->query(
                LowStockAlert::query()
                    ->whereNull('resolved_at')
                    ->with('product'),
            )
            ->columns([
                Tables\Columns\TextColumn::make('product.name')
                    ->label('Product')
                    ->sortable(),

                Tables\Columns\TextColumn::make('quantity')
                    ->badge()
                    ->color('danger')
                    ->sortable(),

                Tables\Columns\TextColumn::make('reorder_level')
                    ->label('Reorder at')
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Raised')
                    ->since()
                    ->sortable(),
            ])
            ->recordActions([
                LowStockAlertTable::resolveAction(),
            ])
            ->emptyStateHeading('Stock levels are healthy')
            ->emptyStateDescription('There are no unresolved low stock alerts.')
            ->emptyStateIcon(Heroicon::OutlinedCheckCircle)
            ->defaultSort('created_at', 'desc');
    }
}
