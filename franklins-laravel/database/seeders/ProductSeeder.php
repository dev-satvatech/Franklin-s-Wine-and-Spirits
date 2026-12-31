<?php

namespace Database\Seeders;

use App\Enums\ProductStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Department;
use App\Models\PosItem;
use App\Models\ProductBarcode;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Services\Catalog\GtinNormalizer;
use Database\Seeders\Concerns\SeedsDummyData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Test catalogue: 6 products in each of the 25 categories, plus 6 uncategorised products
 * each in Wine and THC (162 product families).
 *
 * Every product is clearly marked as test data:
 *  - slugs start with "test-", descriptions start with "[Test data]";
 *  - barcodes use the GS1 restricted-circulation prefix "2", so they can never match a real UPC;
 *  - POS records use "DUMMY-" IDs, which also act as the item's SKU;
 *  - prices and stock are made up and exist only so pages and the cart can be tried out.
 *
 * Product names: a real product name is used only when it truly belongs to one of the seeded
 * brands. For those, facts such as ABV or ingredients are left empty instead of guessed. All
 * other products have made-up "Sample" names and no brand.
 *
 * Images and short descriptions are stored as product_family_meta (keys "image" and
 * "short_description") from before the images could be uploaded.
 */
class ProductSeeder extends Seeder
{
    use SeedsDummyData;

    /** Products per category, and per uncategorised department. */
    public const PER_GROUP = 6;

    /** Positions (1-based) in each group that get a second size, to show product variations. */
    public const VARIANT_POSITIONS = [3, 6];

    /**
     * Real flagship products of the seeded brands, by group (category slug, or department slug
     * for uncategorised groups). They take the first positions of their group.
     *
     * @var array<string, list<array{0: string, 1: string}>> group => [[brand slug, product name]]
     */
    public const BRANDED = [
        'lager' => [['heineken', 'Heineken Lager'], ['budweiser', 'Budweiser'], ['corona', 'Corona Extra']],
        'stout' => [['guinness', 'Guinness Draught']],
        'pilsner' => [['stella-artois', 'Stella Artois']],
        'mixers' => [['fever-tree', 'Fever-Tree Premium Indian Tonic Water'], ['schweppes', 'Schweppes Tonic Water']],
        'soda-and-water' => [['coca-cola', 'Coca-Cola'], ['red-bull', 'Red Bull Energy Drink'], ['san-pellegrino', 'S.Pellegrino Sparkling Natural Mineral Water']],
        'whiskey' => [['johnnie-walker', 'Johnnie Walker Black Label'], ['jack-daniels', 'Jack Daniel\'s Old No. 7']],
        'vodka' => [['absolut', 'Absolut Vodka']],
        'rum' => [['bacardi', 'Bacardi Superior']],
        'gin' => [['bombay-sapphire', 'Bombay Sapphire']],
        'wine' => [
            ['barefoot', 'Barefoot Cabernet Sauvignon'],
            ['yellow-tail', '[yellow tail] Shiraz'],
            ['josh-cellars', 'Josh Cellars Cabernet Sauvignon'],
            ['beringer', 'Beringer White Zinfandel'],
            ['robert-mondavi', 'Robert Mondavi Private Selection Cabernet Sauvignon'],
        ],
        // The THC brands' product names are not verified, so their products use the brand name and a test label.
        'thc' => [
            ['cann', 'Cann THC Beverage (Test Listing)'],
            ['wynk', 'Wynk THC Beverage (Test Listing)'],
            ['cycling-frog', 'Cycling Frog THC Beverage (Test Listing)'],
            ['brez', 'Brez THC Beverage (Test Listing)'],
            ['uncle-arnies', 'Uncle Arnie\'s THC Beverage (Test Listing)'],
        ],
    ];

