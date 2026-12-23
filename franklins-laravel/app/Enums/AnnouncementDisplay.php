<?php

namespace App\Enums;

/** How long a staff announcement is shown at the top of the Admin Panel's pages. */
enum AnnouncementDisplay: string
{
    case Once = 'once';
    case Sticky = 'sticky';

    public function label(): string
    {
        return match ($this) {
            self::Once => 'Show once',
            self::Sticky => 'Sticky',
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::Once => 'Each person sees it one time, on the next page they open.',
            self::Sticky => 'Stays on every page until the person dismisses it, or an admin resolves it for everyone.',
        };
    }
}
