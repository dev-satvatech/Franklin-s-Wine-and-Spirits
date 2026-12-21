<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Database carts (D032). A guest cart is found by session id and joins the account at login. Cart
 * items hold no price: every view and checkout reads pos_items again.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carts', function (Blueprint $table) {
            $table->id('cart_id');
            $table->foreignId('user_id')->nullable()->constrained('users', 'id')->cascadeOnDelete();
            $table->string('cart_session_id', 100)->nullable()->unique();
            $table->timestamp('cart_created_at')->nullable();
            $table->timestamp('cart_updated_at')->nullable();
        });

        Schema::create('cart_items', function (Blueprint $table) {
            $table->id('cart_item_id');
            $table->foreignId('cart_id')->constrained('carts', 'cart_id')->cascadeOnDelete();
            $table->foreignId('pos_item_id')->constrained('pos_items', 'pos_item_id')->cascadeOnDelete();
            $table->unsignedInteger('cart_item_quantity');
            $table->timestamp('cart_item_created_at')->nullable();
            $table->timestamp('cart_item_updated_at')->nullable();

            $table->unique(['cart_id', 'pos_item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cart_items');
        Schema::dropIfExists('carts');
    }
};
