<?php

namespace App\Http\Requests\Backend\Catalog;

use App\Models\ProductTag;
use App\Services\Products\ProductContentRules;
use Illuminate\Validation\Rule;

class SaveTagRequest extends CatalogRequest
{
    /** A Font Awesome icon (<i class="fas fa-star"></i>), its name, or the path of an image. Nothing else, so it can't bring in HTML. */
    private const ICON = '#^(<i class="[a-z0-9 -]+"></i>|[A-Za-z0-9_./ -]+)$#';

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'product_tag_name' => ['required', 'string', 'max:191'],
            'product_tag_slug' => [...($this->isMethod('POST') ? [] : ['sometimes']), 'required', 'string', 'max:100', 'regex:'.ProductContentRules::SLUG_PATTERN, Rule::unique('product_tags', 'product_tag_slug')->ignore($this->route('tag'))],
            'product_tag_is_active' => ['required', 'boolean'],
            'product_tag_icon' => ['nullable', 'string', 'max:255', 'regex:'.self::ICON],
            'product_tag_bg_color' => ['nullable', 'string', 'max:50', 'regex:'.ProductTag::COLOUR_PATTERN],
            'product_tag_text_color' => ['nullable', 'string', 'max:50', 'regex:'.ProductTag::COLOUR_PATTERN],
        ];
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $this->slugFromName('product_tag');
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'product_tag_slug.regex' => parent::messages()['*_slug.regex'],
            'product_tag_slug.required' => 'Enter a slug, such as staff-pick.',
            'product_tag_slug.unique' => 'Another tag already has this slug.',
            'product_tag_icon.regex' => 'Enter an icon such as <i class="fas fa-star"></i>, or the path of an image.',
            '*.regex' => 'Enter a colour such as #6f42c1.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['product_tag_bg_color' => 'background colour', 'product_tag_text_color' => 'text colour'] + parent::attributes();
    }
}
