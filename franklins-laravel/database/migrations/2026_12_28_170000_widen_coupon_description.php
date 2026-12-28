<?php

use App\Support\RichText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * A coupon's description is written in the visual editor (owner request 2026-12-28). It is still at most 500 characters to read, but
 * its formatting takes more. Orders keep a copy without formatting, so their column stays as it is.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            $table->text('coupon_description')->nullable()->change();
        });
    }

    /** Without the formatting, which would not fit. */
    public function down(): void
    {
        DB::table('coupons')->whereNotNull('coupon_description')->orderBy('coupon_id')->each(function (object $coupon) {
            DB::table('coupons')->where('coupon_id', $coupon->coupon_id)
                ->update(['coupon_description' => mb_substr(RichText::plain($coupon->coupon_description), 0, 500)]);
        });

        Schema::table('coupons', function (Blueprint $table) {
            $table->string('coupon_description', 500)->nullable()->change();
        });
    }
};
