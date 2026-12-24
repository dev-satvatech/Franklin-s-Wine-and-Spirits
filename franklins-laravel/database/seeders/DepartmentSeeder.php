<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** The five store departments, in the site navigation's order (it sets department_sort_order). Reference data, keyed by slug. */
class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            [
                'slug' => 'wine',
                'name' => 'Wine',
                'thumbnail' => 'assets/img/categories/wine.webp',
                'banner' => 'assets/img/sections/wine.webp',
                'short' => 'Red, white, rosé and sparkling wines for everyday drinking and special occasions.',
            ],
            [
                'slug' => 'spirits',
                'name' => 'Spirits',
                'thumbnail' => 'assets/img/sections/spirits.webp',
                'banner' => 'assets/img/sections/spirits.webp',
                'short' => 'Whiskey, vodka, tequila, rum, gin, brandy, liqueurs and more.',
            ],
            [
                'slug' => 'beer',
                'name' => 'Beer',
                'thumbnail' => 'assets/img/categories/beer.webp',
                'banner' => 'assets/img/sections/beer.webp',
                'short' => 'Domestic, imported and craft beer, from lagers and IPAs to ciders, hard seltzers and kegs.',
            ],
            [
                'slug' => 'thc',
                'name' => 'THC',
                'thumbnail' => 'assets/img/categories/thc.webp',
                'banner' => 'assets/img/sections/thc.webp',
                'short' => 'Hemp-derived THC beverages and seltzers.',
            ],
            [
                'slug' => 'extras',
                'name' => 'Extras',
                'thumbnail' => 'assets/img/categories/extras.webp',
                'banner' => 'assets/img/sections/gift-party.webp',
                'short' => 'Mixers, soda, juice, ice, cups and gift bags to round out your order.',
            ],
        ];

        DB::transaction(function () use ($departments) {
            foreach ($departments as $index => $d) {
                // By the key: staff can change the slug, and images they uploaded stay.
                $department = Department::firstOrNew(['department_key' => $d['slug']], ['department_slug' => $d['slug']]);
                $department->fill(
                    [
                        'department_name' => $d['name'],
                        'department_short_description' => $d['short'],
                        'department_description' => $d['short'].' Shop '.$d['name'].' at Franklin\'s Wine and Spirits in Lebanon, Tennessee.',
                        'department_meta_title' => $d['name'].' | Franklin\'s Wine and Spirits',
                        'department_meta_description' => $d['short'],
                        'department_sort_order' => ($index + 1) * 10,
                        'department_is_active' => true,
                    ] + array_filter([
                        'department_thumbnail' => $d['thumbnail'],
                        'department_banner_img' => $d['banner'],
                        'department_placeholder_img' => "assets/img/placeholders/{$d['slug']}.svg",
                        'department_og_image' => $d['banner'],
                    ], fn (string $column) => ! str_starts_with((string) $department->{$column}, 'storage/'), ARRAY_FILTER_USE_KEY)
                );
                $department->save();
            }
        });
    }
}
