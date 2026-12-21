<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * One product page with all its sizes. It always belongs to a department and may belong to a category. Website content only (PIM-owned); the BottlePOS sync never
 * writes here.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_families', function (Blueprint $table) {
            $table->id('product_family_id');
            $table->foreignId('department_id')->constrained('departments', 'department_id')->restrictOnDelete();
            $table->foreignId('brand_id')->nullable()->constrained('brands', 'brand_id')->nullOnDelete();
            // Nullable: some departments (THC and Wine for now) list products without categories.
            $table->foreignId('category_id')->nullable()->constrained('categories', 'category_id')->restrictOnDelete();
            $table->string('product_family_name');
            $table->string('product_family_slug')->unique();
            $table->text('product_family_description')->nullable();
            $table->text('product_family_tasting_notes')->nullable();
            $table->string('product_family_status', 20)->default('draft');
            $table->string('product_family_meta_title')->nullable();
            $table->string('product_family_meta_description', 500)->nullable();
            $table->string('product_family_og_image')->nullable();
            $table->string('product_family_canonical_url')->nullable();
            $table->timestamp('product_family_created_at')->nullable();
            $table->timestamp('product_family_updated_at')->nullable();

            $table->index(['department_id', 'product_family_status']);
            $table->index(['category_id', 'product_family_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_families');
    }
};
