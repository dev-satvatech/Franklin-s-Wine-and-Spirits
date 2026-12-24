<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * The top bar's promo line is fixed text in the header now (owner request 2026-12-24), so its two options go.
 * Going back adds them with the text they started with; a text changed on the Settings page is not kept.
 */
return new class extends Migration
{
    private const OPTIONS = ['topbar_promo_text' => 'Get discounts by text.', 'topbar_promo_cta' => 'Sign up'];

    public function up(): void
    {
        DB::table('options')->whereIn('option_key', array_keys(self::OPTIONS))->delete();
    }

    public function down(): void
    {
        if (DB::table('options')->exists()) {
            foreach (self::OPTIONS as $key => $value) {
                DB::table('options')->insertOrIgnore([
                    'option_key' => $key,
                    'option_value' => json_encode($value),
                    'option_created_at' => now(),
                    'option_updated_at' => now(),
                ]);
            }
        }
    }
};
