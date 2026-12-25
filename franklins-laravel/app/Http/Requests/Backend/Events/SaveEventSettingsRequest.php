<?php

namespace App\Http\Requests\Backend\Events;

use App\Services\Events\EventSettings;
use Illuminate\Foundation\Http\FormRequest;

class SaveEventSettingsRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            EventSettings::RSVP => ['required', 'boolean'],
            EventSettings::INTRO => ['nullable', 'string', 'max:'.EventSettings::INTRO_MAX],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [EventSettings::RSVP => 'booking', EventSettings::INTRO => 'intro text'];
    }
}
