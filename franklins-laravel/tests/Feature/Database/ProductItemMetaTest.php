<?php

namespace Tests\Feature\Database;

use App\Models\ProductItem;
use App\Models\ProductItemMeta;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductItemMetaTest extends TestCase
{
    use RefreshDatabase;

    public function test_value_keeps_its_type(): void
    {
        $item = ProductItem::factory()->create();
        $longText = str_repeat('Rich caramel and oak. ', 200);

        $values = [
            'serving_tip' => 'Serve chilled',
            'long_note' => $longText,
            'points' => 94,
            'price_per_ml' => 0.0425,
            'limited_release' => true,
            'awards' => ['Gold 2025', 'Best in Show'],
            'supplier' => ['name' => 'Acme Imports', 'contact' => ['email' => 'rep@example.com']],
            'leading_zero_code' => '00123',
        ];

        foreach ($values as $key => $value) {
            $item->setMeta($key, $value);
        }

        $fresh = ProductItem::with('meta')->find($item->id);

        foreach ($values as $key => $value) {
            $this->assertSame($value, $fresh->metaValue($key), "meta '{$key}' changed type or value");
        }
    }

    public function test_missing_key_returns_the_default(): void
    {
        $item = ProductItem::factory()->create();

        $this->assertNull($item->metaValue('nope'));
        $this->assertSame('n/a', $item->metaValue('nope', 'n/a'));
    }

    public function test_set_meta_updates_an_existing_key(): void
    {
        $item = ProductItem::factory()->create();
        $item->setMeta('points', 90);
        $item->setMeta('points', 95);

        $this->assertSame(1, $item->meta()->count());
        $this->assertSame(95, $item->metaValue('points'));
    }

    public function test_key_is_unique_per_product_item(): void
    {
        [$a, $b] = ProductItem::factory()->count(2)->create();
        ProductItemMeta::create(['product_item_id' => $a->id, 'key' => 'awards', 'value' => []]);
        ProductItemMeta::create(['product_item_id' => $b->id, 'key' => 'awards', 'value' => []]);

        $this->expectException(QueryException::class);
        ProductItemMeta::create(['product_item_id' => $a->id, 'key' => 'awards', 'value' => []]);
    }

    public function test_meta_is_deleted_with_its_product_item(): void
    {
        $item = ProductItem::factory()->create();
        $item->setMeta('awards', ['Gold']);

        $item->delete();

        $this->assertSame(0, ProductItemMeta::count());
    }

    public function test_meta_belongs_to_its_product_item(): void
    {
        $item = ProductItem::factory()->create();
        $meta = $item->setMeta('points', 92);

        $this->assertTrue($meta->productItem->is($item));
    }
}
