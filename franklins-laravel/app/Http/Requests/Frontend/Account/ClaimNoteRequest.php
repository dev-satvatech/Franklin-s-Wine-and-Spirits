<?php

namespace App\Http\Requests\Frontend\Account;

use Illuminate\Foundation\Http\FormRequest;

/** A customer's note on their own claim. Whose claim it is, is checked by the controller. */
class ClaimNoteRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'note' => ['required', 'string', 'max:2000'],
            'email_copy' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['note.max' => 'Keep your note under 2,000 characters.', 'note.*' => 'Write your note first.'];
    }
}
