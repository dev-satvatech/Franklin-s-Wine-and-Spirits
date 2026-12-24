<?php

namespace App\Http\Requests\Backend\Catalog;

use App\Models\ProductTag;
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
            'tags.*' => ['integer', 'distinct', Rule::in($this->choices())],
        ] + ProductContentRules::item();
    }

    /** Active tags, and those the size has: one may have been switched off while the page was open. @return list<int> */
    private function choices(): array
    {
        return [...ProductTag::query()->active()->pluck('product_tag_id'), ...$this->route('item')->tags()->pluck('product_tags.product_tag_id')];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['tags.*.in' => 'This tag is inactive or was deleted. Refresh the page to see the tags you can choose.'] + parent::messages();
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
