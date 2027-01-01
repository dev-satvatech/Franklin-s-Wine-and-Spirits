<?php

use App\Services\Settings\StoreSettings;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Tips at checkout (owner request 2027-01-01). order_tip_amount is part of order_total. order_tip_percent is the percentage the
 * customer chose; null for a custom amount and for no tip. The switch on the Store Settings card starts switched on: a new database
 * gets it from OptionSeeder, one that is in use already gets it here.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('order_tip_amount', 10, 2)->default(0)->after('order_tax_total');
            $table->unsignedTinyInteger('order_tip_percent')->nullable()->after('order_tip_amount');
        });

        if (DB::table('options')->exists()) {
            DB::table('options')->insertOrIgnore([
                'option_key' => StoreSettings::TIPS,
                'option_value' => json_encode(true),
                'option_created_at' => now(),
                'option_updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('options')->where('option_key', StoreSettings::TIPS)->delete();
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn(['order_tip_amount', 'order_tip_percent']));
    }
};
