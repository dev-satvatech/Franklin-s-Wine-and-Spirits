<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Staff can add a review for a customer with an account, so an account alone no longer says that the product was bought.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_reviews', function (Blueprint $table) {
            $table->boolean('product_review_is_verified')->default(false)->after('product_review_status')->comment('The customer had ordered the product: "Verified purchase"');
            $table->boolean('product_review_added_by_staff')->default(false)->after('product_review_is_verified');
        });

        // Until now a review had an account when the customer wrote it, after an order, and none when staff added it.
        DB::table('product_reviews')->whereNotNull('user_id')->update(['product_review_is_verified' => true]);
        DB::table('product_reviews')->whereNull('user_id')->update(['product_review_added_by_staff' => true]);
    }

    public function down(): void
    {
        Schema::table('product_reviews', function (Blueprint $table) {
            $table->dropColumn(['product_review_is_verified', 'product_review_added_by_staff']);
        });
    }
};
