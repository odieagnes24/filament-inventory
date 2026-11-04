<?php

namespace App\Filament\Widgets;

use App\Models\StockMovement;
use Filament\Widgets\ChartWidget;

class StockMovementSummary extends ChartWidget
{
    protected static ?int $sort = 1;

    protected ?string $heading = 'Stock movements';

    protected ?string $description = 'Quantities moved in and out over the last 14 days.';

    protected int|string|array $columnSpan = 'full';

    protected function getType(): string
    {
        return 'bar';
    }

    /**
     * Aggregate stock-in and stock-out quantities per day.
     *
     * @return array{labels: list<string>, stockIn: list<int>, stockOut: list<int>}
     */
    public static function dailyTotals(int $days = 14): array
    {
        $start = now()->startOfDay()->subDays($days - 1);
        $end = now()->startOfDay();

        $movements = StockMovement::query()
            ->where('created_at', '>=', $start)
            ->get(['type', 'quantity', 'created_at']);

        /** @var list<string> $labels */
        $labels = [];
        /** @var array<string, int> $stockIn */
        $stockIn = [];
        /** @var array<string, int> $stockOut */
        $stockOut = [];

        for ($date = $start->copy(); $date->lessThanOrEqualTo($end); $date->addDay()) {
            $key = $date->toDateString();

            $labels[] = $date->format('M j');
            $stockIn[$key] = 0;
            $stockOut[$key] = 0;
        }

        foreach ($movements as $movement) {
            $createdAt = $movement->created_at;

            if ($createdAt === null) {
                continue;
            }

            $key = $createdAt->toDateString();

            if (! array_key_exists($key, $stockIn)) {
                continue;
            }

            if ($movement->type === 'IN') {
                $stockIn[$key] += (int) $movement->quantity;

                continue;
            }

            $stockOut[$key] += (int) $movement->quantity;
        }

        return [
            'labels' => $labels,
            'stockIn' => array_values($stockIn),
            'stockOut' => array_values($stockOut),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $totals = static::dailyTotals();

        return [
            'datasets' => [
                [
                    'label' => 'Stock in',
                    'data' => $totals['stockIn'],
                    'backgroundColor' => '#10b981',
                    'borderColor' => '#10b981',
                ],
                [
                    'label' => 'Stock out',
                    'data' => $totals['stockOut'],
                    'backgroundColor' => '#ef4444',
                    'borderColor' => '#ef4444',
                ],
            ],
            'labels' => $totals['labels'],
        ];
    }
}
