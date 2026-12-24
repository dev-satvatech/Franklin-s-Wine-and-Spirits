<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Slugs can be edited (owner request 2026-12-24). The key is the slug a department or category started with and never changes:
 * coupons, tax exemptions, config/shop.php and the links in the templates go by it, and its old address leads to the new one.
 *
 * department_placeholder_img is the image of products without one, per department. The drawings that came with the website
 * were chosen by slug until now; they become the starting values.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->string('department_key')->nullable()->unique()->after('department_slug');
            $table->string('department_placeholder_img')->nullable()->after('department_banner_img');
        });
        Schema::table('categories', function (Blueprint $table) {
            $table->string('category_key')->nullable()->index()->after('category_slug');
        });

        DB::table('departments')->update(['department_key' => DB::raw('department_slug')]);
        DB::table('categories')->update(['category_key' => DB::raw('category_slug')]);
        foreach (['wine', 'spirits', 'beer', 'thc', 'extras'] as $slug) {
            DB::table('departments')->where('department_slug', $slug)
                ->update(['department_placeholder_img' => "assets/img/placeholders/{$slug}.svg"]);
        }
    }

    public function down(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->dropUnique(['department_key']);
            $table->dropColumn(['department_key', 'department_placeholder_img']);
        });
        Schema::table('categories', function (Blueprint $table) {
            $table->dropIndex(['category_key']);
            $table->dropColumn('category_key');
        });
    }
};
