<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * The product page shows tags with an SVG icon (owner request 2026-12-28). The icon column held the class of an icon font, which
 * the website never showed; now it holds the SVG code itself, which can be longer than 255 characters.
 */
return new class extends Migration
{
    /** Tag key => icon. */
    private const ICONS = [
        'featured' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7l4.5 4L12 4l4.5 7L21 7l-1.8 10H4.8z"/><path d="M5 21h14"/></svg>',
        'best-seller' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.4-.5-2-1-3-1.1-2.1-.2-4.1 2-6 .5 2.5 2 4.9 4 6.5s3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.2.4-2.3 1-3a2.5 2.5 0 0 0 2.5 2.5z"/></svg>',
        'new-arrival' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4l2 6 6 2-6 2-2 6-2-6-6-2 6-2z"/><path d="M19 3v4"/><path d="M17 5h4"/></svg>',
        'popular' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 10v11"/><path d="M7 10l4-7a2.5 2.5 0 0 1 2.5 2.5V9h5.2a2 2 0 0 1 2 2.3l-1.3 8a2 2 0 0 1-2 1.7H5a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2z"/></svg>',
        'award-winning' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 3h10v6a5 5 0 0 1-10 0z"/><path d="M7 5H3.5v1A3.5 3.5 0 0 0 7 9.5"/><path d="M17 5h3.5v1A3.5 3.5 0 0 1 17 9.5"/><path d="M12 14v7"/><path d="M8 21h8"/></svg>',
    ];

    public function up(): void
    {
        Schema::table('product_tags', function (Blueprint $table) {
            $table->text('product_tag_icon')->nullable()->comment('SVG code of the icon')->change();
        });

        DB::table('product_tags')->update(['product_tag_icon' => null]);
        foreach (self::ICONS as $key => $icon) {
            DB::table('product_tags')->where('product_tag_key', $key)->update(['product_tag_icon' => $icon]);
        }
    }

    /** The icon font classes are not brought back: nothing showed them. */
    public function down(): void
    {
        DB::table('product_tags')->update(['product_tag_icon' => null]);

        Schema::table('product_tags', function (Blueprint $table) {
            $table->string('product_tag_icon')->nullable()->comment('Icon name or icon path')->change();
        });
    }
};
