<?php

namespace App\Http\Requests\Backend\Catalog;

use App\Models\ProductTag;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

class SaveTagRequest extends CatalogRequest
{
    /** A Font Awesome icon (<i class="fas fa-star"></i>), its name, or the path of an image. Nothing else, so it can't bring in HTML. */
    private const ICON = '#^(<i class="[a-z0-9 -]+"></i>|[A-Za-z0-9_./ -]+)$#';

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'product_tag_name' => ['required', 'string', 'max:191'],
            'product_tag_is_active' => ['required', 'boolean'],
            'product_tag_icon' => ['nullable', 'string', 'max:255', 'regex:'.self::ICON],
            'product_tag_bg_color' => ['nullable', 'string', 'max:50', 'regex:'.ProductTag::COLOUR_PATTERN],
            'product_tag_text_color' => ['nullable', 'string', 'max:50', 'regex:'.ProductTag::COLOUR_PATTERN],
        ];
    }

    /** The slug of a new tag comes from its name and never changes. @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($this->route('tag') !== null || $validator->errors()->has('product_tag_name')) {
                return;
            }
            $slug = Str::slug($this->input('product_tag_name'));
            if ($slug === '') {
                $validator->errors()->add('product_tag_name', 'The name needs at least one letter or number.');
            } elseif (ProductTag::query()->where('product_tag_slug', $slug)->exists()) {
                $validator->errors()->add('product_tag_name', 'There is already a tag with this name.');
            }
        }];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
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
