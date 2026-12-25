<?php

namespace App\Http\Requests\Backend\Emails;

/** The words on the page and the address to send them to. */
class TestEmailRequest extends EmailWordsRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return parent::rules() + ['to' => ['required', 'string', 'email', 'max:255']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return parent::messages() + ['to.*' => 'Enter a valid email address.'];
    }
}
