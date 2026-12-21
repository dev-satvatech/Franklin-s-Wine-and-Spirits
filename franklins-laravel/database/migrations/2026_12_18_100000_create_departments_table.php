<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Top level of the shop: Wine, Spirits, Beer, THC, Extras. Categories belong to a department.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table) {
            $table->id('department_id');
            $table->string('department_slug')->unique();
            $table->string('department_name');
            $table->string('department_thumbnail')->nullable();
            $table->string('department_banner_img')->nullable();
            $table->string('department_short_description', 500)->nullable();
            $table->text('department_description')->nullable();
            $table->string('department_meta_title')->nullable();
            $table->string('department_meta_description', 500)->nullable();
            $table->string('department_og_image')->nullable();
            $table->string('department_canonical_url')->nullable();
            $table->unsignedSmallInteger('department_sort_order')->default(0);
            $table->boolean('department_is_active')->default(true);
            $table->timestamp('department_created_at')->nullable();
            $table->timestamp('department_updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('departments');
    }
};
