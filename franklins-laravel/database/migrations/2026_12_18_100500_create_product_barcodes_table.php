<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Every barcode that points to a product item (unit, pack, case).
 * Codes are strings so leading zeros survive. gtin14 is the normalised GTIN-14 and the
 * matching key; it is null when the code fails validation (in-house codes).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_barcodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_item_id')->constrained()->cascadeOnDelete();
            $table->string('code_raw', 32)->index();
            $table->string('gtin14', 14)->nullable()->unique();
            $table->string('kind', 20)->default('unit');
            $table->string('source', 30)->default('bottlepos');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_barcodes');
    }
};
