<?php

namespace App\Enums;

enum DoorDashLogStatus: string
{
    case Success = 'success';
    case Failed = 'failed';
    /** Nothing was wrong and nothing was changed: a repeated event, or Sandbox on the live website. */
    case Ignored = 'ignored';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function pill(): string
    {
        return match ($this) {
            self::Success => 'success',
            self::Failed => 'danger',
            self::Ignored => 'neutral',
        };
    }
}
