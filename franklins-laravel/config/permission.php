<?php

use App\Models\Permission;
use App\Models\Role;

/*
|--------------------------------------------------------------------------
| Roles and permissions (spatie/laravel-permission)
|--------------------------------------------------------------------------
|
| Only what differs from the package's own config file, which fills in the rest.
| See docs/roles-and-permissions.md.
|
*/

return [
    'models' => [
        'permission' => Permission::class,
        'role' => Role::class,
        'team' => null,
        'default_model' => null,
    ],

    /*
    | "array" keeps nothing between requests. With the Admin Panel's cache switch on, App\Services\Settings\CacheSettings
    | uses the application cache instead, for as long as that page says.
    */
    'cache' => [
        'expiration_time' => 3600,
        'key' => 'spatie.permission.cache',
        'store' => 'array',
    ],
];
