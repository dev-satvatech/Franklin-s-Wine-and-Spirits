<?php

namespace App\Http\Requests\Frontend\Account;

use App\Http\Requests\Frontend\Auth\RegisterRequest;
use App\Services\Account\AccountPage;
use Illuminate\Support\Arr;

/**
 * Personal information in My Account: the sign-up rules (RegisterRequest) for the fields that can be changed. The
 * email address and password have no rule here, so anything sent for them is ignored.
 */
class UpdateProfileRequest extends RegisterRequest
{
    protected $errorBag = 'profile';

    protected function getRedirectUrl(): string
    {
        return AccountPage::url('account-details');
    }

    public function rules(): array
    {
        return Arr::only(parent::rules(), ['first_name', 'last_name', 'phone', 'dob_month', 'dob_day', 'dob_year']);
    }

    protected function underageMessage(): string
    {
        return 'You must be '.self::MINIMUM_AGE.' or older to have an account.';
    }

    /** Validated data in the shape CustomerProfile expects. */
    public function profileData(): array
    {
        return [
            'first_name' => $this->validated('first_name'),
            'last_name' => $this->validated('last_name'),
            'phone' => $this->validated('phone'),
            'dob' => $this->dateOfBirth(),
        ];
    }
}
