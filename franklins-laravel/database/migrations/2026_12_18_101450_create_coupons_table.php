<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Coupons (owner request 2026-12-21). Columns follow the coupon_ prefix convention.
 * Usage limits of 0 mean "no limit". The product and product-type lists are comma-separated
 * values; what they refer to is D044. order_applied_coupons.coupon_id points here.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $table) {
            $table->id('coupon_id');
            $table->string('coupon_code', 191)->unique();
            $table->string('coupon_description', 500)->nullable();
            $table->tinyInteger('coupon_discount_type')->index()->comment('1=percentage,2=fixed');
            $table->decimal('coupon_amount', 15, 2);
            $table->boolean('coupon_allow_free_delivery')->default(false);
            $table->date('coupon_expiry_date')->nullable()->index();
            $table->decimal('coupon_minimum_spend', 15, 2)->default(0);
            $table->decimal('coupon_maximum_spend', 15, 2)->nullable();
            $table->boolean('coupon_individual_use')->default(false)->comment('1 = cannot be combined with other coupons');
            $table->string('coupon_products', 1000)->nullable();
            $table->string('coupon_exclude_products', 1000)->nullable();
            $table->string('coupon_product_type', 1000)->nullable();
            $table->string('coupon_exclude_product_type', 1000)->nullable();
            $table->integer('coupon_usage_limit')->default(0)->comment('0 = no limit');
            $table->integer('coupon_usage_limit_product')->default(0)->comment('0 = no limit');
            $table->integer('coupon_usage_per_user')->default(0)->comment('0 = no limit');
            $table->bigInteger('coupon_used')->default(0);
            $table->tinyInteger('coupon_status')->default(1)->index()->comment('1=Active,2=Inactive,3=Expired');
            $table->timestamp('coupon_created_at')->nullable();
            $table->timestamp('coupon_updated_at')->nullable();

            $table->index(['coupon_status', 'coupon_expiry_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coupons');
    }
};
