<?php

return [
    'name' => env('SHOP_NAME', 'MarketHub'),
    'currency' => env('SHOP_CURRENCY', '₹'),
    'contact_email' => env('SHOP_CONTACT_EMAIL'),
    'contact_phone' => env('SHOP_CONTACT_PHONE'),
    'contact_address' => env('SHOP_CONTACT_ADDRESS'),
    'business_hours' => env('SHOP_BUSINESS_HOURS'),

    // Vendors (by e-mail) whose name is never shown on the storefront: no vendor page, no listing,
    // and their products show the shop's own name as seller. Admin and enquiries still show them.
    'hidden_vendors' => array_values(array_filter(array_map('trim', explode(',', env('SHOP_HIDDEN_VENDORS', 'gifthouse@example.com'))))),
];
