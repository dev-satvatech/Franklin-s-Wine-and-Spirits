<?php

namespace App\Http\Requests\Backend\Sms;

use Illuminate\Foundation\Http\FormRequest;

/** The ticked rows of the SMS subscribers. */
class UnsubscribeRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'subscribers' => ['bail', 'required', 'array', 'max:1000'],
            'subscribers.*' => ['integer', 'min:1'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'subscribers.required' => 'Select at least one subscriber.',
            'subscribers.max' => 'Select at most :max subscribers at a time.',
        ];
    }
}
