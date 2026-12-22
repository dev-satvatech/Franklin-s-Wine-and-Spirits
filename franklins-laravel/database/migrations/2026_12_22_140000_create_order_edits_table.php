<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* What staff changed on an order with "Edit order", who and when. Rows are only ever added. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_edits', function (Blueprint $table) {
            $table->id('order_edit_id');
            $table->foreignId('order_id')->constrained('orders', 'order_id')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->comment('staff member')->constrained('users', 'id')->nullOnDelete();
            $table->json('order_edit_changes')->comment('list of sentences, e.g. "Total: $50.00 to $62.00"');
            $table->timestamp('order_edit_created_at')->nullable();
            $table->timestamp('order_edit_updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_edits');
    }
};
