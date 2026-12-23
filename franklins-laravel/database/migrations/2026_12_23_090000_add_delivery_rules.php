<?php

use App\Services\Settings\DeliveryRules;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * The delivery rules can be changed on the Settings page (owner request 2026-12-23), so an order keeps the time it was
 * promised. The rules themselves are rows of the options table: a new database gets them from OptionSeeder, one that
 * is in use already gets them here, with the values that applied until now.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedSmallInteger('order_delivery_minutes')->nullable()->after('order_scheduled_for')
                ->comment('delivery: length of the chosen window, or within how long when as soon as possible; null = the config value');
        });

        if (DB::table('options')->exists()) {
            foreach (DeliveryRules::defaults() as $key => $value) {
                DB::table('options')->insertOrIgnore([
                    'option_key' => $key,
                    'option_value' => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION),
                    'option_created_at' => now(),
                    'option_updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('options')->whereIn('option_key', DeliveryRules::KEYS)->delete();
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('order_delivery_minutes'));
    }
};
