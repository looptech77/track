<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->words(2, true),
            'description' => $this->faker->sentence(),
            'price' => $this->faker->randomFloat(2, 1, 100),
            'cost' => $this->faker->randomFloat(2, 0.5, 50),
            'sku' => $this->faker->unique()->regexify('[A-Z]{3}[0-9]{3}'),
            'barcode' => $this->faker->unique()->ean13(),
            'stock_quantity' => $this->faker->numberBetween(0, 1000),
            'min_stock_level' => $this->faker->numberBetween(1, 10),
            'track_stock' => $this->faker->boolean(80),
            'is_active' => true,
            'category_id' => Category::factory(),
        ];
    }
}