<?php

namespace App\Http\Requests\Backend\Access;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** What the person may give is checked by RoleEditor. */
class SaveRoleRequest extends FormRequest
{
    /** The Super Admin role may do everything and never changes. */
    public function authorize(): bool
    {
        return ! $this->route('role')?->isSuperAdmin();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:100', Rule::unique(Role::class, 'label')->ignore($this->route('role'))],
            'description' => ['nullable', 'string', 'max:500'],
            'permissions' => ['array', 'max:1000'],
            'permissions.*' => ['string', Rule::in(Permission::query()->pluck('name'))],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'label.unique' => 'Another role already has this name.',
            'permissions.*.in' => 'One of the permissions no longer exists. Refresh the page and try again.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['label' => 'name'];
    }
}
