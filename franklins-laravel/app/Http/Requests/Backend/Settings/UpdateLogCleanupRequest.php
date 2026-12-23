<?php

namespace App\Http\Requests\Backend\Settings;

use App\Services\Settings\LogCleanup;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** When the automatic log cleanup runs, and how long logs are kept. */
class UpdateLogCleanupRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'frequency' => ['required', 'string', Rule::in(array_keys(LogCleanup::FREQUENCIES))],
            'time' => ['required', 'date_format:H:i'],
            'days' => ['required', 'integer', 'between:'.LogCleanup::MIN_DAYS.','.LogCleanup::MAX_DAYS],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'frequency.*' => 'Choose how often from the list.',
            'time.*' => 'Enter a time, like 03:30 AM.',
            'days.*' => 'Enter a whole number of days from '.LogCleanup::MIN_DAYS.' to '.LogCleanup::MAX_DAYS.'.',
        ];
    }
}
