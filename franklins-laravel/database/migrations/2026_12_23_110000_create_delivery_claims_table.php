<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Claims sent from the Delivery & Shipping Claims page. delivery_claim_order_number is what the customer typed, not a
 * checked order. delivery_claim_notified_at is when the store's email was handed to the mailer; empty means the email
 * failed and the row needs a look.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_claims', function (Blueprint $table) {
            $table->id('delivery_claim_id');
            $table->string('delivery_claim_name', 200);
            $table->string('delivery_claim_email');
            $table->string('delivery_claim_phone', 20);
            $table->string('delivery_claim_order_number', 50);
            $table->string('delivery_claim_address', 500);
            $table->string('delivery_claim_method', 20);
            $table->string('delivery_claim_type', 20);
            $table->text('delivery_claim_reason');
            $table->string('delivery_claim_wants', 20)->nullable();
            $table->timestamp('delivery_claim_notified_at')->nullable();
            $table->timestamp('delivery_claim_created_at')->nullable();
            $table->timestamp('delivery_claim_updated_at')->nullable();

            $table->index('delivery_claim_created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_claims');
    }
};
