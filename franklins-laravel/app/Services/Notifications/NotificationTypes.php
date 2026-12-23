<?php

namespace App\Services\Notifications;

use App\Enums\OrderNotificationType;
use App\Models\NotificationType;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/** Which order events notify staff, and whom: everyone with a chosen role, plus the people chosen by name. */
class NotificationTypes
{
    public const ROLE_LABELS = [User::ROLE_ADMIN => 'Admins', User::ROLE_SHOP_MANAGER => 'Shop managers'];

    /** @return array<string, NotificationType> every event by its key; one that was never saved has its starting values */
    public function all(): array
    {
        $saved = NotificationType::with('users')->get()->keyBy(fn (NotificationType $type) => $type->notification_type_key->value);

        return collect(OrderNotificationType::cases())
            ->mapWithKeys(fn (OrderNotificationType $event) => [$event->value => $saved->get($event->value) ?? $this->starting($event)])
            ->all();
    }

    /**
     * Only people who are staff today, so someone who lost their role gets nothing more.
     *
     * @return Collection<int, User>
     */
    public function recipients(OrderNotificationType $event): Collection
    {
        $type = NotificationType::with('users')->firstWhere('notification_type_key', $event->value) ?? $this->starting($event);

        if (! $type->notification_type_enabled) {
            return new Collection;
        }

        return $this->staffQuery()
            ->where(fn (Builder $q) => $q
                ->whereIn('user_role', $type->notification_type_roles)
                ->orWhereIn('id', $type->users->modelKeys()))
            ->get();
    }

    /**
     * @param  list<string>  $roles
     * @param  list<int>  $userIds
     */
    public function save(OrderNotificationType $event, bool $enabled, array $roles, array $userIds): NotificationType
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

    /** @return Collection<int, User> everyone who can be chosen, by name */
    public function staff(): Collection
    {
        return $this->staffQuery()->orderBy('user_first_name')->orderBy('user_last_name')->get();
    }

    /** @return Builder<User> */
    private function staffQuery(): Builder
    {
        return User::query()->whereIn('user_role', User::STAFF_ROLES);
    }

    private function starting(OrderNotificationType $event): NotificationType
    {
        return (new NotificationType([
            'notification_type_key' => $event->value,
            'notification_type_enabled' => $event->enabledByDefault(),
            'notification_type_roles' => $event->defaultRoles(),
        ]))->setRelation('users', new Collection);
    }
}
