<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Placed orders. order_number counts up from 100001 with no gaps
 * (App\Services\Orders\OrderNumberGenerator). Addresses live in order_addresses. order_tax_total
 * stays 0 until tax rules are approved (D014). Only status "received" is used until D008.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id('order_id');
            $table->unsignedBigInteger('order_number')->unique();
            $table->foreignId('user_id')->nullable()->constrained('users', 'id')->nullOnDelete();
            $table->string('order_status', 30)->default('received');
            $table->string('order_fulfilment', 20);
            $table->timestamp('order_scheduled_for')->nullable();
            $table->string('order_first_name', 100);
            $table->string('order_last_name', 100);
            $table->string('order_email');
            $table->string('order_phone', 20);
            $table->text('order_notes')->nullable();
            $table->boolean('order_billing_same_as_shipping')->default(true);
            $table->decimal('order_subtotal', 10, 2);
            $table->decimal('order_discount_total', 10, 2)->default(0);
            $table->decimal('order_delivery_fee', 10, 2)->default(0);
            $table->decimal('order_tax_total', 10, 2)->default(0);
            $table->decimal('order_total', 10, 2);
            $table->timestamp('order_age_confirmed_at');
            $table->timestamp('order_placed_at');
            $table->timestamp('order_created_at')->nullable();
            $table->timestamp('order_updated_at')->nullable();

            $table->index(['order_status', 'order_placed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
