<?php

namespace App\Http\Requests\Backend\LoginLogs;

use App\Services\Admin\LoginLogListing;
use Illuminate\Foundation\Http\FormRequest;

/** The ticked rows of the login logs. */
class DeleteLoginLogsRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'logs' => ['bail', 'required', 'array', 'max:'.LoginLogListing::PER_PAGE],
            'logs.*' => ['required', 'integer', 'min:1'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'logs.required' => 'Select at least one log.',
            'logs.max' => 'Select at most :max logs at a time.',
        ];
    }
}
