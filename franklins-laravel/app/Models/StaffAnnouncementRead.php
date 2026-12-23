<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** When one staff member saw one announcement. (The dismissed_at column is no longer used: only an admin can end a sticky one.) */
#[Fillable([
    'staff_announcement_id',
    'user_id',
    'staff_announcement_read_seen_at',
])]
class StaffAnnouncementRead extends Model
{
    protected $primaryKey = 'staff_announcement_read_id';

    const CREATED_AT = 'staff_announcement_read_created_at';

    const UPDATED_AT = 'staff_announcement_read_updated_at';

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return [
            'staff_announcement_read_seen_at' => 'datetime',
        ];
    }
}
