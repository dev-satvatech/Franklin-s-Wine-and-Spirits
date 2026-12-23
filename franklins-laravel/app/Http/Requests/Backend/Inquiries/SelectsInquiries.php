<?php

namespace App\Http\Requests\Backend\Inquiries;

use App\Services\Admin\InquiryListing;

/** The ticked rows of a list, as one field ("12,15,16"): PHP drops fields after the first 1,000 of a form. */
trait SelectsInquiries
{
    protected function prepareForValidation(): void
    {
        $ids = $this->input('ids');
        $this->merge(['ids' => is_string($ids) && $ids !== '' ? array_values(array_unique(explode(',', $ids))) : null]);
    }

    /** @return array<string, mixed> */
    protected function selectionRules(): array
    {
        return [
            'ids' => ['bail', 'required', 'array', 'max:'.InquiryListing::MAX_SELECTED],
            'ids.*' => ['integer', 'min:1'],
        ];
    }

    /** @return array<string, string> */
    protected function selectionMessages(): array
    {
        return [
            'ids.required' => 'Select at least one row.',
            'ids.max' => 'Select at most :max rows at a time.',
            'ids.*' => 'The selection is not right. Refresh the page and select again.',
        ];
    }

    /** @return list<int> */
    public function ids(): array
    {
        return array_map(intval(...), $this->validated('ids'));
    }
}
