<?php

namespace App\Http\Requests\Backend\Emails;

use App\Enums\EmailTemplate;
use App\Services\Emails\EmailTemplates;
use App\Services\Emails\EmailWords;
use App\Support\RichText;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** The words of an email, to save, preview or test. */
class EmailWordsRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $line = fn (string $key) => is_string($this->input($key)) ? trim((string) preg_replace('/\s+/u', ' ', $this->input($key))) : $this->input($key);
        $body = $this->input('body');

        $this->merge(['subject' => $line('subject'), 'title' => $line('title'), 'body' => is_string($body) && strlen($body) <= 60000 ? RichText::clean($body) : $body]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'subject' => ['required', 'string', 'max:200'],
            'title' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:20000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'subject.required' => 'Write a subject.',
            'title.required' => 'Write a title.',
            'body.required' => 'Write the text of the email.',
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isEmpty()) {
                foreach (app(EmailTemplates::class)->problems($this->template(), $this->words()) as $field => $problem) {
                    $validator->errors()->add($field, $problem);
                }
            }
        }];
    }

    public function template(): EmailTemplate
    {
        return $this->route('template');
    }

    public function words(): EmailWords
    {
        return new EmailWords($this->input('subject'), $this->input('title'), $this->input('body'));
    }
}
