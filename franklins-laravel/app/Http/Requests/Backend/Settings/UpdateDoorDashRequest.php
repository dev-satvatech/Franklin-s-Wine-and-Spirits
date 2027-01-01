<?php

namespace App\Http\Requests\Backend\Settings;

use App\Enums\DoorDashEnvironment;
use App\Services\DoorDash\DoorDashSettings;
use App\Services\DoorDash\DoorDashToken;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The DoorDash card. An empty signing secret keeps the saved one, because the page never shows it; empty IDs remove the credentials of
 * that environment. The chosen environment needs all three while DoorDash is on, and a switch to Production has to be confirmed.
 */
class UpdateDoorDashRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $settings = app(DoorDashSettings::class);
        $credentials = [];
        foreach (DoorDashEnvironment::cases() as $environment) {
            $saved = $settings->credentials($environment);
            $values = [];
            foreach (array_keys(DoorDashSettings::FIELDS) as $field) {
                $typed = $this->input("credentials.{$environment->value}.{$field}");
                $values[$field] = is_scalar($typed) ? trim((string) $typed) : '';
            }
            if ($values['signing_secret'] === '' && ($values['developer_id'] !== '' || $values['key_id'] !== '')) {
                $values['signing_secret'] = $saved['signing_secret'];
            }
            $credentials[$environment->value] = $values;
        }
        $this->merge(['credentials' => $credentials, 'enabled' => $this->boolean('enabled')]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = [
            'enabled' => ['required', 'boolean'],
            'environment' => ['required', Rule::enum(DoorDashEnvironment::class)],
            'confirm_production' => $this->startsProduction() ? ['accepted'] : ['nullable'],
        ];
        foreach (DoorDashEnvironment::cases() as $environment) {
            $name = $environment->value;
            // Some filled in: all are needed. Production is only chosen with working credentials, also while DoorDash is off.
            $needed = implode('', (array) $this->input("credentials.{$name}")) !== '' || ($this->input('environment') === $name && ($this->boolean('enabled') || $environment === DoorDashEnvironment::Production));
            foreach (['developer_id', 'key_id'] as $field) {
                $rules["credentials.{$name}.{$field}"] = ['bail', $needed ? 'required' : 'nullable', 'string', 'regex:/^[A-Za-z0-9_-]{8,100}$/'];
            }
            $rules["credentials.{$name}.signing_secret"] = ['bail', $needed ? 'required' : 'nullable', 'string', 'max:200', fn ($attribute, $value, $fail) => strlen(DoorDashToken::decode($value)) >= 16 ?: $fail('Copy the whole signing secret from the DoorDash portal.')];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'environment.*' => 'Choose Sandbox or Production.',
            'confirm_production.*' => 'Tick this box to use Production.',
            'credentials.*.developer_id.required' => 'Fill in the developer ID.',
            'credentials.*.key_id.required' => 'Fill in the key ID.',
            'credentials.*.signing_secret.required' => 'Fill in the signing secret.',
            'credentials.*.signing_secret.max' => 'Copy the signing secret from the DoorDash portal.',
            'credentials.*.*.regex' => 'Copy this from the DoorDash portal: letters, digits and dashes.',
        ];
    }

    public function environment(): DoorDashEnvironment
    {
        return DoorDashEnvironment::from($this->validated('environment'));
    }

    /** @return array<string, array<string, string>> */
    public function credentials(): array
    {
        return array_map(fn (array $values) => array_map(strval(...), $values), $this->validated('credentials'));
    }

    private function startsProduction(): bool
    {
        return $this->input('environment') === DoorDashEnvironment::Production->value && app(DoorDashSettings::class)->environment() !== DoorDashEnvironment::Production;
    }
}
