<?php

namespace App\Http\Requests\Backend\Settings;

use App\Services\Settings\TrackingCodes;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** The fields of the "Global Scripts & Tracking" card. An empty field takes its scripts off the website. */
class UpdateTrackingRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return array_fill_keys(TrackingCodes::KEYS, ['bail', 'present', 'nullable', 'string', 'max:'.TrackingCodes::MAX_LENGTH]);
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isEmpty()) {
                foreach (TrackingCodes::problems(array_map(strval(...), $this->only(TrackingCodes::KEYS))) as $key => $problem) {
                    $validator->errors()->add($key, $problem);
                }
            }
        }];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            '*.present' => 'This field was not sent. Refresh the page and try again.',
            '*.max' => 'This is too long. Paste only the code from the provider.',
        ];
    }

    /** @return array<string, string> by option key */
    public function codes(): array
    {
        return array_map(fn (?string $code) => str_replace("\r\n", "\n", (string) $code), $this->validated());
    }
}
