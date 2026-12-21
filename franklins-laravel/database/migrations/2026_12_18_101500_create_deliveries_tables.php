<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * DoorDash deliveries (owner decision 2026-12-18). One row per courier trip for a delivery
 * order; delivery_items links it to the order lines it carries; delivery_events logs each
 * status update. Nothing calls the DoorDash API yet (D034).
 * fee_quoted / fee_charged are what DoorDash charges the store, not orders.delivery_fee.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->string('provider', 30);
            $table->string('external_delivery_id', 64);
            $table->string('provider_delivery_id', 64)->nullable();
            $table->string('status', 30)->default('requested');
            $table->string('provider_status', 60)->nullable();
            $table->text('tracking_url')->nullable();
            $table->decimal('fee_quoted', 10, 2)->nullable();
            $table->decimal('fee_charged', 10, 2)->nullable();
            $table->timestamp('pickup_eta')->nullable();
            $table->timestamp('dropoff_eta')->nullable();
            $table->timestamp('picked_up_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->timestamps();

            $table->unique(['provider', 'external_delivery_id']);
            $table->index(['status', 'created_at']);
        });

        Schema::create('delivery_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_item_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('quantity');
            $table->timestamps();

            $table->unique(['delivery_id', 'order_item_id']);
        });

        Schema::create('delivery_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_id')->constrained()->cascadeOnDelete();
            $table->string('provider_status', 60);
            $table->json('payload')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_events');
        Schema::dropIfExists('delivery_items');
        Schema::dropIfExists('deliveries');
    }
};
