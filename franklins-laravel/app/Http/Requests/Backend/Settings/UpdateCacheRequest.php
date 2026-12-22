<?php

namespace App\Http\Requests\Backend\Settings;

use App\Services\Settings\CacheSettings;
use Illuminate\Foundation\Http\FormRequest;

/** The cache switch, or how long cached data is kept. */
class UpdateCacheRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'enabled' => ['required_without:duration', 'boolean'],
            'duration' => ['integer', 'between:'.CacheSettings::MIN_SECONDS.','.CacheSettings::MAX_SECONDS],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        $message = 'Enter a number of seconds from '.CacheSettings::MIN_SECONDS.' to '.CacheSettings::MAX_SECONDS.' (30 days).';

        return ['duration.integer' => $message, 'duration.between' => $message];
    }
}
