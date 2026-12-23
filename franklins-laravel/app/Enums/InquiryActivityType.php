<?php

namespace App\Enums;

/** What a line in the history of an event enquiry or a delivery claim is about. Notes have their own table. */
enum InquiryActivityType: string
{
    case Status = 'status';
    case Reason = 'reason';
    case Emailed = 'emailed';
    case EmailFailed = 'email_failed';
    case StaffNotified = 'staff_notified';
}
