<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Brands (PIM-owned). brand_slug is used for /brands/{slug}.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brands', function (Blueprint $table) {
            $table->id('brand_id');
            $table->string('brand_name');
            $table->string('brand_slug')->unique();
            $table->unsignedSmallInteger('brand_since')->nullable()->comment('Year the brand was founded');
            $table->string('brand_website')->nullable();
            $table->string('brand_short_description', 500)->nullable();
            $table->text('brand_description')->nullable();
            $table->string('brand_logo_img')->nullable();
            $table->string('brand_banner_img')->nullable();
            $table->text('brand_license')->nullable();
            $table->string('brand_meta_title')->nullable();
            $table->string('brand_meta_description', 500)->nullable();
            $table->string('brand_og_image')->nullable();
            $table->string('brand_canonical_url')->nullable();
            $table->timestamp('brand_created_at')->nullable();
            $table->timestamp('brand_updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brands');
    }
};
