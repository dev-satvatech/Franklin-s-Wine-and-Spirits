<?php

namespace App\Enums;

use App\Models\Role;

/** What staff can be told about inquiries from the Weddings, Parties & Events page. Sent by App\Services\Events\EventEnquiryService. */
enum PartyInquiryNotificationType: string implements StaffNotificationType
{
    case Received = 'party_inquiry_received';

    public function label(): string
    {
        return 'Weddings & Parties inquiry';
    }

    public function description(): string
    {
        return 'A customer sent the form on the Weddings, Parties & Events page.';
    }

    public function pill(): string
    {
        return 'success';
    }

    public function permission(): string
    {
        return 'event-inquiries.view';
    }

    public function enabledByDefault(): bool
    {
        return true;
    }

    public function defaultRoles(): array
    {
        return [Role::SUPER_ADMIN, Role::ADMIN, Role::SHOP_MANAGER];
    }
}
