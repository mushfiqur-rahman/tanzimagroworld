<?php

return [
    /*
    | Staff must turn on two-step login before they can open the admin. Only turn
    | this off on a development computer.
    */
    'require_staff_2fa' => (bool) env('SHOP_REQUIRE_STAFF_2FA', true),

    /*
    | Only when the shop sits behind a proxy such as Cloudflare: the proxy's IP
    | addresses, separated by commas. Without this, every customer seems to come
    | from the proxy and the order limit would stop them all.
    */
    'trusted_proxies' => env('SHOP_TRUSTED_PROXIES'),

    /*
    | What AI companies may do with the texts of the shop, in /robots.txt: show them in
    | search results, use them to answer a question, and train a model on them.
    | See contentsignals.org.
    */
    'content_signal' => 'search=yes, ai-input=yes, ai-train=no',

    // Days to keep the activity log.
    'activity_days' => (int) env('SHOP_ACTIVITY_DAYS', 365),

    /*
    | Languages a visitor can pick. The shop is in English only, so there is no
    | language button. To offer Bangla as well, add 'bn' => 'বাংলা': the buttons and
    | messages are ready in lang/bn.json, the product texts and pages are not.
    */
    'locales' => ['en' => 'English'],

    /*
    | Starting values for Admin > Settings. Once the owner saves the form, the
    | saved values are used instead.
    */
    'defaults' => [
        'contact' => [
            'phone' => '01757876606',
            'whatsapp' => '8801757876606',
            'email' => '',
            'address' => 'Baukhola, Tala, Satkhira',
            'hours' => '7 am to 9 pm',
            'facebook' => 'https://www.facebook.com/profile.php?id=61579066244450',
            'dbid' => '',
            'trade_licence' => '',
        ],
        // Website orders allowed in 24 hours. Null means no limit.
        'fraud' => [
            'ip_orders' => 3,
            'phone_orders' => 3,
        ],
        // Sign-in codes sent by SMS in 24 hours. Each one costs money.
        'signin' => [
            'codes_per_phone' => 5,
            'codes_per_day' => 300,
        ],
        'delivery' => [
            'dhaka_fee' => 60,
            'dhaka_days' => '1–2 days',
            'outside_fee' => 120,
            'outside_days' => '2–3 days',
            'free_over' => null,
        ],
        'payment' => [
            'cod' => true,
            'bkash_number' => '',
            'nagad_number' => '',
        ],
        // Codes that prove to Google and Bing that the shop is yours.
        'seo' => ['google' => '', 'bing' => ''],
        'announcement' => [
            'active' => false,
            'text' => '',
        ],
    ],
];
