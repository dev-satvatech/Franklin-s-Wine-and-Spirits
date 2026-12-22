<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Several promo codes per cart (owner request 2026-12-22). Codes are applied in the order they were added
 * (cart_coupon_id), each on what is left after the earlier ones. Replaces carts.coupon_id (one code per
 * cart, 2026_12_21_130000); a code already applied there is copied across before that column is dropped.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cart_coupons', function (Blueprint $table) {
            $table->id('cart_coupon_id');
            $table->foreignId('cart_id')->constrained('carts', 'cart_id')->cascadeOnDelete();
            $table->foreignId('coupon_id')->constrained('coupons', 'coupon_id')->cascadeOnDelete();
            $table->timestamp('cart_coupon_created_at')->nullable();
            $table->timestamp('cart_coupon_updated_at')->nullable();

            $table->unique(['cart_id', 'coupon_id']);
        });

        if (Schema::hasColumn('carts', 'coupon_id')) {
            $now = now();
            DB::table('carts')->whereNotNull('coupon_id')->orderBy('cart_id')
                ->each(function ($cart) use ($now) {
                    DB::table('cart_coupons')->insert([
                        'cart_id' => $cart->cart_id,
                        'coupon_id' => $cart->coupon_id,
                        'cart_coupon_created_at' => $now,
                        'cart_coupon_updated_at' => $now,
                    ]);
                });

            Schema::table('carts', function (Blueprint $table) {
                $table->dropConstrainedForeignId('coupon_id');
            });
        }
    }

    public function down(): void
    {
        Schema::table('carts', function (Blueprint $table) {
            $table->foreignId('coupon_id')->nullable()->after('cart_session_id')
                ->constrained('coupons', 'coupon_id')->nullOnDelete();
        });

        // Only one code fits back into carts.coupon_id: keep the first one applied.
        DB::table('cart_coupons')->orderByDesc('cart_coupon_id')->get()
            ->each(fn ($row) => DB::table('carts')->where('cart_id', $row->cart_id)->update(['coupon_id' => $row->coupon_id]));

        Schema::dropIfExists('cart_coupons');
    }
};
