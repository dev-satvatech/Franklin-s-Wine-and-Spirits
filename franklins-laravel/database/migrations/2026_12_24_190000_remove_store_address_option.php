<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * The full address is put together from store_address_line_1, store_address_line_2, store_city, store_state,
 * store_postal_code and store_country (StoreDetails, owner request 2026-12-24), so the option that repeated it goes.
 * Going back adds it with the text it started with.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('options')->where('option_key', 'store_address')->delete();
    }

    public function down(): void
    {
        if (DB::table('options')->exists()) {
            DB::table('options')->insertOrIgnore([
                'option_key' => 'store_address',
                'option_value' => json_encode('3961 Lebanon Road, Lebanon, TN 37087, US'),
                'option_created_at' => now(),
                'option_updated_at' => now(),
            ]);
        }
    }
};
