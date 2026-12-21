<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Addresses a customer saves in their account. A user can save many.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_addresses', function (Blueprint $table) {
            $table->id('user_address_id');
            $table->foreignId('user_id')->constrained('users', 'id')->cascadeOnDelete();
            $table->unsignedTinyInteger('user_address_type')->comment('0 = Billing Address, 1 = Shipping Address');
            $table->string('user_address_first_name', 100);
            $table->string('user_address_last_name', 100);
            $table->string('user_address_company')->nullable();
            $table->string('user_address_phone', 20)->nullable();
            $table->string('user_address_line_1');
            $table->string('user_address_line_2')->nullable();
            $table->string('user_address_city', 100);
            $table->string('user_address_state', 100);
            $table->string('user_address_postal_code', 10);
            $table->char('user_address_country', 2)->default('US');
            $table->text('user_address_delivery_instructions')->nullable();
            $table->boolean('user_address_is_default')->default(false);
            $table->timestamp('user_address_created_at')->nullable();
            $table->timestamp('user_address_updated_at')->nullable();

            $table->index(['user_id', 'user_address_type', 'user_address_is_default'], 'user_addresses_user_type_default_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_addresses');
    }
};
