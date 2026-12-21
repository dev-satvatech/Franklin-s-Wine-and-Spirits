<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Extra key/value information for a product item. One item may have many rows, including the same
 * key more than once. The value is JSON (string, number, bool, array or object).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_item_meta', function (Blueprint $table) {
            $table->id('product_item_meta_id');
            $table->foreignId('product_item_id')->constrained('product_items', 'product_item_id')->cascadeOnDelete();
            $table->string('product_item_meta_key', 100);
            $table->json('product_item_meta_value')->nullable();

            $table->index(['product_item_id', 'product_item_meta_key'], 'product_item_meta_item_key_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_item_meta');
    }
};
