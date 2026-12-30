<?php

namespace App\Enums;

/** How far an import is, and how it ended. */
enum SyncRunStatus: string
{
    case Uploaded = 'uploaded';
    case Pending = 'pending'; // waits for the background worker
    case Running = 'running';
    case Success = 'success';
    case Partial = 'partial';
    case Failed = 'failed';
    case Cancelled = 'cancelled';

    /** Waiting for or running in the background. */
    public function isActive(): bool
    {
        return $this === self::Pending || $this === self::Running;
    }

    public function label(): string
    {
        return match ($this) {
            self::Uploaded => 'Not imported',
            self::Pending => 'Pending',
            self::Running => 'Running',
            self::Success => 'Success',
            self::Partial => 'Partially Successful',
            self::Failed => 'Failed',
            self::Cancelled => 'Cancelled',
        };
    }

    /** Only whether the background work is over. label() also says if rows failed. */
    public function progressLabel(): string
    {
        return $this === self::Success || $this === self::Partial ? 'Completed' : $this->label();
    }

    /** The colour of its label in the Admin Panel (.pill--... in admin.css). */
    public function pill(): string
    {
        return match ($this) {
            self::Success => 'success',
            self::Partial => 'warning',
            self::Failed => 'danger',
            self::Running => 'info',
            default => 'neutral',
        };
    }
}
