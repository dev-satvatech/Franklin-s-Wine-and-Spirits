<?php

namespace Tests\Feature\Database;

use App\Enums\ProductStatus;
use App\Enums\SyncRunStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Department;
use App\Models\PosItem;
use App\Models\ProductBarcode;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\SyncIssue;
use App\Models\SyncRun;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CatalogSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_multi_store_tables_and_columns_are_gone(): void
    {
        $this->assertFalse(Schema::hasTable('stores'));
        $this->assertFalse(Schema::hasTable('pos_department_map'));
        $this->assertFalse(Schema::hasTable('store_items'));

        foreach (['pos_items', 'carts', 'orders', 'sync_runs', 'sync_issues'] as $table) {
            $this->assertFalse(Schema::hasColumn($table, 'store_id'), "{$table}.store_id must not exist");
        }
    }

    public function test_project_tables_use_prefixed_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('brands', ['brand_id', 'brand_name', 'brand_slug', 'brand_created_at']));
        $this->assertTrue(Schema::hasColumns('product_items', ['product_item_id', 'product_family_id', 'product_item_volume']));
        $this->assertFalse(Schema::hasColumn('brands', 'name'));
        $this->assertFalse(Schema::hasColumn('brands', 'created_at'));
    }

    public function test_department_contains_categories_and_subcategories(): void
    {
        $department = Department::factory()->create(['department_slug' => 'spirits']);
        $spirits = Category::factory()->for($department)->create(['category_slug' => 'spirits', 'category_path' => 'spirits']);
        $whiskey = Category::factory()->childOf($spirits)->create(['category_slug' => 'whiskey']);

        $this->assertSame('spirits/whiskey', $whiskey->category_path);
        $this->assertTrue($whiskey->parent->is($spirits));
        $this->assertTrue($whiskey->department->is($department));
        $this->assertCount(2, $department->categories);
        $this->assertTrue($spirits->children->first()->is($whiskey));
    }

    public function test_a_category_must_belong_to_a_department(): void
    {
        $this->expectException(QueryException::class);
        Category::factory()->create(['department_id' => null]);
    }

    public function test_brand_keeps_its_profile_and_seo_fields(): void
    {
        $brand = Brand::factory()->create([
            'brand_since' => 1997,
            'brand_website' => 'https://example.com',
            'brand_short_description' => 'Small batch.',
            'brand_logo_img' => 'brands/logo.webp',
            'brand_license' => 'Logo used with permission',
            'brand_meta_title' => 'Example Brand',
            'brand_og_image' => 'brands/og.webp',
        ])->fresh();

        $this->assertSame(1997, $brand->brand_since);
        $this->assertSame('brands/og.webp', $brand->brand_og_image);
    }

    public function test_family_has_items_brand_and_category(): void
    {
        $family = ProductFamily::factory()->published()->create();
        ProductItem::factory()->count(3)->for($family, 'family')->create();

        $family->refresh();

        $this->assertCount(3, $family->items);
        $this->assertInstanceOf(Brand::class, $family->brand);
        $this->assertInstanceOf(Category::class, $family->category);
        $this->assertSame(ProductStatus::Published, $family->product_family_status);
        $this->assertTrue($family->items->first()->family->is($family));
    }

    public function test_family_always_has_a_department_and_may_skip_the_category(): void
    {
        $department = Department::factory()->create();
        $family = ProductFamily::factory()->create(['department_id' => $department->department_id, 'category_id' => null]);

        $this->assertNull($family->category);
        $this->assertTrue($family->department->is($department));
        $this->assertTrue($department->productFamilies->contains($family));

        // A family that is in a category gets that category's department from the factory.
        $categorised = ProductFamily::factory()->create();
        $this->assertSame($categorised->category->department_id, $categorised->department_id);
    }

    public function test_a_family_must_belong_to_a_department(): void
    {
        $this->expectException(QueryException::class);
        ProductFamily::factory()->create(['department_id' => null, 'category_id' => null]);
    }

    public function test_product_item_volumes_and_pack(): void
    {
        $bottle = ProductItem::factory()->create(['product_item_volume' => 750, 'product_item_volume_unit' => 'ml'])->fresh();
        $pack = ProductItem::factory()->pack(6, 12, 'oz')->create()->fresh();

        $this->assertSame('750.00', $bottle->product_item_volume);
        $this->assertNull($bottle->product_item_single_volume);
        $this->assertSame('72.00', $pack->product_item_volume);
        $this->assertSame('12.00', $pack->product_item_single_volume);
        $this->assertSame(6, $pack->product_item_pack_count);
        $this->assertSame('6-pack cans', $pack->product_item_pack_note);
        $this->assertFalse(Schema::hasColumn('product_items', 'product_item_size_ml'));
    }

    public function test_item_links_barcodes_and_pos_items(): void
    {
        $item = ProductItem::factory()->create(['product_item_gtin' => '00036000291452']);
        ProductBarcode::factory()->for($item)->create(['product_barcode_code_raw' => '036000291452', 'product_barcode_gtin14' => '00036000291452']);
        PosItem::factory()->for($item)->create();

        $this->assertCount(1, $item->barcodes);
        $this->assertCount(1, $item->posItems);
        $this->assertTrue($item->posItems->first()->productItem->is($item));
    }

    public function test_barcodes_keep_leading_zeros(): void
    {
        $barcode = ProductBarcode::factory()->create(['product_barcode_code_raw' => '0036000291452', 'product_barcode_gtin14' => '00036000291452']);

        $fresh = ProductBarcode::find($barcode->product_barcode_id);

        $this->assertSame('0036000291452', $fresh->product_barcode_code_raw);
        $this->assertSame('00036000291452', $fresh->product_barcode_gtin14);
    }

    public function test_gtin14_is_unique_across_barcodes(): void
    {
        ProductBarcode::factory()->create(['product_barcode_gtin14' => '00036000291452']);

        $this->expectException(QueryException::class);
        ProductBarcode::factory()->create(['product_barcode_gtin14' => '00036000291452']);
    }

    public function test_bottlepos_id_is_unique(): void
    {
        PosItem::factory()->create(['pos_item_bottlepos_id' => '1001']);

        $this->expectException(QueryException::class);
        PosItem::factory()->create(['pos_item_bottlepos_id' => '1001']);
    }

    public function test_deleting_a_product_item_unlinks_but_keeps_the_pos_record(): void
    {
        $item = ProductItem::factory()->create();
        $posItem = PosItem::factory()->for($item)->create(['pos_item_price' => '24.99', 'pos_item_qty_on_hand' => 7]);

        $item->delete();
        $posItem->refresh();

        $this->assertNull($posItem->product_item_id);
        $this->assertSame('24.99', $posItem->pos_item_price);
        $this->assertSame(7, $posItem->pos_item_qty_on_hand);
    }

    public function test_a_category_with_families_cannot_be_deleted(): void
    {
        $family = ProductFamily::factory()->create();

        $this->expectException(QueryException::class);
        $family->category->delete();
    }

    public function test_price_and_stock_live_only_on_pos_items(): void
    {
        foreach (['product_families', 'product_items', 'product_barcodes', 'product_family_meta'] as $table) {
            foreach (Schema::getColumnListing($table) as $column) {
                $this->assertDoesNotMatchRegularExpression(
                    '/_(price|sale_price|qty_on_hand)$/',
                    $column,
                    "{$table}.{$column}: price and stock are owned by BottlePOS (pos_items)."
                );
            }
        }
    }

    public function test_sync_runs_and_issues(): void
    {
        $run = SyncRun::create(['sync_run_type' => 'full', 'sync_run_started_at' => now()]);
        SyncIssue::create([
            'sync_run_id' => $run->sync_run_id,
            'sync_issue_kind' => 'invalid_barcode',
            'sync_issue_code_raw' => '000123',
            'sync_issue_details' => ['pos_name' => 'HOUSE WINE'],
        ]);

        $this->assertSame(SyncRunStatus::Running, $run->fresh()->sync_run_status);
        $issue = $run->issues->first()->fresh();
        $this->assertSame('open', $issue->sync_issue_status);
        $this->assertSame(['pos_name' => 'HOUSE WINE'], $issue->sync_issue_details);
        $this->assertNull($issue->resolver);
    }
}
