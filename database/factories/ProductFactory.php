<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Realistic inventory product names, covering the seeded categories.
     *
     * @var list<string>
     */
    private const PRODUCT_NAMES = [
        // Electronics
        'Laptop Stand - Adjustable Aluminium',
        'USB-C Hub 7-in-1',
        'Wireless Mouse - Ergonomic',
        'Mechanical Keyboard - Tenkeyless',
        '27-inch IPS Monitor',
        'Noise-Cancelling Headphones',
        '1080p Webcam',
        'USB-C Docking Station',
        'Bluetooth Barcode Scanner',
        'Surge Protector - 6 Outlet',

        // Office Supplies
        'A4 Paper Ream - 80gsm',
        'Ballpoint Pens - Blue, Pack of 12',
        'Heavy-Duty Stapler',
        'Sticky Notes - 3x3, 100 Sheets',
        'Lever Arch File - A4',
        'Whiteboard Marker Set - 4 Colours',
        'Desk Organiser - Bamboo',
        'Correction Tape - 5 Pack',
        'Document Wallet - A4',
        'Thermal Printer Labels',

        // Raw Materials
        'Cold-Rolled Steel Sheet - 2mm',
        'Aluminium Rod - 12mm',
        'Copper Wire Spool - 1.5mm',
        'Nylon Pellets - 25kg',
        'Stainless Steel Bolts - M8, 100 Pack',
        'Industrial Adhesive - 5L',
        'Rubber Gasket Sheet - 3mm',
        'Galvanised Steel Pipe - 1m',

        // Packaging
        'Corrugated Cardboard Box - Medium',
        'Bubble Wrap Roll - 500mm x 100m',
        'Packing Tape - Clear, 48mm',
        'Shipping Labels - A6, 500 Pack',
        'Padded Envelope - A4, 50 Pack',
        'Stretch Wrap Film - 300mm',
        'Kraft Paper Roll - 750mm',
        'Pallet Wrap - Black',
    ];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = $this->faker->randomElement(self::PRODUCT_NAMES);

        return [
            'category_id' => Category::factory(),
            'name' => $name,
            'sku' => $this->skuFor($name),
            'quantity' => $this->faker->numberBetween(0, 100),
            'reorder_level' => $this->faker->numberBetween(5, 20),
            'unit_price' => $this->faker->randomFloat(2, 0.01, 1000),
            'description' => $this->faker->optional()->paragraph(),
            'lot_number' => $this->faker->optional()->bothify('LOT-?????-###'),
            'expiry_date' => $this->faker->optional()->dateTimeBetween('now', '+1 year'),
            'batch_quantity' => $this->faker->optional()->numberBetween(100, 1000),
        ];
    }

    /**
     * Build a readable SKU from the product name, e.g. "LAPT-482913".
     */
    private function skuFor(string $name): string
    {
        $prefix = Str::upper(Str::substr(Str::slug($name, ''), 0, 4));

        return $prefix.'-'.$this->faker->unique()->numerify('######');
    }

    /**
     * Create a product with low stock.
     */
    public function lowStock(): static
    {
        return $this->state(fn (array $attributes) => [
            'quantity' => $this->faker->numberBetween(0, 5),
            'reorder_level' => $this->faker->numberBetween(10, 50),
        ]);
    }

    /**
     * Create a product with no stock.
     */
    public function outOfStock(): static
    {
        return $this->state(fn (array $attributes) => [
            'quantity' => 0,
            'reorder_level' => $this->faker->numberBetween(5, 20),
        ]);
    }

    /**
     * Create a product with batch tracking.
     */
    public function withBatchTracking(): static
    {
        return $this->state(fn (array $attributes) => [
            'lot_number' => $this->faker->unique()->bothify('LOT-?????-###'),
            'expiry_date' => $this->faker->dateTimeBetween('now', '+6 months'),
            'batch_quantity' => $this->faker->numberBetween(100, 1000),
        ]);
    }

    /**
     * Create a product expiring soon (within 30 days).
     */
    public function expiringSoon(): static
    {
        return $this->state(fn (array $attributes) => [
            'lot_number' => $this->faker->unique()->bothify('LOT-?????-###'),
            'expiry_date' => now()->addDays($this->faker->numberBetween(1, 30)),
            'batch_quantity' => $this->faker->numberBetween(100, 1000),
        ]);
    }
}
