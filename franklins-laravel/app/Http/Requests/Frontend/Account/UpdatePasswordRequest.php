<?php

namespace App\Http\Requests\Frontend\Account;

use App\Services\Account\AccountPage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class UpdatePasswordRequest extends FormRequest
{
    protected $errorBag = 'password';

    public function authorize(): bool
    {
        return true;
    }

    protected function getRedirectUrl(): string
    {
        return AccountPage::url('account-details');
    }

    public function rules(): array
    {
        return [
            'current_password' => ['bail', 'required', 'string', 'current_password:web'],
            // The same rule as sign-up and reset (AppServiceProvider).
            'new_password' => ['required', 'string', 'confirmed', 'different:current_password', Password::defaults()],
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.current_password' => 'Your current password is not right.',
            'new_password.different' => 'Choose a password that is different from your current one.',
            'new_password.confirmed' => 'The two new passwords do not match.',
        ];
    }
}
