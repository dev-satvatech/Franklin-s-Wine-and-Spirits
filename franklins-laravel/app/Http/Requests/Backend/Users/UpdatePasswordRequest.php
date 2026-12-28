<?php

namespace App\Http\Requests\Backend\Users;

use App\Http\Requests\Frontend\Account\UpdatePasswordRequest as CustomerPasswordRequest;

/** The rules of My Account, for the account that is signed in to the Admin Panel. */
class UpdatePasswordRequest extends CustomerPasswordRequest
{
    protected function getRedirectUrl(): string
    {
        return route('admin.profile.show');
    }

    public function rules(): array
    {
        return ['current_password' => ['bail', 'required', 'string', 'current_password:admin']] + parent::rules();
    }
}
