<?php

namespace Database\Seeders;

use App\Models\ProductItem;
use App\Models\ProductTag;
use Database\Seeders\Concerns\SeedsDummyData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Puts badges on the seeded test items so the tag display can be tried out. Some items get
 * one tag, some two or three, most none. Only the test items (GTIN prefix 0020) are touched,
 * and existing tags are kept, so running it again adds nothing new.
 */
class ProductTagMapSeeder extends Seeder
{
    use SeedsDummyData;

    /** Position in the test item list (1-based) modulo 7 => tag slugs. */
    public const PATTERN = [
        1 => ['featured', 'best-seller'],
        3 => ['new-arrival'],
        5 => ['popular', 'award-winning', 'featured'],
    ];

    public function run(): void
    {
        if (! $this->guardDummyData()) {
            return;
        }

        $tags = ProductTag::pluck('product_tag_id', 'product_tag_slug');
        $items = ProductItem::whereIn('product_item_gtin', ProductSeeder::testGtins())
            ->orderBy('product_item_gtin')
            ->get();

        DB::transaction(function () use ($tags, $items) {
            foreach ($items->values() as $index => $item) {
                $slugs = self::PATTERN[($index + 1) % 7] ?? [];
                if ($slugs === []) {
                    continue;
                }

                $item->tags()->syncWithoutDetaching(array_map(fn (string $slug) => $tags[$slug], $slugs));
            }
        });
    }
}
