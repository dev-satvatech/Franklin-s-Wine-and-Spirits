<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Who is told about each order event. The events themselves are in App\Enums\OrderNotificationType; one without a row
 * here uses the starting values from the enum, so nothing has to be seeded.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_types', function (Blueprint $table) {
            $table->id('notification_type_id');
            $table->string('notification_type_key', 50)->unique()->comment('App\Enums\OrderNotificationType');
            $table->boolean('notification_type_enabled');
            $table->json('notification_type_roles')->comment('user_role values; everyone with one of these gets it');
            $table->timestamp('notification_type_created_at')->nullable();
            $table->timestamp('notification_type_updated_at')->nullable();
        });

        Schema::create('notification_type_users', function (Blueprint $table) {
            $table->comment('People who get a notification type besides the roles');
            $table->foreignId('notification_type_id')->constrained('notification_types', 'notification_type_id')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users', 'id')->cascadeOnDelete();
            $table->primary(['notification_type_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_type_users');
        Schema::dropIfExists('notification_types');
    }
};
