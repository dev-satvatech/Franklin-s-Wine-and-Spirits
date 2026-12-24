<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Tag slugs can be edited (owner request 2026-12-24). The key is the slug a tag started with and never changes: the tabs and
 * collections of the website (config/shop.php) go by it, as they do for departments and categories.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_tags', function (Blueprint $table) {
            $table->string('product_tag_key', 191)->nullable()->unique()->after('product_tag_slug');
        });

        DB::table('product_tags')->update(['product_tag_key' => DB::raw('product_tag_slug')]);
    }

    public function down(): void
    {
        Schema::table('product_tags', function (Blueprint $table) {
            $table->dropUnique(['product_tag_key']);
            $table->dropColumn('product_tag_key');
        });
    }
};
