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

    public const CANCEL_MINUTES = 'events_cancel_minutes';

    /** The deadline in days, as it was saved before it was in minutes (P492). Only read while there are no minutes yet. */
    private const OLD_CANCEL_DAYS = 'events_cancel_days';

    public const INTRO = 'events_intro';

    /** Options with their own page, so they are not listed with the others on the Settings page. */
    public const KEYS = [self::RSVP, self::CANCEL, self::CANCEL_MINUTES, self::OLD_CANCEL_DAYS, self::INTRO];

    public const DEFAULT_CANCEL_MINUTES = 2 * self::DAY;

    public const MAX_CANCEL_MINUTES = 365 * self::DAY;

    private const DAY = 1440;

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

    /** How many minutes before an event starts guests can cancel for the last time. */
    public function cancelMinutes(): int
    {
        $values = $this->values();
        $days = $values[self::OLD_CANCEL_DAYS];

        return (int) ($values[self::CANCEL_MINUTES] ?? ($days === null ? self::DEFAULT_CANCEL_MINUTES : $days * self::DAY));
    }

    /** The moment guests can't cancel any more, in the store's zone. Null: guests can't cancel at all. */
    public function cancelUntil(StoreEvent $event): ?CarbonImmutable
    {
        return $this->cancelEnabled() ? $event->startsLocal()->subMinutes($this->cancelMinutes()) : null;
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

    /** @param  int|null  $cancelMinutes  null keeps the saved minutes, for when guests can't cancel */
    public function save(bool $rsvp, bool $cancel, ?int $cancelMinutes, ?string $intro): void
    {
        $this->options->set(self::RSVP, $rsvp);
        $this->options->set(self::CANCEL, $cancel);
        if ($cancelMinutes !== null) {
            $this->options->set(self::CANCEL_MINUTES, $cancelMinutes);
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
