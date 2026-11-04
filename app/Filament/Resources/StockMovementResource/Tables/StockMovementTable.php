<?php

namespace App\Filament\Resources\StockMovementResource\Tables;

use App\Models\StockMovement;
use App\Models\User;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class StockMovementTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('type')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'IN' ? 'success' : 'danger')
                    ->label('Type'),

                Tables\Columns\TextColumn::make('product.name')
                    ->label('Product')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('quantity')
                    ->badge()
                    ->color(fn (StockMovement $record): string => $record->type === 'IN' ? 'success' : 'danger')
                    ->formatStateUsing(fn (int $state, StockMovement $record): string => ($record->type === 'IN' ? '+' : '-').$state),

                Tables\Columns\TextColumn::make('price')
                    ->money('PHP')
                    ->sortable(),

                Tables\Columns\TextColumn::make('reference_number')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('user.name')
                    ->label('Recorded by')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('lot_number')
                    ->badge()
                    ->color('info')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->options([
                        'IN' => 'Stock In',
                        'OUT' => 'Stock Out',
                    ]),

                Tables\Filters\SelectFilter::make('product')
                    ->relationship('product', 'name')
                    ->searchable()
                    ->preload(),

                Tables\Filters\Filter::make('user')
                    ->schema([
                        Forms\Components\Select::make('user_id')
                            ->label('User')
                            ->options(fn (): array => User::query()->orderBy('name')->pluck('name', 'id')->all())
                            ->searchable(),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        if (blank($data['user_id'] ?? null)) {
                            return $query;
                        }

                        return $query->where('user_id', $data['user_id']);
                    }),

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

                Tables\Filters\Filter::make('reference_number')
                    ->schema([
                        Forms\Components\TextInput::make('reference_number')
                            ->required()
                            ->maxLength(255),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        if (blank($data['reference_number'] ?? null)) {
                            return $query;
                        }

                        return $query->where('reference_number', 'like', '%'.$data['reference_number'].'%');
                    }),
            ])
            ->recordActions([
                Actions\DeleteAction::make()
                    ->action(function (StockMovement $record): void {
                        $product = $record->product;

                        if ($record->type === 'IN' && $product !== null && $product->quantity < $record->quantity) {
                            Notification::make()
                                ->danger()
                                ->title('Cannot delete this movement')
                                ->body('Reversing it would make the product quantity negative.')
                                ->send();

                            return;
                        }

                        DB::transaction(function () use ($record, $product): void {
                            if ($product !== null) {
                                $product->quantity += $record->type === 'IN'
                                    ? -$record->quantity
                                    : $record->quantity;

                                $product->save();
                                $product->syncLowStockAlert();
                            }

                            $record->delete();
                        });

                        Notification::make()
                            ->success()
                            ->title('Stock movement deleted')
                            ->send();
                    }),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
