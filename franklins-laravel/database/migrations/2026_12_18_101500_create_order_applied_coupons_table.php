<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * History of coupons applied to an order. coupon_id will point to a coupons table once promotions
 * are approved (D019); nothing calculates discounts yet.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_applied_coupons', function (Blueprint $table) {
            $table->id('order_applied_coupon_id');
            $table->foreignId('order_id')->constrained('orders', 'order_id')->cascadeOnDelete();
            $table->unsignedBigInteger('coupon_id')->nullable()->index()->comment('Future coupons.coupon_id');
            $table->string('order_applied_coupon_code', 50)->index();
            $table->string('order_applied_coupon_description')->nullable();
            $table->string('order_applied_coupon_discount_type', 20)->comment('percent, fixed or free_delivery');
            $table->decimal('order_applied_coupon_discount_value', 10, 2);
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
