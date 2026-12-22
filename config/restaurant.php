<?php

return [
    'name' => env('RESTAURANT_NAME', 'Amahoro Restaurant'),
    'tagline' => env('RESTAURANT_TAGLINE', 'Authentic local cuisine'),
    'location' => env('RESTAURANT_LOCATION', 'Kigali, Rwanda'),
    'phone' => env('RESTAURANT_PHONE', ''),
    'hours' => env('RESTAURANT_HOURS', '11:00 AM – 10:00 PM'),
    'currency' => 'RWF',
    'menu_public_url' => env(
        'MENU_PUBLIC_URL',
        rtrim((string) env('APP_URL', 'http://127.0.0.1:8000'), '/').'/menu'
    ),
];
