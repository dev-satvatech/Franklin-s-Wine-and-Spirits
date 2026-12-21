<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Snapshot of each order line, so an old order never changes when a product, price or name changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id('order_item_id');
            $table->foreignId('order_id')->constrained('orders', 'order_id')->cascadeOnDelete();
            $table->foreignId('pos_item_id')->nullable()->constrained('pos_items', 'pos_item_id')->nullOnDelete();
            $table->foreignId('product_item_id')->nullable()->constrained('product_items', 'product_item_id')->nullOnDelete();
            $table->string('order_item_bottlepos_id', 64)->nullable();
            $table->string('order_item_gtin', 14)->nullable();
            $table->string('order_item_name');
            $table->string('order_item_size_label', 50)->nullable();
            $table->decimal('order_item_unit_price', 10, 2);
            $table->decimal('order_item_regular_price', 10, 2);
            $table->unsignedInteger('order_item_quantity');
            $table->decimal('order_item_line_total', 10, 2);
            $table->timestamp('order_item_created_at')->nullable();
            $table->timestamp('order_item_updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
