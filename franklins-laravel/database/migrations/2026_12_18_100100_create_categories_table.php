<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Website categories inside a department; parent_category_id builds subcategories. category_path
 * (e.g. "spirits/whiskey") loads a shop URL in one query.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id('category_id');
            $table->foreignId('department_id')->constrained('departments', 'department_id')->restrictOnDelete();
            $table->foreignId('parent_category_id')->nullable()->constrained('categories', 'category_id')->restrictOnDelete();
            $table->string('category_name');
            $table->string('category_slug');
            $table->string('category_path')->unique();
            $table->unsignedSmallInteger('category_sort_order')->default(0);
            $table->string('category_thumbnail')->nullable();
            $table->string('category_banner_img')->nullable();
            $table->string('category_short_description', 500)->nullable();
            $table->text('category_description')->nullable();
            $table->string('category_meta_title')->nullable();
            $table->string('category_meta_description', 500)->nullable();
            $table->string('category_og_image')->nullable();
            $table->string('category_canonical_url')->nullable();
            $table->timestamp('category_created_at')->nullable();
            $table->timestamp('category_updated_at')->nullable();

            $table->unique(['department_id', 'parent_category_id', 'category_slug'], 'categories_department_parent_slug_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
