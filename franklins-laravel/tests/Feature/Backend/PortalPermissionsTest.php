<?php

namespace Tests\Feature\Backend;

use App\Enums\DeliveryStatus;
use App\Enums\DoorDashAction;
use App\Enums\DoorDashEnvironment;
use App\Enums\DoorDashLogStatus;
use App\Enums\OrderNotificationType;
use App\Enums\OrderStatus;
use App\Enums\PartyInquiryNotificationType;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\DeliveryClaim;
use App\Models\Department;
use App\Models\EventEnquiry;
use App\Models\Option;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PosItem;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\ProductReview;
use App\Models\ProductTag;
use App\Models\Role;
use App\Models\SmsMessage;
use App\Models\StoreEvent;
use App\Models\StoreEventRsvp;
use App\Models\SyncRun;
use App\Models\User;
use App\Services\Access\PermissionCatalog;
use App\Services\DoorDash\DoorDashLogger;
use App\Services\DoorDash\DoorDashSettings;
use App\Services\Inquiries\ClaimStaffRequests;
use App\Services\Media\ImageOwners;
use App\Services\Notifications\NotificationTypes;
use App\Services\Sms\SmsSubscriptions;
use Database\Seeders\OptionSeeder;
use DOMDocument;
use DOMElement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Every page, button and address of the Admin Panel asks for its own permission (docs/roles-and-permissions.md). The first two
 * tests go over the routes themselves, so a new route without a permission fails here.
 */
class PortalPermissionsTest extends TestCase
{
    use RefreshDatabase;

    /** Routes without a permission of their own, and why. */
    private const OPEN = [
        'admin.login', 'admin.login.store', 'admin.logout', // signing in and out
        'admin.home', 'admin.dashboard', 'admin.search', // each card and each group of results asks for its own
        'admin.profile.show', 'admin.profile.update', 'admin.profile.password', // only their own account
        'admin.notifications.index', 'admin.notifications.read-all', 'admin.notifications.open', 'admin.notifications.read', // only their own
    ];

    /** Gates with a rule of their own about the account, on top of a permission (AdminServiceProvider). */
    private const ACCOUNT_RULES = ['manage-customer,user', 'edit-user,user', 'block-user,user'];

