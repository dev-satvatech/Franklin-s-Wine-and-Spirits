<?php

namespace App\Http\Requests\Backend\Settings;

use App\Services\Settings\TrackingCodes;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/** The codes of the "Google Analytics & Tracking" card. An empty field takes its code off the website. */
class UpdateTrackingRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return array_map(fn (string $key) => [
            'bail', 'present', 'nullable', 'string', 'max:'.TrackingCodes::MAX_LENGTH,
            function (string $attribute, mixed $value, Closure $fail) use ($key) {
                if ($problem = TrackingCodes::problem($key, $value)) {
                    $fail($problem);
                }
            },
        ], array_combine(TrackingCodes::KEYS, TrackingCodes::KEYS));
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
