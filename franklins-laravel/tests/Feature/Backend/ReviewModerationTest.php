<?php

namespace Tests\Feature\Backend;

use App\Enums\ReviewStatus;
use App\Models\PosItem;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\ProductReview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The reviews page of the Admin Panel: filters, Read more, approving and disabling (docs/reviews.md). */
class ReviewModerationTest extends TestCase
{
    use RefreshDatabase;

    private ProductFamily $family;

    private User $maria;

    protected function setUp(): void
    {
        parent::setUp();
        $this->family = ProductFamily::factory()->published()->create(['product_family_name' => 'Four Roses', 'product_family_slug' => 'four-roses']);
        PosItem::factory()->create(['product_item_id' => ProductItem::factory()->create(['product_family_id' => $this->family->getKey(), 'product_item_status' => 'published'])->getKey(), 'pos_item_qty_on_hand' => 5]);
        $this->maria = User::factory()->create(['user_first_name' => 'Maria', 'user_last_name' => 'Lopez', 'email' => 'maria@example.com']);
        $this->actingAs(User::factory()->admin()->create(), 'admin');
    }

    private function review(int $stars, string $words, array $data = []): ProductReview
    {
        return ProductReview::factory()->create($data + [
            'product_family_id' => $this->family->getKey(), 'product_review_rating' => $stars, 'product_review_comment' => $words,
            'product_review_status' => $stars < 3 ? ReviewStatus::Pending : ReviewStatus::Published,
        ]);
    }

    private function setStatus(ProductReview $review, string $status, ?int $seen = null, string $query = '')
    {
        return $this->postJson("/portal/reviews/{$review->getKey()}/status{$query}", ['status' => $status, 'seen' => $seen ?? $review->product_review_updated_at->getTimestamp()]);
    }

    public function test_reviews_are_filtered_searched_and_sorted(): void
    {
        $this->review(5, 'Lovely', ['user_id' => $this->maria->id, 'product_review_created_at' => now()->subDay()]);
        $this->review(1, 'Corked', ['product_review_created_at' => now()->subYear()]);
        $this->review(4, 'Smooth', ['product_family_id' => ProductFamily::factory()->create()->getKey(), 'product_review_status' => ReviewStatus::Hidden]);

        foreach ([
            '' => ['Smooth', 'Lovely', 'Corked'],
            'sort=rating' => ['Corked', 'Smooth', 'Lovely'],
            'rating=5' => ['Lovely'],
            'rating=low' => ['Corked'],
            'status=pending' => ['Corked'],
            'status=hidden' => ['Smooth'],
            'product='.$this->family->getKey() => ['Lovely', 'Corked'],
            'customer='.$this->maria->id => ['Lovely'],
            'date=custom&to='.now()->subMonth()->toDateString() => ['Corked'],
            'q=maria+lopez' => ['Lovely'],
            'q=four+roses' => ['Lovely', 'Corked'],
            'q=smoo&status=hidden' => ['Smooth'],
        ] as $query => $words) {
            $this->assertSame($words, $this->get('/portal/reviews?'.$query)->assertOk()->viewData('rows')->pluck('comment')->all(), $query);
        }
        $this->get('/portal/reviews?customer='.$this->maria->id)->assertSee('Customer: Maria Lopez');
    }

    public function test_site_reviews_are_the_first_tab_and_the_google_tab_is_empty(): void
    {
        $this->review(5, 'Lovely');
        $site = 'aria-current="page" >Site Reviews</a>';
        $google = 'aria-current="page" >Google Reviews</a>';

        foreach (['', '?status=published', '?tab=other', '?tab[]=google'] as $query) {
            $this->get('/portal/reviews'.$query)->assertOk()->assertSee('Lovely')->assertSee('data-catalog-filters', false)
                ->assertSee($site, false)->assertDontSee($google, false)->assertSee(route('admin.reviews.index', ['tab' => 'google']));
        }
        $this->get('/portal/reviews?tab=google')->assertOk()->assertSee('Nothing here yet')
            ->assertDontSee('Lovely')->assertDontSee('data-catalog-filters', false)
            ->assertSee($google, false)->assertDontSee($site, false);
        $this->get('/portal/tags')->assertOk()->assertDontSee('Site Reviews');
    }

