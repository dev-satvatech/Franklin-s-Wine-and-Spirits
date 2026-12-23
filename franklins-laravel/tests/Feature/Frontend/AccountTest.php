<?php

namespace Tests\Feature\Frontend;

use App\Enums\AddressType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Models\Order;
use App\Models\OrderAddress;
use App\Models\OrderItem;
use App\Models\PosItem;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\User;
use App\Models\UserAddress;
use App\Models\Wishlist;
use App\Services\Settings\OptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** My Account: tabs, orders, details, password, addresses and wishlist, each limited to the signed-in customer. */
class AccountTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private User $other;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create(['user_first_name' => 'Emily', 'email' => 'emily@example.com', 'password' => 'old-Secret-77', 'user_dob' => '1992-11-02']);
        $this->other = User::factory()->create(['email' => 'other@example.com']);
    }

    private function order(User $user, array $data = []): Order
    {
        return Order::factory()->create(['user_id' => $user->id, 'order_total' => 25.5, ...$data]);
    }

    private function address(User $user, array $data = []): UserAddress
    {
        return UserAddress::factory()->for($user)->create($data);
    }

    private function item(string $name = 'Test Bourbon', array $sizes = [750]): ProductItem
    {
        $family = ProductFamily::factory()->published()->create(['product_family_name' => $name, 'product_family_slug' => Str::slug($name)]);
        foreach ($sizes as $size) {
            $item = ProductItem::factory()->create([
                'product_family_id' => $family->product_family_id, 'product_item_status' => ProductStatus::Published,
                'product_item_volume' => $size, 'product_item_volume_unit' => 'ml',
            ]);
            PosItem::factory()->create([
                'product_item_id' => $item->product_item_id, 'pos_item_price' => 30, 'pos_item_sale_price' => null,
                'pos_item_qty_on_hand' => 5, 'pos_item_is_active' => true,
            ]);
            $first ??= $item;
        }

        return $first;
    }

    private function addressForm(array $data = []): array
    {
        return [
            'first_name' => 'Emily', 'last_name' => 'Carter', 'line_1' => '214 Maple Grove Lane', 'city' => 'Lebanon',
            'state' => 'TN', 'postal_code' => '37087', ...$data,
        ];
    }

    /* ---------- Access and tabs ---------- */

    #[DataProvider('accountRequests')]
    public function test_every_account_address_needs_sign_in_and_a_confirmed_email(string $method, string $path): void
    {
        $this->call($method, $path)->assertRedirect(route('login'));

        $this->actingAs(User::factory()->unverified()->create());
        $this->call($method, $path)->assertRedirect(route('verification.notice'));
    }

    public static function accountRequests(): array
    {
        return array_map(fn ($r) => explode(' ', $r), [
            'GET /account', 'GET /account/orders', 'GET /account/orders/900001', 'GET /account/addresses/new/billing',
            'GET /account/addresses/1/edit', 'PATCH /account/profile', 'PUT /account/password', 'POST /account/addresses/shipping',
            'PATCH /account/addresses/1', 'PATCH /account/addresses/1/default', 'DELETE /account/addresses/1',
            'POST /account/wishlist', 'DELETE /account/wishlist/1', 'DELETE /account/wishlist/products/1',
        ]);
    }

    public function test_the_page_has_every_tab_with_its_own_address(): void
    {
        $page = $this->actingAs($this->user)->get('/account')->assertOk();

        foreach (['dashboard', 'orders', 'account-details', 'addresses', 'wishlist'] as $tab) {
            $page->assertSee('href="'.route('account').'#'.$tab.'"', false)->assertSee('data-panel="'.$tab.'"', false);
        }
        $page->assertSee('data-confirm="Log out?"', false);
        $this->assertStringContainsString('no-store', $page->headers->get('Cache-Control'));
    }

    public function test_sign_in_keeps_the_tab_in_the_address(): void
    {
        $this->get('/login')->assertOk()->assertSee('["dashboard","orders","claims","account-details","addresses","wishlist"]', false);
    }

    public function test_the_dashboard_counts_only_the_customers_own_records(): void
    {
        $this->order($this->user, ['order_number' => 900001, 'order_placed_at' => now()->subDay()]);
        $this->order($this->user, ['order_number' => 900002]);
        $this->order($this->other, ['order_number' => 900003, 'order_placed_at' => now()->addMinute()]);
        $this->address($this->other);

        $this->actingAs($this->user)->get('/account')->assertOk()
            ->assertSeeInOrder(['Hello, Emily', '>2</span>', 'Orders', '>0</span>', 'Wishlist items', '>0</span>', 'Saved addresses', 'Latest order', '#900002'], false)
            ->assertDontSee('900003');
    }

    /* ---------- Orders ---------- */

    public function test_order_history_shows_twenty_per_page_newest_first(): void
    {
        foreach (range(1, 21) as $n) {
            $this->order($this->user, ['order_number' => 900100 + $n, 'order_placed_at' => now()->subDays(30 - $n)]);
        }
        $this->actingAs($this->user);

        $first = $this->getJson('/account/orders')->assertOk()->json('panels.orders');
        $this->assertSame(20, substr_count($first, '<th scope="row">'));
        $this->assertLessThan(strpos($first, '#900120'), strpos($first, '#900121'));
        $this->assertStringNotContainsString('#900101', $first);
        $this->assertStringContainsString(route('account', ['page' => 2]).'#orders', $first);

        $second = $this->getJson('/account/orders?page=2')->json('panels.orders');
        $this->assertSame(1, substr_count($second, '<th scope="row">'));
        $this->assertStringContainsString('#900101', $second);

        $this->get('/account?page=2')->assertOk()->assertSee('data-orders-page="2"', false);
        // Past the end, or not a number.
        $this->get('/account?page=99')->assertOk()->assertSee('data-orders-page="2"', false);
        $this->get('/account?page=abc')->assertOk()->assertSee('data-orders-page="1"', false);
    }

    public function test_the_order_history_link_opens_the_orders_tab(): void
    {
        $this->actingAs($this->user)->get('/account/orders')->assertRedirect(route('account').'#orders');
        $this->get('/account/orders?page=3')->assertRedirect(route('account', ['page' => 3]).'#orders');
    }

    public function test_order_dates_use_store_time(): void
    {
        $this->order($this->user, ['order_placed_at' => '2026-12-22 03:00:00']); // still the 21st in Tennessee

        $this->actingAs($this->user)->get('/account')->assertSee('Dec 21, 2026')->assertDontSee('Dec 22, 2026');
    }

    public function test_order_details_show_products_addresses_and_payment(): void
    {
        $order = Order::factory()->delivery()->create([
            'user_id' => $this->user->id, 'order_number' => 900001, 'order_status' => OrderStatus::Completed, 'order_billing_same_as_shipping' => false,
            'order_subtotal' => 60, 'order_delivery_fee' => 5, 'order_tax_total' => 5.85, 'order_total' => 70.85, 'order_notes' => 'Ring twice',
        ]);
        $item = $this->item();
        OrderItem::factory()->for($order, 'order')->create([
            'product_item_id' => $item->product_item_id, 'order_item_name' => 'Test Bourbon', 'order_item_size_label' => '750ml',
            'order_item_unit_price' => 30, 'order_item_quantity' => 2, 'order_item_line_total' => 60,
        ]);
        OrderAddress::factory()->for($order)->create(['order_address_line_1' => '1 Shipping Way']);
        OrderAddress::factory()->billing()->for($order)->create(['order_address_line_1' => '2 Billing Road']);
        $order->payments()->create(['payment_method' => PaymentMethod::Cod, 'payment_status' => PaymentStatus::Paid, 'payment_amount' => 70.85, 'payment_paid_at' => '2026-12-20 18:00:00']);

        $this->actingAs($this->user)->get('/account/orders/900001')->assertOk()
            ->assertSee(['Order #900001', 'Completed', 'Test Bourbon', '$30.00', '$60.00', '$5.85', '$70.85', '1 Shipping Way', '2 Billing Road',
                'Cash on delivery (pay the driver)', 'Paid on December 20, 2026', 'Ring twice'])
            ->assertSee(route('product.show', ['slug' => 'test-bourbon', 'size' => '750ml']), false);

        // A product taken off the website keeps its name but has no link.
        $item->update(['product_item_status' => ProductStatus::Draft]);
        $this->get('/account/orders/900001')->assertSee('Test Bourbon')->assertDontSee('/product/test-bourbon', false);
    }

    public function test_order_details_show_the_billing_address_when_it_is_the_same_as_shipping(): void
    {
        $order = Order::factory()->delivery()->create(['user_id' => $this->user->id, 'order_number' => 900001, 'order_billing_same_as_shipping' => true]);
        OrderAddress::factory()->for($order)->create(['order_address_line_1' => '1 Shipping Way', 'order_address_city' => 'Lebanon', 'order_address_postal_code' => '37087']);

        $html = $this->actingAs($this->user)->get('/account/orders/900001')->assertOk()
            ->assertDontSee('Same as shipping')
            ->assertSeeInOrder(['Shipping address', '1 Shipping Way', 'Billing address', '1 Shipping Way', 'Lebanon', '37087', 'Payment'])
            ->getContent();
        $this->assertSame(2, substr_count($html, '1 Shipping Way'));
    }

    public function test_the_change_password_form_has_the_strength_indicator(): void
    {
        $this->actingAs($this->user)->get('/account')->assertOk()
            ->assertSee('data-strength="new-password"', false)
            ->assertSee('assets/js/password-strength.js?v=', false);
    }

    public function test_a_pickup_order_has_no_addresses_and_is_not_shown_as_paid(): void
    {
        $order = $this->order($this->user, ['order_number' => 900001]);
        $order->payments()->create(['payment_method' => PaymentMethod::Cod, 'payment_status' => PaymentStatus::Pending, 'payment_amount' => 25.5]);

        $this->actingAs($this->user)->get('/account/orders/900001')->assertOk()
            ->assertSee(['Store pickup', 'No billing address was needed', 'Pay at pickup', 'Not paid yet', 'As soon as possible']);
    }

    public function test_someone_elses_order_is_not_found(): void
    {
        $this->order($this->other, ['order_number' => 900001]);
        $this->order($this->user, ['order_number' => 900002, 'user_id' => null, 'order_email' => $this->user->email]); // guest order

        $this->actingAs($this->user);
        foreach (['900001', '900002', '123', 'abc', '99999999999999999999999'] as $number) {
            $this->get('/account/orders/'.$number)->assertNotFound();
        }
    }

    public function test_the_google_review_link_shows_only_when_it_is_set(): void
    {
        $this->order($this->user, ['order_number' => 900001]);
        config(['store.google_review_url' => '']);
        $this->actingAs($this->user)->get('/account')->assertDontSee('Google review', false)->assertDontSee('Google Review', false);

        app(OptionService::class)->set('store_google_review_url', 'javascript:alert(1)');
        $this->get('/account')->assertDontSee('Google review', false)->assertDontSee('Google Review', false);

        app(OptionService::class)->set('store_google_review_url', 'https://g.page/r/example/review');
        foreach (['/account', '/account/orders/900001'] as $url) {
            $this->get($url)->assertSee('href="https://g.page/r/example/review" target="_blank" rel="noopener noreferrer"', false);
        }
    }

    /** Works straight after an update: nothing to set in the database first. The sidebar has no review link. */
    public function test_the_review_box_uses_the_stores_link_by_default(): void
    {
        $this->order($this->user, ['order_number' => 900001]);
        $link = 'href="https://www.google.com/search?q=franklinwineandspiritlebanontn&amp;oq=franklinwineandspiritlebanontn&amp;ie=UTF-8#lrd=0x886422f209b3f165:0x2efa3746c5a21ce5,3" target="_blank" rel="noopener noreferrer"';

        $this->actingAs($this->user);
        foreach (['/account', '/account/orders/900001'] as $url) {
            $this->get($url)->assertOk()->assertSee($link, false)->assertDontSee('account-nav__review', false);
        }
        $this->get('/account/addresses/new/shipping')->assertOk()->assertDontSee('google.com/search', false);
    }

    /* ---------- Account Details ---------- */

    private function profileForm(array $data = []): array
    {
        return ['first_name' => 'Emma', 'last_name' => 'Stone', 'phone' => '615-555-0123', 'dob_month' => '03', 'dob_day' => '07', 'dob_year' => '1990', ...$data];
    }

    public function test_customers_change_their_details_but_never_their_email_or_role(): void
    {
        $this->actingAs($this->user)
            ->patch('/account/profile', $this->profileForm(['email' => 'new@example.com', 'user_role' => 'admin', 'password' => 'hacked-Pass-1']))
            ->assertRedirect(route('account').'#account-details')->assertSessionHas('status');

        $user = $this->user->fresh();
        $this->assertSame(['Emma', 'Stone', '615-555-0123', '1990-03-07'], [$user->user_first_name, $user->user_last_name, $user->user_phone, $user->user_dob->toDateString()]);
        $this->assertSame('emily@example.com', $user->email);
        $this->assertSame('customer', $user->user_role);
        $this->assertTrue(Hash::check('old-Secret-77', $user->password));

        $this->patchJson('/account/profile', $this->profileForm())->assertOk()->assertJsonStructure(['message', 'panels' => ['dashboard']]);
    }

    public function test_details_are_checked(): void
    {
        $this->actingAs($this->user);
        $this->patchJson('/account/profile', $this->profileForm(['first_name' => '', 'phone' => 'call me', 'dob_month' => '2', 'dob_day' => '30']))
            ->assertStatus(422)->assertJsonValidationErrors(['first_name', 'phone', 'dob_month']);
        $this->patchJson('/account/profile', $this->profileForm(['dob_year' => (string) (now()->year - 20)]))
            ->assertStatus(422)->assertJsonPath('errors.dob_month.0', 'You must be 21 or older to have an account.');

        // Without JavaScript: back to the tab, with the message and what was typed.
        $this->followingRedirects()->patch('/account/profile', $this->profileForm(['first_name' => '', 'last_name' => 'Typed']))
            ->assertSee('Please check these details')->assertSee('value="Typed"', false);
        $this->assertSame('Emily', $this->user->fresh()->user_first_name);
    }

    public function test_changing_the_password_needs_the_current_one(): void
    {
        $this->actingAs($this->user);
        $form = fn (string $current, string $new, ?string $again = null) => ['current_password' => $current, 'new_password' => $new, 'new_password_confirmation' => $again ?? $new];

        $this->putJson('/account/password', $form('wrong', 'new-Secret-88'))->assertStatus(422)->assertJsonValidationErrors('current_password');
        $this->putJson('/account/password', $form('old-Secret-77', 'new-Secret-88', 'different'))->assertStatus(422)->assertJsonValidationErrors('new_password');
        $this->putJson('/account/password', $form('old-Secret-77', 'Password1'))->assertStatus(422)->assertJsonValidationErrors('new_password');
        $this->putJson('/account/password', $form('old-Secret-77', 'old-Secret-77'))->assertStatus(422)->assertJsonValidationErrors('new_password');
        $this->assertTrue(Hash::check('old-Secret-77', $this->user->fresh()->password));

        $this->putJson('/account/password', $form('old-Secret-77', 'new-Secret-88'))->assertOk();
        $this->assertTrue(Hash::check('new-Secret-88', $this->user->fresh()->password));
        $this->assertAuthenticatedAs($this->user);

        $this->putJson('/account/password', $form('wrong', 'new-Secret-99'))->assertStatus(422);
        $this->putJson('/account/password', $form('wrong', 'new-Secret-99'))->assertStatus(429);
    }

    public function test_changing_the_password_signs_out_other_devices_only(): void
    {
        config(['session.driver' => 'database']);
        $session = fn (string $id, User $user) => DB::table('sessions')->insert(['id' => $id, 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
        $session('my-phone', $this->user);
        $session('someone-else', $this->other);
        $token = $this->user->remember_token;

        $this->post('/login', ['email' => 'emily@example.com', 'password' => 'old-Secret-77', 'remember' => '1'])->assertRedirect(route('account'));
        $this->put('/account/password', ['current_password' => 'old-Secret-77', 'new_password' => 'new-Secret-88', 'new_password_confirmation' => 'new-Secret-88'])
            ->assertRedirect(route('account').'#account-details');

        $this->assertDatabaseMissing('sessions', ['id' => 'my-phone']);
        $this->assertDatabaseHas('sessions', ['id' => 'someone-else']);
        $this->assertNotSame($token, $this->user->fresh()->remember_token);
        $this->get('/account')->assertOk();
    }

    /* ---------- Addresses ---------- */

    public function test_only_one_billing_address_can_be_saved(): void
    {
        $this->actingAs($this->user);
        $this->post('/account/addresses/billing', $this->addressForm())->assertRedirect(route('account').'#addresses');
        $billing = $this->user->addresses()->sole();
        $this->assertSame(AddressType::Billing, $billing->user_address_type);

        $this->postJson('/account/addresses/billing', $this->addressForm(['line_1' => 'Second']))->assertStatus(422)->assertJsonValidationErrors('address');
        $this->post('/account/addresses/billing', $this->addressForm())->assertRedirect(route('account').'#addresses');
        $this->assertSame(1, $this->user->addresses()->count());

        $this->get('/account/addresses/new/billing')->assertRedirect(route('account.addresses.edit', $billing));
        $this->patch(route('account.addresses.update', $billing), $this->addressForm(['line_1' => 'Edited']))->assertRedirect();
        $this->assertSame('Edited', $billing->fresh()->user_address_line_1);

        $this->delete(route('account.addresses.destroy', $billing))->assertNotFound(); // edit only
        $this->patch(route('account.addresses.default', $billing))->assertNotFound();
    }

    public function test_shipping_addresses_always_have_one_default(): void
    {
        $this->actingAs($this->user);
        foreach (['First', 'Second', 'Third'] as $line) {
            $this->postJson('/account/addresses/shipping', $this->addressForm(['line_1' => $line, 'is_default' => $line === 'Third' ? '1' : null]))
                ->assertOk()->assertJsonStructure(['message', 'panels' => ['addresses', 'dashboard']]);
        }
        $default = fn () => $this->user->addresses()->where('user_address_is_default', true)->pluck('user_address_line_1')->all();
        $id = fn (string $line) => $this->user->addresses()->where('user_address_line_1', $line)->value('user_address_id');
        $this->assertSame(['Third'], $default());

        $this->patchJson('/account/addresses/'.$id('First').'/default')->assertOk();
        $this->assertSame(['First'], $default());

        $this->patchJson('/account/addresses/'.$id('First'), $this->addressForm(['line_1' => 'First']))->assertOk(); // box not sent
        $this->assertSame(['First'], $default());

        $this->deleteJson('/account/addresses/'.$id('First'))->assertOk();
        $this->assertSame(['Third'], $default());
        $this->assertSame(2, $this->user->addresses()->count());
    }

    public function test_addresses_are_checked(): void
    {
        $this->actingAs($this->user)
            ->postJson('/account/addresses/shipping', $this->addressForm(['line_1' => '', 'state' => 'ZZ', 'postal_code' => '3708', 'phone' => 'x']))
            ->assertStatus(422)->assertJsonValidationErrors(['line_1', 'state', 'postal_code', 'phone']);
        $this->post('/account/addresses/other', $this->addressForm())->assertNotFound();

        $this->from('/account/addresses/new/shipping')->followingRedirects()
            ->post('/account/addresses/shipping', $this->addressForm(['city' => '', 'line_1' => 'Typed Street']))
            ->assertSee('Enter the city.')->assertSee('value="Typed Street"', false);
        $this->assertSame(0, UserAddress::count());
    }

    public function test_someone_elses_address_cannot_be_seen_or_changed(): void
    {
        $address = $this->address($this->other, ['user_address_line_1' => 'Private Street']);
        $this->actingAs($this->user);

        $this->get('/account')->assertDontSee('Private Street');
        $this->get(route('account.addresses.edit', $address))->assertNotFound();
        $this->patch(route('account.addresses.update', $address), $this->addressForm())->assertNotFound();
        $this->patch(route('account.addresses.default', $address))->assertNotFound();
        $this->delete(route('account.addresses.destroy', $address))->assertNotFound();
        $this->assertSame('Private Street', $address->fresh()->user_address_line_1);

        // The owner can't be set from the form.
        $this->post('/account/addresses/shipping', $this->addressForm(['user_id' => $this->other->id]));
        $this->assertSame(1, $this->user->addresses()->count());
    }

    public function test_the_address_form_comes_as_a_page_or_for_the_dialog(): void
    {
        $address = $this->address($this->user);
        $this->actingAs($this->user)->get(route('account.addresses.edit', $address))->assertOk()->assertSee('Edit shipping address');
        $this->getJson(route('account.addresses.create', 'billing'))->assertOk()->assertJsonPath('title', 'Add billing address')->assertJsonStructure(['html']);
    }

    /* ---------- Wishlist ---------- */

    public function test_a_size_is_saved_once_and_links_back_to_that_size(): void
    {
        $item = $this->item();
        $this->actingAs($this->user);
        $this->postJson('/account/wishlist', ['product_item_id' => $item->product_item_id])->assertOk()->assertJson(['saved' => true]);
        $this->postJson('/account/wishlist', ['product_item_id' => $item->product_item_id])->assertOk();
        $this->assertSame(1, Wishlist::count());

        $this->get('/account')->assertSee('Test Bourbon')->assertSee('$30.00')->assertSee('In stock')
            ->assertSee('href="'.route('product.show', 'test-bourbon').'?size=750ml"', false);

        $this->deleteJson('/account/wishlist/'.$item->product_item_id)->assertOk()->assertJsonStructure(['panels' => ['wishlist', 'dashboard']]);
        $this->assertSame(0, Wishlist::count());
    }

    public function test_products_no_longer_sold_stay_listed_without_a_link(): void
    {
        $item = $this->item();
        $this->user->wishlists()->create(['product_item_id' => $item->product_item_id]);
        $item->posItems()->update(['pos_item_is_active' => false]);

        $this->actingAs($this->user)->get('/account')->assertSee('No longer available')->assertDontSee('/product/test-bourbon', false);
    }

    public function test_only_products_on_the_website_can_be_saved(): void
    {
        $item = $this->item();
        $item->update(['product_item_status' => ProductStatus::Draft]);

        $this->actingAs($this->user)->postJson('/account/wishlist', ['product_item_id' => $item->product_item_id])->assertNotFound();
        $this->postJson('/account/wishlist', ['product_item_id' => 999999])->assertNotFound();
        $this->postJson('/account/wishlist', [])->assertStatus(422);
        $this->assertSame(0, Wishlist::count());
    }

    public function test_removing_never_touches_someone_elses_wishlist(): void
    {
        $item = $this->item();
        $this->other->wishlists()->create(['product_item_id' => $item->product_item_id]);

        $this->actingAs($this->user)->get('/account')->assertDontSee('Test Bourbon');
        $this->deleteJson('/account/wishlist/'.$item->product_item_id)->assertOk();
        $this->assertSame(1, $this->other->wishlists()->count());
    }

    public function test_the_product_page_button_knows_what_is_saved(): void
    {
        $item = $this->item('Two Sizes', [750, 1750]);
        $url = '/product/two-sizes';

        // Signed out: sign in first, then back to the product.
        $this->get($url)->assertOk()->assertSee('Save to wishlist')->assertDontSee('data-signed-in', false);
        $this->from(url($url))->post('/account/wishlist', ['product_item_id' => $item->product_item_id])->assertRedirect(route('login'));
        $this->post('/login', ['email' => 'emily@example.com', 'password' => 'old-Secret-77'])->assertRedirect(url($url));

        $this->from($url)->post('/account/wishlist', ['product_item_id' => $item->product_item_id])->assertRedirect($url);
        $this->get($url)->assertSee('data-signed-in', false)->assertSee('data-saved="['.$item->product_item_id.']"', false)->assertSee('Saved. Remove from wishlist');

        $this->from($url)->delete('/account/wishlist/'.$item->product_item_id, ['from' => 'product'])->assertRedirect($url);
        $this->assertSame(0, Wishlist::count());
    }

    public function test_the_number_of_queries_does_not_grow_with_the_lists(): void
    {
        $count = function (): int {
            app()->forgetScopedInstances(); // each request starts without them outside tests
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->actingAs($this->user->fresh())->get('/account')->assertOk();

            return count(DB::getQueryLog());
        };
        $grow = function (string $name): void {
            $this->order($this->user);
            $this->address($this->user);
            $this->user->wishlists()->create(['product_item_id' => $this->item($name)->product_item_id]);
        };

        $grow('One');
        $before = $count();
        foreach (['Two', 'Three', 'Four'] as $name) {
            $grow($name);
        }
        $after = $count();
        $this->assertSame($before, $after);
    }

    public function test_logging_out_goes_to_the_home_page(): void
    {
        $this->actingAs($this->user)->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest();
    }
}
