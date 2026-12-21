<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * History of coupons applied to an order: the code, type, value and discount are copied at checkout,
 * so later edits to the coupon never change an old order. coupon_id becomes null if the coupon is
 * deleted; the copied details stay.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_applied_coupons', function (Blueprint $table) {
            $table->id('order_applied_coupon_id');
            $table->foreignId('order_id')->constrained('orders', 'order_id')->cascadeOnDelete();
            $table->foreignId('coupon_id')->nullable()->constrained('coupons', 'coupon_id')->nullOnDelete();
            $table->string('order_applied_coupon_code', 191)->index();
            $table->string('order_applied_coupon_description', 500)->nullable();
            $table->tinyInteger('order_applied_coupon_discount_type')->comment('1=percentage,2=fixed');
            $table->decimal('order_applied_coupon_discount_value', 15, 2);
            $table->boolean('order_applied_coupon_free_delivery')->default(false);
            $table->decimal('order_applied_coupon_discount_amount', 10, 2);
            $table->json('order_applied_coupon_snapshot')->nullable();
            $table->timestamp('order_applied_coupon_created_at')->nullable();
            $table->timestamp('order_applied_coupon_updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_applied_coupons');
    }
};
