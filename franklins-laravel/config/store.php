<?php

/*
|--------------------------------------------------------------------------
| Store rules for the cart, checkout and orders
|--------------------------------------------------------------------------
|
| Values from the design handover ("Store rules", html templates/docs/README.md)
| and the owner's decisions D048 (cart and COD checkout) and D049 (tax).
| The server enforces every rule here; the pages only display them.
|
*/

return [
    'name' => "Franklin's Wine and Spirits",
    'phone' => '(615) 784-4023',
    'phone_href' => '+16157844023',
    // Only without any address option; the address shown is built from store_address_line_1, store_city, ... (StoreDetails).
    'address' => '3961 Lebanon Road, Lebanon, TN',
    'directions_url' => 'https://www.google.com/maps/search/?api=1&query=3961+Lebanon+Road+Lebanon+TN',

    // "Write a Google review" in My Account. The store_google_review_url setting (options table) wins when it is
    // filled in; with both empty the link is hidden.
    'google_review_url' => 'https://www.google.com/search?q=franklinwineandspiritlebanontn&oq=franklinwineandspiritlebanontn&ie=UTF-8#lrd=0x886422f209b3f165:0x2efa3746c5a21ce5,3',

    // The time zone every date and time is shown in, and that store hours and time slots are in. Also a default: the Store
    // Settings card changes it. Times are stored in UTC, which never changes ('timezone' in config/app.php and database.php).
    'timezone' => 'America/Chicago',

    // timezone, order_email, events_email and tax.rate are defaults, for when nothing is saved yet. The Store Settings card on
    // the Admin Panel's Storeback Setting page changes them (StoreSettings).

    // New-order emails go here. Empty: no store email is sent (the customer still gets theirs).
    'order_email' => '',

    // Wedding, party and event enquiries go here. Empty: the store's email from the options table (store_email).
    'events_email' => '',

    // How many days a "Yes, I'm 21+" counts before the website asks again (age-gate.js).
    'age_check_days' => 30,

    // Most of one item a shopper can have in the cart (the design's quantity limit), and never more than in stock.
    'max_quantity' => 12,

    'pickup' => [
        'ready_minutes' => 15,   // "Ready in about 15 minutes"; also the earliest pickup slot
        'slot_minutes' => 15,    // pickup times every 15 minutes, last one 15 minutes before closing
    ],

    // Starting values: once the delivery_* options are in the options table (the seeder and a migration add them), the
    // Delivery rules card on the Admin Panel's Storeback Setting page counts. Only 'state' is always read from here.
    'delivery' => [
        'towns' => ['Lebanon', 'Mount Juliet', 'Gallatin'],
        'state' => 'TN',
        'fee' => 5.00,           // below free_over
        'free_over' => 100.00,   // item subtotal from which delivery is free
        'minimum' => 40.00,      // item subtotal needed for delivery; pickup has no minimum
        'lead_minutes' => 60,    // "within 1 hour"; also the earliest delivery window
        'window_minutes' => 60,  // chosen deliveries come in 1-hour windows
    ],

    // How many days ahead a shopper can choose (today included). Starting value, like 'delivery' above.
    'schedule_days' => 7,

    // Opening hours per day, 24-hour clock, store time zone. A missing day means closed.
    'store_hours' => [
        'mon' => ['09:00', '21:00'], 'tue' => ['09:00', '21:00'], 'wed' => ['09:00', '21:00'], 'thu' => ['09:00', '21:00'],
        'fri' => ['09:00', '22:00'], 'sat' => ['09:00', '22:00'], 'sun' => ['10:00', '19:00'],
    ],
    'delivery_hours' => [
        'mon' => ['09:30', '21:00'], 'tue' => ['09:30', '21:00'], 'wed' => ['09:30', '21:00'], 'thu' => ['09:30', '21:00'],
        'fri' => ['09:30', '22:00'], 'sat' => ['09:30', '22:00'], 'sun' => ['10:00', '19:00'],
    ],

    /*
    | Tax (D049, owner decision 2026-12-21): 9.75% on every item, worked out per cart line and rounded to the
    | cent; the order's tax is the sum of the line taxes. The delivery fee is not taxed. The same rate applies
    | to pickup and every delivery town. Shelf prices stay before tax.
    |
    | A department can have its own rate instead (departments.tax, D107); see App\Services\Orders\TaxCalculator::rateFor.
    |
    | exempt_departments / exempt_categories: slugs of items that are not taxed. Empty for now, ready for
    | future changes (a category exemption also covers its subcategories).
    */
    'tax' => [
        'rate' => 9.75, // percent
        'exempt_departments' => [],
        'exempt_categories' => [],
        'delivery_fee_taxable' => false,
    ],

    /*
    | Tip at checkout (owner request 2027-01-01, D117; App\Services\Orders\TipCalculator). A percentage counts on the item
    | subtotal. Tips are not taxed. 'enabled' is a starting value: the Store Settings card on the Admin Panel's Storeback
    | Setting page switches tips on and off.
    */
    'tip' => [
        'enabled' => true,
        'percents' => [10, 15, 18, 20],
        'default' => 10,         // one of the percents, or 'none'
        'max' => 500.00,         // most a custom tip can be, against typing mistakes
    ],
];
