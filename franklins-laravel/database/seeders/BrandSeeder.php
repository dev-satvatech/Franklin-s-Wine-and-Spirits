<?php

namespace Database\Seeders;

use App\Models\Brand;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * 25 real brands, five per department. Only widely documented facts are filled in
 * (founding year, origin, official website). Anything not verified is left empty
 * rather than guessed, and licence details are never filled in. Logos and banners
 * use the local department placeholders until approved brand artwork is supplied; a real logo
 * already saved on a brand is kept when this seeder runs again.
 */
class BrandSeeder extends Seeder
{
    /** slug => [name, department slug, since, website, short description] */
    public const BRANDS = [
        // Beer
        'heineken' => ['Heineken', 'beer', 1864, 'https://www.heineken.com', 'Dutch lager brand, founded by Gerard Adriaan Heineken in Amsterdam in 1864.'],
        'budweiser' => ['Budweiser', 'beer', 1876, 'https://www.budweiser.com', 'American lager introduced by Adolphus Busch in St. Louis, Missouri, in 1876.'],
        'corona' => ['Corona', 'beer', 1925, null, 'Mexican lager first brewed by Cervecería Modelo in Mexico City in 1925.'],
        'guinness' => ['Guinness', 'beer', 1759, 'https://www.guinness.com', 'Irish stout brand, founded by Arthur Guinness at St. James\'s Gate, Dublin, in 1759.'],
        'stella-artois' => ['Stella Artois', 'beer', 1926, 'https://www.stellaartois.com', 'Belgian pilsner from Leuven, first brewed as a Christmas beer in 1926.'],
        // Wine
        'barefoot' => ['Barefoot', 'wine', null, 'https://www.barefootwine.com', 'California wine brand owned by E. & J. Gallo Winery.'],
        'yellow-tail' => ['[yellow tail]', 'wine', 2001, 'https://www.yellowtailwine.com', 'Australian wine brand from Casella Family Brands in Yenda, New South Wales, launched in 2001.'],
        'josh-cellars' => ['Josh Cellars', 'wine', 2007, 'https://www.joshcellars.com', 'California wine brand founded by Joseph Carr in 2007 and named after his father.'],
        'beringer' => ['Beringer', 'wine', 1876, 'https://www.beringer.com', 'Napa Valley winery founded by Jacob and Frederick Beringer in St. Helena, California, in 1876.'],
        'robert-mondavi' => ['Robert Mondavi', 'wine', 1966, null, 'Napa Valley winery founded by Robert Mondavi in Oakville, California, in 1966.'],
        // THC (only the brand name and category are recorded; details wait for verified information)
        'cann' => ['Cann', 'thc', 2019, 'https://www.drinkcann.com', 'Cannabis-infused social tonic brand, launched in 2019.'],
        'wynk' => ['Wynk', 'thc', null, null, 'Brand of hemp-derived THC beverages.'],
        'cycling-frog' => ['Cycling Frog', 'thc', null, null, 'Brand of hemp-derived THC beverages.'],
        'brez' => ['Brez', 'thc', null, null, 'Brand of hemp-derived cannabinoid beverages.'],
        'uncle-arnies' => ['Uncle Arnie\'s', 'thc', null, null, 'Brand of cannabis-infused beverages.'],
        // Extras
        'fever-tree' => ['Fever-Tree', 'extras', 2005, 'https://www.fever-tree.com', 'British premium mixer brand founded by Charles Rolls and Tim Warrillow in 2005.'],
        'schweppes' => ['Schweppes', 'extras', 1783, null, 'Mixer and soft drink brand, founded by Johann Jacob Schweppe in Geneva in 1783.'],
        'coca-cola' => ['Coca-Cola', 'extras', 1886, 'https://www.coca-cola.com', 'Soft drink created by John Pemberton in Atlanta, Georgia, in 1886.'],
        'red-bull' => ['Red Bull', 'extras', 1987, 'https://www.redbull.com', 'Austrian energy drink brand, launched in 1987.'],
        'san-pellegrino' => ['S.Pellegrino', 'extras', 1899, 'https://www.sanpellegrino.com', 'Italian sparkling mineral water from San Pellegrino Terme, bottled since 1899.'],
        // Spirits
        'johnnie-walker' => ['Johnnie Walker', 'spirits', 1820, 'https://www.johnniewalker.com', 'Scotch whisky brand that traces its roots to John Walker\'s grocery in Kilmarnock, Scotland, in 1820.'],
        'jack-daniels' => ['Jack Daniel\'s', 'spirits', 1866, 'https://www.jackdaniels.com', 'Tennessee whiskey distilled in Lynchburg, Tennessee, since 1866.'],
        'absolut' => ['Absolut', 'spirits', 1979, 'https://www.absolut.com', 'Swedish vodka made in Åhus, launched in 1979.'],
        'bacardi' => ['Bacardi', 'spirits', 1862, 'https://www.bacardi.com', 'Rum brand founded by Facundo Bacardí Massó in Santiago de Cuba in 1862.'],
        'bombay-sapphire' => ['Bombay Sapphire', 'spirits', 1987, 'https://www.bombaysapphire.com', 'London dry gin launched in 1987 and distilled at Laverstoke Mill, England.'],
    ];

    private const BANNERS = [
        'beer' => 'assets/img/sections/beer.webp',
        'wine' => 'assets/img/sections/wine.webp',
        'thc' => 'assets/img/sections/thc.webp',
        'extras' => 'assets/img/sections/gift-party.webp',
        'spirits' => 'assets/img/sections/spirits.webp',
    ];

    public function run(): void
    {
        DB::transaction(function () {
            $logos = Brand::whereNotNull('brand_logo_img')
                ->where('brand_logo_img', '!=', '')
                ->where('brand_logo_img', 'not like', 'assets/img/placeholders/%')
                ->pluck('brand_logo_img', 'brand_slug');

            foreach (self::BRANDS as $slug => [$name, $department, $since, $website, $short]) {
                Brand::updateOrCreate(
                    ['brand_slug' => $slug],
                    [
                        'brand_name' => $name,
                        'brand_since' => $since,
                        'brand_website' => $website,
                        'brand_short_description' => $short,
                        'brand_description' => $short,
                        'brand_logo_img' => $logos[$slug] ?? "assets/img/placeholders/{$department}.svg",
                        'brand_banner_img' => self::BANNERS[$department],
                        'brand_license' => null,
                        'brand_meta_title' => $name.' | Franklin\'s Wine and Spirits',
                        'brand_meta_description' => $short,
                        'brand_og_image' => self::BANNERS[$department],
                    ],
                );
            }
        });
    }
}
