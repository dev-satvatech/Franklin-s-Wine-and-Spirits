<?php

namespace App\Http\Requests\Backend\Access;

use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Which roles the person may give is checked by RoleAssigner. */
class SaveStaffRolesRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'roles' => ['array'],
            'roles.*' => ['string', 'distinct', Rule::in(Role::query()->where('name', '!=', Role::CUSTOMER)->pluck('name'))],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['roles.*.in' => 'One of the roles no longer exists. Refresh the page and try again.'];
    }
}
