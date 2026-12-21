<?php

namespace Tests\Feature\Database;

use App\Models\ProductItem;
use App\Models\ProductItemMeta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductItemMetaTest extends TestCase
{
    use RefreshDatabase;

    public function test_value_keeps_its_type(): void
    {
        $item = ProductItem::factory()->create();
        $values = [
            'serving_tip' => 'Serve chilled',
            'long_note' => str_repeat('Rich caramel and oak. ', 200),
            'points' => 94,
            'price_per_ml' => 0.0425,
            'limited_release' => true,
            'awards' => ['Gold 2025', 'Best in Show'],
            'supplier' => ['name' => 'Acme Imports', 'contact' => ['email' => 'rep@example.com']],
            'leading_zero_code' => '00123',
        ];

        foreach ($values as $key => $value) {
            $item->addMeta($key, $value);
        }

        $fresh = ProductItem::with('meta')->find($item->product_item_id);

        foreach ($values as $key => $value) {
            $this->assertSame($value, $fresh->metaValue($key), "meta '{$key}' changed type or value");
        }
    }

    public function test_one_item_can_hold_many_rows_and_repeat_a_key(): void
    {
        $item = ProductItem::factory()->create();
        $item->addMeta('award', 'Gold 2024');
        $item->addMeta('award', 'Silver 2025');
        $item->addMeta('pairing', 'Steak');

        $this->assertSame(3, $item->meta()->count());
        $this->assertSame(['Gold 2024', 'Silver 2025'], $item->metaValues('award'));
        $this->assertSame('Gold 2024', $item->metaValue('award'));
        $this->assertSame(['Gold 2024', 'Silver 2025'], $item->load('meta')->metaValues('award'));
    }

    public function test_set_meta_replaces_all_values_for_a_key(): void
    {
        $item = ProductItem::factory()->create();
        $item->addMeta('award', 'Gold 2024');
        $item->addMeta('award', 'Silver 2025');
        $item->setMeta('award', 'Platinum 2026');

        $this->assertSame(['Platinum 2026'], $item->metaValues('award'));
    }

    public function test_missing_key_returns_the_default(): void
    {
        $item = ProductItem::factory()->create();

        $this->assertNull($item->metaValue('nope'));
        $this->assertSame('n/a', $item->metaValue('nope', 'n/a'));
        $this->assertSame([], $item->metaValues('nope'));
    }

    public function test_meta_is_deleted_with_its_product_item(): void
    {
        $item = ProductItem::factory()->create();
        $item->addMeta('awards', ['Gold']);

        $item->delete();

        $this->assertSame(0, ProductItemMeta::count());
    }

    public function test_meta_belongs_to_its_product_item(): void
    {
        $item = ProductItem::factory()->create();
        $meta = $item->addMeta('points', 92);

        $this->assertTrue($meta->productItem->is($item));
    }
}
