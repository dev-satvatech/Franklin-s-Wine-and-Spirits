<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Runs every seeder in dependency order. Each seeder is safe to run again: it updates its own
 * records by a stable key and never deletes other data.
 *
 * Reference data (departments, categories, brands, tags, settings) is always seeded.
 * Test data (products, coupons, users, addresses) is skipped in production unless
 * SEED_DUMMY_DATA=true (see config/seeding.php).
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            DepartmentSeeder::class,
            CategorySeeder::class,
            BrandSeeder::class,
            ProductTagSeeder::class,
            OptionSeeder::class,
            ProductSeeder::class,
            ProductTagMapSeeder::class,
            CouponSeeder::class,
            UserSeeder::class,
            UserAddressSeeder::class,
        ]);
    }
}
