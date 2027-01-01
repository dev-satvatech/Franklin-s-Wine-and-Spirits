<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* The driver's tip that staff enter when they book DoorDash (owner request 2027-01-01). orders.order_tip_amount is what the customer left. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deliveries', function (Blueprint $table) {
            $table->decimal('delivery_tip', 10, 2)->nullable()->after('delivery_tax')->comment('for the driver, sent with the booking');
        });
    }

    public function down(): void
    {
        Schema::table('deliveries', fn (Blueprint $table) => $table->dropColumn('delivery_tip'));
    }
};
