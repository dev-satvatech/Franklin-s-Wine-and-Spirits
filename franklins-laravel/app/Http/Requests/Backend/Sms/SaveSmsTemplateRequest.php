<?php

namespace App\Http\Requests\Backend\Sms;

use App\Models\SmsTemplate;
use App\Services\Sms\SmsSender;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** A new or changed SMS template. */
class SaveSmsTemplateRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        // Browsers send line breaks as two characters, which the field's own counter counts as one.
        if (is_string($this->input('body'))) {
            $this->merge(['body' => str_replace("\r\n", "\n", $this->input('body'))]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['bail', 'required', 'string', 'max:100',
                Rule::unique(SmsTemplate::class, 'sms_template_title')->ignore($this->route('template'))],
            'body' => ['required', 'string', 'max:'.SmsSender::MAX_LENGTH],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'title.required' => 'Enter a title.',
            'title.max' => 'Keep the title under :max characters.',
            'title.unique' => 'Another template already has this title.',
            'body.required' => 'Write the message.',
            'body.max' => 'Keep the message under :max characters.',
        ];
    }

    /** @return array<string, string> the columns of the SmsTemplate */
    public function template(): array
    {
        return ['sms_template_title' => $this->validated('title'), 'sms_template_body' => $this->validated('body')];
    }
}
