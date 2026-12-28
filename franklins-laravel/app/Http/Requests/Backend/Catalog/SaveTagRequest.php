<?php

namespace App\Http\Requests\Backend\Catalog;

use App\Models\ProductTag;
use App\Services\Products\ProductContentRules;
use App\Support\SvgIcon;
use Illuminate\Validation\Rule;

class SaveTagRequest extends CatalogRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'product_tag_name' => ['required', 'string', 'max:191'],
            'product_tag_slug' => [...($this->isMethod('POST') ? [] : ['sometimes']), 'required', 'string', 'max:100', 'regex:'.ProductContentRules::SLUG_PATTERN, Rule::unique('product_tags', 'product_tag_slug')->ignore($this->route('tag'))],
            'product_tag_is_active' => ['required', 'boolean'],
            'product_tag_icon' => ['nullable', 'string', 'max:5000', 'starts_with:<svg'],
            'product_tag_bg_color' => ['nullable', 'string', 'max:50', 'regex:'.ProductTag::COLOUR_PATTERN],
            'product_tag_text_color' => ['nullable', 'string', 'max:50', 'regex:'.ProductTag::COLOUR_PATTERN],
        ];
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $this->slugFromName('product_tag');
        // Only the shapes of the icon are saved. What isn't an icon becomes text the rules refuse.
        if (is_string($icon = $this->input('product_tag_icon')) && strlen($icon) <= 5000) {
            $this->merge(['product_tag_icon' => blank($icon) ? null : SvgIcon::clean($icon) ?? 'not an icon']);
        }
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'product_tag_slug.regex' => parent::messages()['*_slug.regex'],
            'product_tag_slug.required' => 'Enter a slug, such as staff-pick.',
            'product_tag_slug.unique' => 'Another tag already has this slug.',
            'product_tag_icon.starts_with' => 'Paste the whole SVG code of an icon, from <svg to </svg>, with a viewBox.',
            '*.regex' => 'Enter a colour such as #6f42c1.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['product_tag_bg_color' => 'background colour', 'product_tag_text_color' => 'text colour'] + parent::attributes();
    }
}
