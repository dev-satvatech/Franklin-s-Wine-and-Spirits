<?php

namespace App\Services\Events;

use App\Models\StoreEvent;
use App\Services\Settings\OptionService;
use Carbon\CarbonImmutable;

/** The Settings tab of Tastings & Events: RSVP for the whole website, until when guests can cancel, and the words above the events. */
class EventSettings
{
    public const RSVP = 'events_rsvp_enabled';

    public const CANCEL = 'events_cancel_enabled';

    public const CANCEL_DAYS = 'events_cancel_days';

    public const INTRO = 'events_intro';

    /** Options with their own page, so they are not listed with the others on the Settings page. */
    public const KEYS = [self::RSVP, self::CANCEL, self::CANCEL_DAYS, self::INTRO];

    public const DEFAULT_CANCEL_DAYS = 2;

    public const MAX_CANCEL_DAYS = 365;

    public const INTRO_MAX = 300;

    public const DEFAULT_INTRO = 'Come by the store and try something new.';

    /** @var array<string, mixed>|null */
    private ?array $values = null;

    public function __construct(private readonly OptionService $options) {}

    /** On until an admin switches it off. Each event has a switch of its own as well. */
    public function rsvpEnabled(): bool
    {
        return (bool) ($this->values()[self::RSVP] ?? true);
    }

    /** Whether guests may cancel with the link in their email. On until an admin switches it off; staff can always cancel. */
    public function cancelEnabled(): bool
    {
        return (bool) ($this->values()[self::CANCEL] ?? true);
    }

    /** How many days before an event starts guests can cancel for the last time. */
    public function cancelDays(): int
    {
        return (int) ($this->values()[self::CANCEL_DAYS] ?? self::DEFAULT_CANCEL_DAYS);
    }

    /** The moment guests can't cancel any more, at the event's own time of day in the store's zone. Null: guests can't cancel at all. */
    public function cancelUntil(StoreEvent $event): ?CarbonImmutable
    {
        return $this->cancelEnabled() ? $event->startsLocal()->subDays($this->cancelDays()) : null;
    }

    /** As saved, for the form. */
    public function savedIntro(): string
    {
        return trim((string) $this->values()[self::INTRO]);
    }

    public function intro(): string
    {
        return $this->savedIntro() !== '' ? $this->savedIntro() : self::DEFAULT_INTRO;
    }

    /** @param  int|null  $cancelDays  null keeps the saved days, for when guests can't cancel */
    public function save(bool $rsvp, bool $cancel, ?int $cancelDays, ?string $intro): void
    {
        $this->options->set(self::RSVP, $rsvp);
        $this->options->set(self::CANCEL, $cancel);
        if ($cancelDays !== null) {
            $this->options->set(self::CANCEL_DAYS, $cancelDays);
        }
        $this->options->set(self::INTRO, trim((string) $intro));
        $this->values = null;
    }

    /** @return array<string, mixed> */
    private function values(): array
    {
        return $this->values ??= $this->options->many(self::KEYS);
    }
}
