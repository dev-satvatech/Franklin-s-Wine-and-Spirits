<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Roles are in model_has_roles since 2026_12_28_090100, which also puts them back in this column when it is rolled back. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['user_role']);
            $table->dropColumn('user_role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('user_role', 30)->default('customer')->index()->after('password');
        });
    }
};
