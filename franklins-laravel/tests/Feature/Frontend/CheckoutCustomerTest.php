<?php

namespace Tests\Feature\Frontend;

use App\Enums\AddressType;
use App\Enums\ProductStatus;
use App\Mail\OrderPlaced;
use App\Models\CartItem;
use App\Models\Department;
use App\Models\Order;
use App\Models\PosItem;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\User;
use App\Models\UserAddress;
use App\Notifications\FinishYourAccount;
use App\Services\Orders\DeliveryArea;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Tests\TestCase;

/**
 * Who is checking out (P288, P295-P297): signing in on the checkout page, date of birth and saved addresses, and the
 * account behind a guest's order.
 */
class CheckoutCustomerTest extends TestCase
{
    use RefreshDatabase;

    private PosItem $pos;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Notification::fake();
        config(['store.order_email' => null]);
        $this->pos = $this->product();
    }

    private function product(): PosItem
    {
        $family = ProductFamily::factory()->published()->create([
            'department_id' => Department::factory(), 'category_id' => null, 'brand_id' => null,
        ]);
        $item = ProductItem::factory()->create(['product_family_id' => $family->product_family_id, 'product_item_status' => ProductStatus::Published]);

        return PosItem::factory()->create([
            'product_item_id' => $item->product_item_id, 'pos_item_price' => 50, 'pos_item_sale_price' => null,
            'pos_item_qty_on_hand' => 50, 'pos_item_is_active' => true,
        ]);
    }

    private function fillCart(): void
    {
        $this->postJson(route('cart.add'), ['product_item_id' => $this->pos->product_item_id, 'quantity' => 1])->assertOk();
    }

    private function page()
    {
        return $this->get(route('checkout'))->assertOk();
    }

    private function placeOrder(array $overrides = [])
    {
        preg_match('/name="signature" value="([0-9a-f]{64})"/', $this->page()->getContent(), $m);

        return $this->post(route('checkout.store'), $overrides + [
            'signature' => $m[1],
            'first_name' => 'Sam', 'last_name' => 'Rivera', 'email' => 'Sam@Example.com', 'phone' => '615 555 0142',
            'mode' => 'pickup', 'pickup_when' => 'asap',
            'dob_month' => '4', 'dob_day' => '12', 'dob_year' => '1990',
            'id_confirm' => '1', 'payment' => 'cod',
        ]);
    }

    private function delivery(array $overrides = []): array
    {
        return $overrides + ['mode' => 'delivery', 'delivery_when' => 'asap', 'street' => '100 Main St', 'apt' => 'Unit 2',
            'city' => 'Lebanon', 'zip' => '37087', 'instructions' => 'Ring the bell'];
    }

    private function address(User $user, array $overrides = []): UserAddress
    {
        return UserAddress::factory()->create($overrides + [
            'user_id' => $user->id, 'user_address_first_name' => 'Ana', 'user_address_last_name' => 'Rivera',
            'user_address_line_1' => '9 Oak Ave', 'user_address_city' => 'Mt. Juliet', 'user_address_postal_code' => '37122-1234',
        ]);
    }

    // Signing in on the page ---------------------------------------------------------------------------

    public function test_signing_in_in_the_background_answers_with_json_and_brings_the_guest_cart(): void
    {
        $user = User::factory()->create(['user_dob' => '1988-03-09']);
        $this->fillCart();

        $this->page()->assertSee('data-signin-dialog', false)->assertSee(route('login', ['to' => 'checkout']))
            ->assertSee('aria-controls="signin-password" data-reveal hidden', false);
        $this->postJson(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertOk()->assertExactJson(['message' => 'You are signed in.']);

        $this->assertAuthenticatedAs($user);
        $this->assertSame($user->id, CartItem::sole()->cart->user_id);
        $this->page()->assertDontSee('data-signin-dialog', false)->assertSee('value="'.$user->email.'"', false);
    }

    public function test_a_wrong_password_answers_with_json_and_the_limit_still_applies(): void
    {
        $user = User::factory()->create();
        foreach (range(1, 5) as $try) {
            $this->postJson(route('login'), ['email' => $user->email, 'password' => 'wrong'])
                ->assertStatus(422)->assertJsonValidationErrors(['email' => 'The email or password is not right.']);
        }

        $this->postJson(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertStatus(422)->assertJsonValidationErrors(['email' => 'Too many sign-in attempts.']);
        $this->assertGuest();
    }

    public function test_the_page_has_the_global_header_and_footer(): void
    {
        $this->fillCart();

        $this->page()->assertSee('class="site-header"', false)->assertSee('class="site-footer"', false)
            ->assertSee('id="mobile-menu"', false)->assertSee('Login/Register')
            ->assertDontSee('class="checkout-header"', false)->assertDontSee('class="checkout-footer"', false);
    }

    public function test_without_javascript_sign_in_comes_back_to_checkout(): void
    {
        $user = User::factory()->create();

        $this->get(route('login', ['to' => 'checkout']))->assertOk();
        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('checkout'));
    }

    // Date of birth ------------------------------------------------------------------------------------

    public function test_the_saved_date_of_birth_is_filled_in_and_the_page_is_not_kept_by_the_browser(): void
    {
        $user = User::factory()->create(['user_dob' => '1988-03-09']);
        $this->actingAs($user)->fillCart();

        $page = $this->page()
            ->assertSee('name="dob_month" type="text" inputmode="numeric" maxlength="2" placeholder="MM" autocomplete="bday-month" required value="03"', false)
            ->assertSee('autocomplete="bday-day" required value="09"', false)
            ->assertSee('autocomplete="bday-year" required value="1988"', false);
        $this->assertStringContainsString('no-store', $page->headers->get('Cache-Control'));
    }

    public function test_a_date_of_birth_typed_at_checkout_is_checked_and_does_not_change_the_account(): void
    {
        $user = User::factory()->create(['user_dob' => '1988-03-09']);
        $this->actingAs($user)->fillCart();

        $this->placeOrder(['dob_year' => (string) now()->subYears(20)->year])->assertSessionHasErrors('dob_month');
        $this->placeOrder(['dob_year' => '1991'])->assertRedirect();
        $this->assertSame('1988-03-09', $user->fresh()->user_dob->format('Y-m-d'));
    }

    // Saved addresses ----------------------------------------------------------------------------------

    public function test_every_saved_shipping_address_is_listed_with_the_default_chosen(): void
    {
        $user = User::factory()->create();
        $this->address($user, ['user_address_line_1' => '1 First St']);
        $default = $this->address($user, ['user_address_line_1' => '2 Second St', 'user_address_is_default' => true]);
        $far = $this->address($user, ['user_address_line_1' => '3 Far St', 'user_address_city' => 'Nashville']);
        $this->address($user, ['user_address_line_1' => '4 Billing St', 'user_address_type' => AddressType::Billing]);
        $this->address(User::factory()->create(), ['user_address_line_1' => '5 Stranger St']);
        $this->actingAs($user)->fillCart();

        $html = $this->page()
            ->assertSee('1 First St')->assertSee('2 Second St')->assertSee('3 Far St')->assertSee('Outside our delivery area')
            ->assertDontSee('4 Billing St')->assertDontSee('5 Stranger St')
            ->assertSee('Add a new address')
            ->getContent();
        $this->assertMatchesRegularExpression('/name="address_id" value="'.$default->user_address_id.'"\s+checked/', $html);
        $this->assertMatchesRegularExpression('/name="address_id" value="'.$far->user_address_id.'"\s+disabled/', $html);
    }

    public function test_a_saved_address_is_used_for_the_order_whatever_else_is_sent(): void
    {
        $user = User::factory()->create();
        $address = $this->address($user, ['user_address_phone' => null]);
        $this->actingAs($user)->fillCart();

        $this->placeOrder($this->delivery(['address_id' => (string) $address->user_address_id, 'street' => 'Ignored', 'city' => 'Nowhere', 'zip' => 'x']))
            ->assertSessionHasNoErrors()->assertRedirect();

        $order = Order::sole();
        $saved = $order->shippingAddress();
        $this->assertSame($user->id, $order->user_id);
        $this->assertSame(['Ana', '9 Oak Ave', 'Mount Juliet', '37122-1234', '(615) 555-0142', 'Ring the bell'], [
            $saved->order_address_first_name, $saved->order_address_line_1, $saved->order_address_city,
            $saved->order_address_postal_code, $saved->order_address_phone, $saved->order_address_delivery_instructions,
        ]);
        $this->assertSame(1, $user->addresses()->count());
    }

    public function test_someone_elses_billing_or_far_address_is_refused(): void
    {
        $user = User::factory()->create();
        $refused = [
            [$this->address(User::factory()->create()), 'Choose a delivery address.'],
            [$this->address($user, ['user_address_type' => AddressType::Billing]), 'Choose a delivery address.'],
            [$this->address($user, ['user_address_city' => 'Nashville']), 'We don\'t deliver to that address. Choose another one.'],
            [$this->address($user, ['user_address_state' => 'KY', 'user_address_city' => 'Lebanon']), 'We don\'t deliver to that address. Choose another one.'],
        ];
        $this->actingAs($user)->fillCart();

        foreach ($refused as [$address, $message]) {
            $this->placeOrder($this->delivery(['address_id' => (string) $address->user_address_id]))->assertSessionHasErrors(['address_id' => $message]);
        }
        $this->placeOrder($this->delivery(['address_id' => ['x']]))->assertSessionHasErrors('address_id');
        $this->assertSame(0, Order::count());
    }

    public function test_a_new_address_is_saved_to_the_account_only_when_asked_and_only_once(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        foreach ([[[], 0], [['save_address' => '1'], 1], [['save_address' => '1'], 1]] as [$extra, $count]) {
            $this->fillCart();
            $this->placeOrder($this->delivery($extra + ['address_id' => 'new']))->assertSessionHasNoErrors()->assertRedirect();
            $this->assertSame($count, $user->addresses()->count());
        }

        $saved = $user->addresses()->sole();
        $this->assertSame(['100 Main St', 'Unit 2', 'Lebanon', 'TN', '37087'], [
            $saved->user_address_line_1, $saved->user_address_line_2, $saved->user_address_city, $saved->user_address_state, $saved->user_address_postal_code,
        ]);
        $this->assertTrue($saved->user_address_is_default);
    }

    public function test_the_delivery_area_accepts_the_usual_spellings(): void
    {
        $town = fn (string $city, string $state = 'TN') => app(DeliveryArea::class)->town(new UserAddress(['user_address_city' => $city, 'user_address_state' => $state]));

        foreach (['Mount Juliet', 'mt juliet', 'Mt. Juliet', 'MT.JULIET', ' Mount  Juliet '] as $city) {
            $this->assertSame('Mount Juliet', $town($city), $city);
        }
        $this->assertSame('Lebanon', $town('LEBANON'));
        $this->assertNull($town('Lebanon', 'KY'));
        $this->assertNull($town('Nashville'));
    }

    // Guest accounts -----------------------------------------------------------------------------------

    public function test_a_guest_order_creates_an_account_that_only_the_emailed_link_opens(): void
    {
        $this->fillCart();
        $this->placeOrder($this->delivery())->assertRedirect(route('order.confirmation', 100001));

        $user = User::sole();
        $this->assertGuest();
        $this->assertSame($user->id, Order::sole()->user_id);
        $this->assertSame(['Sam', 'Rivera', 'sam@example.com', '(615) 555-0142', '1990-04-12', 'customer', false], [
            $user->user_first_name, $user->user_last_name, $user->email, $user->user_phone, $user->user_dob->format('Y-m-d'), $user->user_role, $user->user_agree_promotions,
        ]);
        $this->assertFalse($user->hasVerifiedEmail());
        $this->assertSame('100 Main St', $user->addresses()->sole()->user_address_line_1);

        $this->get(route('order.confirmation', 100001))->assertOk()->assertSee('See this order in your account');
        Notification::assertSentToTimes($user, FinishYourAccount::class, 1);
        Notification::assertCount(1); // no separate "confirm your email"

        $link = null;
        Notification::assertSentTo($user, FinishYourAccount::class, function (FinishYourAccount $n) use ($user, &$link) {
            $link = $n->toMail($user)->actionUrl;

            return true;
        });
        $this->get($link)->assertOk()->assertSee('Set your password');
        parse_str(parse_url($link, PHP_URL_QUERY), $query);
        $this->post(route('password.update'), [
            'token' => basename(parse_url($link, PHP_URL_PATH)), 'email' => $query['email'],
            'password' => 'Lebanon-Road-3961', 'password_confirmation' => 'Lebanon-Road-3961',
        ])->assertRedirect(route('login'));

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->post(route('login'), ['email' => 'sam@example.com', 'password' => 'Lebanon-Road-3961'])->assertRedirect(route('account'));
        $this->get(route('account'))->assertOk()->assertSee('#100001');
    }

    public function test_a_guest_order_joins_a_confirmed_account_without_changing_it(): void
    {
        $user = User::factory()->create(['email' => 'sam@example.com', 'user_first_name' => 'Samantha', 'user_phone' => null]);
        $before = $user->fresh()->getAttributes();
        $this->fillCart();
        $this->placeOrder($this->delivery())->assertRedirect();

        $this->assertGuest();
        $this->assertSame($user->id, Order::sole()->user_id);
        $this->assertSame($before, $user->fresh()->getAttributes());
        $this->assertSame(0, $user->addresses()->count());
        Notification::assertNothingSent();
        Mail::assertSent(OrderPlaced::class, fn (OrderPlaced $m) => $m->inAccount && str_contains($m->render(), 'You already have an account with us'));
    }

    public function test_a_guest_order_waits_for_an_unconfirmed_account_and_the_page_says_the_same(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'sam@example.com']);
        $this->fillCart();
        $this->placeOrder();

        $order = Order::sole();
        $this->assertNull($order->user_id);
        $this->get(route('order.confirmation', $order->order_number))->assertSee('See this order in your account');
        Notification::assertSentTo($user, FinishYourAccount::class);

        // Whoever signed up with this address can't see the order until the email is confirmed.
        $this->flushSession();
        $this->actingAs($user)->get(route('order.confirmation', $order->order_number))->assertNotFound();

        $stranger = Order::factory()->create(['order_email' => 'other@example.com']);
        $user->markEmailAsVerified();
        event(new Verified($user));
        $this->assertSame($user->id, $order->fresh()->user_id);
        $this->assertNull($stranger->fresh()->user_id);
    }

    public function test_an_order_that_fails_leaves_no_account_behind(): void
    {
        $this->fillCart();
        Order::creating(fn () => throw new RuntimeException('No order'));

        try {
            $this->withoutExceptionHandling()->placeOrder();
            $this->fail('The order should have failed.');
        } catch (RuntimeException) {
        } finally {
            Order::flushEventListeners();
        }

        $this->assertSame(0, User::count());
        Notification::assertNothingSent();
    }

    public function test_a_failed_email_does_not_undo_the_order(): void
    {
        Notification::shouldReceive('send')->andThrow(new RuntimeException('SMTP is down'));
        $this->fillCart();

        $this->placeOrder()->assertRedirect(route('order.confirmation', 100001));
        $this->assertSame(1, Order::count());
    }

    public function test_setting_a_password_by_link_ends_every_session_of_the_account(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->unverified()->create(['email' => 'sam@example.com']);
        $other = User::factory()->create();
        foreach ([['a', $user->id], ['b', $other->id]] as [$id, $userId]) {
            DB::table('sessions')->insert(['id' => $id, 'user_id' => $userId, 'payload' => '', 'last_activity' => time()]);
        }

        $this->post(route('password.update'), [
            'token' => app('auth.password.broker')->createToken($user), 'email' => $user->email,
            'password' => 'Lebanon-Road-3961', 'password_confirmation' => 'Lebanon-Road-3961',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('Lebanon-Road-3961', $user->fresh()->password));
        $this->assertDatabaseMissing('sessions', ['id' => 'a']);
        $this->assertDatabaseHas('sessions', ['id' => 'b']);
    }

    // Request limits (P289) ----------------------------------------------------------------------------

    public function test_cart_changes_do_not_use_up_the_checkout_limit(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        foreach (range(1, 12) as $i) {
            $this->fillCart();
        }

        $this->placeOrder()->assertRedirect(route('order.confirmation', 100001));
    }

    public function test_every_rate_limit_has_its_own_name(): void
    {
        $limits = collect(app('router')->getRoutes()->getRoutes())
            ->flatMap(fn ($route) => $route->gatherMiddleware())
            ->filter(fn ($name) => is_string($name) && str_starts_with($name, 'throttle:'));

        $this->assertNotEmpty($limits);
        $this->assertSame([], $limits->reject(fn ($name) => count(explode(',', $name)) === 3)->values()->all());
    }
}
