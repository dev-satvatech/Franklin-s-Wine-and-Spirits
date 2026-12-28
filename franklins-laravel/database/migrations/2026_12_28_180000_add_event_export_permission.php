<?php

use App\Models\Permission;
use App\Services\Access\AccessSync;
use Illuminate\Database\Migrations\Migration;

/** Export guest lists as CSV files. The Admin role starts with it, like with the other exports. */
return new class extends Migration
{
    public function up(): void
    {
        app(AccessSync::class)->run();
    }

    public function down(): void
    {
        Permission::query()->where('name', 'events.export')->get()->each->delete();
    }
};
