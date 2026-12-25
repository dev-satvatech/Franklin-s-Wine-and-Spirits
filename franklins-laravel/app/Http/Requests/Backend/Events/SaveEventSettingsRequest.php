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
            EventSettings::CANCEL => ['required', 'boolean'],
            EventSettings::CANCEL_MINUTES => ['exclude_unless:'.EventSettings::CANCEL.',1', 'required', 'integer', 'between:0,'.EventSettings::MAX_CANCEL_MINUTES],
            EventSettings::INTRO => ['nullable', 'string', 'max:'.EventSettings::INTRO_MAX],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [EventSettings::RSVP => 'booking', EventSettings::CANCEL => 'bookings cancellable', EventSettings::CANCEL_MINUTES => 'cancellation deadline', EventSettings::INTRO => 'intro text'];
    }
}
