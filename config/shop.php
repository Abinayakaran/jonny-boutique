<?php

return [
    // Delivery charge in rupees, waived when the bag total reaches free_shipping_over (0 = always free).
    'shipping_fee' => (int) env('SHOP_SHIPPING_FEE', 79),
    'free_shipping_over' => (int) env('SHOP_FREE_SHIPPING_OVER', 1499),

    // Most pieces of one size a shopper can buy in one order.
    'max_quantity' => 10,

    // Sizes at or below this count show as "low stock" in the admin and "Only N left" on the product page.
    'low_stock' => (int) env('SHOP_LOW_STOCK', 3),

    // Stock is held for an unpaid order this long, then released by `shop:release-expired`.
    'hold_minutes' => 30,

    'razorpay' => [
        // From Razorpay Dashboard → Account & Settings → API keys (use the Test mode keys while testing).
        'key_id' => env('RAZORPAY_KEY_ID'),
        'key_secret' => env('RAZORPAY_KEY_SECRET'),
        // From Razorpay Dashboard → Webhooks (the secret you type when adding the webhook).
        'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
        'api' => 'https://api.razorpay.com/v1',
    ],
];
