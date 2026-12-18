<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * One sellable size or format (one GTIN) of a product family.
 * Size, pack and container are seeded from BottlePOS once, then owned by the PIM
 * (locked_fields lists the ones staff edited). Filter attributes are fixed columns (D031).
 * Indexes for individual filter columns are added once the listing queries exist.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_family_id')->constrained()->restrictOnDelete();
            $table->string('gtin', 14)->nullable()->unique();
            $table->string('web_title')->nullable();
            $table->unsignedInteger('size_ml')->nullable();
            $table->unsignedSmallInteger('pack_qty')->default(1);
            $table->string('container', 30)->nullable();
            $table->decimal('abv', 5, 2)->nullable();
            $table->decimal('thc_mg', 7, 2)->nullable();
            $table->string('country', 100)->nullable();
            $table->string('state', 100)->nullable();
            $table->string('region', 100)->nullable();
            $table->string('varietal', 100)->nullable();
            $table->string('style', 100)->nullable();
            $table->string('subtype', 100)->nullable();
            $table->unsignedSmallInteger('age_years')->nullable();
            $table->string('status', 20)->default('draft');
            $table->json('locked_fields')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['product_family_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_items');
    }
};
