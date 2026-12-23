<?php

/*
|--------------------------------------------------------------------------
| Text messages (SMS)
|--------------------------------------------------------------------------
|
| No provider is chosen yet (D006), so nothing can be sent: the Admin Panel says so and refuses.
| To connect one, write a class that implements App\Services\Sms\SmsProvider, add it to "providers"
| below and fill in the SMS_ values in .env. The steps are in docs/sms.md. Never put a key in this file.
|
*/

return [
    // The name of one of the providers below. Empty = no sending.
    'provider' => env('SMS_PROVIDER'),

    // The account's credentials and the number (or sender ID) messages come from.
    'key' => env('SMS_API_KEY'),
    'secret' => env('SMS_API_SECRET'),
    'from' => env('SMS_FROM'),

    // 'name' => App\Services\Sms\Providers\SomeProvider::class,
    'providers' => [],
];
