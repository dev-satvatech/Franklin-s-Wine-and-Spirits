<?php

namespace App\Http\Requests\Backend\Notifications;

use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** One card of the Notification types page. */
class NotificationTypeRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'enabled' => ['required', 'boolean', function (string $attribute, mixed $value, Closure $fail) {
                if ($this->boolean('enabled') && ! $this->input('roles') && ! $this->input('users')) {
                    $fail('Choose at least one role or person, or switch this notification off.');
                }
            }],
            'roles' => ['array'],
            'roles.*' => ['string', 'distinct', Rule::in(User::STAFF_ROLES)],
            'users' => ['array'],
            'users.*' => ['integer', 'distinct', Rule::exists('users', 'id')->where(fn ($q) => $q->whereIn('user_role', User::STAFF_ROLES))],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['users.*.exists' => 'Someone you chose is not staff any more. Refresh the page and try again.'];
    }
}
