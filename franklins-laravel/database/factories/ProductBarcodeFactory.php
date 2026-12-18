<?php

namespace Database\Factories;

use App\Models\ProductBarcode;
use App\Models\ProductItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductBarcode>
 */
class ProductBarcodeFactory extends Factory
{
    public function definition(): array
    {
        $code = fake()->unique()->numerify('############');

        return [
            'product_item_id' => ProductItem::factory(),
            'code_raw' => $code,
            'gtin14' => null,
            'kind' => 'unit',
            'source' => 'bottlepos',
        ];
    }
}
