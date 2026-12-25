<?php

namespace App\Http\Requests\Backend\Events;

use App\Http\Requests\Frontend\EventRsvpRequest;
use App\Models\StoreEvent;

/** An RSVP staff write down. Unlike the website's form, the email address may be missing and nobody ticks the age box. */
class AddRsvpRequest extends EventRsvpRequest
{
    public function isSpam(): bool
    {
        return false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = parent::rules();
        unset($rules['age_confirm']);
        $rules['email'][0] = 'nullable';

        return $rules;
    }

    protected function getRedirectUrl(): string
    {
        return route('admin.events.show', $this->route('event')).'#guests';
    }

    protected function largestGroup(): int
    {
        return StoreEvent::MAX_SEATS; // staff may take a larger group than the website does; the seats left still count
    }
}
