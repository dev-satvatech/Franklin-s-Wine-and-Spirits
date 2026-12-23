<?php

namespace App\Http\Requests\Frontend\Auth;

use App\Models\User;
use App\Services\Settings\StoreSettings;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class RegisterRequest extends FormRequest
{
    /** Minimum age to hold an account (alcohol sales). */
    public const MINIMUM_AGE = 21;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => mb_strtolower(trim((string) $this->input('email'))),
            'phone' => trim((string) $this->input('phone')) ?: null,
        ]);
    }

    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:'.User::class.',email'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^\+?[0-9 ().-]{7,20}$/'],
            // Digits only (so "01" is accepted); after() checks that they make a real date.
            'dob_month' => ['required', 'digits_between:1,2'],
            'dob_day' => ['required', 'digits_between:1,2'],
            'dob_year' => ['required', 'digits:4'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'agree_promotions' => ['nullable', 'boolean'],
        ];
    }

    /** The three date of birth boxes must make a real date, and the customer must be 21 or older. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->hasAny(['dob_month', 'dob_day', 'dob_year'])) {
                    return;
                }

                $dob = $this->dateOfBirth();
                if ($dob === null || $dob->year < 1900) {
                    $validator->errors()->add('dob_month', 'Enter a real date of birth.');
                } elseif ($dob->copy()->shiftTimezone(StoreSettings::timezone())->age < self::MINIMUM_AGE) {
                    $validator->errors()->add('dob_month', $this->underageMessage());
                }
            },
        ];
    }

    protected function underageMessage(): string
    {
        return 'You must be '.self::MINIMUM_AGE.' or older to create an account.';
    }

    public function dateOfBirth(): ?Carbon
    {
        $month = (int) $this->input('dob_month');
        $day = (int) $this->input('dob_day');
        $year = (int) $this->input('dob_year');

        return checkdate($month, $day, $year) ? Carbon::createFromDate($year, $month, $day)->startOfDay() : null;
    }

    public function attributes(): array
    {
        return [
            'first_name' => 'first name',
            'last_name' => 'last name',
            'dob_month' => 'birth month',
            'dob_day' => 'birth day',
            'dob_year' => 'birth year',
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'There is already an account with this email. Sign in or reset your password.',
            'phone.regex' => 'Enter a phone number using digits, for example 615-555-0123.',
        ];
    }

    /** Validated data in the shape CustomerRegistrar expects. */
    public function registrationData(): array
    {
        return [
            'first_name' => $this->validated('first_name'),
            'last_name' => $this->validated('last_name'),
            'email' => $this->validated('email'),
            'phone' => $this->validated('phone'),
            'password' => $this->validated('password'),
            'dob' => $this->dateOfBirth(),
            'agree_promotions' => $this->boolean('agree_promotions'),
        ];
    }
}
