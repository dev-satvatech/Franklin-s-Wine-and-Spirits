<?php

namespace App\Http\Requests\Backend\Emails;

use Illuminate\Foundation\Http\FormRequest;

/** Who emails come from. Empty fields use what is in .env. */
class UpdateSenderRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'from_name' => ['nullable', 'string', 'max:100', 'not_regex:/[\r\n<>"]/'],
            'from_address' => ['nullable', 'string', 'email', 'max:255'],
            'reply_to' => ['nullable', 'string', 'email', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'from_name.*' => 'Enter a name of up to 100 characters, without < > or ".',
            'from_address.*' => 'Enter a valid email address.',
            'reply_to.*' => 'Enter a valid email address.',
        ];
    }
}
