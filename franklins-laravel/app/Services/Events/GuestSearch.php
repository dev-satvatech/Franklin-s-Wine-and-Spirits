<?php

namespace App\Services\Events;

use App\Models\StoreEvent;
use App\Models\StoreEventRsvp;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

/**
 * The search in the Guests card of an event: bookings with every word in their name, email or phone. A phone number may be
 * typed with or without its signs, and "jose" finds "José". The whole list is on the page anyway, so it is searched here.
 */
class GuestSearch
{
    /** Characters before suggestions show; the search box has the same number. */
    public const MIN_LENGTH = 2;

    public const SUGGESTIONS = 6;

    /** In the order of the card. @return Collection<int, StoreEventRsvp> */
    public function find(StoreEvent $event, string $search): Collection
    {
        $search = $this->plain($search);
        if ($search === '') {
            return new Collection;
        }
        $words = preg_split('/\s+/', $search);
        $digits = preg_match('/^[\d\s()+.\-]+$/', $search) ? $this->digits($search) : '';

        return $event->guestList()->filter(function (StoreEventRsvp $rsvp) use ($words, $digits): bool {
            $text = $this->plain("{$rsvp->store_event_rsvp_name} {$rsvp->store_event_rsvp_email} {$rsvp->store_event_rsvp_phone}");

            return Str::containsAll($text, $words) || ($digits !== '' && str_contains($this->digits($rsvp->store_event_rsvp_phone), $digits));
        })->values();
    }

    private function plain(string $text): string
    {
        return trim(mb_strtolower(Str::ascii($text)));
    }

    private function digits(string $text): string
    {
        return preg_replace('/\D/', '', $text);
    }
}
