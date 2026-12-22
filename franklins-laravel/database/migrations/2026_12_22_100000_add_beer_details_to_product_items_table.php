<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Product details the product page lists that had no column yet (PIM-owned): origin (for beer: Domestic,
 * Imported, Craft), brewery and bitterness (IBU). Fixed columns, like the other attributes (D031).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_items', function (Blueprint $table) {
            $table->string('product_item_origin', 100)->nullable()->after('product_item_style');
            $table->string('product_item_brewery', 100)->nullable()->after('product_item_origin');
            $table->decimal('product_item_ibu', 5, 1)->nullable()->after('product_item_abv');
        });
    }

    public function down(): void
    {
        Schema::table('product_items', function (Blueprint $table) {
            $table->dropColumn(['product_item_origin', 'product_item_brewery', 'product_item_ibu']);
        });
    }
};
