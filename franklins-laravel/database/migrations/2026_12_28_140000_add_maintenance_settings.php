<?php

use App\Services\Settings\MaintenanceMode;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * Maintenance mode on the Settings page (owner request 2026-12-28), switched off. A new database gets the options from
 * OptionSeeder, one that is in use already gets them here, with the store's own email and phone to start with.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('options')->exists()) {
            return;
        }

        $store = DB::table('options')->whereIn('option_key', ['store_email', 'store_phone'])->pluck('option_value', 'option_key')
            ->map(fn ($value) => json_decode((string) $value, true));

        foreach (MaintenanceMode::defaults((string) $store->get('store_email'), (string) $store->get('store_phone')) as $key => $value) {
            DB::table('options')->insertOrIgnore([
                'option_key' => $key,
                'option_value' => json_encode($value, JSON_UNESCAPED_UNICODE),
                'option_created_at' => now(),
                'option_updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('options')->whereIn('option_key', MaintenanceMode::KEYS)->delete();
    }
};
