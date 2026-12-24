<?php

namespace App\Http\Requests\Backend\Catalog;

use App\Services\Settings\StoreSettings;
use Illuminate\Validation\Rule;

class SaveBrandRequest extends CatalogRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = $this->pageRules('brand');
        unset($rules['brand_sort_order']);
        $rules['brand_slug'][] = Rule::unique('brands', 'brand_slug')->ignore($this->route('brand'));

        return $rules + [
            'brand_since' => ['nullable', 'integer', 'min:1000', 'max:'.now(StoreSettings::timezone())->year],
            'brand_website' => ['nullable', 'url:http,https', 'max:255'],
            'brand_license' => ['nullable', 'string', 'max:5000'],
            'brand_canonical_url' => ['nullable', 'url:http,https', 'max:255'],
        ];
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $this->slugFromName('brand');
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'brand_slug.unique' => 'Another brand already has this slug.',
            'brand_since.*' => 'Enter a year, such as 1870.',
            '*.url' => 'Enter a full web address, such as https://www.example.com.',
        ] + parent::messages();
    }
}
