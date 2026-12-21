<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * One BottlePOS item (single store). Only the read-only sync writes these columns: price, sale
 * price, stock and active status are owned by BottlePOS. product_item_id stays null until an exact
 * barcode match.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pos_items', function (Blueprint $table) {
            $table->id('pos_item_id');
            $table->string('pos_item_bottlepos_id', 64)->unique();
            $table->foreignId('product_item_id')->nullable()->constrained('product_items', 'product_item_id')->nullOnDelete();
            $table->string('pos_item_name');
            $table->string('pos_item_department')->nullable();
            $table->decimal('pos_item_price', 10, 2);
            $table->decimal('pos_item_sale_price', 10, 2)->nullable();
            $table->integer('pos_item_qty_on_hand')->default(0);
            $table->boolean('pos_item_is_active')->default(true)->index();
            $table->timestamp('pos_item_last_seen_at')->nullable();
            $table->unsignedSmallInteger('pos_item_missed_syncs')->default(0);
            $table->string('pos_item_row_hash', 64)->nullable();
            $table->timestamp('pos_item_created_at')->nullable();
            $table->timestamp('pos_item_updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pos_items');
    }
};
