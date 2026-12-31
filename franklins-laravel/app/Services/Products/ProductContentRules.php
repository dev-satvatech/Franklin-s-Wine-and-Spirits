<?php

namespace App\Services\Products;

use App\Enums\ProductStatus;
use App\Models\ProductFamily;
use App\Rules\CategoryInDepartment;
use App\Support\Countries;
use Illuminate\Validation\Rule;

/**
 * Validation rules for website product content (PIM-owned fields only). One place, so the future admin
 * Form Requests, importers and ProductContentService all apply the same rules.
 *
 * BottlePOS-owned data (price, sale price, stock, active status, POS name and department, barcodes) is
 * not here: it lives on pos_items and product_barcodes and is never edited through these rules.
 */
class ProductContentRules
{
    /** Units approved in D039. */
    public const VOLUME_UNITS = ['ml', 'l', 'oz'];

    /** Lowercase words joined by single hyphens, e.g. "johnnie-walker-black-label". */
    public const SLUG_PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    /** @return array<string, array<int, mixed>> */
    public static function family(?ProductFamily $existing = null): array
    {
        $text100 = ['nullable', 'string', 'max:100'];

        return [
            'department_id' => ['required', 'integer', Rule::exists('departments', 'department_id')],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'category_id'), new CategoryInDepartment],
            'brand_id' => ['nullable', 'integer', Rule::exists('brands', 'brand_id')],
            'product_family_name' => ['required', 'string', 'max:255'],
            'product_family_slug' => [
                'required', 'string', 'max:255', 'regex:'.self::SLUG_PATTERN,
                Rule::unique('product_families', 'product_family_slug')->ignore($existing?->product_family_id, 'product_family_id'),
            ],
            'product_family_description' => ['nullable', 'string', 'max:20000'],
            'product_family_tasting_notes' => ['nullable', 'string', 'max:5000'],
            'product_family_abv' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'product_family_ibu' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'product_family_thc_mg' => ['nullable', 'numeric', 'min:0', 'max:99999'],
            // What was typed before there was a list can stay until someone chooses a country.
            'product_family_country' => ['nullable', 'string', Rule::in([...array_keys(Countries::options()), ...array_filter([$existing?->getOriginal('product_family_country')])])],
            'product_family_state' => $text100,
            'product_family_region' => $text100,
            'product_family_varietal' => $text100,
            'product_family_style' => $text100,
            'product_family_origin' => $text100,
            'product_family_brewery' => $text100,
            'product_family_subtype' => $text100,
            'product_family_age_years' => ['nullable', 'integer', 'min:0', 'max:200'],
            'product_family_status' => ['required', Rule::enum(ProductStatus::class)],
            'product_family_meta_title' => ['nullable', 'string', 'max:255'],
            'product_family_meta_description' => ['nullable', 'string', 'max:500'],
            'product_family_og_image' => ['nullable', 'string', 'max:255'],
            'product_family_canonical_url' => ['nullable', 'url:https', 'max:255'],
        ];
    }

    /** @return array<string, array<int, mixed>> */
    public static function item(): array
    {
        return [
            'product_item_volume' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'product_item_volume_unit' => ['nullable', 'required_with:product_item_volume', Rule::in(self::VOLUME_UNITS)],
            'product_item_single_volume' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'product_item_single_volume_unit' => ['nullable', 'required_with:product_item_single_volume', Rule::in(self::VOLUME_UNITS)],
            'product_item_pack_count' => ['required', 'integer', 'min:1', 'max:1000'],
            'product_item_pack_note' => ['nullable', 'string', 'max:100'],
            'product_item_container' => ['nullable', 'string', 'max:30'],
            'product_item_status' => ['required', Rule::enum(ProductStatus::class)],
            'product_item_sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ];
    }
}
