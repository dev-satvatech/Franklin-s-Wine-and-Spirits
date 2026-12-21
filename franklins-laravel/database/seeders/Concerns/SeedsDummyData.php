<?php

namespace Database\Seeders\Concerns;

/**
 * Shared rule for seeders that add test data (products, coupons, users, addresses).
 * Reference data (departments, categories, brands, tags, options) is always seeded;
 * test data is only seeded where config/seeding.php allows it.
 */
trait SeedsDummyData
{
    /** Marker added to every piece of seeded test content so it is never mistaken for a real listing. */
    protected const DUMMY_NOTE = '[Test data]';

    protected function dummyDataAllowed(): bool
    {
        $setting = config('seeding.dummy_data');

        if ($setting === null || $setting === '') {
            return ! app()->environment('production');
        }

        return filter_var($setting, FILTER_VALIDATE_BOOLEAN);
    }

    /** Returns false (and says why) when this seeder must not run here. */
    protected function guardDummyData(): bool
    {
        if ($this->dummyDataAllowed()) {
            return true;
        }

        $this->command?->warn(static::class.' skipped: dummy data is off here (set SEED_DUMMY_DATA=true to seed it).');

        return false;
    }
}
