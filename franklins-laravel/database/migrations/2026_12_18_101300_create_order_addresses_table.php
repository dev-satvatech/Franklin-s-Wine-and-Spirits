<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Billing and shipping address snapshots for an order. When billing equals shipping, one shipping
 * row is stored and orders.order_billing_same_as_shipping is true.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_addresses', function (Blueprint $table) {
            $table->id('order_address_id');
            $table->foreignId('order_id')->constrained('orders', 'order_id')->cascadeOnDelete();
            $table->unsignedTinyInteger('order_address_type')->comment('0 = Billing Address, 1 = Shipping Address');
            $table->string('order_address_first_name', 100);
            $table->string('order_address_last_name', 100);
            $table->string('order_address_company')->nullable();
            $table->string('order_address_phone', 20)->nullable();
            $table->string('order_address_line_1');
            $table->string('order_address_line_2')->nullable();
            $table->string('order_address_city', 100);
            $table->string('order_address_state', 100);
            $table->string('order_address_postal_code', 10);
            $table->char('order_address_country', 2)->default('US');
            $table->text('order_address_delivery_instructions')->nullable();
            $table->timestamp('order_address_created_at')->nullable();
            $table->timestamp('order_address_updated_at')->nullable();

            $table->unique(['order_id', 'order_address_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_addresses');
    }
};
