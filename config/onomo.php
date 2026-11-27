<?php

/*
| Single-hotel, single-restaurant settings. Everything specific to ONOMO lives here;
| the manager phone and privacy text are edited on the Settings page (restaurant_settings).
*/
return [
    'hotel' => env('HOTEL_NAME', 'ONOMO Hotel Kigali'),
    'restaurant' => env('RESTAURANT_NAME', 'ONOMO Restaurant'),
    'city' => 'Kigali, Rwanda',

    'locales' => ['en' => 'English', 'fr' => 'Français', 'rw' => 'Kinyarwanda'],

    // Placeholder number of tables created by the seeder (replace with the real count).
    'seed_tables' => 10,

    'photo_kb' => 5120, // 5 MB, jpg/jpeg/png/webp
];