    /**
     * How each kind of product is packed and priced in the test data.
     * image: local asset; volume/unit: one unit, in an approved unit (ml, l, oz; D039); pack: units per pack;
     * note: pack note for items not sold by volume; abv: [min, max] or null. A 15.5 gallon keg is 1,984 fl oz.
     */
    private const PROFILES = [
        'beer' => ['image' => 'assets/img/products/beer-400.webp', 'container' => 'can', 'volume' => 12, 'unit' => 'oz', 'pack' => 6, 'abv' => [4.2, 7.5], 'price' => 9.99, 'country' => 'US'],
        'kegs' => ['image' => 'assets/img/products/beer-400.webp', 'container' => 'keg', 'volume' => 1984, 'unit' => 'oz', 'pack' => 1, 'abv' => [4.2, 5.5], 'price' => 129.99, 'country' => 'US'],
        'cider' => ['image' => 'assets/img/products/beer-400.webp', 'container' => 'can', 'volume' => 12, 'unit' => 'oz', 'pack' => 6, 'abv' => [4.5, 6.9], 'price' => 10.99, 'country' => 'US'],
        'hard-seltzer' => ['image' => 'assets/img/products/beer-400.webp', 'container' => 'can', 'volume' => 12, 'unit' => 'oz', 'pack' => 12, 'abv' => [4.0, 5.0], 'price' => 17.99, 'country' => 'US'],
        'mixers' => ['image' => 'assets/img/products/tonic-400.webp', 'container' => 'bottle', 'volume' => 200, 'unit' => 'ml', 'pack' => 4, 'abv' => null, 'price' => 5.99, 'country' => 'US'],
        'soda-and-water' => ['image' => 'assets/img/products/soda-400.webp', 'container' => 'can', 'volume' => 12, 'unit' => 'oz', 'pack' => 12, 'abv' => null, 'price' => 7.99, 'country' => 'US'],
        'juice' => ['image' => 'assets/img/placeholders/extras.svg', 'container' => 'bottle', 'volume' => 1, 'unit' => 'l', 'pack' => 1, 'abv' => null, 'price' => 3.99, 'country' => 'US'],
        'bitters-and-syrups' => ['image' => 'assets/img/placeholders/extras.svg', 'container' => 'bottle', 'volume' => 200, 'unit' => 'ml', 'pack' => 1, 'abv' => null, 'price' => 8.99, 'country' => 'US'],
        'ice' => ['image' => 'assets/img/placeholders/extras.svg', 'container' => 'bag', 'volume' => null, 'unit' => null, 'note' => '10 lb bag', 'variant_note' => '20 lb bag', 'pack' => 1, 'abv' => null, 'price' => 3.49, 'country' => 'US'],
        'cups-and-glassware' => ['image' => 'assets/img/placeholders/extras.svg', 'container' => 'pack', 'volume' => null, 'unit' => null, 'pack' => 20, 'abv' => null, 'price' => 4.99, 'country' => 'US'],
        'gift-bags' => ['image' => 'assets/img/placeholders/extras.svg', 'container' => 'bag', 'volume' => null, 'unit' => null, 'pack' => 1, 'abv' => null, 'price' => 2.99, 'country' => 'US'],
        'whiskey' => ['image' => 'assets/img/products/bourbon-400.webp', 'container' => 'bottle', 'volume' => 750, 'unit' => 'ml', 'pack' => 1, 'abv' => [40, 50], 'price' => 34.99, 'country' => 'US'],
        'vodka' => ['image' => 'assets/img/products/vodka-400.webp', 'container' => 'bottle', 'volume' => 750, 'unit' => 'ml', 'pack' => 1, 'abv' => [37.5, 40], 'price' => 19.99, 'country' => 'US'],
        'tequila' => ['image' => 'assets/img/products/tequila-400.webp', 'container' => 'bottle', 'volume' => 750, 'unit' => 'ml', 'pack' => 1, 'abv' => [38, 40], 'price' => 39.99, 'country' => 'MX'],
        'mezcal' => ['image' => 'assets/img/products/tequila-400.webp', 'container' => 'bottle', 'volume' => 750, 'unit' => 'ml', 'pack' => 1, 'abv' => [40, 45], 'price' => 44.99, 'country' => 'MX'],
        'rum' => ['image' => 'assets/img/placeholders/spirits.svg', 'container' => 'bottle', 'volume' => 750, 'unit' => 'ml', 'pack' => 1, 'abv' => [35, 40], 'price' => 21.99, 'country' => 'US'],
        'gin' => ['image' => 'assets/img/placeholders/spirits.svg', 'container' => 'bottle', 'volume' => 750, 'unit' => 'ml', 'pack' => 1, 'abv' => [40, 47], 'price' => 27.99, 'country' => 'US'],
        'brandy' => ['image' => 'assets/img/placeholders/spirits.svg', 'container' => 'bottle', 'volume' => 750, 'unit' => 'ml', 'pack' => 1, 'abv' => [36, 40], 'price' => 29.99, 'country' => 'US'],
        'liqueur' => ['image' => 'assets/img/placeholders/spirits.svg', 'container' => 'bottle', 'volume' => 750, 'unit' => 'ml', 'pack' => 1, 'abv' => [15, 30], 'price' => 24.99, 'country' => 'US'],
        'sake' => ['image' => 'assets/img/placeholders/spirits.svg', 'container' => 'bottle', 'volume' => 720, 'unit' => 'ml', 'pack' => 1, 'abv' => [14, 16], 'price' => 22.99, 'country' => 'JP'],
        'wine' => ['image' => 'assets/img/products/red-wine-400.webp', 'container' => 'bottle', 'volume' => 750, 'unit' => 'ml', 'pack' => 1, 'abv' => [11.5, 14.5], 'price' => 14.99, 'country' => 'US'],
        'thc' => ['image' => 'assets/img/products/thc-400.webp', 'container' => 'can', 'volume' => 12, 'unit' => 'oz', 'pack' => 4, 'abv' => null, 'thc_mg' => 5, 'price' => 19.99, 'country' => 'US'],
    ];

