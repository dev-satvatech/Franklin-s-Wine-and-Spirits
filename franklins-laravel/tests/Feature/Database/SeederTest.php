<?php

namespace Tests\Feature\Database;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Department;
use App\Models\Option;
use App\Models\PosItem;
use App\Models\ProductBarcode;
use App\Models\ProductFamily;
use App\Models\ProductFamilyMeta;
use App\Models\ProductItem;
use App\Models\ProductTag;
use App\Models\Role;
use App\Models\User;
use App\Models\UserAddress;
use App\Services\Catalog\GtinNormalizer;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    /** Record counts after a full seed. */
    private function counts(): array
    {
        return [
            'departments' => Department::count(),
            'categories' => Category::count(),
            'brands' => Brand::count(),
            'product_tags' => ProductTag::count(),
            'product_families' => ProductFamily::count(),
            'product_items' => ProductItem::count(),
            'product_barcodes' => ProductBarcode::count(),
            'product_family_meta' => ProductFamilyMeta::count(),
            'pos_items' => PosItem::count(),
            'product_tag_map' => DB::table('product_tag_map')->count(),
            'coupons' => Coupon::count(),
            'users' => User::count(),
            'user_addresses' => UserAddress::count(),
            'options' => Option::count(),
        ];
    }

    public function test_full_seed_creates_the_expected_records(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame([
            'departments' => 5,
            'categories' => 25,
            'brands' => 25,
            'product_tags' => 5,
            'product_families' => 162,
            'product_items' => 216,
            'product_barcodes' => 216,
            'product_family_meta' => 1397,
            'pos_items' => 216,
            'product_tag_map' => 186,
            'coupons' => 8,
            'users' => 8,
            'user_addresses' => 8,
            'options' => 53,
        ], $this->counts());
    }

    public function test_running_the_seeders_again_creates_no_duplicates(): void
    {
        $this->seed(DatabaseSeeder::class);
        $first = $this->counts();

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($first, $this->counts());
    }

    public function test_categories_belong_to_the_right_departments(): void
    {
        $this->seed(DatabaseSeeder::class);

        $perDepartment = Department::withCount('categories')->pluck('categories_count', 'department_slug')->all();
        $this->assertSame(['wine' => 0, 'spirits' => 9, 'beer' => 9, 'thc' => 0, 'extras' => 7], $perDepartment);

        foreach (Category::all() as $category) {
            $this->assertFileExists(public_path($category->category_thumbnail));
            $this->assertFileExists(public_path($category->category_banner_img));
        }
    }

    public function test_products_cover_every_category_and_the_uncategorised_departments(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (Category::all() as $category) {
            $this->assertSame(6, $category->productFamilies()->count(), $category->category_slug);
        }

        $uncategorised = ProductFamily::whereNull('category_id')->with('department')->get();
        $this->assertCount(12, $uncategorised);
        $this->assertSame(['thc' => 6, 'wine' => 6], $uncategorised->countBy(fn ($f) => $f->department->department_slug)->sortKeys()->all());
    }

    public function test_products_are_marked_as_test_data_with_safe_barcodes_and_local_images(): void
    {
        $this->seed(DatabaseSeeder::class);
        $gtin = new GtinNormalizer;

        foreach (ProductFamily::all() as $family) {
            $this->assertStringStartsWith('test-', $family->product_family_slug);
            $this->assertStringStartsWith('[Test data]', $family->product_family_description);
        }

        foreach (ProductBarcode::all() as $barcode) {
            // Restricted-circulation prefix: can never be a real product's UPC.
            $this->assertStringStartsWith('20', $barcode->product_barcode_code_raw);
            $this->assertTrue($gtin->hasValidCheckDigit($barcode->product_barcode_gtin14));
        }

        $this->assertSame(0, PosItem::where('pos_item_bottlepos_id', 'not like', 'DUMMY-%')->count());

        foreach (ProductFamilyMeta::where('product_family_meta_key', 'image')->get() as $meta) {
            $this->assertFileExists(public_path($meta->product_family_meta_value));
        }
    }

    public function test_real_brand_products_get_no_guessed_facts(): void
    {
        $this->seed(DatabaseSeeder::class);

        $guinness = ProductFamily::where('product_family_name', 'Guinness Draught')->firstOrFail();
        $this->assertSame('guinness', $guinness->brand->brand_slug);
        $this->assertNull($guinness->product_family_tasting_notes);

        $item = $guinness->items()->firstOrFail();
        $this->assertNull($item->family->product_family_abv);
        $this->assertSame([], $item->family->metaValues('ingredients'));

        $this->assertNull(Brand::where('brand_slug', 'wynk')->value('brand_since'));
        $this->assertSame(0, Brand::whereNotNull('brand_license')->count());
    }

    public function test_some_products_have_repeated_meta_keys_and_several_tags(): void
    {
        $this->seed(DatabaseSeeder::class);

        $repeated = ProductFamilyMeta::select('product_family_id')
            ->where('product_family_meta_key', 'flavor')
            ->groupBy('product_family_id')
            ->havingRaw('count(*) > 1')
            ->count();
        $this->assertGreaterThan(0, $repeated);

        $withThreeTags = ProductItem::has('tags', '>=', 3)->count();
        $this->assertGreaterThan(0, $withThreeTags);
    }

    public function test_users_have_roles_hashed_passwords_and_address_scenarios(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(['super_admin' => 1, 'admin' => 1, 'shop_manager' => 1, 'staff' => 1, 'customer' => 8], Role::withCount('users')->orderBy('id')->pluck('users_count', 'name')->all());

        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $this->assertNotSame('password', $admin->password);
        $this->assertTrue(Hash::check('password', $admin->password));

        $olivia = User::where('email', 'olivia.brooks@example.com')->firstOrFail();
        $this->assertSame(4, $olivia->addresses()->count());
        $this->assertSame(1, $olivia->addresses()->where('user_address_type', 1)->where('user_address_is_default', true)->count());

        $this->assertSame(0, User::where('email', 'michael.turner@example.com')->firstOrFail()->addresses()->count());
    }

    public function test_coupons_cover_active_inactive_and_expired(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame([1 => 6, 2 => 1, 3 => 1], Coupon::all()->countBy(fn ($c) => $c->coupon_status->value)->sortKeys()->all());
        $this->assertCount(3, Coupon::where('coupon_code', 'TESTPRODUCTS')->firstOrFail()->productList());
    }

    public function test_options_are_seeded_but_do_not_enable_caching(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame('3961 Lebanon Road', Option::where('option_key', 'store_address_line_1')->value('option_value'));
        $this->assertSame('22:00', Option::where('option_key', 'store_opening_hours')->firstOrFail()->option_value['friday']['close']);
        $this->assertFalse(config('features.cache'));
    }

    public function test_option_seeder_never_overwrites_a_changed_setting(): void
    {
        $this->seed(DatabaseSeeder::class);
        Option::where('option_key', 'store_phone')->update(['option_value' => json_encode('+1-615-000-0000')]);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame('+1-615-000-0000', Option::where('option_key', 'store_phone')->value('option_value'));
    }

    public function test_dummy_data_is_skipped_in_production_unless_forced(): void
    {
        $this->app['env'] = 'production';
        config(['seeding.dummy_data' => null]);

        // --force: in production db:seed otherwise stops to ask for confirmation.
        $this->artisan('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true])->assertSuccessful();

        $this->assertSame(5, Department::count());
        $this->assertSame(25, Brand::count());
        $this->assertSame(0, ProductFamily::count());
        $this->assertSame(0, User::count());
        $this->assertSame(0, Coupon::count());

        config(['seeding.dummy_data' => 'true']);
        $this->artisan('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true])->assertSuccessful();
        $this->assertSame(162, ProductFamily::count());
    }
}
