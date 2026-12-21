<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Snapshot of each order line, so an old order never changes when a product,
 * price or name changes. The links to store_items/product_items are for reporting only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('store_item_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('pos_item_id', 64)->nullable();
            $table->string('gtin', 14)->nullable();
            $table->string('name');
            $table->string('size_label', 50)->nullable();
            $table->decimal('unit_price', 10, 2);
            $table->decimal('regular_price', 10, 2);
            $table->unsignedInteger('quantity');
            $table->decimal('line_total', 10, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
