<?php

namespace Tests\Feature\Database;

use App\Models\ProductFamily;
use App\Models\ProductFamilyMeta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductFamilyMetaTest extends TestCase
{
    use RefreshDatabase;

    public function test_value_keeps_its_type(): void
    {
        $family = ProductFamily::factory()->create();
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
            $family->addMeta($key, $value);
        }

        $fresh = ProductFamily::with('meta')->find($family->product_family_id);

        foreach ($values as $key => $value) {
            $this->assertSame($value, $fresh->metaValue($key), "meta '{$key}' changed type or value");
        }
    }

    public function test_one_family_can_hold_many_rows_and_repeat_a_key(): void
    {
        $family = ProductFamily::factory()->create();
        $family->addMeta('award', 'Gold 2024');
        $family->addMeta('award', 'Silver 2025');
        $family->addMeta('pairing', 'Steak');

        $this->assertSame(3, $family->meta()->count());
        $this->assertSame(['Gold 2024', 'Silver 2025'], $family->metaValues('award'));
        $this->assertSame('Gold 2024', $family->metaValue('award'));
        $this->assertSame(['Gold 2024', 'Silver 2025'], $family->load('meta')->metaValues('award'));
    }

    public function test_set_meta_replaces_all_values_for_a_key(): void
    {
        $family = ProductFamily::factory()->create();
        $family->addMeta('award', 'Gold 2024');
        $family->addMeta('award', 'Silver 2025');
        $family->setMeta('award', 'Platinum 2026');

        $this->assertSame(['Platinum 2026'], $family->metaValues('award'));
    }

    public function test_missing_key_returns_the_default(): void
    {
        $family = ProductFamily::factory()->create();

        $this->assertNull($family->metaValue('nope'));
        $this->assertSame('n/a', $family->metaValue('nope', 'n/a'));
        $this->assertSame([], $family->metaValues('nope'));
    }

    public function test_meta_is_deleted_with_its_product_family(): void
    {
        $family = ProductFamily::factory()->create();
        $family->addMeta('awards', ['Gold']);

        $family->delete();

        $this->assertSame(0, ProductFamilyMeta::count());
    }

    public function test_meta_belongs_to_its_product_family(): void
    {
        $family = ProductFamily::factory()->create();
        $meta = $family->addMeta('points', 92);

        $this->assertTrue($meta->family->is($family));
    }
}
