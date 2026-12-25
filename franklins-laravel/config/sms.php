<?php

use App\Services\Sms\Providers\TwilioProvider;

/*
|--------------------------------------------------------------------------
| Text messages (SMS)
|--------------------------------------------------------------------------
|
| The companies that can send the store's texts. An admin picks one and fills in its details on the Admin Panel's
| Third-Party Integrations page; they are saved encrypted in the database, never here. How to add one: docs/sms.md.
|
*/

return [
    // 'name' => class that implements App\Services\Sms\SmsProvider. A name in use can't change: details are saved under it.
    'providers' => [
        'twilio' => TwilioProvider::class,
    ],
];