    /**
     * Wine type and grape by position in the wine group, so the shop's Type and Varietal filters have
     * values to test with. Positions 1 to 5 are the real wines above, typed from their names; position 6
     * is the made-up sample, shown with the white wine photo.
     */
    private const WINE_TYPES = [
        1 => ['Red', 'Cabernet Sauvignon'],
        2 => ['Red', 'Shiraz'],
        3 => ['Red', 'Cabernet Sauvignon'],
        4 => ['Rosé', 'Zinfandel'],
        5 => ['Red', 'Cabernet Sauvignon'],
        6 => ['White', null],
    ];

    /** Made-up flavour words for the sample products' meta. */
    private const FLAVORS = ['Citrus', 'Vanilla', 'Caramel', 'Berry', 'Oak', 'Spice', 'Honey', 'Herbal', 'Tropical', 'Floral'];

    /** GTINs of the seeded test items (prefix 0020), in seeding order. Used by the coupon and tag seeders. */
    public static function testGtins(): array
    {
        return ProductItem::where('product_item_gtin', 'like', '0020%')
            ->orderBy('product_item_gtin')
            ->pluck('product_item_gtin')
            ->all();
    }

    public function run(GtinNormalizer $gtin): void
    {
        if (! $this->guardDummyData()) {
            return;
        }

        $departments = Department::pluck('department_id', 'department_key');
        $brands = Brand::pluck('brand_id', 'brand_slug');

        DB::transaction(function () use ($gtin, $departments, $brands) {
            $sequence = 0; // running number for barcodes and POS IDs, stable between runs

            foreach ($this->groups() as $group) {
                for ($position = 1; $position <= self::PER_GROUP; $position++) {
                    $branded = self::BRANDED[$group['slug']][$position - 1] ?? null;
                    $sizes = in_array($position, self::VARIANT_POSITIONS, true) ? 2 : 1;

                    $family = $this->seedFamily($group, $position, $branded, $departments, $brands);

                    for ($size = 1; $size <= $sizes; $size++) {
                        $this->seedItem($gtin, ++$sequence, $family, $group, $position, $size, $branded !== null);
                    }
                }
            }
        });
    }

    /**
     * The groups products are seeded into, in a fixed order: every category, then the
     * uncategorised departments.
     *
     * @return list<array{slug: string, label: string, department: string, category_id: int|null, profile: string}>
     */
    private function groups(): array
    {
        $groups = [];

        foreach (CategorySeeder::CATEGORIES as $departmentSlug => $categories) {
            foreach (array_keys($categories) as $name) {
                $slug = CategorySeeder::slug($name);
                $category = Category::where('category_key', $slug)->whereNull('parent_category_id')->firstOrFail();

                $groups[] = [
                    'slug' => $slug,
                    'label' => $name,
                    'department' => $departmentSlug,
                    'category_id' => $category->category_id,
                    'profile' => array_key_exists($slug, self::PROFILES) ? $slug : $departmentSlug,
                ];
            }
        }

        foreach (['wine' => 'Wine', 'thc' => 'THC Beverage'] as $departmentSlug => $label) {
            $groups[] = ['slug' => $departmentSlug, 'label' => $label, 'department' => $departmentSlug, 'category_id' => null, 'profile' => $departmentSlug];
        }

        return $groups;
    }

