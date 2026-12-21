<?php

/*
|--------------------------------------------------------------------------
| Database seeding
|--------------------------------------------------------------------------
|
| dummy_data: whether `php artisan db:seed` adds the test catalogue, coupons, users and
| addresses. Left empty (null), dummy data is seeded everywhere except production.
| Set SEED_DUMMY_DATA=true to force it on (for example on a staging server that runs
| with APP_ENV=production), or false to turn it off.
|
| dummy_password: the password given to every seeded test user. Change it before
| seeding any server that other people can reach.
|
*/

return [
    'dummy_data' => env('SEED_DUMMY_DATA'),
    'dummy_password' => env('SEED_DUMMY_PASSWORD', 'password'),
];
