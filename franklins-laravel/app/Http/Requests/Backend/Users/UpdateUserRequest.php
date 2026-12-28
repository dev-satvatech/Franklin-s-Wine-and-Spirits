<?php

namespace App\Http\Requests\Backend\Users;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/** Someone else's details: those of My Profile and the email address. Who may change whose is the "edit-user" gate on the route. */
class UpdateUserRequest extends UpdateProfileRequest
{
    protected function account(): User
    {
        return $this->route('user');
    }

    public function rules(): array
    {
        return parent::rules() + [
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class, 'email')->ignore($this->account())],
        ];
    }

    public function messages(): array
    {
        return ['email.unique' => 'Another account already has this email address.'] + parent::messages();
    }

    /** @return array{first_name: string, last_name: string, phone: string|null, dob: Carbon|null, email: string} */
    public function profileData(): array
    {
        return parent::profileData() + ['email' => $this->validated('email')];
    }
}
