<?php

namespace App\Http\Requests\Backend\Customers;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/** An admin sets a customer's password, and confirms with their own first. */
class SetPasswordRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'your_password' => ['bail', 'required', 'string', 'current_password:admin'],
            // The same rule as sign-up and reset (AppServiceProvider).
            'new_password' => ['required', 'string', 'confirmed', Password::defaults()],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'your_password.required' => 'Enter your own password.',
            'your_password.current_password' => 'Your own password is not right.',
            'new_password.confirmed' => 'The two new passwords do not match.',
        ];
    }
}