    /** Routes whose permission depends on what is sent: MediaController and UpdateOptionsRequest ask. */
    private const ASK_THEMSELVES = [
        'admin.images.store', 'admin.images.reorder', 'admin.images.clear', 'admin.images.replace', 'admin.images.describe', 'admin.images.destroy',
        'admin.settings.options.update',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    public function test_every_route_asks_for_a_permission_that_exists(): void
    {
        $routes = $this->portalRoutes();
        $this->assertGreaterThan(150, $routes->count());
        $known = [...array_keys(PermissionCatalog::permissions()), ...self::ACCOUNT_RULES];

        foreach ($routes as $route) {
            $needs = $this->needs($route);
            if (in_array($route->getName(), [...self::OPEN, ...self::ASK_THEMSELVES], true)) {
                $this->assertSame([], $needs, $route->getName());

                continue;
            }
            $this->assertNotSame([], $needs, "{$route->getName()} has no permission check. Give it a can: middleware in routes/backend.php.");
            $this->assertSame([], array_diff($needs, $known), $route->getName());
        }
    }

    /** By direct address: with every other permission, each missing one closes its routes. With the portal alone, all are closed. */
    public function test_a_missing_permission_closes_its_routes(): void
    {
        // Refused before anything is looked up, so the numbers in the addresses need not exist.
        $this->withoutMiddleware(SubstituteBindings::class);
        $routes = $this->portalRoutes()->filter(fn ($route) => $this->needs($route) !== [] && ! in_array('manage-customer,user', $this->needs($route), true));
        $all = array_keys(PermissionCatalog::permissions());

        $this->actingAs($this->person([PermissionCatalog::PORTAL]), 'admin');
        foreach ($routes as $route) {
            $this->visitRoute($route)->assertForbidden();
        }

        foreach ($routes->flatMap($this->needs(...))->unique()->diff(self::ACCOUNT_RULES) as $missing) {
            $this->actingAs($this->person(array_diff($all, [$missing])), 'admin');
            foreach ($routes->filter(fn ($route) => in_array($missing, $this->needs($route), true)) as $route) {
                $this->assertSame(403, $this->visitRoute($route)->status(), "{$route->getName()} without {$missing}");
            }
        }
    }

    public function test_customers_and_visitors_reach_no_portal_page(): void
    {
        $customer = User::factory()->create();
        foreach ([null, $customer] as $user) {
            foreach (['/portal/dashboard', '/portal/orders', '/portal/settings', '/portal/search?q=a'] as $page) {
                if ($user) {
                    $this->actingAs($user, 'admin');
                }
                $this->get($page)->assertRedirect('/portal/login');
            }
        }
    }

    /** @return array<string, array{0: list<string>|string, 1: list<string>, 2: list<string>}> role or permissions, pages that open, pages that don't */
    public static function people(): array
    {
        $views = array_values(array_filter(array_keys(PermissionCatalog::permissions()), fn ($p) => str_ends_with($p, '.view')));

        return [
            'super admin' => [Role::SUPER_ADMIN, ['orders', 'customers', 'login-logs', 'settings', 'reports/payments', 'users', 'staff', 'roles', 'roles/create', 'permissions', 'permissions/create'], []],
            'admin' => [Role::ADMIN, ['orders', 'customers', 'login-logs', 'settings', 'hours', 'emails', 'emails/settings', 'reports/payments', 'pages', 'announcements', 'events/settings', 'brands/create', 'users', 'staff', 'roles', 'permissions', 'pos-imports', 'doordash', 'doordash/logs', 'reports/doordash'], ['roles/create', 'permissions/create']],
            'shop manager' => [Role::SHOP_MANAGER, ['orders', 'customers', 'reports/sales', 'products', 'brands/create', 'coupons', 'events/create', 'reviews', 'event-inquiries', 'delivery-claims'],
                ['doordash', 'doordash/logs', 'reports/doordash', 'orders/export', 'pos-imports', 'reports/payments', 'reports/sales/export', 'login-logs', 'settings', 'hours', 'emails', 'pages', 'announcements', 'sms-notifications', 'events/settings', 'reviews/create', 'users', 'staff', 'roles']],
            'staff' => [Role::STAFF, ['orders', 'products', 'events', 'event-inquiries', 'delivery-claims'],
                ['customers', 'reports/sales', 'brands', 'coupons', 'reviews', 'events/create', 'products/search?q=a', 'settings', 'orders/export']],
            'only looks' => [[PermissionCatalog::PORTAL, ...$views], ['orders', 'customers', 'reports/sales', 'brands', 'reviews', 'sms-notifications', 'sms-notifications/history'],
                ['orders/export', 'brands/create', 'reviews/create', 'settings', 'emails', 'roles', 'permissions']],
            'one catalog module' => [[PermissionCatalog::PORTAL, 'brands.view', 'brands.edit'], ['brands'], ['brands/create', 'products', 'orders', 'customers']],
            'back office' => [[PermissionCatalog::PORTAL, 'access.view-staff', 'customers.view', 'storefront.hours', 'storeback.settings', 'storeback.email-settings', 'storeback.login-logs', 'notifications.website'],
                ['staff', 'customers', 'hours', 'storeback/setting', 'emails/settings', 'login-logs', 'site-notifications'], ['settings', 'emails', 'announcements', 'orders', 'roles', 'permissions']],
        ];
    }

    /**
     * Opens every kind of page the person can reach from the dashboard, and checks that no link, button or form leads to
     * something they would be refused.
     *
     * @param  list<string>|string  $who
     * @param  list<string>  $open
     * @param  list<string>  $closed
     */
    #[DataProvider('people')]
    public function test_pages_only_offer_what_the_person_may_do(array|string $who, array $open, array $closed): void
    {
        $this->fillStore();
        $person = is_string($who) ? User::factory()->withRole($who)->create() : $this->person($who);
        $this->actingAs($person, 'admin');

        foreach ($open as $page) {
            $this->assertSame(200, $this->get('/portal/'.$page)->status(), $page);
        }
        foreach ($closed as $page) {
            $this->assertSame(403, $this->get('/portal/'.$page)->status(), $page);
        }

        $visited = [];
        $queue = [route('admin.dashboard')];
        while ($page = array_shift($queue)) {
            $response = $this->get($page);
            $this->assertContains($response->status(), [200, 302], $page);
            foreach ($response->isRedirect() ? [['GET', $response->headers->get('Location')]] : $this->offers($response) as [$method, $address]) {
                $route = $this->routeFor($method, $address);
                if (! $route) {
                    continue; // the website, or a part of the same page
                }
                $this->assertTrue($this->allows($person, $route), "{$page} offers {$method} {$address} ({$route->getName()})");
                if ($method === 'GET' && $route->getName() !== 'admin.notifications.open' && ($visited[$route->getName()] ?? 0) < 2 && ! in_array($address, $queue, true)
                    && ! str_ends_with($route->getName(), 'export') && ! str_ends_with($route->getName(), 'download') && $route->getName() !== 'admin.sms.balance') {
                    $visited[$route->getName()] = ($visited[$route->getName()] ?? 0) + 1;
                    $queue[] = $address;
                }
            }
        }
        foreach ($open as $page) {
            $name = $this->routeFor('GET', url('/portal/'.$page))->getName();
            $this->assertArrayHasKey($name, $visited, "Nothing on the pages leads to {$page}");
        }
    }

    public function test_staff_move_orders_along_but_do_not_change_or_cancel_them(): void
    {
        $order = $this->order();
        $this->actingAs(User::factory()->withRole(Role::STAFF)->create(), 'admin');

        $this->get("/portal/orders/{$order->order_number}")->assertOk()
            ->assertSee('Accept order')->assertSee('Add note')
            ->assertDontSee('data-edit-start', false)->assertDontSee('Cancel order')->assertDontSee('Refund')->assertDontSee('View profile')->assertDontSee('Total spent');
        $this->post("/portal/orders/{$order->order_number}/cancel", ['reason' => 'No'])->assertForbidden();
        $this->post("/portal/orders/{$order->order_number}/status", ['status' => 'being_packed'])->assertRedirect();
        $this->assertSame(OrderStatus::BeingPacked, $order->refresh()->order_status);
    }

    public function test_someone_who_only_looks_at_orders_gets_no_buttons(): void
    {
        $order = $this->order();
        $this->actingAs($this->person([PermissionCatalog::PORTAL, 'orders.view']), 'admin');

        $this->get('/portal/orders')->assertOk()->assertSee('#'.$order->order_number)
            ->assertDontSee('row-check', false)->assertDontSee('data-bulk', false)->assertDontSee('Accept');
        $this->get("/portal/orders/{$order->order_number}")->assertOk()
            ->assertDontSee('id="next-step"', false)->assertDontSee('note-form', false)->assertDontSee('Accept order');
        $this->postJson('/portal/orders/bulk/next-status', ['orders' => [$order->order_number => 'received']])->assertForbidden();
        $this->assertSame(OrderStatus::Received, $order->refresh()->order_status);
    }

    public function test_a_product_can_be_read_but_not_changed_without_the_edit_permission(): void
    {
        $item = ProductItem::factory()->create();
        $page = "/portal/products/{$item->product_family_id}";

        $this->actingAs(User::factory()->withRole(Role::STAFF)->create(), 'admin')->get($page)->assertOk()
            ->assertSee('<fieldset class="editable" disabled>', false)->assertDontSee('Save changes')->assertDontSee('Save this size')->assertDontSee('data-image-form', false);
        $this->get('/portal/products')->assertSee('View')->assertDontSee('> Edit', false);

        $this->actingAs(User::factory()->shopManager()->create(), 'admin')->get($page)->assertOk()
            ->assertDontSee('<fieldset class="editable" disabled>', false)->assertSee('Save changes')->assertSee('Save this size')->assertSee('data-image-form', false);
    }

    public function test_images_need_the_permission_of_what_they_belong_to(): void
    {
        $brand = Brand::factory()->create();
        $this->actingAs($this->person([PermissionCatalog::PORTAL, 'brands.view', 'products.edit']), 'admin')
            ->postJson("/portal/images/brand/{$brand->getKey()}/logo")->assertForbidden();
        $this->actingAs($this->person([PermissionCatalog::PORTAL, 'brands.view', 'brands.edit']), 'admin')
            ->postJson("/portal/images/brand/{$brand->getKey()}/logo")->assertJsonValidationErrors('images');
        $this->deleteJson("/portal/images/department/{$brand->getKey()}/image")->assertForbidden();
    }

    /** Three pages save to one address, so it asks for the permission of every option that is sent. */
    public function test_each_option_needs_the_permission_of_its_own_page(): void
    {
        $this->seed(OptionSeeder::class);
        $options = Option::pluck('option_id', 'option_key');
        $values = Option::pluck('option_value', 'option_key');
        $pages = ['storefront.hours' => 'store_holiday_dates', 'storefront.settings' => 'store_name', 'storeback.settings' => 'store_tax_rate'];
        $send = fn (string ...$keys) => $this->putJson('/portal/settings/options', ['options' => collect($keys)->mapWithKeys(fn ($key) => [$options[$key] => $values[$key]])->all()]);

        foreach (array_keys($pages) as $permission) {
            $this->actingAs($this->person([PermissionCatalog::PORTAL, $permission]), 'admin');
            foreach ($pages as $needed => $key) {
                $response = $send($key);
                $needed === $permission ? $this->assertNotSame(403, $response->status(), $key) : $response->assertForbidden();
            }
            $send(...array_values($pages))->assertForbidden(); // not even together with an own one
        }
        $this->actingAs($this->person([PermissionCatalog::PORTAL]), 'admin');
        $send('store_name')->assertForbidden();
    }

    public function test_the_dashboard_and_search_show_only_what_the_person_may_see(): void
    {
        $order = $this->order(['order_first_name' => 'Marlowe', 'user_id' => ($customer = User::factory()->create(['user_first_name' => 'Marlowe']))->id]);
        $open = fn (string ...$permissions) => $this->actingAs($this->person([PermissionCatalog::PORTAL, ...$permissions]), 'admin')->get('/portal/dashboard')->assertOk();
        $found = fn () => $this->getJson('/portal/search?q=Marlowe')->assertOk()->json('html');

        $open()->assertSee('Nothing to show here')->assertDontSee('data-header-search', false)->assertDontSee('data-kpi', false)->assertDontSee($order->order_number);
        $this->assertSame('', trim($found()));

        $open('orders.view')->assertSee('Recent orders')->assertSee('Order queue')->assertDontSee('data-kpi', false)->assertDontSee('POS sync')->assertSee('Search orders"', false);
        $this->assertStringContainsString((string) $order->order_number, $found());
        $this->assertStringNotContainsString("/portal/customers/{$customer->id}", $found());

        $open('customers.view')->assertDontSee('Recent orders')->assertSee('Search customers"', false)->assertSee('action="'.route('admin.customers.index').'"', false);
        $this->assertStringContainsString("/portal/customers/{$customer->id}", $found());
        $this->assertStringNotContainsString("/portal/orders/{$order->order_number}", $found());

        $open('reports.view')->assertSee('data-kpi-ranges', false)->assertDontSee('Recent orders')->assertDontSee('Needs attention');
        $open('products.view')->assertSee('Needs attention')->assertSee('POS sync')->assertDontSee('Online sales');
    }

    public function test_only_people_who_may_open_the_page_are_notified(): void
    {
        [$orders, $inquiries] = [$this->person([PermissionCatalog::PORTAL, 'orders.view']), $this->person([PermissionCatalog::PORTAL, 'event-inquiries.view'])];
        $super = User::factory()->superAdmin()->create();
        $types = app(NotificationTypes::class);
        foreach ([OrderNotificationType::Created, PartyInquiryNotificationType::Received] as $type) {
            $types->save($type, true, [Role::SUPER_ADMIN], [$orders->id, $inquiries->id]);
        }

        $this->assertEqualsCanonicalizing([$orders->id, $super->id], $types->recipients(OrderNotificationType::Created)->modelKeys());
        $this->assertEqualsCanonicalizing([$inquiries->id, $super->id], $types->recipients(PartyInquiryNotificationType::Received)->modelKeys());

        $orders->forceFill(['user_blocked_at' => now()])->save();
        $this->assertSame([$super->id], $types->recipients(OrderNotificationType::Created)->modelKeys());

        $admin = User::factory()->admin()->create();
        $this->assertEqualsCanonicalizing([$admin->id, $super->id], app(ClaimStaffRequests::class)->admins($orders)->modelKeys());
        Role::findByName(Role::ADMIN)->revokePermissionTo('delivery-claims.view');
        $this->assertSame([$super->id], app(ClaimStaffRequests::class)->admins($orders)->modelKeys());
    }

    /** @param  iterable<string>  $permissions */
    private function person(iterable $permissions): User
    {
        static $number = 0;
        $role = Role::create(['name' => 'test_role_'.++$number, 'label' => 'Test role '.$number]);
        $role->syncPermissions(collect($permissions)->all());

        return User::factory()->withRole($role->name)->create();
    }

    /** @param  array<string, mixed>  $values */
    private function order(array $values = []): Order
    {
        $order = Order::factory()->create($values);
        OrderItem::factory()->for($order)->create();

        return $order;
    }

    /** One of everything, so that every kind of page and row is drawn. */
    private function fillStore(): void
    {
        $this->seed(OptionSeeder::class);
        $customer = User::factory()->create();
        $department = Department::factory()->create();
        $category = Category::factory()->create(['department_id' => $department->getKey()]);
        $brand = Brand::factory()->create();
        $family = ProductFamily::factory()->create(['department_id' => $department->getKey(), 'category_id' => $category->getKey(), 'brand_id' => $brand->getKey()]);
        $item = ProductItem::factory()->create(['product_family_id' => $family->getKey()]);
        PosItem::factory()->create(['product_item_id' => $item->getKey()]);
        $item->tags()->attach(ProductTag::factory()->create());
        Coupon::factory()->create(['coupon_products' => (string) $item->getKey(), 'coupon_product_type' => $department->department_key]);
        ProductReview::factory()->create(['product_family_id' => $family->getKey(), 'user_id' => $customer->id]);

        foreach (OrderStatus::cases() as $status) {
            $order = $this->order(['order_status' => $status, 'user_id' => $customer->id]);
        }
        $order->items()->update(['product_item_id' => $item->getKey()]);
        app(DoorDashSettings::class)->save(true, DoorDashEnvironment::Production, ['production' => ['developer_id' => 'developer', 'key_id' => 'key-of-it', 'signing_secret' => 'c2lnbmluZy1zZWNyZXQtMDAwMQ']]);
        foreach ([DeliveryStatus::Requested, DeliveryStatus::Delivered] as $status) {
            $this->order(['order_status' => OrderStatus::ReadyForPickup, 'order_fulfilment' => 'delivery'])->deliveries()->create([
                'delivery_partner_id' => 1, 'delivery_environment' => 'production', 'delivery_external_delivery_id' => 'trip-'.$status->value, 'delivery_status' => $status,
                'delivery_fee_quoted' => 9.75, 'delivery_booked_at' => now(),
            ]);
        }
        app(DoorDashLogger::class)->write(DoorDashEnvironment::Production, DoorDashAction::Booking, DoorDashLogStatus::Success, 'Booked', $order->order_number, 'trip-delivered');
        EventEnquiry::factory()->create();
        DeliveryClaim::factory()->create(['user_id' => $customer->id, 'delivery_claim_order_number' => (string) $order->order_number]);
        StoreEventRsvp::factory()->for(StoreEvent::factory()->rsvp(), 'event')->create();
        StoreEvent::factory()->create(['store_event_status' => 'draft']);

        Storage::fake('local');
        $this->posImport(['sync_run_status' => 'partial', 'sync_run_seen_count' => 1]);
        $this->posImport(['sync_run_status' => 'running']);
        $this->posImport(['sync_run_status' => 'uploaded']);

        app(SmsSubscriptions::class)->subscribe('+16155550134', $customer->id, '203.0.113.7', 'Mozilla/5.0');
        SmsMessage::create(['sms_message_provider' => 'fake', 'sms_message_body' => 'Hi'])->recipients()
            ->create(['sms_message_recipient_phone' => '+16155550134', 'sms_message_recipient_status' => 'waiting']);
        $this->post('/login', ['email' => $customer->email, 'password' => 'password']); // a login log
        $this->post('/logout');
    }

    /** @param  array<string, mixed>  $values */
    private function posImport(array $values): void
    {
        Storage::disk('local')->put('items.csv', "Stock Code,UPC Full,Name,Size,Modifiers Price,Category Name,Qty On Hand,Do Not Show To Webstore\n1,,A,,1,WINE,1,0\n");
        SyncRun::create($values + ['sync_run_type' => 'csv', 'sync_run_file_name' => 'items.csv', 'sync_run_file_path' => 'items.csv', 'sync_run_file_rows' => 1, 'sync_run_started_at' => now()]);
    }

    /** @return Collection<int, \Illuminate\Routing\Route> */
    private function portalRoutes(): Collection
    {
        return collect(Route::getRoutes()->getRoutes())->filter(fn ($route) => str_starts_with($route->uri(), 'portal'))->values();
    }

    /** @return list<string> the permissions in the route's can: middleware */
    private function needs(\Illuminate\Routing\Route $route): array
    {
        return array_values(array_map(fn ($name) => substr($name, 4), array_filter($route->gatherMiddleware(), fn ($name) => is_string($name) && str_starts_with($name, 'can:'))));
    }

    private function visitRoute(\Illuminate\Routing\Route $route): TestResponse
    {
        $address = preg_replace('/\{[^}]+\}/', '1', $route->uri());

        return $this->call(collect($route->methods())->first(fn ($method) => $method !== 'HEAD'), '/'.$address);
    }

    private function allows(User $person, \Illuminate\Routing\Route $route): bool
    {
        if (str_starts_with($route->getName(), 'admin.images.')) {
            return $person->can(ImageOwners::permission($route->parameter('owner')));
        }

        return collect($this->needs($route))->every(fn ($name) => match ($name) {
            'manage-customer,user' => $person->can('customers.manage'),
            'edit-user,user' => $person->can('edit-user', User::findOrFail($route->parameter('user'))),
            default => $person->can($name),
        });
    }

    private function routeFor(string $method, string $address): ?\Illuminate\Routing\Route
    {
        $address = str_starts_with($address, '/') ? url($address) : $address;
        if (! str_starts_with($address, url('/portal'))) {
            return null;
        }

        return Route::getRoutes()->match(Request::create($address, $method));
    }

    /** Everything on the page that opens or sends something. @return list<array{string, string}> method and address */
    private function offers(TestResponse $response): array
    {
        $page = new DOMDocument;
        @$page->loadHTML('<?xml encoding="utf-8"?>'.$response->getContent());
        $offers = [];
        foreach ($page->getElementsByTagName('*') as $element) {
            /** @var DOMElement $element */
            if ($element->tagName === 'a' && $element->hasAttribute('href')) {
                $offers[] = ['GET', $element->getAttribute('href')];
            } elseif ($element->tagName === 'form' && $element->getAttribute('action') !== '') {
                $fields = $element->getElementsByTagName('fieldset')->item(0);
                if ($fields?->getAttribute('class') === 'editable' && $fields->hasAttribute('disabled')) {
                    continue; // only to read: no field and no button can be used
                }
                $method = strtoupper($element->getAttribute('method') ?: 'GET');
                foreach ($element->getElementsByTagName('input') as $input) {
                    if ($input->getAttribute('name') === '_method' && ! $input->hasAttribute('disabled')) {
                        $method = $input->getAttribute('value');
                    }
                }
                $offers[] = [$method, $element->getAttribute('action')];
            }
            if ($element->hasAttribute('formaction')) {
                $offers[] = ['POST', $element->getAttribute('formaction')];
            }
            foreach (['data-suggest-url', 'data-search'] as $name) {
                if ($element->hasAttribute($name)) {
                    $offers[] = ['GET', $element->getAttribute($name)];
                }
            }
        }

        return array_values(array_unique($offers, SORT_REGULAR));
    }
}
