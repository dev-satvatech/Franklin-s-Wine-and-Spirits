<?php

namespace Database\Seeders;

use App\Models\ProductTag;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** The five product badges. Reference data, keyed by slug. */
class ProductTagSeeder extends Seeder
{
    /** slug => [name, icon, background, text colour] */
    public const TAGS = [
        'featured' => ['Featured', '<i class="fas fa-crown"></i>', '#6f42c1', '#fff'],
        'best-seller' => ['Best Seller', '<i class="fas fa-fire"></i>', '#dc3545', '#fff'],
        'new-arrival' => ['New Arrival', '<i class="fas fa-star"></i>', '#0d6efd', '#fff'],
        'popular' => ['Popular', '<i class="fas fa-thumbs-up"></i>', '#20c997', '#fff'],
        'award-winning' => ['Award Winning', '<i class="fas fa-trophy"></i>', '#ffc107', '#212529'],
    ];

    public function run(): void
    {
        DB::transaction(function () {
            foreach (self::TAGS as $slug => [$name, $icon, $bg, $text]) {
                ProductTag::updateOrCreate(
                    ['product_tag_slug' => $slug],
                    [
                        'product_tag_name' => $name,
                        'product_tag_icon' => $icon,
                        'product_tag_bg_color' => $bg,
                        'product_tag_text_color' => $text,
                        'product_tag_is_active' => true,
                    ],
                );
            }
        });
    }
}
