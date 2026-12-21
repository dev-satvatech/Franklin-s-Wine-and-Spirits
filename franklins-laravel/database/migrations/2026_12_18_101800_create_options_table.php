<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Global website settings and other dynamic key/value data (owner request 2026-12-21).
 * option_value is LONGTEXT holding JSON-encoded values, so strings, numbers, booleans, arrays and
 * long text come back with the same type and structure. Read and write through
 * App\Services\Settings\OptionService.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('options', function (Blueprint $table) {
            $table->id('option_id');
            $table->string('option_key', 191)->unique();
            $table->longText('option_value')->nullable();
            $table->timestamp('option_created_at')->nullable();
            $table->timestamp('option_updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('options');
    }
};