    private function seedFamily(array $group, int $position, ?array $branded, $departments, $brands): ProductFamily
    {
        $name = $branded[1] ?? sprintf('Sample %s %02d', $group['label'], $position);
        $slug = 'test-'.Str::slug($group['slug'].'-'.$position.'-'.$name);
        $description = self::DUMMY_NOTE.' Dummy product for development and testing. Not a real listing; price and stock are made up.';

        $profile = self::PROFILES[$group['profile']];
        $abv = $branded === null && $profile['abv']
            ? round($profile['abv'][0] + ($profile['abv'][1] - $profile['abv'][0]) * (($position - 1) / (self::PER_GROUP - 1)), 1)
            : null;

        $family = ProductFamily::updateOrCreate(
            ['product_family_slug' => $slug],
            [
                'department_id' => $departments[$group['department']],
                'category_id' => $group['category_id'],
                'brand_id' => $branded ? $brands[$branded[0]] : null,
                'product_family_name' => $name,
                'product_family_description' => $description,
                // Tasting notes are left empty for real products rather than guessed.
                'product_family_tasting_notes' => $branded ? null : self::DUMMY_NOTE.' Sample tasting notes.',
                'product_family_abv' => $abv,
                'product_family_thc_mg' => $branded ? null : ($profile['thc_mg'] ?? null),
                'product_family_country' => $branded ? null : $profile['country'],
                ...$this->beerDetails($group, $position, $branded !== null),
                'product_family_subtype' => $group['profile'] === 'wine' ? (self::WINE_TYPES[$position][0] ?? null) : null,
                'product_family_varietal' => $group['profile'] === 'wine' ? (self::WINE_TYPES[$position][1] ?? null) : null,
                'product_family_status' => ProductStatus::Published,
                'product_family_meta_title' => $name.' (Test data)',
                'product_family_meta_description' => $description,
                'product_family_og_image' => $this->image($group, $position),
            ],
        );
        $this->seedMeta($family, $group, $position, $profile, $abv, $branded !== null);

        return $family;
    }

    private function seedItem(GtinNormalizer $gtin, int $sequence, ProductFamily $family, array $group, int $position, int $size, bool $branded): void
    {
        $profile = self::PROFILES[$group['profile']];
        $code = $this->dummyUpc($gtin, $sequence);
        $gtin14 = $gtin->normalize($code);

        // The second size is a bigger pack, or a bigger bottle for single bottles.
        $note = $size === 2 ? ($profile['variant_note'] ?? null) : ($profile['note'] ?? null);
        $pack = $profile['pack'];
        $volume = $profile['volume'];
        if ($size === 2) {
            if ($pack > 1) {
                $pack *= 2;
            } elseif ($volume !== null) {
                $volume = $profile['unit'] === 'ml' ? ($group['department'] === 'wine' ? 1500 : 1750) : $volume * 2;
            }
        }

        $sizeLabel = $this->sizeLabel($volume, $profile['unit'], $pack) ?: (string) $note;
        $title = trim($family->product_family_name.' '.$sizeLabel);

        $item = ProductItem::updateOrCreate(
            ['product_item_gtin' => $gtin14],
            [
                'product_family_id' => $family->product_family_id,
                'product_item_volume' => $volume !== null && $pack > 1 ? $volume * $pack : $volume,
                'product_item_volume_unit' => $profile['unit'],
                'product_item_single_volume' => $pack > 1 ? $volume : null,
                'product_item_single_volume_unit' => $pack > 1 ? $profile['unit'] : null,
                'product_item_pack_count' => $pack,
                'product_item_pack_note' => $pack > 1 ? "{$pack}-pack" : $note,
                'product_item_container' => $profile['container'],
                'product_item_status' => ProductStatus::Published,
                'product_item_sort_order' => $size * 10,
            ],
        );

        ProductBarcode::updateOrCreate(
            ['product_barcode_gtin14' => $gtin14],
            [
                'product_item_id' => $item->product_item_id,
                'product_barcode_code_raw' => $code,
                'product_barcode_kind' => 'unit',
                'product_barcode_source' => 'seeder',
            ],
        );

        // Made-up POS record so price and stock exist. Every 6th item is on sale; position 5 is out of stock.
        $price = round($profile['price'] * ($size === 2 ? 1.8 : 1) + ($position - 1), 2);
        PosItem::updateOrCreate(
            ['pos_item_bottlepos_id' => sprintf('DUMMY-%06d', $sequence)],
            [
                'product_item_id' => $item->product_item_id,
                'pos_item_name' => Str::limit(strtoupper($title), 250, ''),
                'pos_item_department' => strtoupper($group['department']),
                'pos_item_price' => $price,
                'pos_item_sale_price' => $sequence % 6 === 0 ? round($price * 0.9, 2) : null,
                'pos_item_qty_on_hand' => $position === 5 ? 0 : 12 + ($sequence % 37),
                'pos_item_is_active' => true,
                'pos_item_last_seen_at' => null,
                'pos_item_missed_syncs' => 0,
                'pos_item_row_hash' => null,
            ],
        );

        $family->addMeta('packaging', trim(ucfirst($profile['container']).' '.$sizeLabel)); // one for each size
    }

