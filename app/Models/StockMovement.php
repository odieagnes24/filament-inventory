<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'product_id',
        'type',
        'quantity',
        'price',
        'reference_number',
        'user_id',
        'notes',
        'lot_number',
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
            'price' => 'decimal:2',
        ];
    }

    /**
     * Get the product for the movement.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the user who made the movement.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope a query to only include stock-in movements.
     */
    public function scopeIn(Builder $query): Builder
    {
        return $query->where('type', 'IN');
    }

    /**
     * Scope a query to only include stock-out movements.
     */
    public function scopeOut(Builder $query): Builder
    {
        return $query->where('type', 'OUT');
    }

    /**
     * Scope a query to include only movements by a specific user.
     */
    public function scopeByUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope a query to include only movements for a specific lot number.
     */
    public function scopeForLot(Builder $query, string $lotNumber): Builder
    {
        return $query->where('lot_number', $lotNumber);
    }
}
