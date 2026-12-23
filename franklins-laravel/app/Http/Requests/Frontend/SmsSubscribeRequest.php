<?php

namespace App\Http\Requests\Frontend;

use App\Support\UsPhone;
use Illuminate\Foundation\Http\FormRequest;

/** Checks the home page's "Get discounts by text" form. sms.js shows these messages. */
class SmsSubscribeRequest extends FormRequest
{
    protected $errorBag = 'sms';

    public function authorize(): bool
    {
        return true;
    }

    /** The hidden "website" field is invisible to people; only spam bots fill it in. */
    public function isSpam(): bool
    {
        return $this->filled('website');
    }

    protected function prepareForValidation(): void
    {
        // A US number in any format becomes "+16155550100"; anything else stays as typed and fails the rule.
        if (is_string($this->input('phone')) && UsPhone::isValid($this->input('phone'))) {
            $this->merge(['phone' => '+1'.UsPhone::digits($this->input('phone'))]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return $this->isSpam() ? [] : [
            // Area codes and exchanges never start with 0 or 1.
            'phone' => ['required', 'string', 'regex:/^\+1[2-9]\d{2}[2-9]\d{6}$/D'],
            'consent' => ['accepted'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'phone.*' => 'Enter a 10-digit US mobile number.',
            'consent.*' => 'Tick the box to agree to text messages.',
        ];
    }

    /** Without JavaScript: back to the form, not to the top of the page. */
    protected function getRedirectUrl(): string
    {
        return route('home').'#sms';
    }
}
