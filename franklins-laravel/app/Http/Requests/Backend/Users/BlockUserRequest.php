<?php

namespace App\Http\Requests\Backend\Users;

use Illuminate\Foundation\Http\FormRequest;

/** Blocks an account, with a note for staff if there is one. Who may do it is the "block-user" gate on the route. */
class BlockUserRequest extends FormRequest
{
    protected $errorBag = 'block';

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['blocked_note' => ['nullable', 'string', 'max:500']];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['blocked_note' => 'note'];
    }
}
