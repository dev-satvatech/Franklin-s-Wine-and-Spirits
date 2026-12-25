<?php

namespace App\Services\Emails;

enum EmailResult
{
    case Sent;
    case Failed;

    /** An admin switched this email off, so nothing was sent and nothing went wrong. */
    case Off;
}
