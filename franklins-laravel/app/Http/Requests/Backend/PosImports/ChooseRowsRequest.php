<?php

namespace App\Http\Requests\Backend\PosImports;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** All rows of a BottlePOS file, or only the first ones to try it out. */
class ChooseRowsRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'rows' => ['required', Rule::in(['all', 'first'])],
            'limit' => ['nullable', 'exclude_unless:rows,first', 'required_if:rows,first', 'integer', 'min:1', 'max:1000000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'rows.required' => 'Choose all rows or the first rows.',
            'limit.*' => 'Enter how many rows to import, 1 or more.',
        ];
    }

    /** The number of rows, or null for all. */
    public function limit(): ?int
    {
        return $this->validated('rows') === 'first' ? (int) $this->validated('limit') : null;
    }
}
