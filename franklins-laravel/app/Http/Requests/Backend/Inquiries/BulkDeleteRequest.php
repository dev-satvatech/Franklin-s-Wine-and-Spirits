<?php

namespace App\Http\Requests\Backend\Inquiries;

use Illuminate\Foundation\Http\FormRequest;

/** The ticked rows to delete. */
class BulkDeleteRequest extends FormRequest
{
    use SelectsInquiries;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return $this->selectionRules();
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return $this->selectionMessages();
    }
}
