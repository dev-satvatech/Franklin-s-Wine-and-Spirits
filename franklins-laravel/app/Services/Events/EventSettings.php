<?php

namespace App\Services\Events;

use App\Services\Settings\OptionService;

/** The Settings tab of Tastings & Events: RSVP for the whole website, and the words above the events. */
class EventSettings
{
    public const RSVP = 'events_rsvp_enabled';

    public const INTRO = 'events_intro';

    /** Options with their own page, so they are not listed with the others on the Settings page. */
    public const KEYS = [self::RSVP, self::INTRO];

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

    /** As saved, for the form. */
    public function savedIntro(): string
    {
        return trim((string) $this->values()[self::INTRO]);
    }

    public function intro(): string
    {
        return $this->savedIntro() !== '' ? $this->savedIntro() : self::DEFAULT_INTRO;
    }

    public function save(bool $rsvp, ?string $intro): void
    {
        $this->options->set(self::RSVP, $rsvp);
        $this->options->set(self::INTRO, trim((string) $intro));
        $this->values = null;
    }

    /** @return array<string, mixed> */
    private function values(): array
    {
        return $this->values ??= $this->options->many(self::KEYS);
    }
}
