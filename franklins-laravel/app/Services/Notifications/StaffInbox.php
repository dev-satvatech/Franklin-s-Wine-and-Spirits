<?php

namespace App\Services\Notifications;

use App\Enums\InquiryNotificationType;
use App\Enums\OrderNotificationType;
use App\Models\User;
use App\Services\Admin\OrderText;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Notifications\DatabaseNotification;

/** One staff member's notifications about orders and claims, newest first. Always through the person, so nobody reads someone else's. */
class StaffInbox
{
    public const PER_PAGE = 25;

    /** @var array<int, int> */
    private array $unread = [];

    public function __construct(private readonly OrderText $text) {}

    /** The number on the bell. One query per page. */
    public function unread(User $user): int
    {
        return $this->unread[$user->getKey()] ??= $user->unreadNotifications()->count();
    }

    /** @return LengthAwarePaginator<int, array<string, mixed>> */
    public function paginate(User $user, bool $unreadOnly): LengthAwarePaginator
    {
        $query = $user->notifications()->when($unreadOnly, fn ($q) => $q->whereNull('read_at'))->orderByDesc('id');
        $page = (clone $query)->paginate(self::PER_PAGE);
        // Marking the last ones as read can empty the page someone is on.
        if ($page->isEmpty() && $page->currentPage() > 1) {
            $page = $query->paginate(self::PER_PAGE, page: $page->lastPage());
        }

        return $page->setCollection($page->getCollection()->toBase()->map($this->row(...)))->withQueryString();
    }

    public function find(User $user, string $id): DatabaseNotification
    {
        return $user->notifications()->findOrFail($id);
    }

    public function markAllRead(User $user): int
    {
        $this->unread = [];

        return $user->unreadNotifications()->update(['read_at' => now()]);
    }

    /** @return array<string, mixed> */
    private function row(DatabaseNotification $notification): array
    {
        return [
            'id' => $notification->id,
            'type' => OrderNotificationType::tryFrom($notification->type) ?? InquiryNotificationType::tryFrom($notification->type),
            'title' => (string) ($notification->data['title'] ?? ''),
            'body' => (string) ($notification->data['body'] ?? ''),
            'unread' => $notification->read_at === null,
            'when' => $this->text->ago($notification->created_at),
            'iso' => $notification->created_at->toIso8601String(),
        ];
    }
}
