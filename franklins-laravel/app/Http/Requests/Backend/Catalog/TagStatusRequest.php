<?php

namespace App\Http\Requests\Backend\Catalog;

use Illuminate\Foundation\Http\FormRequest;

/** The switch in the list of tags. It sends the new status, so pressing it in two windows doesn't undo itself. */
class TagStatusRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['status' => ['required', 'boolean']];
    }
}
