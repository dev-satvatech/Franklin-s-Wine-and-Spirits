<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Marks a password reset link that staff copied in the Admin Panel. It did not go through the customer's inbox, so using
 * it must not confirm their email address. Laravel writes a new row for every link, so other links get false.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('password_reset_tokens', function (Blueprint $table) {
            $table->boolean('made_by_staff')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('password_reset_tokens', function (Blueprint $table) {
            $table->dropColumn('made_by_staff');
        });
    }
};
