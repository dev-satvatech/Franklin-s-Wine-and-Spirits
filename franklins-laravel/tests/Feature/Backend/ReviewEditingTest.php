<?php

namespace Tests\Feature\Backend;

use App\Enums\ReviewStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PosItem;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\ProductReview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Adding, editing and deleting reviews in the Admin Panel, one or several at a time (docs/reviews.md). */
class ReviewEditingTest extends TestCase
{
    use RefreshDatabase;

    private ProductFamily $family;

    protected function setUp(): void
    {
        parent::setUp();
        $this->family = ProductFamily::factory()->published()->create(['product_family_name' => 'Four Roses', 'product_family_slug' => 'four-roses']);
        PosItem::factory()->create(['product_item_id' => ProductItem::factory()->create(['product_family_id' => $this->family->getKey(), 'product_item_status' => 'published'])->getKey(), 'pos_item_qty_on_hand' => 5]);
        $this->actingAs(User::factory()->admin()->create(), 'admin');
    }

    private function review(array $data = []): ProductReview
    {
        return ProductReview::factory()->create($data + ['product_family_id' => $this->family->getKey(), 'product_review_rating' => 5, 'product_review_comment' => 'Lovely'])->fresh();
    }

    private function seen(ProductReview $review): int
    {
        return $review->product_review_updated_at->getTimestamp();
    }

    /** @return array<string, mixed> */
    private function form(array $data = []): array
    {
        return $data + ['product_review_rating' => 4, 'product_review_comment' => 'Smooth', 'product_review_status' => 'published'];
    }

    private function bulk(string $action, array $reviews, string $query = '')
    {
        return $this->postJson('/portal/reviews/bulk'.$query, ['bulk_action' => $action, 'reviews' => $reviews]);
    }

    public function test_a_review_from_the_store_is_added_without_the_verified_mark(): void
    {
        $this->get('/portal/reviews')->assertSee(route('admin.reviews.create'));
        $this->get('/portal/reviews/create')->assertOk()->assertSee('Add review');
        $this->postJson('/portal/reviews', $this->form(['product_family_ids' => [$this->family->getKey()], 'customer' => 'name: Mary Ann Lopez ']))
            ->assertCreated()->assertJson(['redirect' => route('admin.reviews.index')]);
        // Several without an account are no problem for the unique key.
        $this->post('/portal/reviews', $this->form(['product_family_ids' => [$this->family->getKey()], 'customer' => 'name:Bo', 'product_review_status' => 'hidden']))
            ->assertRedirect(route('admin.reviews.index'));

        $this->get('/product/four-roses')->assertOk()->assertSee('Mary Ann L.')->assertDontSee('Lopez')->assertSee('Based on 1 review')
            ->assertDontSee('Verified purchase')->assertDontSee('Edited');
        $this->get('/portal/reviews?q=lopez')->assertSee('Mary Ann Lopez')->assertSee('Added by staff')->assertDontSee('>Bo<', false);
        $this->getJson('/portal/reviews?q=lopez&suggest=1')->assertOk()->assertSee('q=Mary', false);

        $this->review();
        $this->get('/product/four-roses')->assertSee('Verified purchase');
    }

    public function test_one_review_is_added_to_several_products_of_a_customer(): void
    {
        $maria = User::factory()->create(['user_first_name' => 'Maria', 'user_last_name' => 'Lopez', 'email' => 'maria@example.com']);
        $other = ProductFamily::factory()->published()->create(['product_family_name' => 'Old Forester']);
        // Only Four Roses was ordered.
        OrderItem::factory()->create([
            'order_id' => Order::factory()->create(['user_id' => $maria->id])->getKey(),
            'product_item_id' => $this->family->items()->value('product_item_id'),
        ]);
        $this->getJson('/portal/reviews/customers?q=maria+lop')->assertExactJson(['results' => [['id' => 'account:'.$maria->id, 'text' => 'Maria Lopez · maria@example.com']], 'pagination' => ['more' => false]]);
        $this->getJson('/portal/reviews/customers?q=')->assertOk()->assertJsonCount(1, 'results'); // no staff

        $form = $this->form(['product_family_ids' => [$this->family->getKey(), $other->getKey()], 'customer' => 'account:'.$maria->id]);
        $this->postJson('/portal/reviews', $form)->assertCreated()->assertSessionHas('status', 'Review added to 2 products.');
        $this->assertSame([[$this->family->getKey(), true], [$other->getKey(), false]], ProductReview::query()->where('user_id', $maria->id)->where('product_review_added_by_staff', true)
            ->orderBy('product_family_id')->get()->map(fn (ProductReview $r) => [$r->product_family_id, $r->product_review_is_verified])->all());
        $this->get('/product/four-roses')->assertSee('Maria L.')->assertSee('Verified purchase');
        $this->get('/portal/reviews')->assertSee('maria@example.com')->assertSee('Added by staff');

        // One review per product and account: nothing is added when one of the products has one already.
        $third = ProductFamily::factory()->published()->create();
        $this->postJson('/portal/reviews', ['product_family_ids' => [$third->getKey(), $other->getKey()]] + $form)
            ->assertJsonValidationErrors(['product_family_ids' => 'Maria Lopez already has a review of Old Forester.']);
        $this->assertDatabaseCount('product_reviews', 2);
    }

