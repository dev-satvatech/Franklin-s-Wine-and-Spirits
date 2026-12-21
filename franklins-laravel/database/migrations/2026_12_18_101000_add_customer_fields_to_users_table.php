<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Customer fields from the checkout form: first and last name replace Laravel's single
 * "name" column; phone is stored in E.164 format for SMS verification (D006, D026).
 * No date of birth is stored: checkout keeps only orders.age_confirmed_at (D021).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('first_name', 100)->after('id');
            $table->string('last_name', 100)->after('first_name');
            $table->string('phone', 20)->nullable()->index()->after('email_verified_at');
            $table->timestamp('phone_verified_at')->nullable()->after('phone');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('name');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('name')->default('')->after('id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['phone']);
            $table->dropColumn(['first_name', 'last_name', 'phone', 'phone_verified_at']);
        });
    }
};
