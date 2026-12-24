<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Brands can be switched off like categories (owner request 2026-12-24). An inactive brand has no page on the website and is
 * not in "Shop by brand"; its products stay for sale. Every brand there is stays active.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('brands', function (Blueprint $table) {
            $table->boolean('brand_is_active')->default(true)->after('brand_slug');
        });
    }

    public function down(): void
    {
        Schema::table('brands', function (Blueprint $table) {
            $table->dropColumn('brand_is_active');
        });
    }
};
