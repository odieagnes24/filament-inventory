<?php

namespace App\Filament\Resources;

use App\Enums\NavigationGroup;
use App\Filament\Resources\LowStockAlertResource\Pages;
use App\Filament\Resources\LowStockAlertResource\Tables\LowStockAlertTable;
use App\Models\LowStockAlert;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class LowStockAlertResource extends Resource
{
    protected static ?string $model = LowStockAlert::class;

    protected static ?string $modelLabel = 'Low Stock Alert';

    protected static ?string $pluralModelLabel = 'Low Stock Alerts';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::INVENTORY;

    public static function table(Table $table): Table
    {
        return LowStockAlertTable::configure($table);
    }

    public static function getNavigationBadge(): ?string
    {
        $unresolved = static::getModel()::query()->whereNull('resolved_at')->count();

        return $unresolved > 0 ? (string) $unresolved : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'danger';
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLowStockAlerts::route('/'),
        ];
    }
}
