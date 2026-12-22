<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Notes staff write on an order, the delivery method staff choose, and when the customer was emailed about a status
 * change. orders.order_notes is something else: what the customer wrote at checkout.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_staff_notes', function (Blueprint $table) {
            $table->id('order_staff_note_id');
            $table->foreignId('order_id')->constrained('orders', 'order_id')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->comment('staff member')->constrained('users', 'id')->nullOnDelete();
            $table->string('order_staff_note_type', 20)->comment('admin = staff only, customer = the customer sees it too');
            $table->text('order_staff_note_body');
            $table->timestamp('order_staff_note_created_at')->nullable();
            $table->timestamp('order_staff_note_updated_at')->nullable();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('order_delivery_method', 20)->nullable()->after('order_fulfilment')->comment('self, uber or doordash; chosen by staff');
        });

        Schema::table('order_status_changes', function (Blueprint $table) {
            $table->timestamp('order_status_change_emailed_at')->nullable()->after('order_status_change_note')->comment('null = the customer was not emailed');
        });
    }

    public function down(): void
    {
        Schema::table('order_status_changes', fn (Blueprint $table) => $table->dropColumn('order_status_change_emailed_at'));
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('order_delivery_method'));
        Schema::dropIfExists('order_staff_notes');
    }
};
