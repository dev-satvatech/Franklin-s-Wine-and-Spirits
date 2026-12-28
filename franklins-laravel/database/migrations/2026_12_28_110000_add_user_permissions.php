<?php

use App\Models\Permission;
use App\Services\Access\AccessSync;
use Illuminate\Database\Migrations\Migration;

/** View users and Edit users, for the Users pages. The Admin role starts with both. */
return new class extends Migration
{
    public function up(): void
    {
        app(AccessSync::class)->run();
    }

    public function down(): void
    {
        Permission::query()->whereIn('name', ['users.view', 'users.edit'])->get()->each->delete();
    }
};