    /**
     * Made-up style, origin, brewery, state and bitterness for the sample beers, so every row of the product
     * page's Details panel can be tried out. Nothing is guessed for real products.
     *
     * @return array<string, mixed>
     */
    private function beerDetails(array $group, int $position, bool $branded): array
    {
        $sample = $group['department'] === 'beer' && ! $branded;

        return [
            'product_family_style' => $sample ? $group['label'] : null,
            'product_family_origin' => $sample ? 'Craft' : null,
            'product_family_brewery' => $sample ? sprintf('Sample Brewery %02d', $position) : null,
            'product_family_state' => $sample ? 'Tennessee' : null,
            'product_family_ibu' => $sample ? 10 + $position * 5 : null,
        ];
    }

    /** Meta is rebuilt on every run, so it never piles up; only this seeder's test products are touched. */
    private function seedMeta(ProductFamily $family, array $group, int $position, array $profile, ?float $abv, bool $branded): void
    {
        $family->meta()->delete();

        $family->addMeta('image', $this->image($group, $position));
        $family->addMeta('short_description', self::DUMMY_NOTE.' Dummy '.strtolower($group['label']).' for testing.');

        // Real products only get the fields above; nothing about the real product is guessed.
        if ($branded) {
            return;
        }

        if ($abv !== null) {
            $family->addMeta('abv', $abv);
        }
        $family->addMeta('country', $profile['country']);

        // Repeated key: some products carry two flavour values.
        $family->addMeta('flavor', self::FLAVORS[($position - 1) % count(self::FLAVORS)]);
        if ($position % 2 === 0) {
            $family->addMeta('flavor', self::FLAVORS[$position % count(self::FLAVORS)]);
        }

        $family->addMeta('ingredients', [self::DUMMY_NOTE, 'Sample ingredient A', 'Sample ingredient B']);
        $family->addMeta('tasting_notes', self::DUMMY_NOTE.' Sample tasting notes.');
        $family->addMeta('serving_suggestion', self::DUMMY_NOTE.' Sample serving suggestion.');
    }

    private function image(array $group, int $position): string
    {
        // Wine alternates between the red and white bottle photos.
        if ($group['profile'] === 'wine' && $position % 2 === 0) {
            return 'assets/img/products/white-wine-400.webp';
        }

        return self::PROFILES[$group['profile']]['image'];
    }

    /**
     * A 12-digit test UPC: GS1 prefix "20" (restricted circulation, never issued to real
     * products), a 9-digit running number and a valid check digit.
     */
    private function dummyUpc(GtinNormalizer $gtin, int $sequence): string
    {
        $body = '20'.str_pad((string) $sequence, 9, '0', STR_PAD_LEFT);

        return $body.$gtin->checkDigit($body);
    }

    private function sizeLabel(int|float|null $volume, ?string $unit, int $pack): string
    {
        $parts = [];
        if ($pack > 1) {
            $parts[] = "{$pack}pk";
        }
        if ($volume !== null) {
            $parts[] = rtrim(rtrim(number_format($volume, 1, '.', ''), '0'), '.').($unit === 'l' ? 'L' : $unit);
        }

        return implode(' ', $parts);
    }
}
