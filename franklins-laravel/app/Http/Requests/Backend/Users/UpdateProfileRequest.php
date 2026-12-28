<?php

namespace App\Http\Requests\Backend\Users;

use App\Http\Requests\Frontend\Auth\RegisterRequest;
use App\Models\User;
use App\Services\Settings\StoreSettings;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * My Profile in the Admin Panel: the sign-up rules (RegisterRequest) for the fields that can be changed, with the date of
 * birth in one field. The email address has no rule here, so anything sent for it is ignored.
 */
class UpdateProfileRequest extends RegisterRequest
{
    /** The account that is changed. */
    protected function account(): User
    {
        return $this->user();
    }

    public function rules(): array
    {
        return Arr::only(parent::rules(), ['first_name', 'last_name', 'phone']) + [
            // An account from before it was asked for may stay without one, but it can't be taken away.
            'dob' => ['bail', Rule::requiredIf($this->account()->user_dob !== null), 'nullable', 'string', 'date_format:Y-m-d', 'after_or_equal:1900-01-01'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->has('dob') || ! $this->filled('dob')) {
                    return;
                }
                if ($this->dateOfBirth()->shiftTimezone(StoreSettings::timezone())->age < self::MINIMUM_AGE) {
                    $validator->errors()->add('dob', $this->underageMessage());
                }
            },
        ];
    }

    protected function underageMessage(): string
    {
        return 'An account needs an age of '.self::MINIMUM_AGE.' or older.';
    }

    public function dateOfBirth(): ?Carbon
    {
        return $this->filled('dob') ? Carbon::createFromFormat('!Y-m-d', $this->input('dob')) : null;
    }

    public function attributes(): array
    {
        return ['dob' => 'date of birth'] + parent::attributes();
    }

    public function messages(): array
    {
        return ['dob.date_format' => 'Enter a real date of birth.', 'dob.after_or_equal' => 'Enter a real date of birth.'] + parent::messages();
    }

    /** @return array{first_name: string, last_name: string, phone: string|null, dob: Carbon|null} in the shape CustomerProfile expects */
    public function profileData(): array
    {
        return Arr::only($this->validated(), ['first_name', 'last_name', 'phone']) + ['dob' => $this->dateOfBirth()];
    }
}
