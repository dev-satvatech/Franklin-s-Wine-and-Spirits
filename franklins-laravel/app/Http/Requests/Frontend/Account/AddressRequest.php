<?php

namespace App\Http\Requests\Frontend\Account;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** A saved billing or shipping address (United States only). Ownership is checked by AddressBook. */
class AddressRequest extends FormRequest
{
    protected $errorBag = 'address';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'company' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^\+?[0-9 ().-]{7,20}$/'],
            'line_1' => ['required', 'string', 'max:255'],
            'line_2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', Rule::in(array_keys(config('us_states')))],
            'postal_code' => ['required', 'string', 'regex:/^\d{5}(-\d{4})?$/'],
            'delivery_instructions' => ['nullable', 'string', 'max:500'],
            'is_default' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'first_name.required' => 'Enter a first name.',
            'last_name.required' => 'Enter a last name.',
            'line_1.required' => 'Enter the street address.',
            'city.required' => 'Enter the city.',
            'state.*' => 'Choose a state from the list.',
            'postal_code.*' => 'Enter a 5-digit ZIP code.',
            'phone.regex' => 'Enter a phone number using digits, for example 615-555-0123.',
        ];
    }

    /** @return array<string, string|null> the validated fields as user_addresses columns */
    public function addressData(): array
    {
        $data = [];
        foreach (['first_name', 'last_name', 'company', 'phone', 'line_1', 'line_2', 'city', 'state', 'postal_code', 'delivery_instructions'] as $field) {
            $data['user_address_'.$field] = $this->validated($field);
        }

        return $data;
    }
}
