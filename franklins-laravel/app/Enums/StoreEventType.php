<?php

namespace App\Enums;

/** store_events.store_event_type: what kind of event it is. */
enum StoreEventType: string
{
    case Tasting = 'tasting';
    case ClassEvent = 'class';
    case Special = 'special';

    public function label(): string
    {
        return match ($this) {
            self::Tasting => 'Tasting',
            self::ClassEvent => 'Class',
            self::Special => 'Special event',
        };
    }

    /** @return array<string, string> value => label */
    public static function options(): array
    {
        return array_combine(array_column(self::cases(), 'value'), array_map(fn (self $type) => $type->label(), self::cases()));
    }
}
