<?php

use App\Services\Settings\StoreDetails;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * The store description on the Settings page (owner request 2026-12-24). A new database gets the option from OptionSeeder,
 * one that is in use already gets it here.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('options')->exists()) {
            DB::table('options')->insertOrIgnore([
                'option_key' => StoreDetails::DESCRIPTION,
                'option_value' => json_encode(''),
                'option_created_at' => now(),
                'option_updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('options')->where('option_key', StoreDetails::DESCRIPTION)->delete();
    }
};
