<?php

namespace App\Http\Requests\Backend\Sms;

use App\Services\Sms\SmsSender;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/** A new text message. Which numbers can get it is decided by SmsSender. */
class SendSmsRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        // "+91 98765-43210" becomes "+919876543210".
        if (is_string($this->input('phone'))) {
            $this->merge(['phone' => preg_replace('/[\s().-]+/', '', $this->input('phone'))]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'subject' => ['nullable', 'string', 'max:100'],
            'body' => ['bail', 'required', 'string', 'max:'.SmsSender::MAX_LENGTH, function (string $attribute, string $value, Closure $fail) {
                if ($blanks = SmsSender::blanks($value)) {
                    $fail('Fill in '.implode(', ', $blanks).' first.');
                }
            }],
            'recipients' => ['required', 'in:selected,all,number'],
            // Any country. Only US and Canadian numbers have a fixed length here; the provider knows the others.
            'phone' => ['bail', 'exclude_unless:recipients,number', 'required', 'string', 'regex:/^\+(1[2-9]\d{9}|[2-9]\d{7,14})$/D'],
            'subscribers' => ['bail', 'exclude_unless:recipients,selected', 'required', 'array', 'max:1000'],
            'subscribers.*' => ['integer', 'min:1'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'body.required' => 'Write the message.',
            'body.max' => 'Keep the message under :max characters.',
            'recipients.*' => 'Choose who gets the message.',
            'phone.*' => 'Enter the number with its country code, like +1 615 555 0100 or +91 98765 43210.',
            'subscribers.required' => 'Select at least one subscriber.',
            'subscribers.max' => 'Select at most :max subscribers, or choose all.',
        ];
    }

    /** A number typed by the admin: "+919876543210" */
    public function phone(): ?string
    {
        return $this->validated('phone');
    }

    /** @return list<int>|null null: everyone who is subscribed */
    public function subscribers(): ?array
    {
        return $this->validated('recipients') !== 'selected' ? null : array_map(intval(...), array_values($this->validated('subscribers')));
    }
}
