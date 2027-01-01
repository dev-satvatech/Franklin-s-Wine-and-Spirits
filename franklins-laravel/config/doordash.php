<?php

/*
|--------------------------------------------------------------------------
| DoorDash Drive
|--------------------------------------------------------------------------
|
| What is fixed about the connection. Whether it is on, the environment (Sandbox or Production) and the credentials are on the
| Admin Panel's Integrations page; the credentials are saved encrypted in the database, never here. See docs/doordash.md.
|
*/

return [
    'url' => 'https://openapi.doordash.com/drive/v2',

    // Seconds to wait for an answer.
    'timeout' => 20,

    /*
    | Keys of departments (departments.department_key). An order with anything else than these is sent as alcohol: the Dasher checks
    | the customer's ID and brings the order back when that fails.
    */
    'non_alcohol_departments' => ['extras'],

    // Orders with items of these departments can't be booked. THC: until DoorDash confirms in writing that it delivers them.
    'blocked_departments' => ['thc'],

    // What DoorDash charges for bringing an order back, as a part of the delivery fee. Its updates don't say the amount.
    'return_fee_rate' => 0.60,

    // Log lines older than this are deleted.
    'log_days' => 90,

    /*
    | Where a Sandbox delivery may change its order, to test the whole flow. Anywhere else, so also on a server with another or a
    | misspelled APP_ENV, Sandbox only writes in the log what it would have done.
    */
    'sandbox_changes_orders_in' => ['local', 'staging', 'testing'],
];
