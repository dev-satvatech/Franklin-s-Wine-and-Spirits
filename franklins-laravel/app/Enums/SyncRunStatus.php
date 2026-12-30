<?php

namespace App\Enums;

/** How far an import is, and how it ended. */
enum SyncRunStatus: string
{
    case Uploaded = 'uploaded';
    case Running = 'running';
    case Success = 'success';
    case Partial = 'partial';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Uploaded => 'Not imported',
            self::Running => 'In progress',
            self::Success => 'Success',
            self::Partial => 'Partially Successful',
            self::Failed => 'Failed',
        };
    }

    /** The colour of its label in the Admin Panel (.pill--... in admin.css). */
    public function pill(): string
    {
        return match ($this) {
            self::Success => 'success',
            self::Partial => 'warning',
            self::Failed => 'danger',
            default => 'neutral',
        };
    }
}
