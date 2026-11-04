<?php

namespace App\Filament\Resources\StockMovementResource\Pages;

use App\Filament\Resources\StockMovementResource;
use App\Models\Product;
use App\Models\StockMovement;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateStockMovement extends CreateRecord
{
    protected static string $resource = StockMovementResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['user_id'] = auth()->id();

        return $data;
    }

    /**
     * Record the movement and apply it to the product's stock in one transaction.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data): Model {
            $product = Product::query()
                ->lockForUpdate()
                ->findOrFail($data['product_id']);

            $quantity = (int) $data['quantity'];

            if ($data['type'] === 'OUT' && $quantity > $product->quantity) {
                throw ValidationException::withMessages([
                    'data.quantity' => 'Not enough stock on hand for this stock-out movement.',
                ]);
            }

            /** @var StockMovement $movement */
            $movement = static::getModel()::create($data);

            $product->quantity += $data['type'] === 'IN' ? $quantity : -$quantity;
            $product->save();
            $product->syncLowStockAlert();

            return $movement;
        });
    }
}
