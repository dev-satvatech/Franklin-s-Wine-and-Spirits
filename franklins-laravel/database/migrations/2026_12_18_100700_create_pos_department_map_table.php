<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Suggests a website category for new BottlePOS items by POS department.
 * Staff confirm the suggestion.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pos_department_map', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->string('pos_department');
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->timestamps();

            $table->unique(['store_id', 'pos_department']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pos_department_map');
    }
};
