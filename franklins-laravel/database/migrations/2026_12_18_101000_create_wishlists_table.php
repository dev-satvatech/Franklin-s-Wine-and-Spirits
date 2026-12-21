<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Products a customer saved for later: one row per user per product item (size).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wishlists', function (Blueprint $table) {
            $table->id('wishlist_id');
            $table->foreignId('user_id')->constrained('users', 'id')->cascadeOnDelete();
            $table->foreignId('product_item_id')->constrained('product_items', 'product_item_id')->cascadeOnDelete();
            $table->text('wishlist_url_params')->nullable()->comment('URL query parameters, JSON-encoded (object or string). TEXT keeps key order exactly; a MySQL JSON column would reorder keys');
            $table->timestamp('wishlist_created_at')->nullable();
            $table->timestamp('wishlist_updated_at')->nullable();

            $table->unique(['user_id', 'product_item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wishlists');
    }
};
