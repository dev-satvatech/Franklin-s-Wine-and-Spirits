<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Extra key/value information for a product item (owner request 2026-12-21), e.g. awards,
 * serving suggestions or supplier notes. PIM-owned: the BottlePOS sync never writes here.
 *
 * "value" is a JSON column, so it can hold a string, number, boolean, array or object.
 * Shop filter attributes stay as fixed columns on product_items (D031) so filtering stays fast.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_item_meta', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_item_id')->constrained()->cascadeOnDelete();
            $table->string('key', 100);
            $table->json('value')->nullable();

            $table->unique(['product_item_id', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_item_meta');
    }
};
