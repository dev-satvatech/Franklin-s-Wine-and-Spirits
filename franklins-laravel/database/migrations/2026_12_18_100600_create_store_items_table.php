<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * One BottlePOS item in one store. Only the read-only sync writes these columns:
 * price, sale price, stock and active status are owned by BottlePOS.
 * product_item_id stays null until an exact barcode match links it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->restrictOnDelete();
            $table->string('pos_item_id', 64);
            $table->foreignId('product_item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('pos_name');
            $table->string('pos_department')->nullable();
            $table->decimal('price', 10, 2);
            $table->decimal('sale_price', 10, 2)->nullable();
            $table->integer('qty_on_hand')->default(0);
            $table->boolean('is_active_pos')->default(true);
            $table->timestamp('last_seen_at')->nullable();
            $table->unsignedSmallInteger('missed_syncs')->default(0);
            $table->string('row_hash', 64)->nullable();
            $table->timestamps();

            $table->unique(['store_id', 'pos_item_id']);
            $table->index(['store_id', 'is_active_pos']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_items');
    }
};
