<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Reviews customers gave the store, typed in by staff: they have a name instead of an account.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_reviews', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->string('product_review_author', 100)->nullable()->after('user_id')->comment('Customer name, when staff added the review; otherwise the name of the account');
            $table->boolean('product_review_edited_by_staff')->default(false)->after('product_review_status')->comment('The last change of the words or stars was made by staff');
        });
    }

    /** Reviews without an account can't exist in the old table, so they are deleted. */
    public function down(): void
    {
        DB::table('product_reviews')->whereNull('user_id')->delete();
        Schema::table('product_reviews', function (Blueprint $table) {
            $table->dropColumn(['product_review_author', 'product_review_edited_by_staff']);
        });
        Schema::table('product_reviews', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
        });
    }
};
