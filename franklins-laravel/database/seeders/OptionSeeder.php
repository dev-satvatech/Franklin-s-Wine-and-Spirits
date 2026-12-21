<?php

namespace Database\Seeders;

use App\Services\Settings\OptionService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Site settings. Store details and opening hours come from the existing website (its contact
 * details and JSON-LD). Social links are not on the existing website, so they are created
 * empty for the owner to fill in.
 *
 * Settings are only added when missing: a rerun never overwrites a value someone changed.
 *
 * cache_enabled and cache_duration are stored values only. They do not turn caching on:
 * APP_FEATURE_CACHE in .env stays the single switch (CLAUDE.md section 15).
 */
class OptionSeeder extends Seeder
{
    public function options(): array
    {
        return [
            'store_name' => 'Franklin\'s Wine and Spirits',
            'store_address' => '3961 Lebanon Road, Lebanon, TN 37087, US',
            'store_address_line_1' => '3961 Lebanon Road',
            'store_address_line_2' => '',
            'store_city' => 'Lebanon',
            'store_state' => 'TN',
            'store_postal_code' => '37087',
            'store_country' => 'US',
            'store_email' => 'franklinswineandspirits@gmail.com',
            'store_phone' => '+1-615-784-4023',
            'store_opening_hours' => [
                'monday' => ['open' => '09:00', 'close' => '21:00'],
                'tuesday' => ['open' => '09:00', 'close' => '21:00'],
                'wednesday' => ['open' => '09:00', 'close' => '21:00'],
                'thursday' => ['open' => '09:00', 'close' => '21:00'],
                'friday' => ['open' => '09:00', 'close' => '22:00'],
                'saturday' => ['open' => '09:00', 'close' => '22:00'],
                'sunday' => ['open' => '10:00', 'close' => '19:00'],
            ],
            'social_facebook' => '',
            'social_instagram' => '',
            'social_tiktok' => '',
            'social_youtube' => '',
            'social_x' => '',
            'cache_enabled' => false,
            'cache_duration' => 3600,
        ];
    }

    public function run(OptionService $options): void
    {
        DB::transaction(function () use ($options) {
            foreach ($this->options() as $key => $value) {
                $options->add($key, $value);
            }
        });
    }
}
