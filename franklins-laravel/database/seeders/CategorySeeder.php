<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Department;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Top-level categories for Beer, Extras and Spirits. Wine and THC have no categories for now,
 * so their products are listed straight under the department. Reference data, keyed by
 * department + slug. Images are the existing local tiles and banners.
 */
class CategorySeeder extends Seeder
{
    /** department slug => [category name => short description] */
    public const CATEGORIES = [
        'beer' => [
            'IPA' => 'Hop-forward India pale ales, from hazy and juicy to crisp and bitter.',
            'Lager' => 'Clean, crisp, easy-drinking lagers.',
            'Ale' => 'Ales of every colour, from pale and amber to brown.',
            'Pilsner' => 'Light, crisp pilsners with a clean finish.',
            'Stout' => 'Dark, roasty stouts and porters.',
            'Wheat' => 'Wheat beers, witbiers and hefeweizens.',
            'Cider' => 'Hard ciders made from apples and other fruit.',
            'Hard Seltzer' => 'Light, fruit-flavoured hard seltzers.',
            'Kegs' => 'Kegs for parties and events.',
        ],
        'extras' => [
            'Mixers' => 'Tonic, ginger beer, cocktail mixers and more.',
            'Soda & Water' => 'Soft drinks, sparkling water and still water.',
            'Juice' => 'Juices for mixing and drinking.',
            'Bitters & Syrups' => 'Bitters, simple syrups and cocktail syrups.',
            'Ice' => 'Bagged ice to keep everything cold.',
            'Cups & Glassware' => 'Party cups and glassware.',
            'Gift Bags' => 'Bottle bags and gift bags.',
        ],
        'spirits' => [
            'Whiskey' => 'Bourbon, Tennessee whiskey, Scotch, rye and more.',
            'Vodka' => 'Plain and flavoured vodkas.',
            'Tequila' => 'Blanco, reposado and añejo tequilas.',
            'Mezcal' => 'Smoky, agave-based mezcals.',
            'Rum' => 'White, gold, dark and spiced rums.',
            'Gin' => 'London dry and contemporary gins.',
            'Brandy' => 'Brandy and cognac.',
            'Liqueur' => 'Cream, fruit, herbal and coffee liqueurs.',
            'Sake' => 'Japanese rice wine.',
        ],
    ];

    /** Banner per category: a matching photo where one exists, else the department photo. */
    private const BANNERS = [
        'whiskey' => 'assets/img/categories/whiskey.webp',
        'vodka' => 'assets/img/categories/vodka.webp',
        'tequila' => 'assets/img/categories/tequila.webp',
        'rum' => 'assets/img/categories/rum.webp',
        'gin' => 'assets/img/categories/gin.webp',
        'brandy' => 'assets/img/categories/brandy.webp',
        'liqueur' => 'assets/img/categories/liqueur.webp',
    ];

    private const DEPARTMENT_BANNERS = [
        'beer' => 'assets/img/categories/beer.webp',
        'extras' => 'assets/img/categories/extras.webp',
        'spirits' => 'assets/img/sections/spirits.webp',
    ];

    public function run(): void
    {
        DB::transaction(function () {
            foreach (self::CATEGORIES as $departmentSlug => $categories) {
                $department = Department::where('department_key', $departmentSlug)->firstOrFail();
                $sort = 0;

                foreach ($categories as $name => $short) {
                    $slug = self::slug($name);
                    $banner = self::BANNERS[$slug] ?? self::DEPARTMENT_BANNERS[$departmentSlug];

                    // By the key: staff can change the slug, and images they uploaded stay.
                    $category = Category::firstOrNew(
                        [
                            'department_id' => $department->department_id,
                            'parent_category_id' => null,
                            'category_key' => $slug,
                        ],
                        // Top-level category paths are the slug alone (the same rule as CategoryFactory).
                        ['category_slug' => $slug, 'category_path' => $slug],
                    );
                    $category->fill(
                        [
                            'category_name' => $name,
                            'category_sort_order' => $sort += 10,
                            'category_short_description' => $short,
                            'category_description' => $short.' Browse '.$name.' in our '.$department->department_name.' department.',
                            'category_meta_title' => $name.' | '.$department->department_name.' | Franklin\'s Wine and Spirits',
                            'category_meta_description' => $short,
                            'category_og_image' => $banner,
                        ] + array_filter([
                            'category_thumbnail' => "assets/img/tiles/{$departmentSlug}-{$slug}.svg",
                            'category_banner_img' => $banner,
                        ], fn (string $column) => ! str_starts_with((string) $category->{$column}, 'storage/'), ARRAY_FILTER_USE_KEY)
                    );
                    $category->save();
                }
            }
        });
    }

    /** "Soda & Water" => "soda-and-water", matching the existing tile file names. */
    public static function slug(string $name): string
    {
        return Str::slug(str_replace('&', 'and', $name));
    }
}
