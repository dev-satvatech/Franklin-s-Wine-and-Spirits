<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Payment records. Placing an order is not paying for it: COD starts "pending" and staff mark it
 * paid.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id('payment_id');
            $table->foreignId('order_id')->constrained('orders', 'order_id')->restrictOnDelete();
            $table->string('payment_method', 30)->default('cod');
            $table->string('payment_status', 20)->default('pending')->index();
            $table->decimal('payment_amount', 10, 2);
            $table->timestamp('payment_paid_at')->nullable();
            $table->string('payment_reference')->nullable();
            $table->timestamp('payment_created_at')->nullable();
            $table->timestamp('payment_updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