    public function test_products_can_be_searched_among_ordered_ones_without_a_review(): void
    {
        [$maria, $james] = User::factory()->count(2)->create();
        $products = collect(['Ale', 'Bourbon', 'Cider', 'Draft'])->mapWithKeys(fn (string $name) => [$name => ProductItem::factory()->create([
            'product_family_id' => ProductFamily::factory()->create(['product_family_name' => $name, 'product_family_status' => $name === 'Draft' ? 'draft' : 'published'])->getKey(),
        ])]);
        $order = fn (?User $user, string $name, string $status = 'received') => OrderItem::factory()->create([
            'order_id' => Order::factory()->create(['user_id' => $user?->id, 'order_status' => $status])->getKey(), 'product_item_id' => $products[$name]->getKey(),
        ]);
        $order($maria, 'Ale');
        $order($maria, 'Ale'); // twice is still one choice
        $order($maria, 'Bourbon');
        $order($maria, 'Cider', 'cancelled');
        $order($maria, 'Draft');
        $order($james, 'Bourbon');
        $order(null, 'Cider');
        $this->review(['user_id' => $maria->id, 'product_family_id' => $products['Bourbon']->product_family_id]);

        foreach ([
            'product_source=all' => ['Ale', 'Bourbon', 'Cider', 'Four Roses'],
            'product_source=ordered&customer=account:'.$maria->id => ['Ale'],
            'product_source=ordered&customer=account:'.$james->id => ['Bourbon'],
            'product_source=ordered&customer=name:Bo' => ['Ale', 'Bourbon'],
            'product_source=ordered' => ['Ale', 'Bourbon'],
            'product_source=ordered&q=bour' => ['Bourbon'],
        ] as $query => $names) {
            $this->assertSame($names, array_column($this->getJson('/portal/reviews/products?'.$query)->assertOk()->json('results'), 'text'), $query);
        }
    }

    public function test_the_form_is_checked(): void
    {
        $this->postJson('/portal/reviews', ['product_review_rating' => 6, 'product_review_status' => 'pending', 'product_review_comment' => str_repeat('a', 2001)])
            ->assertUnprocessable()->assertJsonValidationErrors(['product_family_ids', 'customer', 'product_review_rating', 'product_review_status', 'product_review_comment']);
        $draft = ProductFamily::factory()->create(['product_family_status' => 'draft', 'product_family_name' => 'Four Walls']);
        $this->postJson('/portal/reviews', $this->form(['product_family_ids' => [$this->family->getKey(), $draft->getKey()], 'customer' => 'name:Bo']))->assertJsonValidationErrors('product_family_ids.1');
        foreach (['Bo', 'name: ', 'name:'.str_repeat('a', 101), 'account:999', 'account:'.User::factory()->shopManager()->create()->id, ['name:Bo']] as $customer) {
            $this->postJson('/portal/reviews', $this->form(['product_family_ids' => [$this->family->getKey()], 'customer' => $customer]))->assertJsonValidationErrors('customer');
        }
        $this->getJson('/portal/reviews/products?q=four')->assertExactJson(['results' => [['id' => $this->family->getKey(), 'text' => 'Four Roses']], 'pagination' => ['more' => false]]);
        $this->assertDatabaseCount('product_reviews', 0);
    }

