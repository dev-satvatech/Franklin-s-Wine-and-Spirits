<?php

namespace App\Http\Requests\Backend\Notifications;

use App\Services\Notifications\NotificationTypes;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** One card of the Notification types page. */
class NotificationTypeRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(NotificationTypes $types): array
    {
        return [
            'enabled' => ['required', 'boolean', function (string $attribute, mixed $value, Closure $fail) {
                if ($this->boolean('enabled') && ! $this->input('roles') && ! $this->input('users')) {
                    $fail('Choose at least one role or person, or switch this notification off.');
                }
            }],
            'roles' => ['array'],
            'roles.*' => ['string', 'distinct', Rule::in(array_keys($types->roles()))],
            'users' => ['array'],
            'users.*' => ['integer', 'distinct', Rule::in($types->staff()->modelKeys())],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['users.*.in' => 'Someone you chose is not staff any more. Refresh the page and try again.'];
    }
}
