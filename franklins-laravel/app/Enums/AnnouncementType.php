<?php

namespace App\Enums;

/** The tag on a staff announcement. */
enum AnnouncementType: string
{
    case Info = 'info';
    case Update = 'update';
    case Reminder = 'reminder';
    case Warning = 'warning';
    case Alert = 'alert';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
