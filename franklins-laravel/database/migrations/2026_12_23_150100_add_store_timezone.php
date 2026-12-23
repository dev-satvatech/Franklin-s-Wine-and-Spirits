<?php

use App\Services\Settings\StoreSettings;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * The time zone dates are shown in can be changed on the Settings page (owner request 2026-12-23). A new database gets
 * the option from OptionSeeder, one that is in use already gets it here.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('options')->exists()) {
            DB::table('options')->insertOrIgnore([
                'option_key' => StoreSettings::TIMEZONE,
                'option_value' => json_encode(config('store.timezone'), JSON_UNESCAPED_SLASHES),
                'option_created_at' => now(),
                'option_updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('options')->where('option_key', StoreSettings::TIMEZONE)->delete();
    }
};
