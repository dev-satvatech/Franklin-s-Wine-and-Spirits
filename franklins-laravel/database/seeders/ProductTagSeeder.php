<?php

namespace Database\Seeders;

use App\Models\ProductTag;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** The five product badges. Reference data, found by their key, because staff can change the slug. */
class ProductTagSeeder extends Seeder
{
    /** key => [name, SVG icon, background, text colour]. Each tag has an icon of its own. */
    public const TAGS = [
        'featured' => ['Featured', '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7l4.5 4L12 4l4.5 7L21 7l-1.8 10H4.8z"/><path d="M5 21h14"/></svg>', '#6f42c1', '#fff'],
        'best-seller' => ['Best Seller', '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.4-.5-2-1-3-1.1-2.1-.2-4.1 2-6 .5 2.5 2 4.9 4 6.5s3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.2.4-2.3 1-3a2.5 2.5 0 0 0 2.5 2.5z"/></svg>', '#dc3545', '#fff'],
        'new-arrival' => ['New Arrival', '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4l2 6 6 2-6 2-2 6-2-6-6-2 6-2z"/><path d="M19 3v4"/><path d="M17 5h4"/></svg>', '#0d6efd', '#fff'],
        'popular' => ['Popular', '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 10v11"/><path d="M7 10l4-7a2.5 2.5 0 0 1 2.5 2.5V9h5.2a2 2 0 0 1 2 2.3l-1.3 8a2 2 0 0 1-2 1.7H5a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2z"/></svg>', '#20c997', '#fff'],
        'award-winning' => ['Award Winning', '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 3h10v6a5 5 0 0 1-10 0z"/><path d="M7 5H3.5v1A3.5 3.5 0 0 0 7 9.5"/><path d="M17 5h3.5v1A3.5 3.5 0 0 1 17 9.5"/><path d="M12 14v7"/><path d="M8 21h8"/></svg>', '#ffc107', '#212529'],
    ];

    public function run(): void
    {
        DB::transaction(function () {
            foreach (self::TAGS as $slug => [$name, $icon, $bg, $text]) {
                ProductTag::firstOrNew(['product_tag_key' => $slug], ['product_tag_slug' => $slug])->fill([
                    'product_tag_name' => $name,
                    'product_tag_icon' => $icon,
                    'product_tag_bg_color' => $bg,
                    'product_tag_text_color' => $text,
                    'product_tag_is_active' => true,
                ])->save();
            }
        });
    }
}
