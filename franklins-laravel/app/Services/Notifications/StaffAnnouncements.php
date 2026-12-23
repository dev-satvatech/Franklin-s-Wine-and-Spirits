<?php

namespace App\Services\Notifications;

use App\Enums\AnnouncementDisplay;
use App\Models\StaffAnnouncement;
use App\Models\StaffAnnouncementRead;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Announcements to staff: what is shown at the top of a page, and the history. */
class StaffAnnouncements
{
    public const PER_PAGE = 25;

    /** "Show once" announcements on one page. The rest follow on the next page, so nobody gets a wall of them. */
    public const ONCE_PER_PAGE = 3;

    /**
     * The announcements to show this person now. A sticky one is for everyone until an admin resolves it. Showing a "show once" announcement uses it up, so call this only for a
     * page that really shows them.
     *
     * @return Collection<int, StaffAnnouncement>
     */
    public function show(User $user): Collection
    {
        $mine = fn (Builder $q) => $q->where('user_id', $user->getKey());

        $active = StaffAnnouncement::query()
            ->whereNull('staff_announcement_resolved_at')
            ->where(fn (Builder $q) => $q
                ->where('staff_announcement_display', AnnouncementDisplay::Sticky->value)
                ->orWhere(fn (Builder $once) => $once
                    ->where('staff_announcement_display', AnnouncementDisplay::Once->value)
                    // A new colleague doesn't get every old message.
                    ->where('staff_announcement_created_at', '>=', $user->created_at)
                    ->whereDoesntHave('reads', $mine)))
            ->with(['author', 'reads' => fn ($q) => $q->where('user_id', $user->getKey())])
            ->orderByDesc('staff_announcement_id')
            ->get();

        [$sticky, $once] = $active->partition(fn (StaffAnnouncement $a) => $a->isSticky());
        $shown = $sticky->concat($once->take(self::ONCE_PER_PAGE))->values();

        $this->markSeen($shown->filter(fn (StaffAnnouncement $a) => $a->reads->isEmpty()), $user);

        return $shown;
    }

    /** Every announcement, newest first, with this person's own reading. @return LengthAwarePaginator<int, StaffAnnouncement> */
    public function history(User $user): LengthAwarePaginator
    {
        return $this->page(StaffAnnouncement::with(['author', 'resolver', 'reads' => fn ($q) => $q->where('user_id', $user->getKey())]));
    }

    /** The same list for admins, with how many people saw each one. @return LengthAwarePaginator<int, StaffAnnouncement> */
    public function managed(): LengthAwarePaginator
    {
        return $this->page(StaffAnnouncement::with(['author', 'resolver'])->withCount([
            'reads as seen_count',
        ]));
    }

    /** @param  array<string, mixed>  $data */
    public function create(array $data, User $author): StaffAnnouncement
    {
        $announcement = new StaffAnnouncement($data);
        $announcement->user_id = $author->getKey();
        $announcement->save();

        return $announcement;
    }

    /** Takes it off everyone's pages. It stays in the history. */
    public function resolve(StaffAnnouncement $announcement, User $user): void
    {
        if (! $announcement->isResolved()) {
            $announcement->forceFill(['staff_announcement_resolved_at' => now(), 'staff_announcement_resolved_by' => $user->getKey()])->save();
        }
    }

    /** Shows a sticky one to everyone again, and a "show once" one to the people who had not seen it. */
    public function reopen(StaffAnnouncement $announcement): void
    {
        $announcement->forceFill(['staff_announcement_resolved_at' => null, 'staff_announcement_resolved_by' => null])->save();
    }

    /** @param  Collection<int, StaffAnnouncement>  $announcements */
    private function markSeen(Collection $announcements, User $user): void
    {
        if ($announcements->isEmpty()) {
            return;
        }
        $now = now();
        // Two tabs opened together may both get here, so a row that is there already is fine.
        StaffAnnouncementRead::query()->insertOrIgnore($announcements->map(fn (StaffAnnouncement $a) => [
            'staff_announcement_id' => $a->getKey(),
            'user_id' => $user->getKey(),
            'staff_announcement_read_seen_at' => $now,
            'staff_announcement_read_created_at' => $now,
            'staff_announcement_read_updated_at' => $now,
        ])->values()->all());
    }

    /** @param  Builder<StaffAnnouncement>  $query */
    private function page(Builder $query): LengthAwarePaginator
    {
        $query->orderByDesc('staff_announcement_id');
        $page = (clone $query)->paginate(self::PER_PAGE);
        // Deleting the last one on a page shows the page before it.
        if ($page->isEmpty() && $page->currentPage() > 1) {
            $page = $query->paginate(self::PER_PAGE, page: $page->lastPage());
        }

        return $page->withQueryString();
    }
}
