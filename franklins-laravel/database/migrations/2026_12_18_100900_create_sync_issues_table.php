<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Review queue for records the sync could not link safely: invalid barcodes,
 * unmatched items, duplicate POS items, barcode conflicts and feed-guard aborts.
 * Nothing is merged automatically.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sync_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sync_run_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('store_id')->constrained()->restrictOnDelete();
            $table->string('kind', 30);
            $table->string('pos_item_id', 64)->nullable();
            $table->string('code_raw', 32)->nullable();
            $table->json('details')->nullable();
            $table->string('status', 20)->default('open');
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_issues');
    }
};
