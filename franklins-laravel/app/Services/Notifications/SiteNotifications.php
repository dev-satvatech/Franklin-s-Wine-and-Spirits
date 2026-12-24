<?php

namespace App\Services\Notifications;

use App\Models\SiteNotification;
use App\Services\Media\MediaManager;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/** The notifications on the website's /notifications page. */
class SiteNotifications
{
    /** On the website, and for each "Load More". */
    public const PER_LOAD = 9;

    public const PER_PAGE = 25;

    public function __construct(private readonly MediaManager $media) {}

    /** Published ones, newest first. By cursor, so one published meanwhile doesn't make "Load More" repeat a card. */
    public function published(): CursorPaginator
    {
        return SiteNotification::query()->published()->with('media')
            ->orderByDesc('site_notification_published_at')->orderByDesc('site_notification_id')
            ->cursorPaginate(self::PER_LOAD);
    }

    /** All of them, for the Admin Panel. @return LengthAwarePaginator<int, SiteNotification> */
    public function managed(): LengthAwarePaginator
    {
        $query = SiteNotification::query()->with('media')->orderByDesc('site_notification_id');
        $page = (clone $query)->paginate(self::PER_PAGE);

        return $page->isEmpty() && $page->currentPage() > 1 ? $query->paginate(self::PER_PAGE, page: $page->lastPage()) : $page;
    }

    /**
     * @param  array<string, mixed>  $fields
     * @param  UploadedFile|null  $image  replaces the one there was
     */
    public function save(SiteNotification $notification, array $fields, bool $published, ?UploadedFile $image, bool $removeImage = false): void
    {
        DB::transaction(function () use ($notification, $fields, $published, $image, $removeImage) {
            $notification->fill($fields);
            $this->setPublished($notification, $published);

            if ($image !== null) {
                $this->media->add($notification, SiteNotification::IMAGE_COLLECTION, $image);
            } elseif ($removeImage) {
                $this->media->clear($notification, SiteNotification::IMAGE_COLLECTION);
            }
        });
    }

    /** Publishing again after hiding gives a new date, which puts it at the top of the page. */
    public function setPublished(SiteNotification $notification, bool $published): void
    {
        if ($published !== $notification->isPublished()) {
            $notification->site_notification_published_at = $published ? now() : null;
        }
        $notification->save();
    }
}
