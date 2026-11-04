<?php

namespace App\Filament\Widgets;

use App\Models\Product;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;

class InventoryStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 0;

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $stockValue = (float) Product::query()
            ->selectRaw('COALESCE(SUM(quantity * unit_price), 0) as total')
            ->value('total');

        return [
            Stat::make('Products', Product::count())
                ->description('Tracked in the catalog')
                ->descriptionIcon(Heroicon::OutlinedCube),

            Stat::make('Low stock', Product::query()->lowStock()->count())
                ->description('At or below the reorder level')
                ->descriptionIcon(Heroicon::OutlinedExclamationTriangle)
                ->color('danger'),

            Stat::make('Expiring soon', Product::query()->expiringSoon()->count())
                ->description('Within the next 30 days')
                ->descriptionIcon(Heroicon::OutlinedClock)
                ->color('warning'),

            Stat::make('Stock value', Number::currency($stockValue, 'PHP'))
                ->description('Quantity multiplied by unit price')
                ->descriptionIcon(Heroicon::OutlinedBanknotes)
                ->color('success'),
        ];
    }
}
