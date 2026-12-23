<?php

namespace App\Enums;

enum SmsSubscriberStatus: string
{
    case Subscribed = 'subscribed';
    case Unsubscribed = 'unsubscribed';

    public function label(): string
    {
        return $this->name;
    }
}
