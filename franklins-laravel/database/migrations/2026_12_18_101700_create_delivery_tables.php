<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Delivery partners (DoorDash, Uber) and their courier trips. API keys live in .env, never here.
 * Nothing calls a partner API until approved (D034, D043).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_partners', function (Blueprint $table) {
            $table->id('delivery_partner_id');
            $table->string('delivery_partner_code', 30)->unique();
            $table->string('delivery_partner_name', 100);
            $table->boolean('delivery_partner_is_active')->default(true);
            $table->unsignedSmallInteger('delivery_partner_sort_order')->default(0);
            $table->timestamp('delivery_partner_created_at')->nullable();
            $table->timestamp('delivery_partner_updated_at')->nullable();
        });

        Schema::create('deliveries', function (Blueprint $table) {
            $table->id('delivery_id');
            $table->foreignId('order_id')->constrained('orders', 'order_id')->restrictOnDelete();
            $table->foreignId('delivery_partner_id')->constrained('delivery_partners', 'delivery_partner_id')->restrictOnDelete();
            $table->string('delivery_external_delivery_id', 64)->comment('ID we send to the partner');
            $table->string('delivery_partner_delivery_id', 64)->nullable()->comment("Partner's own ID");
            $table->string('delivery_status', 30)->default('requested');
            $table->string('delivery_partner_status', 60)->nullable();
            $table->text('delivery_tracking_url')->nullable();
            $table->decimal('delivery_fee_quoted', 10, 2)->nullable();
            $table->decimal('delivery_fee_charged', 10, 2)->nullable();
            $table->char('delivery_currency', 3)->default('USD');
            $table->timestamp('delivery_pickup_eta')->nullable();
            $table->timestamp('delivery_dropoff_eta')->nullable();
            $table->timestamp('delivery_picked_up_at')->nullable();
            $table->timestamp('delivery_delivered_at')->nullable();
            $table->timestamp('delivery_cancelled_at')->nullable();
            $table->string('delivery_cancel_reason')->nullable();
            $table->timestamp('delivery_created_at')->nullable();
            $table->timestamp('delivery_updated_at')->nullable();

            $table->unique(['delivery_partner_id', 'delivery_external_delivery_id'], 'deliveries_partner_external_unique');
            $table->index(['delivery_status', 'delivery_created_at']);
        });

        Schema::create('delivery_items', function (Blueprint $table) {
            $table->id('delivery_item_id');
            $table->foreignId('delivery_id')->constrained('deliveries', 'delivery_id')->cascadeOnDelete();
            $table->foreignId('order_item_id')->constrained('order_items', 'order_item_id')->cascadeOnDelete();
            $table->unsignedInteger('delivery_item_quantity');
            $table->timestamp('delivery_item_created_at')->nullable();
            $table->timestamp('delivery_item_updated_at')->nullable();

            $table->unique(['delivery_id', 'order_item_id']);
        });

        Schema::create('delivery_events', function (Blueprint $table) {
            $table->id('delivery_event_id');
            $table->foreignId('delivery_id')->constrained('deliveries', 'delivery_id')->cascadeOnDelete();
            $table->string('delivery_event_partner_status', 60);
            $table->json('delivery_event_payload')->nullable();
            $table->timestamp('delivery_event_occurred_at');
            $table->timestamp('delivery_event_created_at')->nullable();
            $table->timestamp('delivery_event_updated_at')->nullable();
        });

        // The two approved partners are reference data the app needs, so they are inserted here.
        DB::table('delivery_partners')->insert([
            ['delivery_partner_code' => 'doordash', 'delivery_partner_name' => 'DoorDash', 'delivery_partner_sort_order' => 1, 'delivery_partner_created_at' => now(), 'delivery_partner_updated_at' => now()],
            ['delivery_partner_code' => 'uber', 'delivery_partner_name' => 'Uber', 'delivery_partner_sort_order' => 2, 'delivery_partner_created_at' => now(), 'delivery_partner_updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_events');
        Schema::dropIfExists('delivery_items');
        Schema::dropIfExists('deliveries');
        Schema::dropIfExists('delivery_partners');
    }
};
