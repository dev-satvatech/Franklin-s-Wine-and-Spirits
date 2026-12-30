<?php

namespace Tests\Feature\Backend;

use App\Enums\ProductStatus;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Publish and Hide for many products on the Products page. */
class BulkPublishTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->admin()->create(), 'admin');
    }

    public function test_ticked_products_are_published_with_their_draft_sizes(): void
    {
        [$one, $two, $other] = $this->products(3);
        $hidden = ProductItem::factory()->create(['product_family_id' => $one->getKey(), 'product_item_status' => ProductStatus::Hidden]);
        $two->update(['product_family_status' => ProductStatus::Published]);

        $this->postJson('/portal/products/bulk?status=draft', ['bulk_action' => 'publish', 'products' => [$one->getKey(), $two->getKey()]])
            ->assertOk()->assertJson(['message' => '1 product published', 'details' => ['1 already published']])
            ->assertJsonPath('list', fn (string $list) => str_contains($list, $other->product_family_name) && ! str_contains($list, $one->product_family_name));

        $this->assertSame(['published', 'published', 'draft'], $this->statuses());
        $this->assertSame([ProductStatus::Published, ProductStatus::Hidden, ProductStatus::Draft], [$one->items()->oldest('product_item_id')->first()->product_item_status, $hidden->refresh()->product_item_status, $other->items()->first()->product_item_status]);
    }

    public function test_hiding_leaves_drafts_alone(): void
    {
        [$one, $two] = $this->products(2);
        $one->update(['product_family_status' => ProductStatus::Published]);

        $this->post('/portal/products/bulk', ['bulk_action' => 'hide', 'products' => [$one->getKey(), $two->getKey()]])->assertRedirect()->assertSessionHas('status', '1 product hidden.');
        $this->assertSame(['hidden', 'draft'], $this->statuses());
    }

    public function test_all_that_match_the_filters_are_published_not_only_one_page(): void
    {
        $this->products(27);
        $hidden = ProductFamily::factory()->create(['product_family_status' => ProductStatus::Hidden]);
        $this->get('/portal/products?status=draft')->assertSee('Select all 27 products that match')->assertSee('data-product-bulk', false);

        $this->postJson('/portal/products/bulk?status=draft', ['bulk_action' => 'publish', 'all' => 1, 'total' => 26])->assertUnprocessable()->assertJsonValidationErrors('all');
        $this->postJson('/portal/products/bulk?status=draft', ['bulk_action' => 'publish', 'all' => 1, 'total' => 27])->assertOk()->assertJsonPath('message', '27 products published');

        $this->assertSame(27, ProductFamily::where('product_family_status', ProductStatus::Published)->count());
        $this->assertSame(27, ProductItem::where('product_item_status', ProductStatus::Published)->count());
        $this->assertSame(ProductStatus::Hidden, $hidden->refresh()->product_family_status);
    }

    public function test_it_needs_a_choice_and_the_edit_permission(): void
    {
        [$one] = $this->products(1);
        $this->postJson('/portal/products/bulk', ['bulk_action' => 'publish'])->assertJsonValidationErrors(['products' => 'Select at least one product.']);
        $this->postJson('/portal/products/bulk', ['bulk_action' => 'delete', 'products' => [$one->getKey()]])->assertJsonValidationErrors('bulk_action');
        $this->postJson('/portal/products/bulk', ['bulk_action' => 'publish', 'all' => 1])->assertJsonValidationErrors('total');

        $this->actingAs(User::factory()->withRole(Role::STAFF)->create(), 'admin');
        $this->get('/portal/products')->assertOk()->assertDontSee('row-check', false)->assertDontSee('data-product-bulk', false);
        $this->postJson('/portal/products/bulk', ['bulk_action' => 'publish', 'products' => [$one->getKey()]])->assertForbidden();
        $this->assertSame(['draft'], $this->statuses());
    }

    /** @return list<ProductFamily> */
    private function products(int $count): array
    {
        return ProductFamily::factory()->count($count)->has(ProductItem::factory()->state(['product_item_status' => ProductStatus::Draft]), 'items')
            ->create(['product_family_status' => ProductStatus::Draft])->all();
    }

    /** @return list<string> */
    private function statuses(): array
    {
        return ProductFamily::orderBy('product_family_id')->toBase()->pluck('product_family_status')->all();
    }
}
