<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tax per order line (D049): the rate and amount charged on each line, so later rate changes never alter
 * past orders. orders.order_tax_total holds the sum of these amounts.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->decimal('order_item_tax_rate', 6, 4)->default(0)->after('order_item_line_total');
            $table->decimal('order_item_tax_amount', 10, 2)->default(0)->after('order_item_tax_rate');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn(['order_item_tax_rate', 'order_item_tax_amount']);
        });
    }
};
