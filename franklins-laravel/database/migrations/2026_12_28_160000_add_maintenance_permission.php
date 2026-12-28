<?php

use App\Models\Permission;
use App\Services\Access\AccessSync;
use Illuminate\Database\Migrations\Migration;

/** Open the website during maintenance, for testing it. The Admin role starts with it. */
return new class extends Migration
{
    public function up(): void
    {
        app(AccessSync::class)->run();
    }

    public function down(): void
    {
        Permission::query()->where('name', 'storefront.maintenance')->get()->each->delete();
    }
};
