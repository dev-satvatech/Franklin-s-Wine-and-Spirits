<?php

namespace App\Http\Requests\Backend\Storefront;

use Illuminate\Foundation\Http\FormRequest;

class ReorderHomeBannersRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'order' => ['required', 'list'],
            'order.*' => ['integer', 'distinct'],
        ];
    }

    /** @return list<int> */
    public function ids(): array
    {
        return array_map(intval(...), $this->validated('order'));
    }
}
