<?php

use App\Services\Media\MediaSettings;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * The "Media Management" card on the Settings page. A new database gets these options from OptionSeeder, one that is in use
 * already gets them here.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('options')->exists()) {
            return;
        }

        foreach (MediaSettings::defaults() as $key => $value) {
            DB::table('options')->insertOrIgnore([
                'option_key' => $key,
                'option_value' => json_encode($value),
                'option_created_at' => now(),
                'option_updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('options')->whereIn('option_key', MediaSettings::KEYS)->delete();
    }
};
