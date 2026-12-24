<?php

namespace App\Http\Requests\Backend\Sms;

use App\Services\Sms\SmsSender;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/** A new text message. Which numbers can get it is decided by SmsSender. */
class SendSmsRequest extends FormRequest
{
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
            'recipients' => ['required', 'in:selected,all'],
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
            'subscribers.required' => 'Select at least one subscriber.',
            'subscribers.max' => 'Select at most :max subscribers, or choose all.',
        ];
    }

    /** @return list<int>|null null: everyone who is subscribed */
    public function subscribers(): ?array
    {
        return $this->validated('recipients') === 'all' ? null : array_map(intval(...), array_values($this->validated('subscribers')));
    }
}
