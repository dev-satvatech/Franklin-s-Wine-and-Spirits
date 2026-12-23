<?php

namespace App\Http\Requests\Backend\Catalog;

use App\Services\Products\ProductContentRules;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

/** One size of a product, with its tags. */
class UpdateProductItemRequest extends CatalogRequest
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        // A page has a form per size; each shows its own errors.
        $this->errorBag = 'item-'.$this->route('item')->getKey();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'product_item_sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
            'tags' => ['array'],
            'tags.*' => ['integer', 'distinct', Rule::exists('product_tags', 'product_tag_id')],
        ] + ProductContentRules::item();
    }

    /** @return array<string, mixed> */
    public function fields(): array
    {
        return Arr::except($this->validated(), 'tags');
    }

    /** @return list<int> */
    public function tags(): array
    {
        return array_map(intval(...), $this->validated('tags') ?? []);
    }
}
