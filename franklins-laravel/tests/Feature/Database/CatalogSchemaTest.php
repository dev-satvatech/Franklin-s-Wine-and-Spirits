<?php

namespace Tests\Feature\Database;

use App\Enums\ProductStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\PosDepartmentMapping;
use App\Models\ProductBarcode;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\Store;
use App\Models\StoreItem;
use App\Models\SyncIssue;
use App\Models\SyncRun;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_tree_resolves_parents_and_children(): void
    {
        $spirits = Category::factory()->create(['slug' => 'spirits', 'path' => 'spirits']);
        $whiskey = Category::factory()->childOf($spirits)->create(['slug' => 'whiskey']);

        $this->assertSame('spirits/whiskey', $whiskey->path);
        $this->assertTrue($whiskey->parent->is($spirits));
        $this->assertTrue($spirits->children->first()->is($whiskey));
    }

    public function test_family_has_items_brand_and_category(): void
    {
        $family = ProductFamily::factory()->published()->create();
        ProductItem::factory()->count(3)->for($family, 'family')->create();

        $family->refresh();

        $this->assertCount(3, $family->items);
        $this->assertInstanceOf(Brand::class, $family->brand);
        $this->assertInstanceOf(Category::class, $family->category);
        $this->assertSame(ProductStatus::Published, $family->status);
        $this->assertTrue($family->items->first()->family->is($family));
    }

    public function test_item_links_barcodes_and_store_items(): void
    {
        $item = ProductItem::factory()->create(['gtin' => '00036000291452']);
        ProductBarcode::factory()->for($item)->create(['code_raw' => '036000291452', 'gtin14' => '00036000291452']);
        StoreItem::factory()->for($item)->create();

        $this->assertCount(1, $item->barcodes);
        $this->assertCount(1, $item->storeItems);
        $this->assertTrue($item->storeItems->first()->productItem->is($item));
    }

    public function test_barcodes_keep_leading_zeros(): void
    {
        $barcode = ProductBarcode::factory()->create(['code_raw' => '0036000291452', 'gtin14' => '00036000291452']);

        $fresh = ProductBarcode::find($barcode->id);

        $this->assertSame('0036000291452', $fresh->code_raw);
        $this->assertSame('00036000291452', $fresh->gtin14);
        $this->assertSame('00036000291452', ProductItem::factory()->create(['gtin' => '00036000291452'])->fresh()->gtin);
    }

    public function test_gtin14_is_unique_across_barcodes(): void
    {
        ProductBarcode::factory()->create(['gtin14' => '00036000291452']);

        $this->expectException(QueryException::class);
        ProductBarcode::factory()->create(['gtin14' => '00036000291452']);
    }

    public function test_many_invalid_barcodes_may_have_null_gtin14(): void
    {
        ProductBarcode::factory()->count(2)->create(['gtin14' => null]);

        $this->assertSame(2, ProductBarcode::whereNull('gtin14')->count());
    }

    public function test_pos_item_id_is_unique_per_store_only(): void
    {
        [$a, $b] = Store::factory()->count(2)->create();
        StoreItem::factory()->for($a)->create(['pos_item_id' => '1001']);
        StoreItem::factory()->for($b)->create(['pos_item_id' => '1001']);

        $this->expectException(QueryException::class);
        StoreItem::factory()->for($a)->create(['pos_item_id' => '1001']);
    }

    public function test_store_item_can_exist_before_it_is_matched(): void
    {
        $storeItem = StoreItem::factory()->create(['product_item_id' => null]);

        $this->assertNull($storeItem->productItem);
    }

    public function test_deleting_a_product_item_unlinks_but_keeps_the_pos_record(): void
    {
        $item = ProductItem::factory()->create();
        $storeItem = StoreItem::factory()->for($item)->create(['price' => '24.99', 'qty_on_hand' => 7]);

        $item->delete();
        $storeItem->refresh();

        $this->assertNull($storeItem->product_item_id);
        $this->assertSame('24.99', $storeItem->price);
        $this->assertSame(7, $storeItem->qty_on_hand);
    }

    public function test_a_category_with_families_cannot_be_deleted(): void
    {
        $family = ProductFamily::factory()->create();

        $this->expectException(QueryException::class);
        $family->category->delete();
    }

    public function test_price_and_stock_live_only_on_store_items(): void
    {
        $contentTables = ['product_families', 'product_items', 'product_barcodes'];

        foreach ($contentTables as $table) {
            foreach (['price', 'sale_price', 'qty_on_hand', 'is_active_pos'] as $column) {
                $this->assertFalse(
                    \Schema::hasColumn($table, $column),
                    "{$table}.{$column} must not exist: BottlePOS owns it (store_items)."
                );
            }
        }
    }

    public function test_sync_runs_issues_and_department_map_relate_to_the_store(): void
    {
        $store = Store::factory()->create();
        $run = SyncRun::create(['store_id' => $store->id, 'type' => 'full', 'started_at' => now()]);
        SyncIssue::create([
            'sync_run_id' => $run->id,
            'store_id' => $store->id,
            'kind' => 'invalid_barcode',
            'code_raw' => '000123',
            'details' => ['pos_name' => 'HOUSE WINE'],
        ]);
        PosDepartmentMapping::create([
            'store_id' => $store->id,
            'pos_department' => 'WINE',
            'category_id' => Category::factory()->create()->id,
        ]);

        $this->assertSame('running', $run->fresh()->status);
        $this->assertSame('open', $run->issues->first()->fresh()->status);
        $this->assertSame(['pos_name' => 'HOUSE WINE'], $run->issues->first()->details);
        $this->assertCount(1, $store->departmentMappings);
        $this->assertCount(1, $store->syncRuns);
    }
}
