<?php

namespace App\Services\Notifications;

use App\Enums\BookingNotificationType;
use App\Enums\OrderNotificationType;
use App\Enums\PartyInquiryNotificationType;
use App\Enums\StaffNotificationType;
use App\Models\NotificationType;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/** Which orders, bookings and inquiries notify staff, and whom: everyone with a chosen role, plus the people chosen by name. */
class NotificationTypes
{
    /** The page's sections, each with the enum that has its events. */
    public const GROUPS = [
        'Orders' => OrderNotificationType::class,
        'Tastings & Events bookings' => BookingNotificationType::class,
        'Weddings & Parties inquiries' => PartyInquiryNotificationType::class,
    ];

    /** The event with this key, or null. */
    public static function find(string $key): ?StaffNotificationType
    {
        foreach (self::GROUPS as $events) {
            if ($event = $events::tryFrom($key)) {
                return $event;
            }
        }

        return null;
    }

    /** @return array<string, list<array{event: StaffNotificationType, type: NotificationType}>> by section; an event that was never saved has its starting values */
    public function all(): array
    {
        $saved = NotificationType::with('users')->get()->keyBy('notification_type_key');

        return array_map(fn (string $events) => array_map(
            fn (StaffNotificationType $event) => ['event' => $event, 'type' => $saved->get($event->value) ?? $this->starting($event)],
            $events::cases(),
        ), self::GROUPS);
    }

    /**
     * Only people who are staff today and may open the page it is about, so someone who lost their role or is blocked gets nothing more.
     *
     * @return Collection<int, User>
     */
    public function recipients(StaffNotificationType $event): Collection
    {
        $type = NotificationType::with('users')->firstWhere('notification_type_key', $event->value) ?? $this->starting($event);

        if (! $type->notification_type_enabled) {
            return new Collection;
        }

        return $this->staffQuery()->whereNull('user_blocked_at')->with(User::STAFF_CHECK)
            ->where(fn (Builder $q) => $q
                ->whereHas('roles', fn (Builder $roles) => $roles->whereIn('name', $type->notification_type_roles))
                ->orWhereIn('id', $type->users->modelKeys()))
            ->get()
            ->filter(fn (User $user) => $user->can($event->permission()))
            ->values();
    }

    /**
     * @param  list<string>  $roles
     * @param  list<int>  $userIds
     */
    public function save(StaffNotificationType $event, bool $enabled, array $roles, array $userIds): NotificationType
    {
        return DB::transaction(function () use ($event, $enabled, $roles, $userIds) {
            $type = NotificationType::updateOrCreate(
                ['notification_type_key' => $event->value],
                ['notification_type_enabled' => $enabled, 'notification_type_roles' => array_values($roles)],
            );
            $type->users()->sync($userIds);

            return $type;
        });
    }

    /** @return array<string, string> the label of every role that opens the Admin Panel, by its name */
    public function roles(): array
    {
        return Role::query()->forStaff()->pluck('label', 'name')->all();
    }

    /** @return Collection<int, User> everyone who can be chosen, by name */
    public function staff(): Collection
    {
        return $this->staffQuery()->with('roles')->orderBy('user_first_name')->orderBy('user_last_name')->get();
    }

    /** @return Builder<User> */
    private function staffQuery(): Builder
    {
        return User::query()->staff();
    }

    private function starting(StaffNotificationType $event): NotificationType
    {
        return (new NotificationType([
            'notification_type_key' => $event->value,
            'notification_type_enabled' => $event->enabledByDefault(),
            'notification_type_roles' => $event->defaultRoles(),
        ]))->setRelation('users', new Collection);
    }
}
