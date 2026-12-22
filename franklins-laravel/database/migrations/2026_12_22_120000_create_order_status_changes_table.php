<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * History of staff status changes (who, when, from, to), and who checked the customer's 21+ ID at handover.
 * Rows are only ever added. Being placed is not a change: that is orders.order_placed_at.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_status_changes', function (Blueprint $table) {
            $table->id('order_status_change_id');
            $table->foreignId('order_id')->constrained('orders', 'order_id')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->comment('staff member')->constrained('users', 'id')->nullOnDelete();
            $table->string('order_status_change_from', 30);
            $table->string('order_status_change_to', 30);
            $table->string('order_status_change_note', 500)->nullable()->comment('staff only, e.g. why it was cancelled');
            $table->timestamp('order_status_change_created_at')->nullable();
            $table->timestamp('order_status_change_updated_at')->nullable();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('order_id_checked_at')->nullable()->after('order_age_confirmed_at')->comment('21+ photo ID checked at handover');
            $table->foreignId('order_id_checked_by')->nullable()->after('order_id_checked_at')->constrained('users', 'id')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('order_id_checked_by');
            $table->dropColumn('order_id_checked_at');
        });
        Schema::dropIfExists('order_status_changes');
    }
};
