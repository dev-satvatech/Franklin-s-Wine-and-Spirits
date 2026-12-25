<?php

namespace App\Http\Requests\Backend\Emails;

use Illuminate\Foundation\Http\FormRequest;

/** Who gets the emails to the store. One address each; what an empty one means is in StoreSettings. */
class UpdateStoreEmailsRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'order_email' => ['nullable', 'string', 'email', 'max:255'],
            'events_email' => ['nullable', 'string', 'email', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['*' => 'Enter one valid email address.'];
    }
}
