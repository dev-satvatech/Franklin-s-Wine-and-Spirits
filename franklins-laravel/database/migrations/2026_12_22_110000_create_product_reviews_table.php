<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Customer reviews: one per customer per product (all sizes share one page, so one review covers them all).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_reviews', function (Blueprint $table) {
            $table->id('product_review_id');
            $table->foreignId('product_family_id')->constrained('product_families', 'product_family_id')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users', 'id')->cascadeOnDelete();
            $table->unsignedTinyInteger('product_review_rating')->comment('1 to 5 stars');
            $table->text('product_review_comment')->nullable();
            $table->string('product_review_status', 20)->default('published')->comment('published or hidden (by staff)');
            $table->timestamp('product_review_created_at')->nullable();
            $table->timestamp('product_review_updated_at')->nullable();

            $table->unique(['user_id', 'product_family_id']);
            $table->index(['product_family_id', 'product_review_status', 'product_review_rating'], 'product_reviews_family_status_rating_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_reviews');
    }
};
