<?php

namespace Database\Seeders;

use App\Services\Media\MediaSettings;
use App\Services\Settings\DeliveryRules;
use App\Services\Settings\LogCleanup;
use App\Services\Settings\OptionService;
use App\Services\Settings\StoreDetails;
use App\Services\Settings\StoreSettings;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Site settings. Store details, opening and delivery hours, the directions link and the top bar line come
 * from the existing website (its contact details, Visit section and JSON-LD). Social links are not on the
 * existing website, so they are created empty for the owner to fill in; the footer shows an icon for each one with a link. Holiday dates start empty.
 *
 * Settings are only added when missing: a rerun never overwrites a value someone changed.
 *
 * cache_enabled and cache_duration are the cache switch on the Admin Panel's Settings page and how long cached
 * data is kept (CacheSettings). Caching starts switched off (CLAUDE.md section 15).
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
            // Written by the owner on the Settings page.
            StoreDetails::DESCRIPTION => '',
            'store_opening_hours' => [
                'monday' => ['open' => '09:00', 'close' => '21:00'],
                'tuesday' => ['open' => '09:00', 'close' => '21:00'],
                'wednesday' => ['open' => '09:00', 'close' => '21:00'],
                'thursday' => ['open' => '09:00', 'close' => '21:00'],
                'friday' => ['open' => '09:00', 'close' => '22:00'],
                'saturday' => ['open' => '09:00', 'close' => '22:00'],
                'sunday' => ['open' => '10:00', 'close' => '19:00'],
            ],
            // Delivery hours, from the existing website's "Visit us or get it delivered" section.
            'store_delivery_hours' => [
                'monday' => ['open' => '09:30', 'close' => '21:00'],
                'tuesday' => ['open' => '09:30', 'close' => '21:00'],
                'wednesday' => ['open' => '09:30', 'close' => '21:00'],
                'thursday' => ['open' => '09:30', 'close' => '21:00'],
                'friday' => ['open' => '09:30', 'close' => '22:00'],
                'saturday' => ['open' => '09:30', 'close' => '22:00'],
                'sunday' => ['open' => '10:00', 'close' => '19:00'],
            ],
            // Days the store is closed, "YYYY-MM-DD", one date per entry. Empty until the owner gives the dates
            // (the website does not list any, and the dates are not guessed here). Text with one date per line
            // also works.
            'store_holiday_dates' => [],
            // Google Maps embed for the Visit section: the embed address, or the <iframe> code from Google Maps
            // ("Share > Embed a map"); only its https Google Maps address is used. This one needs no API key.
            'store_map_embed_url' => 'https://www.google.com/maps?q=3961+Lebanon+Road,+Lebanon,+TN+37087&output=embed',
            // "Get directions" link, as on the existing website.
            'store_directions_url' => 'https://www.google.com/maps/dir/?api=1&destination=3961+Lebanon+Road+Lebanon+TN+37087',
            // "Write a Google review" link in My Account. Empty uses the store's link in config/store.php.
            'store_google_review_url' => '',
            // Top bar sign-up line (links to the SMS sign-up). Empty text hides it.
            'topbar_promo_text' => 'Get discounts by text.',
            'topbar_promo_cta' => 'Sign up',
            // The "Store Settings" card on the Settings page: who gets the store's emails, and the tax rate.
            ...StoreSettings::defaults(),
            // The "Delivery rules" card on the Settings page.
            ...DeliveryRules::defaults(),
            // The "Media Management" card on the Settings page.
            ...MediaSettings::defaults(),
            'social_facebook' => '',
            'social_instagram' => '',
            'social_tiktok' => '',
            'social_youtube' => '',
            'social_x' => '',
            'cache_enabled' => false,
            'cache_duration' => 3600,
            LogCleanup::FREQUENCY => LogCleanup::DEFAULT_FREQUENCY,
            LogCleanup::TIME => LogCleanup::DEFAULT_TIME,
            LogCleanup::DAYS => LogCleanup::DEFAULT_DAYS,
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
