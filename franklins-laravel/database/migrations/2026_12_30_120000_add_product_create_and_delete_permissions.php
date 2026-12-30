<?php

use App\Models\Permission;
use App\Services\Access\AccessSync;
use Illuminate\Database\Migrations\Migration;

/** Adding and deleting products. Admins start with both, shop managers only with adding, like for the other catalog pages. */
return new class extends Migration
{
    public function up(): void
    {
        app(AccessSync::class)->run();
    }

    public function down(): void
    {
        Permission::query()->whereIn('name', ['products.create', 'products.delete'])->get()->each->delete();
    }
};
