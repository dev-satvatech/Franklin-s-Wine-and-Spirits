<?php

namespace App\Http\Requests\Backend\Inquiries;

use Illuminate\Foundation\Http\FormRequest;

class StoreNoteRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'note' => ['required', 'string', 'max:2000'],
            'email_customer' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['note.max' => 'A note can be up to 2,000 characters.', 'note.*' => 'Write the note first.'];
    }
}
