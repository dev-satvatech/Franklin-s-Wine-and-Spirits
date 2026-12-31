<?php

/*
|--------------------------------------------------------------------------
| Shop listings (department and category pages)
|--------------------------------------------------------------------------
|
| One listing template (resources/views/frontend/shop/listing.blade.php)
| renders every department and category. Departments, categories, products,
| prices, stock, filter values and counts come from the database
| (App\Services\Catalog\ShopQuery). This file only says how each page is
| set up: which filters it shows, its pills and its wording.
|
| Query names follow the static site's forms (docs/discovery.md section 6).
| Multi-select filters repeat the name: ?varietal=Merlot&varietal=Malbec.
|
*/

return [
    'per_page' => 24,

    // Our Deals (/deals): three rows of 5 on desktop.
    'deals_per_page' => 15,

    /*
    | Collections (D052, owner decision 2026-12-21): staff choose the products by tagging them.
    | /collections/{slug} lists every product with the tag; the home page tabs show the first few.
    */
    'collections' => [
        'featured' => ['tag' => 'featured', 'title' => 'Featured', 'description' => "Featured wine, spirits and beer at Franklin's Wine and Spirits in Lebanon, TN."],
        'best-sellers' => ['tag' => 'best-seller', 'title' => 'Best Sellers', 'description' => "Best-selling wine, spirits and beer at Franklin's Wine and Spirits in Lebanon, TN."],
        // Also the header's "New Arrivals" page at /new-arrivals, newest first unless the shopper sorts.
        'new-arrivals' => ['tag' => 'new-arrival', 'title' => 'New Arrivals', 'path' => '/new-arrivals', 'sort' => 'newest', 'description' => "New wine, spirits and beer at Franklin's Wine and Spirits in Lebanon, TN."],
    ],

    /*
    | Header pages that use the collection template without being a home page tab.
    | "On Sale" (/on-sale): sizes with a BottlePOS sale price below the regular price, no tag needed.
    */
    'pages' => [
        'on-sale' => ['on_sale' => true, 'title' => 'On Sale', 'path' => '/on-sale', 'description' => "Wine, spirits and beer on sale at Franklin's Wine and Spirits in Lebanon, TN."],
    ],

    // /shop: every department's products on one listing.
    'all' => ['title' => 'Shop all', 'description' => "Shop wine, spirits, beer and more at Franklin's Wine and Spirits in Lebanon, TN."],

    // Filters on pages that mix departments: collections, brand pages and search results.
    'mixed_filters' => ['subtype', 'brands', 'country', 'size', 'price_range'],

    // Home page: products per tab (one row of 5, as in the design), products in "Order again" and brands in
    // "Shop by brand" (6 tiles).
    'home_tab_limit' => 5,
    'home_order_again_limit' => 3,
    'home_brand_limit' => 6,

    // Live search suggestions under the header search box.
    'suggestion_limit' => 6,

    // "Best sellers" is left out until there are real orders to rank by (D047).
    'sort_options' => [
        ['featured', 'Featured'],
        ['price-asc', 'Price: low to high'],
        ['price-desc', 'Price: high to low'],
        ['name-asc', 'Name: A to Z'],
        ['name-desc', 'Name: Z to A'],
        ['newest', 'Newest'],
    ],

    'filter_visible_options' => 5,

    // Every filter the shop knows. Which ones a page shows is set per department below.
    'filters' => [
        'subtype' => ['name' => 'Type', 'open' => true],
        'varietal' => ['name' => 'Varietal', 'open' => true],
        // Origin (product_family_origin: Domestic, Imported, Craft); the design's address name for it is "style".
        'style' => ['name' => 'Origin', 'open' => true],
        'brands' => ['name' => 'Brand', 'open' => false, 'search' => true],
        'country' => ['name' => 'Country', 'open' => false],
        'state' => ['name' => 'State', 'open' => false],
        'region' => ['name' => 'Region', 'open' => false],
        'size' => ['name' => 'Size', 'open' => false],
        'pack' => ['name' => 'Pack size', 'open' => false],
        'strength' => ['name' => 'Strength', 'open' => true],
        'age' => ['name' => 'Age', 'open' => false],
        'price_range' => ['name' => 'Price', 'open' => true, 'price' => true],
        'content' => ['name' => 'Alcohol (ABV)', 'open' => false],
    ],

    // Price range filter: label => [minimum (inclusive), maximum (exclusive) or null].
    'price_ranges' => [
        'Under $15' => [0, 15],
        '$15 to $30' => [15, 30],
        '$30 to $60' => [30, 60],
        '$60 to $100' => [60, 100],
        '$100 or more' => [100, null],
    ],

    /*
    | Per department. "pills": 'categories' shows the department's categories as pills; a list shows
    | those links instead (wine has no categories, so its style pills set the Type filter, D047).
    | "category_filters" overrides the filter list on one category page.
    */
    'departments' => [
        'wine' => [
            'count_noun' => ['wine', 'wines'],
            'pills_title' => 'Shop by style',
            'pills' => [
                ['label' => 'Red', 'query' => ['subtype' => 'Red'], 'image' => 'assets/img/tiles/wine-red.svg'],
                ['label' => 'White', 'query' => ['subtype' => 'White'], 'image' => 'assets/img/tiles/wine-white.svg'],
                ['label' => 'Rosé', 'query' => ['subtype' => 'Rosé'], 'image' => 'assets/img/tiles/wine-rose.svg'],
                ['label' => 'Sparkling', 'query' => ['subtype' => 'Sparkling'], 'image' => 'assets/img/tiles/wine-sparkling.svg'],
                ['label' => 'Blend', 'query' => ['subtype' => 'Blend'], 'image' => 'assets/img/tiles/wine-blend.svg'],
                ['label' => 'Dessert', 'query' => ['subtype' => 'Dessert'], 'image' => 'assets/img/tiles/wine-dessert.svg'],
                ['label' => 'Port & Fortified', 'query' => ['subtype' => 'Port & Fortified'], 'image' => 'assets/img/tiles/wine-port-and-fortified.svg'],
                ['label' => 'Organic', 'query' => ['subtype' => 'Organic'], 'image' => 'assets/img/tiles/wine-organic.svg'],
            ],
            'filters' => ['subtype', 'varietal', 'brands', 'country', 'state', 'region', 'size', 'price_range', 'content'],
        ],
        'spirits' => [
            'count_noun' => ['spirit', 'spirits'],
            'pills_title' => 'Shop by type',
            'pills' => 'categories',
            'filters' => ['subtype', 'brands', 'country', 'size', 'price_range', 'content'],
            'category_filters' => [
                'whiskey' => ['subtype', 'brands', 'country', 'state', 'region', 'size', 'price_range', 'age', 'content'],
            ],
        ],
        'beer' => [
            'count_noun' => ['beer', 'beers'],
            'pills_title' => 'Shop by style',
            'pills' => 'categories',
            'filters' => ['subtype', 'style', 'brands', 'pack', 'price_range'],
        ],
        'thc' => [
            'count_noun' => ['product', 'products'],
            'pills_title' => 'Shop by strength',
            'pills' => [
                ['label' => '5 mg', 'query' => ['strength' => '5mg'], 'image' => null],
                ['label' => '10 mg', 'query' => ['strength' => '10mg'], 'image' => null],
                ['label' => '20 mg', 'query' => ['strength' => '20mg'], 'image' => null],
                ['label' => '50 mg', 'query' => ['strength' => '50mg'], 'image' => null],
            ],
            'filters' => ['brands', 'strength', 'price_range'],
        ],
        'extras' => [
            'count_noun' => ['product', 'products'],
            'pills_title' => 'Shop by type',
            'pills' => 'categories',
            'filters' => ['subtype', 'brands', 'pack', 'price_range'],
        ],
    ],

    // Used for a department that has no entry above.
    'default_department' => [
        'count_noun' => ['product', 'products'],
        'pills_title' => 'Shop by type',
        'pills' => 'categories',
        'filters' => ['subtype', 'brands', 'price_range'],
    ],
];
