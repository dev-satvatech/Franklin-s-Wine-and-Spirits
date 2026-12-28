<?php

namespace App\Enums;

use BackedEnum;

/**
 * A kind of event on the Notification types page, where admins choose who is told about it. The enums that have them are
 * listed in App\Services\Notifications\NotificationTypes::GROUPS; their values must differ from each other.
 */
interface StaffNotificationType extends BackedEnum
{
    public function label(): string;

    public function description(): string;

    /** The colour of its label in the Admin Panel. */
    public function pill(): string;

    /** The permission for the page it opens. Nobody is told about something they may not see. */
    public function permission(): string;

    /** Whether it is sent until an admin saves it on the page. */
    public function enabledByDefault(): bool;

    /** @return list<string> the names of the roles that get it until an admin saves it on the page */
    public function defaultRoles(): array;
}
