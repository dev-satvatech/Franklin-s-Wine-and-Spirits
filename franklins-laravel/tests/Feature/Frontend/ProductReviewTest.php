<?php

namespace Tests\Feature\Frontend;

use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Enums\ReviewStatus;
use App\Models\Department;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PosItem;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\ProductReview;
use App\Models\User;
use App\Services\Catalog\ProductCardBuilder;
use App\Services\Media\SiteImages;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Ratings and reviews on product pages and cards (P298). */
class ProductReviewTest extends TestCase
{
    use RefreshDatabase;

    private Department $department;

    private ProductFamily $family;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->department = Department::factory()->create();
        $this->family = $this->product('four-roses');
        $this->user = User::factory()->create(['user_first_name' => 'Emily', 'user_last_name' => 'Carter']);
    }

    private function product(string $slug): ProductFamily
    {
        $family = ProductFamily::factory()->published()->create([
            'department_id' => $this->department->department_id, 'category_id' => null, 'brand_id' => null, 'product_family_slug' => $slug,
        ]);
        foreach ([375, 750] as $volume) {
            $item = ProductItem::factory()->create([
                'product_family_id' => $family->product_family_id, 'product_item_status' => ProductStatus::Published,
                'product_item_volume' => $volume, 'product_item_volume_unit' => 'ml',
            ]);
            PosItem::factory()->create(['product_item_id' => $item->product_item_id, 'pos_item_price' => 20, 'pos_item_qty_on_hand' => 5, 'pos_item_is_active' => true]);
        }

        return $family;
    }

    private function buy(User $user, ProductFamily $family, OrderStatus $status = OrderStatus::Received): Order
    {
        $order = Order::factory()->create(['user_id' => $user->id, 'order_status' => $status]);
        OrderItem::factory()->create(['order_id' => $order->order_id, 'product_item_id' => $family->items()->value('product_item_id')]);

        return $order;
    }

    private function send(string $method, array $data = ['rating' => '4', 'comment' => 'Smooth.'], string $slug = 'four-roses')
    {
        return $this->json($method, "/product/{$slug}/review", $data);
    }

    private function review(ProductFamily $family, int $stars, array $data = [])
    {
        return ProductReview::factory()->create(['product_family_id' => $family->product_family_id, 'product_review_rating' => $stars] + $data);
    }

    public function test_everyone_sees_the_average_and_reviews_but_never_hidden_ones(): void
    {
        $this->review($this->family, 5, ['user_id' => $this->user->id, 'product_review_comment' => '<b>Great</b> bottle']);
        $this->review($this->family, 4);
        ProductReview::factory()->hidden()->create(['product_family_id' => $this->family->product_family_id, 'product_review_rating' => 1, 'product_review_comment' => 'Hidden words']);

        $this->get('/product/four-roses')->assertOk()
            ->assertSee('Based on 2 reviews')->assertSee('4.5 out of 5 stars', false)
            ->assertSee('Emily C.')->assertDontSee('Carter')->assertSee('Verified purchase')
            ->assertSee('&lt;b&gt;Great&lt;/b&gt; bottle', false)->assertDontSee('Hidden words')
            ->assertSee('Write a Review')->assertDontSee('data-review-form', false);
    }

    public function test_signed_out_and_unconfirmed_visitors_cannot_review_and_come_back_after_sign_in(): void
    {
        $this->send('POST')->assertUnauthorized();
        $this->get('/product/four-roses/review')->assertRedirect(route('login'));
        $this->post(route('login'), ['email' => $this->user->email, 'password' => 'password'])->assertRedirect('/product/four-roses/review');
        $this->get('/product/four-roses/review')->assertRedirect(route('product.show', ['slug' => 'four-roses', 'review' => 1]).'#write-review');

        $unverified = User::factory()->unverified()->create();
        $this->buy($unverified, $this->family);
        $this->actingAs($unverified)->send('POST')->assertForbidden();
        $this->assertSame(0, ProductReview::count());
    }

    public function test_only_a_customer_who_ordered_this_product_can_review_it(): void
    {
        $this->buy($this->user, $this->product('other'));
        $this->buy($this->user, $this->family, OrderStatus::Cancelled);
        $this->buy(User::factory()->create(), $this->family);
        $this->actingAs($this->user);

        $this->get('/product/four-roses')->assertSee('You can review this product after you have ordered it.')->assertDontSee('data-review-form', false);
        $this->send('POST')->assertStatus(422)->assertJsonValidationErrors(['rating' => 'after you have ordered it']);

        $this->buy($this->user, $this->family);
        $this->get('/product/four-roses')->assertSee('data-review-form', false);
        $response = $this->send('POST')->assertOk()->assertJson(['message' => 'Thanks, your review is posted.']);
        $this->assertStringContainsString('Edit Review', $response->json('html'));
        $this->assertStringContainsString('1 review', $response->json('rating'));
    }

    public function test_one_review_per_product_then_edit(): void
    {
        $this->buy($this->user, $this->family);
        $this->actingAs($this->user);
        $this->send('PUT')->assertNotFound();
        $this->send('POST')->assertOk();
        $this->send('POST', ['rating' => '1'])->assertStatus(422)->assertJsonValidationErrors(['rating' => 'already reviewed']);

        $this->get('/product/four-roses')->assertSee('Edit Review')->assertDontSee('Write a Review');
        $this->travel(1)->minutes();
        $this->send('PUT', ['rating' => '2', 'comment' => ''])->assertOk();

        $review = ProductReview::sole();
        $this->assertSame([2, null], [$review->product_review_rating, $review->product_review_comment]);

        $this->expectException(UniqueConstraintViolationException::class);
        $this->review($this->family, 3, ['user_id' => $this->user->id]);
    }

    public function test_editing_never_touches_someone_elses_review_or_the_hidden_status(): void
    {
        $other = $this->review($this->family, 5);
        $own = ProductReview::factory()->hidden()->create(['product_family_id' => $this->family->product_family_id, 'user_id' => $this->user->id]);

        $this->actingAs($this->user)->send('PUT', ['rating' => '1', 'user_id' => $other->user_id, 'product_review_status' => 'published', 'status' => 'published'])->assertOk();

        $this->assertSame(5, $other->fresh()->product_review_rating);
        $this->assertSame([1, 'hidden'], [$own->fresh()->product_review_rating, $own->fresh()->product_review_status->value]);
    }

    public function test_fewer_than_three_stars_wait_for_approval_also_after_an_edit(): void
    {
        $this->buy($this->user, $this->family);
        $this->actingAs($this->user);
        $status = fn () => ProductReview::sole()->product_review_status;

        $this->send('POST', ['rating' => '2', 'comment' => 'Too sweet'])->assertOk()->assertJson(['message' => 'Thanks, your review is saved. It will show here once our team has approved it.']);
        $this->assertSame(ReviewStatus::Pending, $status());
        $this->get('/product/four-roses')->assertSee('Your review is waiting for approval')->assertSee('No reviews yet');
        $this->actingAs(User::factory()->create())->get('/product/four-roses')->assertDontSee('Too sweet')->assertDontSee('waiting for approval');
        $this->actingAs($this->user);

        $this->send('PUT', ['rating' => '3', 'comment' => 'Fine'])->assertOk()->assertJson(['message' => 'Your review is updated.']);
        $this->assertSame(ReviewStatus::Published, $status());

        ProductReview::sole()->update(['product_review_rating' => 2, 'product_review_status' => 'published']); // approved
        $this->send('PUT', ['rating' => '2', 'comment' => 'Fine'])->assertOk(); // nothing new
        $this->assertSame(ReviewStatus::Published, $status());
        $this->send('PUT', ['rating' => '2', 'comment' => 'New words'])->assertOk();
        $this->assertSame(ReviewStatus::Pending, $status());
    }

    public function test_the_form_is_validated_and_works_without_javascript(): void
    {
        $this->buy($this->user, $this->family);
        $this->actingAs($this->user);
        foreach ([['rating' => '0'], ['rating' => '6'], ['rating' => '4.5'], [], ['rating' => ['5']], ['rating' => '5', 'comment' => str_repeat('a', 2001)]] as $data) {
            $this->send('POST', $data)->assertStatus(422);
        }

        $back = route('product.show', ['slug' => 'four-roses', 'review' => 1]).'#write-review';
        $this->post('/product/four-roses/review', ['comment' => 'Typed words'])->assertRedirect($back);
        $this->get('/product/four-roses?review=1')->assertSee('Choose a rating from 1 to 5 stars.')->assertSee('Typed words');
        $this->post('/product/four-roses/review', ['rating' => '5'])->assertRedirect(route('product.show', 'four-roses').'#reviews')->assertSessionHas('status');
        $this->assertSame(1, ProductReview::count());
    }

    public function test_the_five_latest_reviews_show_and_load_more_adds_the_next(): void
    {
        foreach (range(1, 7) as $i) {
            $this->review($this->family, 5, ['product_review_comment' => "Comment {$i}.", 'product_review_created_at' => now()->subDays(10 - $i)]);
        }

        $hidden = fn (string $link) => '/data-reviews-'.$link.'[^>]* hidden/';
        $page = $this->get('/product/four-roses')->assertSeeInOrder(['Comment 7.', 'Comment 3.', 'Load More', 'Write a Review'])->assertDontSee('Comment 2.')->getContent();
        $this->assertDoesNotMatchRegularExpression($hidden('more'), $page);
        $this->assertMatchesRegularExpression($hidden('less'), $page);

        // Without JavaScript the link opens the page with every review up to there.
        $page = $this->get('/product/four-roses?reviews=2')->assertSeeInOrder(['Comment 7.', 'Comment 1.', 'Load Less'])->getContent();
        $this->assertMatchesRegularExpression($hidden('more'), $page);
        $this->assertDoesNotMatchRegularExpression($hidden('less'), $page);

        // product.js gets only the next five.
        $first = $this->getJson('/product/four-roses/reviews?page=1')->assertOk()->assertJson(['page' => 1, 'more' => true])->json('html');
        $this->assertSame(5, substr_count($first, '<li'));
        foreach ([2, 99] as $number) {
            $last = $this->getJson("/product/four-roses/reviews?page={$number}")->assertOk()->assertJson(['page' => 2, 'more' => false])->json('html');
            $this->assertSame(2, substr_count($last, '<li'));
            $this->assertStringContainsString('Comment 1.', $last);
        }
        $this->get('/product/four-roses/reviews?page=2')->assertRedirect(route('product.show', ['slug' => 'four-roses', 'reviews' => 2]).'#reviews');

        $this->getJson('/product/nope/reviews')->assertNotFound();
        $this->family->update(['product_family_status' => ProductStatus::Draft]);
        $this->getJson('/product/four-roses/reviews')->assertNotFound();
    }

    public function test_five_reviews_or_fewer_have_no_load_more_link(): void
    {
        foreach (range(1, 5) as $i) {
            $this->review($this->family, 5);
        }
        $this->get('/product/four-roses')->assertOk()->assertSee('Based on 5 reviews')->assertDontSee('Load More')->assertDontSee('Load Less');
    }

    public function test_cards_show_the_average_and_count_in_a_fixed_number_of_queries(): void
    {
        $this->review($this->family, 5);
        $this->review($this->family, 4);
        $this->review($this->family, 4);
        ProductReview::factory()->hidden()->create(['product_family_id' => $this->family->product_family_id]);
        $second = $this->product('unreviewed');

        $count = function (array $ids) {
            DB::enableQueryLog();
            DB::flushQueryLog();
            $cards = app(ProductCardBuilder::class)->forFamilies($ids);

            return [count(DB::getQueryLog()), $cards];
        };
        app(SiteImages::class)->placeholder(); // one query for the whole page
        [$one] = $count([$this->family->product_family_id]);
        [$two, $cards] = $count([$this->family->product_family_id, $second->product_family_id]);
        $this->assertSame($one, $two);
        $this->assertSame(['4.3', 3, null], [$cards[0]['rating']->text(), $cards[0]['rating']->count, $cards[1]['rating']]);

        $html = $this->get('/shop/'.$this->department->department_slug)->assertOk()->assertSee('4.3 out of 5 stars', false)->getContent();
        $this->assertSame(1, substr_count($html, 'product-card__rating'));
    }
}
