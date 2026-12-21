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
        return [
            'product_item_id' => ProductItem::factory(),
            'product_barcode_code_raw' => fake()->unique()->numerify('############'),
            'product_barcode_gtin14' => null,
            'product_barcode_kind' => 'unit',
            'product_barcode_source' => 'bottlepos',
        ];
    }
}
