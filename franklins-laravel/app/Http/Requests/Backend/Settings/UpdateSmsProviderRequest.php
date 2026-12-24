<?php

namespace App\Http\Requests\Backend\Settings;

use App\Services\Sms\SmsSettings;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** The chosen SMS provider and its details. An empty secret keeps the saved one, because the page never shows it. */
class UpdateSmsProviderRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $name = $this->provider();
        if ($name === '') {
            return;
        }
        $settings = app(SmsSettings::class);
        $typed = $this->input("sms_details.{$name}");
        $saved = $settings->values($name);

        $values = [];
        foreach ($settings->providers()[$name]::fields() as $field) {
            $value = is_scalar($typed[$field->name] ?? null) ? trim((string) $typed[$field->name]) : '';
            // A phone number may be typed as (615) 555-0100.
            if (preg_match('/^\+?[\d\s().-]+$/', $value)) {
                $value = preg_replace('/[^\d+]/', '', $value);
                $value = strlen($value) === 10 ? '+1'.$value : $value;
            }
            $values[$field->name] = $value === '' && $field->secret ? $saved[$field->name] : $value;
        }
        $this->merge(['sms_details' => [$name => $values]]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = ['provider' => ['nullable', 'string', Rule::in(array_keys($this->providers()))]];
        foreach ($this->fields() as $field) {
            $rules["sms_details.{$this->provider()}.{$field->name}"] = ['bail', 'required', 'string', 'regex:'.$field->pattern];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        $messages = ['provider.*' => 'Choose a provider from the list.'];
        foreach ($this->fields() as $field) {
            $messages["sms_details.{$this->provider()}.{$field->name}.*"] = $field->problem;
        }

        return $messages;
    }

    /** The provider's name; '' for none or an unknown one, which rules() refuses. */
    public function provider(): string
    {
        $name = $this->input('provider');

        return is_string($name) && isset($this->providers()[$name]) ? $name : '';
    }

    /** @return array<string, string> */
    public function values(): array
    {
        return $this->provider() === '' ? [] : $this->validated("sms_details.{$this->provider()}");
    }

    private function providers(): array
    {
        return app(SmsSettings::class)->providers();
    }

    private function fields(): array
    {
        return $this->provider() === '' ? [] : $this->providers()[$this->provider()]::fields();
    }
}
