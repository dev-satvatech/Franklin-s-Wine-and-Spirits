<?php

namespace App\Enums;

/** store_events.store_event_status. A cancelled event stays on the website, marked as cancelled. */
enum StoreEventStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return $this->name;
    }

    /** The colour of its label in the Admin Panel (.status--... in admin.css and admin-events.css). */
    public function css(): string
    {
        return match ($this) {
            self::Draft => 'completed',
            self::Published => 'ready',
            self::Cancelled => 'cancelled-event',
        };
    }

    /** @return array<string, string> value => label */
    public static function options(): array
    {
        return array_combine(array_column(self::cases(), 'value'), array_map(fn (self $status) => $status->label(), self::cases()));
    }
}
