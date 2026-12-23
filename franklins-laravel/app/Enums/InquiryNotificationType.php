<?php

namespace App\Enums;

/** Staff notifications that are not about orders. They are sent by hand, so they are not on the Notification types page. */
enum InquiryNotificationType: string
{
    case ClaimAction = 'claim_action_requested';

    public function label(): string
    {
        return 'Action needed';
    }

    /** The colour of its label in the Admin Panel. */
    public function pill(): string
    {
        return 'warning';
    }
}
