<?php

namespace Tests\Feature\Database;

use App\Models\ProductFamily;
use App\Models\ProductItem;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** The move of product details from the items to their family (2026-12-31) must not lose anything staff entered. */
class MoveProductDetailsMigrationTest extends TestCase
{
    use DatabaseMigrations;

    private Migration $migration;

    protected function setUp(): void
    {
        parent::setUp();
        $this->migration = require database_path('migrations/2026_12_31_100000_move_product_details_to_families.php');
        $this->migration->down();
    }

    /** @param  array<string, mixed>  $old  columns the model no longer knows */
    private function item(ProductFamily $family, array $old, array $data = []): int
    {
        $id = ProductItem::factory()->create($data + ['product_family_id' => $family->getKey(), 'product_item_status' => 'published'])->getKey();
        DB::table('product_items')->where('product_item_id', $id)->update($old);

        return $id;
    }

    private function meta(int $item, string $key, mixed $value): void
    {
        DB::table('product_item_meta')->insert(['product_item_id' => $item, 'product_item_meta_key' => $key, 'product_item_meta_value' => json_encode($value)]);
    }

    /** @return array{list<object>, list<object>} the old columns and meta rows, to compare after a round trip */
    private function oldData(): array
    {
        return [
            DB::table('product_items')->orderBy('product_item_id')->get()->map(fn ($row) => (array) $row)->all(),
            DB::table('product_item_meta')->orderBy('product_item_id')->orderBy('product_item_meta_id')->get(['product_item_id', 'product_item_meta_key', 'product_item_meta_value'])->map(fn ($row) => (array) $row)->all(),
        ];
    }

    public function test_the_family_gets_the_details_locks_and_meta_of_its_items(): void
    {
        $family = ProductFamily::factory()->create();
        $hidden = $this->item($family, ['product_item_abv' => 99, 'product_item_brewery' => 'Only here'], ['product_item_status' => 'hidden', 'product_item_sort_order' => 0]);
        $large = $this->item($family, ['product_item_abv' => 45, 'product_item_country' => 'US', 'product_item_locked_fields' => '["product_item_volume","product_item_web_title"]'], ['product_item_sort_order' => 2]);
        $small = $this->item($family, ['product_item_abv' => 40, 'product_item_age_years' => 12, 'product_item_web_title' => 'Small bottle', 'product_item_locked_fields' => '["product_item_abv","product_item_volume"]'], ['product_item_sort_order' => 1]);
        $this->meta($small, 'flavor', 'Oak');
        $this->meta($small, 'flavor', 'Oak'); // a key may repeat
        $this->meta($large, 'flavor', 'Oak'); // the same as the other item
        $this->meta($large, 'flavor', 'Citrus');
        $this->meta($hidden, 'awards', ['Gold', 7]);
        $before = $this->oldData();

        $this->migration->up();

        $family->refresh();
        // Published items count first, in their order; the others fill what is left.
        $this->assertSame(['40.00', 'US', 12, 'Only here'], [$family->product_family_abv, $family->product_family_country, $family->product_family_age_years, $family->product_family_brewery]);
        $this->assertNull($family->product_family_state);
        $this->assertSame(['product_family_abv', 'product_item_volume'], $family->product_family_locked_fields);
        $this->assertSame(['Oak', 'Oak', 'Citrus'], $family->metaValues('flavor'));
        $this->assertSame(['Gold', 7], $family->metaValue('awards'));

        // What the family could not take is still there.
        $archive = DB::table('product_item_details_archive')->get()->keyBy('product_item_id');
        $this->assertNull($archive[$small]->product_item_details_archive_differs);
        $this->assertSame(['abv'], json_decode($archive[$large]->product_item_details_archive_differs));
        $this->assertEquals(45, json_decode($archive[$large]->product_item_details_archive_values)->abv);
        $this->assertSame('Small bottle', json_decode($archive[$small]->product_item_details_archive_values)->web_title);

        $this->assertFalse(Schema::hasTable('product_item_meta'));
        $this->assertFalse(Schema::hasColumn('product_items', 'product_item_web_title'));
        $this->assertFalse(Schema::hasColumn('product_items', 'product_item_abv'));

        $this->migration->down();
        [$items, $meta] = $this->oldData();
        // The locks were shared by the family since; the rest is as it was.
        $this->assertEquals($this->withoutLocks($before[0]), $this->withoutLocks($items));
        $this->assertEquals($before[1], $meta);
        $this->assertSame(['product_item_volume', 'product_item_web_title', 'product_item_abv'], json_decode(DB::table('product_items')->where('product_item_id', $large)->value('product_item_locked_fields')));
        $this->migration->up(); // for the end of the test
    }

    private function withoutLocks(array $rows): array
    {
        return array_map(fn (array $row) => array_diff_key($row, ['product_item_locked_fields' => 1]), $rows);
    }

    public function test_going_back_keeps_what_staff_changed_since(): void
    {
        $family = ProductFamily::factory()->create();
        $first = $this->item($family, ['product_item_abv' => 40, 'product_item_country' => 'US'], ['product_item_sort_order' => 1]);
        $second = $this->item($family, ['product_item_abv' => 45, 'product_item_country' => 'FR'], ['product_item_sort_order' => 2]);

        $this->migration->up();
        $family->refresh()->update(['product_family_abv' => 41]);
        $new = ProductItem::factory()->create(['product_family_id' => $family->getKey()])->getKey();
        $this->migration->down();

        $rows = DB::table('product_items')->get()->keyBy('product_item_id');
        $this->assertEquals([41, 'US'], [$rows[$first]->product_item_abv, $rows[$first]->product_item_country]);
        $this->assertEquals([41, 'FR'], [$rows[$second]->product_item_abv, $rows[$second]->product_item_country]);
        $this->assertEquals([41, 'US'], [$rows[$new]->product_item_abv, $rows[$new]->product_item_country]);
        $this->migration->up();
    }

    public function test_the_website_title_stays_visible_when_an_item_has_no_size(): void
    {
        $family = ProductFamily::factory()->create();
        $noSize = $this->item($family, ['product_item_web_title' => 'Gift card'], ['product_item_volume' => null, 'product_item_volume_unit' => null]);
        $sized = $this->item($family, ['product_item_web_title' => 'Bottle']);

        $this->migration->up();
        $this->assertSame('Gift card', ProductItem::find($noSize)->product_item_pack_note);
        $this->assertNull(ProductItem::find($sized)->product_item_pack_note);

        $this->migration->down();
        $row = DB::table('product_items')->where('product_item_id', $noSize)->first();
        $this->assertSame(['Gift card', null], [$row->product_item_web_title, $row->product_item_pack_note]);
        $this->migration->up();
    }

    public function test_a_run_that_stopped_halfway_can_start_again(): void
    {
        $family = ProductFamily::factory()->create();
        $this->item($family, ['product_item_abv' => 40]);
        // As MySQL leaves it: the columns are there, the data is not.
        Schema::table('product_families', fn ($table) => $table->decimal('product_family_abv', 5, 2)->nullable());
        Schema::create('product_family_meta', fn ($table) => $table->id());

        $this->migration->up();

        $this->assertSame('40.00', $family->fresh()->product_family_abv);
        $this->assertTrue(Schema::hasColumn('product_family_meta', 'product_family_meta_key'));
    }
}
