<?php

namespace App\Http\Requests\Backend\Catalog;

use App\Services\Products\ProductContentRules;

/** Website content only. Price, stock and barcodes come from BottlePOS and have no field here. */
class UpdateProductRequest extends CatalogRequest
{
    /** Columns the website doesn't use yet. */
    private const UNUSED = ['product_family_og_image' => 1, 'product_family_canonical_url' => 1];

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return array_diff_key(ProductContentRules::family($this->route('family')), self::UNUSED);
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['product_family_slug.regex' => 'Use lowercase letters, numbers and single hyphens, such as four-roses-bourbon.'];
    }
}
