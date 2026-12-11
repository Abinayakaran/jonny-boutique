<?php

return [
    // Require every admin to set up an authenticator app before using the portal.
    'require_two_factor' => env('ADMIN_REQUIRE_2FA', true),

    // Product image uploads.
    'max_image_kb' => 8192,
    'max_images_per_product' => 12,

    // Listings whose price hasn't been checked for this many days are flagged as stale.
    'stale_price_days' => 7,
];
