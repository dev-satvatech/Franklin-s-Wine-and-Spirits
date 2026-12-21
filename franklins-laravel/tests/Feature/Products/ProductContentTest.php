<?php

namespace Tests\Feature\Products;

use App\Enums\ContentSource;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Department;
use App\Models\PosItem;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Services\Products\ProductContentRules;
use App\Services\Products\ProductContentService;
use App\Services\Products\ProtectedFieldException;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProductContentTest extends TestCase
{
    use RefreshDatabase;

    private function service(): ProductContentService
    {
        return app(ProductContentService::class);
    }

    public function test_staff_can_edit_content_and_their_item_edits_are_locked(): void
    {
        $item = ProductItem::factory()->create(['product_item_abv' => 40, 'product_item_country' => null]);

        $result = $this->service()->updateItem($item, ['product_item_abv' => 43, 'product_item_country' => 'US'], ContentSource::Staff);

        $item->refresh();
        $this->assertSame('43.00', $item->product_item_abv);
        $this->assertSame('US', $item->product_item_country);
        $this->assertEqualsCanonicalizing(['product_item_abv', 'product_item_country'], $item->product_item_locked_fields);
        $this->assertEqualsCanonicalizing(['product_item_abv', 'product_item_country'], $result->updated);
    }

    public function test_saving_the_same_value_does_not_lock_the_field(): void
    {
        $item = ProductItem::factory()->create(['product_item_abv' => 40, 'product_item_locked_fields' => null]);

        $result = $this->service()->updateItem($item, ['product_item_abv' => '40.00'], ContentSource::Staff);

        $this->assertSame([], $result->updated);
        $this->assertNull($item->fresh()->product_item_locked_fields);
    }

    public function test_enrichment_only_fills_empty_unlocked_fields(): void
    {
        $item = ProductItem::factory()->create([
            'product_item_abv' => 40,
            'product_item_country' => null,
            'product_item_region' => null,
            'product_item_locked_fields' => ['product_item_region'],
        ]);

        $result = $this->service()->updateItem($item, [
            'product_item_abv' => 50,          // already has a value
            'product_item_country' => 'US',    // empty: filled
            'product_item_region' => 'Speyside', // empty but locked by staff
            'product_item_status' => 'hidden',  // staff only
        ], ContentSource::Enrichment);

        $item->refresh();
        $this->assertSame('40.00', $item->product_item_abv);
        $this->assertSame('US', $item->product_item_country);
        $this->assertNull($item->product_item_region);
        $this->assertNotSame(ProductStatus::Hidden, $item->product_item_status);
        $this->assertSame(['product_item_country'], $result->updated);
        $this->assertSame([
            'product_item_abv' => 'already has a value',
            'product_item_region' => 'locked by staff',
            'product_item_status' => 'only staff can change this field',
        ], $result->skipped);
        // Enrichment never locks anything.
        $this->assertSame(['product_item_region'], $item->product_item_locked_fields);
    }

    public function test_enrichment_never_overwrites_approved_family_content(): void
    {
        $family = ProductFamily::factory()->create(['product_family_description' => 'Approved description.', 'product_family_tasting_notes' => null]);

        $result = $this->service()->updateFamily($family, [
            'product_family_description' => 'Vendor description.',
            'product_family_tasting_notes' => 'Vendor notes.',
            'product_family_name' => 'Vendor name',
        ], ContentSource::Enrichment);

        $family->refresh();
        $this->assertSame('Approved description.', $family->product_family_description);
        $this->assertSame('Vendor notes.', $family->product_family_tasting_notes);
        $this->assertNotSame('Vendor name', $family->product_family_name);
        $this->assertSame(['product_family_tasting_notes'], $result->updated);
    }

    public function test_price_stock_and_barcodes_cannot_be_changed_through_content(): void
    {
        $item = ProductItem::factory()->create(['product_item_gtin' => '00012345678905']);
        PosItem::factory()->create(['product_item_id' => $item->product_item_id, 'pos_item_price' => 19.99, 'pos_item_qty_on_hand' => 7]);

        foreach ([ContentSource::Staff, ContentSource::Enrichment] as $source) {
            foreach (['pos_item_price' => 1, 'pos_item_qty_on_hand' => 99, 'product_item_gtin' => '00000000000000', 'product_item_locked_fields' => []] as $field => $value) {
                try {
                    $this->service()->updateItem($item, [$field => $value], $source);
                    $this->fail("{$field} should be protected for {$source->value}");
                } catch (ProtectedFieldException $e) {
                    $this->assertStringContainsString($field, $e->getMessage());
                }
            }
        }

        $this->assertSame('00012345678905', $item->fresh()->product_item_gtin);
        $pos = PosItem::firstOrFail();
        $this->assertSame('19.99', $pos->pos_item_price);
        $this->assertSame(7, $pos->pos_item_qty_on_hand);
    }

    public function test_unlock_lets_enrichment_fill_a_field_again(): void
    {
        $item = ProductItem::factory()->create(['product_item_region' => null, 'product_item_locked_fields' => ['product_item_region']]);

        $this->service()->unlock($item, ['product_item_region']);
        $this->service()->updateItem($item->fresh(), ['product_item_region' => 'Kentucky'], ContentSource::Enrichment);

        $item->refresh();
        $this->assertSame('Kentucky', $item->product_item_region);
        $this->assertNull($item->product_item_locked_fields);
    }

    public function test_invalid_content_is_refused_and_nothing_is_saved(): void
    {
        $item = ProductItem::factory()->create(['product_item_abv' => 40]);

        foreach ([
            ['product_item_abv' => 140],
            ['product_item_volume' => 750, 'product_item_volume_unit' => 'gal'],
            ['product_item_volume' => 750, 'product_item_volume_unit' => null],
            ['product_item_pack_count' => 0],
            ['product_item_status' => 'live'],
        ] as $changes) {
            try {
                $this->service()->updateItem($item->fresh(), $changes, ContentSource::Staff);
                $this->fail('Should be invalid: '.json_encode($changes));
            } catch (ValidationException) {
                $this->assertSame('40.00', $item->fresh()->product_item_abv);
            }
        }
    }

    public function test_family_rules_check_slug_status_and_category_department(): void
    {
        $spirits = Department::factory()->create();
        $beer = Department::factory()->create();
        $ipa = Category::factory()->create(['department_id' => $beer->department_id]);
        $family = ProductFamily::factory()->create(['department_id' => $spirits->department_id, 'category_id' => null, 'product_family_slug' => 'taken-slug']);
        $other = ProductFamily::factory()->create(['department_id' => $spirits->department_id, 'category_id' => null]);

        $this->expectException(ValidationException::class);
        try {
            $this->service()->updateFamily($other, ['category_id' => $ipa->category_id], ContentSource::Staff);
        } catch (ValidationException $e) {
            $this->assertSame(['The category must belong to the product\'s department.'], $e->errors()['category_id']);
            $this->assertNull($other->fresh()->category_id);

            // Slugs: unique, lowercase with hyphens; a family may keep its own slug.
            $this->assertTrue(Validator::make($family->only(array_keys(ProductContentRules::family($family))) + ['product_family_status' => 'published'], ProductContentRules::family($family))->passes());
            $this->assertArrayHasKey('product_family_slug', Validator::make(['product_family_slug' => 'taken-slug'], ProductContentRules::family($other))->errors()->toArray());
            $this->assertArrayHasKey('product_family_slug', Validator::make(['product_family_slug' => 'Not A Slug'], ProductContentRules::family())->errors()->toArray());

            throw $e;
        }
    }

    public function test_all_seeded_products_pass_the_content_rules(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (ProductFamily::all() as $family) {
            $data = array_map(fn ($v) => $v instanceof \BackedEnum ? $v->value : $v, $family->only(array_keys(ProductContentRules::family($family))));
            $validator = Validator::make($data, ProductContentRules::family($family));
            $this->assertTrue($validator->passes(), $family->product_family_slug.': '.json_encode($validator->errors()->all()));
        }

        foreach (ProductItem::all() as $item) {
            $data = array_map(fn ($v) => $v instanceof \BackedEnum ? $v->value : $v, $item->only(array_keys(ProductContentRules::item())));
            $validator = Validator::make($data, ProductContentRules::item());
            $this->assertTrue($validator->passes(), $item->product_item_web_title.': '.json_encode($validator->errors()->all()));
        }
    }
}
