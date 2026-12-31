<?php

namespace App\Http\Requests\Backend\Catalog;

use App\Enums\ProductStatus;
use App\Models\ProductBarcode;
use App\Models\ProductItem;
use App\Models\ProductTag;
use App\Services\Catalog\GtinNormalizer;
use App\Services\Products\ProductContentRules;
use Closure;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** A new product family with one or more product items: items[0][upc], items[0][product_item_volume] and so on. */
class StoreProductRequest extends CatalogRequest
{
    private const MAX_ITEMS = 50;

    /** Columns the website doesn't use yet. */
    private const UNUSED = ['product_family_og_image' => 1, 'product_family_canonical_url' => 1];

    /** Set for all items at once: the status of the product, and the order on the page. */
    private const NOT_PER_ITEM = ['product_item_status' => 1, 'product_item_sort_order' => 1];

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $this->slugFromName('product_family');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = ['product_family_status' => ['required', Rule::in([ProductStatus::Draft->value, ProductStatus::Published->value])]]
            + array_diff_key(ProductContentRules::family(), self::UNUSED)
            + [
                'items' => ['required', 'array', 'max:'.self::MAX_ITEMS],
                'items.*' => ['array'],
                'items.*.upc' => ['bail', 'required', 'string', 'max:32', $this->isFreeUpc(...)],
                'items.*.tags' => ['nullable', 'array'],
                'items.*.tags.*' => ['integer', Rule::in(ProductTag::query()->active()->pluck('product_tag_id'))],
            ];
        foreach (array_diff_key(ProductContentRules::item(), self::NOT_PER_ITEM) as $field => $fieldRules) {
            $rules["items.*.{$field}"] = array_map(fn (mixed $rule) => is_string($rule) ? str_replace('required_with:', 'required_with:items.*.', $rule) : $rule, $fieldRules);
        }

        return $rules;
    }

    /** A UPC belongs to one product item, in this form and in the database. */
    private function isFreeUpc(string $attribute, string $value, Closure $fail): void
    {
        $normalizer = app(GtinNormalizer::class);
        $gtin = $normalizer->normalize($value);
        if ($gtin === null) {
            $fail('This is not a valid UPC. Check the digits, also the last one.');

            return;
        }
        $same = array_filter((array) $this->input('items'), fn (mixed $item) => is_string($item['upc'] ?? null) && $normalizer->normalize($item['upc']) === $gtin);
        if (count($same) > 1) {
            $fail('Another product item on this page has the same UPC.');

            return;
        }
        $owner = ProductItem::query()->with('family')->where('product_item_gtin', $gtin)
            ->orWhereIn('product_item_id', ProductBarcode::query()->where('product_barcode_gtin14', $gtin)->select('product_item_id'))->first();
        if ($owner !== null) {
            $fail("This UPC already belongs to “{$owner->family->product_family_name}”.");
        }
    }

    /** "items.*.product_item_volume" is "volume" in a message. @return array<string, string> */
    public function attributes(): array
    {
        $names = parent::attributes();
        foreach (array_keys($names) as $field) {
            if (str_starts_with($field, 'items.*.')) {
                $names[$field] = str_replace('_', ' ', Str::after(Str::after($field, 'items.*.'), 'product_item_'));
            }
        }

        return ['items.*.upc' => 'UPC', 'items.*.product_item_abv' => 'ABV', 'items.*.product_item_ibu' => 'IBU', 'items.*.product_item_thc_mg' => 'THC mg'] + $names;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'product_family_slug.regex' => 'Use lowercase letters, numbers and single hyphens, such as four-roses-bourbon.',
            'product_family_slug.required' => 'Type a name first, or a slug yourself.',
            'product_family_slug.unique' => 'Another product already has this slug.',
            'items.required' => 'Add at least one product item.',
            'items.*.tags.*.in' => 'This tag is inactive or was deleted. Refresh the page to see the tags you can choose.',
            'items.*.product_item_volume_unit.required_with' => 'Choose the unit of the volume.',
            'items.*.product_item_single_volume_unit.required_with' => 'Choose the unit of the volume.',
        ] + parent::messages();
    }

    /** @return array<string, mixed> */
    public function family(): array
    {
        return Arr::except($this->validated(), 'items');
    }

    /** @return list<array<string, mixed>> in the order of the page */
    public function items(): array
    {
        return array_values($this->validated('items'));
    }
}
