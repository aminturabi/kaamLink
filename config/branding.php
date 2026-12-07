<?php

return [
    'name' => env('BRAND_NAME', 'KaamLink'),
    'name_ur' => env('BRAND_NAME_UR', 'کام لنک'),
    'tagline' => [
        'en' => "Pakistan's Trusted Local Services Marketplace",
        'ur' => 'پاکستان کا قابلِ اعتماد مقامی سروسز مارکیٹ پلیس',
        'ps' => 'د پاکستان د باور وړ سیمه‌ییزو خدمتونو بازار',
    ],
    'colors' => [
        'navy' => '#142B45',
        'teal' => '#16A6A1',
        'white' => '#FFFFFF',
        'light_blue' => '#EAF3F8',
        'slate' => '#64748B',
    ],
    'locales' => [
        'en' => ['label' => 'English', 'native' => 'English', 'dir' => 'ltr'],
        'ur' => ['label' => 'Urdu', 'native' => 'اردو', 'dir' => 'rtl'],
        'ps' => ['label' => 'Pashto', 'native' => 'پښتو', 'dir' => 'rtl'],
    ],
    'default_locale' => 'en',
];
