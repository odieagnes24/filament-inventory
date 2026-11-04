<?php

namespace App\Filament\Resources\LowStockAlertResource\Tables;

use App\Models\LowStockAlert;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables;
use Filament\Tables\Table;

class LowStockAlertTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([Tables\Columns\TextColumn::make('product.name')
                ->label('Product')
                ->searchable()
                ->sortable(),

                Tables\Columns\TextColumn::make('quantity')
                    ->badge()
                    ->color('danger')
                    ->sortable(),

                Tables\Columns\TextColumn::make('reorder_level')
                    ->sortable(),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->state(fn (LowStockAlert $record): string => $record->isUnresolved() ? 'Unresolved' : 'Resolved')
                    ->color(fn (LowStockAlert $record): string => $record->isUnresolved() ? 'danger' : 'success'),

                Tables\Columns\TextColumn::make('batch_lot')
                    ->label('Batch / Lot')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('resolved_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('resolved_at')
                    ->label('Resolved')
                    ->placeholder('All alerts')
                    ->trueLabel('Resolved')
                    ->falseLabel('Unresolved')
                    ->nullable(),
            ])
            ->recordActions([
                static::resolveAction(),

                Action::make('reopen')
                    ->label('Reopen')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('warning')
                    ->visible(fn (LowStockAlert $record): bool => ! $record->isUnresolved())
                    ->action(fn (LowStockAlert $record) => $record->update(['resolved_at' => null])),
            ])
            ->defaultSort('created_at', 'desc');
    }

    /**
     * Build the action that resolves an alert.
     */
    public static function resolveAction(): Action
    {
        return Action::make('resolve')
            ->label('Resolve')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->requiresConfirmation()
            ->visible(fn (LowStockAlert $record): bool => $record->isUnresolved())
            ->action(fn (LowStockAlert $record) => $record->update(['resolved_at' => now()]));
    }
}
