<?php

namespace App\Http\Requests\Backend\Emails;

use App\Services\Emails\MailSettings;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** The mail server. An empty password keeps the saved one, because the page never shows it, but only for the same server and username. */
class UpdateMailServerRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['own' => $this->boolean('own')]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ! $this->boolean('own') ? ['own' => ['boolean']] : [
            'own' => ['boolean'],
            'host' => ['required', 'string', 'max:255', 'regex:/^[a-z0-9]([a-z0-9.-]*[a-z0-9])?$/i'],
            'port' => ['required', 'integer', 'between:1,65535'],
            'encryption' => ['required', Rule::in(array_keys(MailSettings::ENCRYPTIONS))],
            'username' => ['nullable', 'string', 'max:255', Rule::requiredIf($this->filled('password'))],
            'password' => ['nullable', 'string', 'max:255', Rule::requiredIf($this->filled('username') && ! $this->keepsPassword())],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'host.*' => 'Enter the server’s name, for example smtp.example.com.',
            'port.*' => 'Enter a port from 1 to 65535, usually 587 or 465.',
            'encryption.*' => 'Choose the security from the list.',
            'username.required' => 'Enter the username that belongs to the password.',
            'password.required' => 'Enter the password for this server and username.',
        ];
    }

    /** @return array{host: string, port: string, encryption: string, username: string, password: string}|null null: use .env */
    public function mailServer(): ?array
    {
        if (! $this->boolean('own')) {
            return null;
        }

        return [
            'host' => $this->validated('host'),
            'port' => (string) $this->validated('port'),
            'encryption' => $this->validated('encryption'),
            'username' => (string) $this->validated('username'),
            'password' => match (true) {
                ! $this->filled('username') => '',
                $this->filled('password') => (string) $this->validated('password'),
                default => app(MailSettings::class)->server()['password'],
            },
        ];
    }

    /** Never sends a saved password to another server. */
    private function keepsPassword(): bool
    {
        $saved = app(MailSettings::class)->server();

        return $saved['password'] !== '' && $saved['host'] === $this->input('host') && $saved['username'] === $this->input('username');
    }
}
