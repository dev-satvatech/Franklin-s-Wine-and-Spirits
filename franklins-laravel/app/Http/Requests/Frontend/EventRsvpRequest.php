<?php

namespace App\Http\Requests\Frontend;

use App\Models\StoreEvent;
use App\Services\Settings\StoreDetails;
use Illuminate\Foundation\Http\FormRequest;

/** The RSVP form on an event's page. Whether there is room is checked when it is saved (App\Services\Events\EventRsvps). */
class EventRsvpRequest extends FormRequest
{
    /** The hidden "website" field is invisible to people; only spam bots fill it in. */
    public function isSpam(): bool
    {
        return $this->filled('website');
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($this->input('email')))]);
        }
        if (is_string($this->input('phone'))) {
            $this->merge(['phone' => StoreDetails::displayPhone($this->input('phone'))]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        if ($this->isSpam()) {
            return [];
        }

        return [
            'name' => ['required', 'string', 'max:200'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^\(\d{3}\) \d{3}-\d{4}$/D'],
            'guests' => ['required', 'integer', 'min:1', 'max:'.$this->largestGroup()],
            'age_confirm' => ['accepted'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.*' => 'Enter your name.',
            'email.*' => 'Enter an email address like name@example.com.',
            'phone.*' => 'Enter a 10-digit phone number.',
            'guests.*' => 'Enter how many people are coming (1 to '.$this->largestGroup().').',
            'age_confirm.accepted' => 'Confirm that everyone coming is 21 or older.',
        ];
    }

    /** @return array{name: string, email: string|null, phone: string, guests: int} */
    public function rsvpData(): array
    {
        return ['email' => null, ...$this->safe()->only(['name', 'email', 'phone']), 'guests' => $this->integer('guests')];
    }

    /** Back to the form, not to the top of the page. */
    protected function getRedirectUrl(): string
    {
        return route('events.show', $this->route('event')->store_event_slug).'#rsvp';
    }

    /** The event's own limit. Places that are gone are a message of their own. */
    protected function largestGroup(): int
    {
        return $this->route('event')->store_event_rsvp_max_guests ?? StoreEvent::MAX_GUESTS;
    }
}
