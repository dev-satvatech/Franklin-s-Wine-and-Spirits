<?php

namespace Tests\Feature\Frontend;

use App\Enums\ProductStatus;
use App\Models\Department;
use App\Models\PosItem;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\User;
use App\Models\Wishlist;
use App\Services\Catalog\ProductCardBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** The wishlist heart on product cards (P299). */
class WishlistHeartTest extends TestCase
{
    use RefreshDatabase;

    private Department $department;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->department = Department::factory()->create();
        $this->user = User::factory()->create();
    }

    /** @param  array<int, float>  $prices  volume in ml => price */
    private function product(array $prices, int $stock = 5): ProductFamily
    {
        $family = ProductFamily::factory()->published()->create(['department_id' => $this->department->department_id, 'category_id' => null, 'brand_id' => null]);
        foreach ($prices as $volume => $price) {
            $item = ProductItem::factory()->create([
                'product_family_id' => $family->product_family_id, 'product_item_status' => ProductStatus::Published,
                'product_item_volume' => $volume, 'product_item_volume_unit' => 'ml',
            ]);
            PosItem::factory()->create(['product_item_id' => $item->product_item_id, 'pos_item_price' => $price, 'pos_item_sale_price' => null, 'pos_item_qty_on_hand' => $stock, 'pos_item_is_active' => true]);
        }

        return $family;
    }

    private function shop()
    {
        return $this->get('/shop/'.$this->department->department_slug)->assertOk();
    }

    public function test_every_card_has_a_heart_filled_only_for_saved_products(): void
    {
        $saved = $this->product([750 => 20]);
        $this->product([750 => 30], stock: 0);
        $this->user->wishlists()->create(['product_item_id' => $saved->items()->value('product_item_id')]);
        User::factory()->create()->wishlists()->create(['product_item_id' => ProductItem::max('product_item_id')]);

        $guest = $this->shop()->getContent();
        $this->assertSame([2, 0, 0], [substr_count($guest, 'data-wish-card='), substr_count($guest, 'wish-btn is-saved'), substr_count($guest, 'data-signed-in')]);

        $html = $this->actingAs($this->user)->shop()->getContent();
        $this->assertSame([2, 1, 1], [substr_count($html, 'data-wish-card='), substr_count($html, 'wish-btn is-saved'), substr_count($html, 'aria-pressed="true"')]);
        $this->assertStringContainsString('action="'.route('account.wishlist.destroy-product', $saved->product_family_id).'"', $html);
    }

    public function test_the_heart_saves_the_size_whose_price_is_shown_and_removes_every_saved_size(): void
    {
        $family = $this->product([1750 => 50, 750 => 30]);
        $other = $this->product([750 => 20]);
        $card = app(ProductCardBuilder::class)->forFamilies([$family->product_family_id])[0];
        $this->assertSame('$30.00', $card['price']);
        $this->assertSame(750, (int) ProductItem::find($card['wish_item_id'])->product_item_volume);

        $stranger = User::factory()->create();
        $stranger->wishlists()->create(['product_item_id' => $card['wish_item_id']]);
        $this->user->wishlists()->create(['product_item_id' => $other->items()->value('product_item_id')]);

        $this->actingAs($this->user);
        $this->postJson('/account/wishlist', ['product_item_id' => $card['wish_item_id']])->assertOk()->assertJson(['saved' => true]);
        $this->user->wishlists()->create(['product_item_id' => $family->items()->where('product_item_volume', 1750)->value('product_item_id')]);

        $this->deleteJson('/account/wishlist/products/'.$family->product_family_id)->assertOk()->assertExactJson(['message' => 'Removed from your wishlist.', 'saved' => false]);
        $this->assertSame([$other->items()->value('product_item_id')], $this->user->wishlists()->pluck('product_item_id')->all());
        $this->assertSame(1, $stranger->wishlists()->count());
    }

    public function test_pages_carry_the_login_message_for_guests(): void
    {
        $family = $this->product([750 => 20]);

        foreach (['/shop/'.$this->department->department_slug, '/product/'.$family->product_family_slug] as $url) {
            $this->get($url)->assertOk()
                ->assertSeeInOrder(['data-toast-login', 'Login required to add items to your wishlist.', 'href="'.route('login').'"'], false)
                ->assertDontSee('data-signed-in', false);
        }
    }

    public function test_guests_are_sent_to_sign_in_and_back_to_the_same_page(): void
    {
        $family = $this->product([750 => 20]);
        $page = url('/shop/'.$this->department->department_slug);

        $this->postJson('/account/wishlist', ['product_item_id' => 1])->assertUnauthorized();
        $this->get($page);
        $this->from($page)->post('/account/wishlist', ['product_item_id' => $family->items()->value('product_item_id')])->assertRedirect(route('login'));
        $this->post(route('login'), ['email' => $this->user->email, 'password' => 'password'])->assertRedirect($page);
        $this->assertSame(0, Wishlist::count());
    }

    public function test_the_hearts_take_one_query_however_many_cards(): void
    {
        $this->actingAs($this->user);
        $count = function () {
            DB::enableQueryLog();
            DB::flushQueryLog();
            $this->shop();

            return collect(DB::getQueryLog())->filter(fn ($q) => str_contains($q['query'], 'wishlists'))->count();
        };
        $this->product([750 => 20]);
        $this->assertSame(1, $count());
        $this->product([750 => 20]);
        $this->product([750 => 20]);
        $this->assertSame(1, $count());
    }
}
