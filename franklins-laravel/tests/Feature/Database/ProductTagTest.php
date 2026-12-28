<?php

namespace Tests\Feature\Database;

use App\Models\ProductItem;
use App\Models\ProductTag;
use Database\Seeders\ProductTagSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProductTagTest extends TestCase
{
    use RefreshDatabase;

    public function test_tag_crud_and_slug_from_name(): void
    {
        $tag = ProductTag::create(['product_tag_name' => 'Staff Pick', 'product_tag_icon' => '<svg viewBox="0 0 24 24"><path d="M5 21h14"/></svg>']);

        $this->assertSame('staff-pick', $tag->product_tag_slug);
        $this->assertTrue($tag->fresh()->product_tag_is_active);

        $tag->update(['product_tag_name' => 'Staff Favourite', 'product_tag_slug' => 'staff-favourite']);
        $this->assertSame('staff-favourite', $tag->fresh()->product_tag_slug);

        $tag->delete();
        $this->assertSame(0, ProductTag::count());
    }

    public function test_slug_is_unique(): void
    {
        ProductTag::factory()->create(['product_tag_slug' => 'new']);

        $this->expectException(QueryException::class);
        ProductTag::factory()->create(['product_tag_slug' => 'new']);
    }

    public function test_many_tags_per_item_and_many_items_per_tag(): void
    {
        [$a, $b] = ProductItem::factory()->count(2)->create();
        [$new, $local, $gift] = ProductTag::factory()->count(3)->create();

        $a->tags()->attach([$new->product_tag_id, $local->product_tag_id, $gift->product_tag_id]);
        $b->tags()->attach($new->product_tag_id);

        $this->assertCount(3, $a->tags);
        $this->assertCount(2, $new->productItems);
        $this->assertNotNull(DB::table('product_tag_map')->value('product_tag_map_created_at'));
    }

    public function test_the_same_tag_cannot_be_assigned_twice_to_one_item(): void
    {
        $item = ProductItem::factory()->create();
        $tag = ProductTag::factory()->create();
        $item->tags()->attach($tag->product_tag_id);

        $item->tags()->syncWithoutDetaching([$tag->product_tag_id]);
        $this->assertSame(1, DB::table('product_tag_map')->count());

        $this->expectException(QueryException::class);
        $item->tags()->attach($tag->product_tag_id);
    }

    public function test_inactive_tags_are_hidden_but_their_mappings_stay(): void
    {
        $item = ProductItem::factory()->create();
        $shown = ProductTag::factory()->create();
        $hidden = ProductTag::factory()->inactive()->create();
        $item->tags()->attach([$shown->product_tag_id, $hidden->product_tag_id]);

        $this->assertSame([$shown->product_tag_id], $item->activeTags->pluck('product_tag_id')->all());
        $this->assertCount(2, $item->tags);
        $this->assertSame([$shown->product_tag_id], ProductTag::active()->pluck('product_tag_id')->all());

        $shown->update(['product_tag_is_active' => false]);
        $this->assertCount(0, $item->fresh()->activeTags);
        $this->assertSame(2, DB::table('product_tag_map')->count());

        $shown->update(['product_tag_is_active' => true]);
        $this->assertCount(1, $item->fresh()->activeTags);
    }

    public function test_listing_can_eager_load_active_tags_without_extra_queries(): void
    {
        $items = ProductItem::factory()->count(3)->create();
        $tag = ProductTag::factory()->create();
        foreach ($items as $item) {
            $item->tags()->attach($tag->product_tag_id);
        }

        DB::enableQueryLog();
        $loaded = ProductItem::with('activeTags')->get();
        $loaded->each(fn ($item) => $item->activeTags->count());

        $this->assertCount(2, DB::getQueryLog());
    }

    public function test_mappings_are_removed_when_a_product_or_tag_is_deleted(): void
    {
        [$a, $b] = ProductItem::factory()->count(2)->create();
        $tag = ProductTag::factory()->create();
        $a->tags()->attach($tag->product_tag_id);
        $b->tags()->attach($tag->product_tag_id);

        $a->delete();
        $this->assertSame(1, DB::table('product_tag_map')->count());

        $tag->delete();
        $this->assertSame(0, DB::table('product_tag_map')->count());
        $this->assertNotNull($b->fresh());
    }

    public function test_every_seeded_tag_has_its_own_svg_icon_and_the_migration_gives_existing_tags_the_same(): void
    {
        $this->seed(ProductTagSeeder::class);
        $seeded = ProductTag::orderBy('product_tag_key')->pluck('product_tag_icon', 'product_tag_key');
        $this->assertCount(5, $seeded->unique());
        ProductTag::all()->each(fn (ProductTag $tag) => $this->assertStringContainsString('<path', (string) $tag->iconSvg()));

        ProductTag::factory()->create(['product_tag_slug' => 'my-own', 'product_tag_icon' => 'fas fa-star']);
        $migration = require database_path('migrations/2026_12_28_130000_store_svg_icons_on_product_tags.php');
        $migration->down();
        $migration->up();
        $this->assertSame($seeded->all(), ProductTag::where('product_tag_key', '!=', 'my-own')->orderBy('product_tag_key')->pluck('product_tag_icon', 'product_tag_key')->all());
        $this->assertNull(ProductTag::where('product_tag_key', 'my-own')->value('product_tag_icon'));
    }

    public function test_badge_style_uses_only_safe_colours(): void
    {
        $tag = ProductTag::factory()->make(['product_tag_bg_color' => '#7a1f2b', 'product_tag_text_color' => 'white']);
        $this->assertSame('background-color: #7a1f2b; color: white', $tag->badgeStyle());

        $rgba = ProductTag::factory()->make(['product_tag_bg_color' => 'rgba(0, 0, 0, 0.5)', 'product_tag_text_color' => null]);
        $this->assertSame('background-color: rgba(0, 0, 0, 0.5)', $rgba->badgeStyle());

        $bad = ProductTag::factory()->make(['product_tag_bg_color' => 'red; background:url(x)', 'product_tag_text_color' => '"><script>']);
        $this->assertSame('', $bad->badgeStyle());
    }
}
