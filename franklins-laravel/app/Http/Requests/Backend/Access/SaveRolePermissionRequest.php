<?php

namespace App\Http\Requests\Backend\Access;

use Illuminate\Foundation\Http\FormRequest;

/** One tick on the Permissions tab. What the person may give is checked by RoleEditor. */
class SaveRolePermissionRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['allowed' => ['required', 'boolean']];
    }
}
