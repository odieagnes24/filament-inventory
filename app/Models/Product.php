<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'category_id',
        'name',
        'sku',
        'quantity',
        'reorder_level',
        'unit_price',
        'description',
        'lot_number',
        'expiry_date',
        'batch_quantity',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'reorder_level' => 'integer',
            'unit_price' => 'decimal:2',
            'batch_quantity' => 'integer',
            'expiry_date' => 'date',
        ];
    }

    /**
     * Get the category for the product.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Get the stock movements for the product.
     */
    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * Get the stock-in movements for the product.
     */
    public function movementsIn(): HasMany
    {
        return $this->movements()->where('type', 'IN');
    }

    /**
     * Get the stock-out movements for the product.
     */
    public function movementsOut(): HasMany
    {
        return $this->movements()->where('type', 'OUT');
    }

    /**
     * Get the low stock alerts for the product.
     */
    public function lowStockAlerts(): HasMany
    {
        return $this->hasMany(LowStockAlert::class);
    }

    /**
     * Keep the product's low stock alerts in sync with its current stock level.
     */
    public function syncLowStockAlert(): void
    {
        if ($this->isLowStock()) {
            LowStockAlert::query()->updateOrCreate(
                ['product_id' => $this->getKey(), 'resolved_at' => null],
                [
                    'quantity' => $this->quantity,
                    'reorder_level' => $this->reorder_level,
                    'batch_lot' => $this->lot_number,
                ],
            );

            return;
        }

        $this->lowStockAlerts()
            ->whereNull('resolved_at')
            ->update(['resolved_at' => now()]);
    }

    /**
     * Scope a query to products at or below their reorder level.
     */
    public function scopeLowStock(Builder $query): Builder
    {
        return $query->whereColumn('quantity', '<=', 'reorder_level');
    }

    /**
     * Scope a query to products expiring within the given number of days.
     */
    public function scopeExpiringSoon(Builder $query, int $days = 30): Builder
    {
        return $query->whereNotNull('expiry_date')
            ->whereBetween('expiry_date', [
                now()->startOfDay(),
                now()->addDays($days)->endOfDay(),
            ]);
    }

    /**
     * Check if product is in low stock.
     */
    public function isLowStock(): bool
    {
        return $this->quantity <= $this->reorder_level;
    }

    /**
     * Check if the product expires within the given number of days.
     */
    public function isExpiringSoon(int $days = 30): bool
    {
        if ($this->expiry_date === null) {
            return false;
        }

        $today = now()->startOfDay();

        return $this->expiry_date->startOfDay()->betweenIncluded(
            $today,
            $today->copy()->addDays($days),
        );
    }

    /**
     * Calculate total value of product stock.
     */
    public function stockValue(): float
    {
        return $this->quantity * $this->unit_price;
    }
}
