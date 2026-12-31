<?php

namespace App\Http\Requests\Backend\Catalog;

use App\Services\Products\ProductContentRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/** What the edit forms of the catalog share. Fields have the names of their columns. */
abstract class CatalogRequest extends FormRequest
{
    /** Browsers send line breaks as \r\n; unchanged text must not look changed. */
    protected function prepareForValidation(): void
    {
        $this->merge(array_map(fn (mixed $value) => is_string($value) ? str_replace("\r\n", "\n", $value) : $value, $this->except(['_token', '_method'])));
    }

    /** "department_meta_title" is "meta title" in a message, "brand_id" is "brand". @return array<string, string> */
    public function attributes(): array
    {
        $names = [];
        foreach (array_keys($this->rules()) as $field) {
            $name = preg_replace(['/_id$/', '/^(product_family|product_item|product_tag|product_review|department|category|brand|coupon)_(?=.)/'], '', $field);
            $names[$field] = str_replace('_', ' ', $name === 'is_active' ? 'status' : $name);
        }

        return array_intersect_key(['product_family_abv' => 'ABV', 'product_family_ibu' => 'IBU', 'product_family_thc_mg' => 'THC mg'], $names) + $names;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            '*_slug.regex' => 'Use lowercase letters, numbers and single hyphens, such as craft-beer.',
            '*.regex' => 'The :attribute is not in the right format.',
        ];
    }

    /** Without a slug, a new department, category or tag gets one from its name. */
    protected function slugFromName(string $prefix): void
    {
        if ($this->isMethod('POST') && blank($this->input($prefix.'_slug')) && is_string($this->input($prefix.'_name'))) {
            $this->merge([$prefix.'_slug' => Str::limit(Str::slug($this->input($prefix.'_name')), 100, '')]);
        }
    }

    /** The website text departments and categories both have. @return array<string, list<mixed>> */
    protected function pageRules(string $prefix): array
    {
        return [
            $prefix.'_slug' => [...($this->isMethod('POST') ? [] : ['sometimes']), 'required', 'string', 'max:100', 'regex:'.ProductContentRules::SLUG_PATTERN],
            $prefix.'_name' => ['required', 'string', 'max:255'],
            $prefix.'_sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
            $prefix.'_is_active' => ['required', 'boolean'],
            $prefix.'_short_description' => ['nullable', 'string', 'max:500'],
            $prefix.'_description' => ['nullable', 'string', 'max:20000'],
            $prefix.'_meta_title' => ['nullable', 'string', 'max:255'],
            $prefix.'_meta_description' => ['nullable', 'string', 'max:500'],
        ];
    }
}
