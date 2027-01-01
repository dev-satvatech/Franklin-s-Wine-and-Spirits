<?php

use App\Services\Settings\StoreSettings;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * The order email, enquiry email and tax rate moved from .env to the Settings page (owner request 2026-12-23). They are
 * rows of the options table: a new database gets them from OptionSeeder, one that is in use already gets them here.
 * What .env (or a config cached before the update) still has is taken over, so nothing changes until someone edits it.
 * .env had the tax rate as a fraction; 2027_01_01_110000 makes it a percentage.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('options')->exists()) {
            return;
        }

        $email = fn ($value) => is_string($value) && filter_var(trim($value), FILTER_VALIDATE_EMAIL) ? trim($value) : '';
        $rate = env('STORE_TAX_RATE');
        $defaults = StoreSettings::defaults();

        $values = [
            StoreSettings::ORDER_EMAIL => $email(env('STORE_ORDER_EMAIL') ?: $defaults[StoreSettings::ORDER_EMAIL]),
            StoreSettings::EVENTS_EMAIL => $email(env('STORE_EVENTS_EMAIL') ?: $defaults[StoreSettings::EVENTS_EMAIL]),
            StoreSettings::TAX_RATE => is_numeric($rate) && $rate >= 0 && $rate <= 0.25 ? (float) $rate : $defaults[StoreSettings::TAX_RATE],
        ];

        foreach ($values as $key => $value) {
            DB::table('options')->insertOrIgnore([
                'option_key' => $key,
                'option_value' => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION),
                'option_created_at' => now(),
                'option_updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('options')->whereIn('option_key', StoreSettings::KEYS)->delete();
    }
};