    public function test_long_reviews_are_cut_with_the_rest_behind_read_more(): void
    {
        $this->review(5, 'Short <b>words</b>');
        $this->get('/portal/reviews')->assertDontSee('Read more')->assertSee('Short &lt;b&gt;words&lt;/b&gt;', false);

        $long = trim(str_repeat('Vanilla and oak. ', 20)).' The end.';
        $this->review(5, $long);
        $this->get('/portal/reviews')->assertSee('Read more')->assertSee($long);
    }

    public function test_product_and_customer_can_be_picked_from_three_characters(): void
    {
        $this->review(5, 'Lovely', ['user_id' => $this->maria->id]);
        ProductFamily::factory()->create(['product_family_name' => 'Four Walls']);

        $html = $this->getJson('/portal/reviews?suggest=product&term=four&status=published')->assertOk()->json('html');
        $this->assertStringContainsString(e(route('admin.reviews.index', ['status' => 'published', 'product' => $this->family->getKey()])), $html);
        $this->assertStringNotContainsString('Four Walls', $html);
        $this->assertStringContainsString('Maria Lopez', $this->getJson('/portal/reviews?suggest=customer&term=mar')->json('html'));
        $this->assertSame('', trim($this->getJson('/portal/reviews?suggest=customer&term=ma')->json('html')));
    }

    public function test_an_admin_approves_a_low_review_and_disables_any(): void
    {
        $low = $this->review(1, 'Corked bottle');
        $this->get('/portal/dashboard')->assertSee('1 reviews to approve');
        $this->get('/product/four-roses')->assertOk()->assertDontSee('Corked bottle');

        $this->travel(5)->minutes();
        $answer = $this->setStatus($low, 'published', query: '?status=pending')->assertOk()->assertJson(['waiting' => 0]);
        $this->assertStringContainsString('No reviews here', $answer->json('list')); // the same filtered list, without it
        // Shoppers don't see "Edited" because of the approval.
        $this->assertTrue($low->fresh()->product_review_updated_at->equalTo($low->product_review_updated_at));
        $this->get('/product/four-roses')->assertSee('Corked bottle')->assertSee('Based on 1 review');

        $this->setStatus($low, 'hidden')->assertOk();
        $this->get('/product/four-roses')->assertDontSee('Corked bottle');
        $this->from('/portal/reviews')->post("/portal/reviews/{$low->getKey()}/status", ['status' => 'published', 'seen' => $low->product_review_updated_at->getTimestamp()])
            ->assertRedirect('/portal/reviews')->assertSessionHas('status');
    }

    public function test_words_changed_since_the_admin_read_them_are_not_published(): void
    {
        $review = $this->review(1, 'Corked');
        $seen = $review->product_review_updated_at->getTimestamp();
        $this->travel(1)->minutes();
        $review->update(['product_review_comment' => 'Something else']);

        $this->setStatus($review, 'published', $seen)->assertUnprocessable()->assertJsonValidationErrors(['status' => 'changed this review']);
        $this->assertSame(ReviewStatus::Pending, $review->fresh()->product_review_status);
        $this->setStatus($review, 'hidden', $seen)->assertOk(); // taking it off is always allowed
        $this->setStatus($review, 'pending')->assertUnprocessable();
    }

    public function test_shop_managers_read_reviews_but_cannot_change_them(): void
    {
        $review = $this->review(1, 'Corked');
        $this->actingAs(User::factory()->shopManager()->create(), 'admin');

        $this->get('/portal/reviews')->assertOk()->assertSee('Corked')->assertDontSee('data-review-status', false);
        $this->setStatus($review, 'published')->assertForbidden();
        $this->assertSame(ReviewStatus::Pending, $review->fresh()->product_review_status);
    }
}
