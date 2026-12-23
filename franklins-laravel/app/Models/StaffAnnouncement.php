<?php

namespace App\Models;

use App\Enums\AnnouncementDisplay;
use App\Enums\AnnouncementType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A message from an admin to everyone who uses the Admin Panel. */
#[Fillable([
    'staff_announcement_type',
    'staff_announcement_display',
    'staff_announcement_title',
    'staff_announcement_body',
])]
class StaffAnnouncement extends Model
{
    protected $primaryKey = 'staff_announcement_id';

    const CREATED_AT = 'staff_announcement_created_at';

    const UPDATED_AT = 'staff_announcement_updated_at';

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return [
            'staff_announcement_type' => AnnouncementType::class,
            'staff_announcement_display' => AnnouncementDisplay::class,
            'staff_announcement_resolved_at' => 'datetime',
        ];
    }

    public function isSticky(): bool
    {
        return $this->staff_announcement_display === AnnouncementDisplay::Sticky;
    }

    public function isResolved(): bool
    {
        return $this->staff_announcement_resolved_at !== null;
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    /** @return BelongsTo<User, $this> */
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_announcement_resolved_by', 'id');
    }

    /** @return HasMany<StaffAnnouncementRead, $this> */
    public function reads(): HasMany
    {
        return $this->hasMany(StaffAnnouncementRead::class, 'staff_announcement_id', 'staff_announcement_id');
    }
}