    public function test_an_edit_is_marked_as_the_stores_and_keeps_product_and_customer(): void
    {
        $review = $this->review();
        $this->get("/portal/reviews/{$review->getKey()}")->assertOk()->assertSee('Lovely')->assertDontSee('name="product_review_author"', false);

        // The status alone is not an edit.
        $this->putJson("/portal/reviews/{$review->getKey()}", $this->form(['product_review_rating' => 5, 'product_review_comment' => 'Lovely', 'product_review_status' => 'hidden', 'seen' => $this->seen($review)]))->assertOk();
        $this->assertSame(ReviewStatus::Hidden, $review->fresh()->product_review_status);
        $this->assertFalse($review->fresh()->product_review_edited_by_staff);

        $parts = $this->putJson("/portal/reviews/{$review->getKey()}", $this->form(['product_family_id' => 999, 'user_id' => 999, 'product_review_author' => 'Someone', 'seen' => $this->seen($review)]))
            ->assertOk()->json('parts');
        $edited = $review->fresh();
        $this->assertSame([$review->product_family_id, $review->user_id, null, 'Smooth', 4], [$edited->product_family_id, $edited->user_id, $edited->product_review_author, $edited->product_review_comment, $edited->product_review_rating]);
        $this->assertStringContainsString('value="'.$this->seen($edited).'"', $parts['seen']);
        $this->get('/product/four-roses')->assertSee('Smooth')->assertSee('Edited by the store');
        $this->get('/portal/reviews')->assertSee('Edited by staff');
    }

    public function test_words_the_customer_changed_in_the_meantime_are_not_overwritten(): void
    {
        $review = $this->review();
        $this->travel(1)->minutes();
        $review->update(['product_review_comment' => 'Changed my mind']);

        $this->putJson("/portal/reviews/{$review->getKey()}", $this->form(['seen' => $review->product_review_created_at->getTimestamp()]))->assertUnprocessable();
        $this->assertSame('Changed my mind', $review->fresh()->product_review_comment);
    }

    public function test_ticked_reviews_are_enabled_disabled_and_deleted(): void
    {
        [$a, $b, $c] = [$this->review(), $this->review(['product_review_rating' => 1, 'product_review_status' => ReviewStatus::Pending]), $this->review(['product_review_comment' => 'Stays'])];
        $both = [$a->getKey() => $this->seen($a), $b->getKey() => $this->seen($b)];

        $answer = $this->bulk('disable', $both, '?status=published')->assertOk()->assertJson(['message' => '2 reviews disabled', 'waiting' => 0, 'failed' => false]);
        $this->assertStringContainsString('Showing 1–1 of 1 review', $answer->json('list')); // the same filtered list
        $this->assertSame(2, ProductReview::query()->where('product_review_status', ReviewStatus::Hidden)->count());

        // One was changed since the admin read it.
        $this->bulk('enable', [$a->getKey() => $this->seen($a), $b->getKey() => $this->seen($b) - 60])->assertOk()->assertJson(['message' => '1 review enabled', 'failed' => true]);
        $this->assertSame([ReviewStatus::Published, ReviewStatus::Hidden], [$a->fresh()->product_review_status, $b->fresh()->product_review_status]);
        $this->assertTrue($a->fresh()->product_review_updated_at->equalTo($a->product_review_updated_at));

        $this->from('/portal/reviews')->post('/portal/reviews/bulk', ['bulk_action' => 'delete', 'reviews' => $both])->assertRedirect('/portal/reviews')->assertSessionHas('status', '2 reviews deleted.');
        $this->assertSame([$c->getKey()], ProductReview::query()->pluck('product_review_id')->all());

        $this->bulk('delete', [])->assertUnprocessable();
        $this->bulk('approve', $both)->assertUnprocessable();
        $this->delete("/portal/reviews/{$c->getKey()}")->assertRedirect(route('admin.reviews.index'));
        $this->assertDatabaseCount('product_reviews', 0);
    }

    public function test_shop_managers_can_only_read(): void
    {
        $review = $this->review();
        $this->actingAs(User::factory()->shopManager()->create(), 'admin');

        $this->get('/portal/reviews')->assertOk()->assertSee('Lovely')->assertDontSee('data-review-bulk', false)->assertDontSee('row-check', false)->assertDontSee('Add review');
        $this->get('/portal/reviews/create')->assertForbidden();
        $this->getJson('/portal/reviews/products')->assertForbidden();
        $this->getJson('/portal/reviews/customers')->assertForbidden();
        $this->postJson('/portal/reviews', [])->assertForbidden();
        $this->get("/portal/reviews/{$review->getKey()}")->assertForbidden();
        $this->putJson("/portal/reviews/{$review->getKey()}", [])->assertForbidden();
        $this->deleteJson("/portal/reviews/{$review->getKey()}")->assertForbidden();
        $this->bulk('delete', [$review->getKey() => $this->seen($review)])->assertForbidden();
        $this->assertModelExists($review);
    }
}
