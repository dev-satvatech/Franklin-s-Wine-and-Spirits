<?php

namespace App\Http\Requests\Backend\Users;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/** A new password for someone else, without their current one. Who may do this for whom is the "edit-user" gate on the route. */
class ResetPasswordRequest extends FormRequest
{
    protected $errorBag = 'password';

    /** @return array<string, mixed> */
    public function rules(): array
    {
        // The same rule as sign-up and reset (AppServiceProvider).
        return ['new_password' => ['required', 'string', 'confirmed', Password::defaults()]];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['new_password.confirmed' => 'The two new passwords do not match.'];
    }
}
