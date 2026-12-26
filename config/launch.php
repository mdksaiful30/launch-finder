<?php

/*
| Launch Finder — application settings.
| Site name, tagline and the upload folder can be changed here.
*/

return [
    'site_name' => env('LAUNCH_SITE_NAME', 'লঞ্চ ফাইন্ডার'),
    'tagline' => env('LAUNCH_TAGLINE', 'নৌপথের সময়সূচি, সরকার নির্ধারিত ভাড়া ও যোগাযোগ — এক জায়গায়'),

    // Images are saved directly inside public/ so no storage:link is needed (works on Laragon/Windows).
    'upload_dir' => 'uploads',

    'categories' => [
        'ঢাকা থেকে বিভিন্ন গন্তব্য',
        'নারায়ণগঞ্জ থেকে বিভিন্ন গন্তব্য',
        'বরিশাল থেকে বিভিন্ন গন্তব্য',
        'দক্ষিণাঞ্চলের আঞ্চলিক (আন্তঃজেলা/উপজেলা) রুট',
        'পদ্মা-যমুনা খেয়া/ফেরিঘাট রুট',
        'উপকূলীয় নৌপথ (কক্সবাজার হতে বিভিন্ন গন্তব্য)',
    ],

    'vessel_types' => [
        'launch' => 'লঞ্চ',
        'speedboat' => 'স্পিডবোট',
        'steamer' => 'স্টিমার',
        'waterbus' => 'ওয়াটার বাস',
        'trawler' => 'ট্রলার',
        'cruise' => 'ক্রুজ শিপ (Cruise Ship)',
    ],

    // Operating status shown on the public launch pages; the badge is a class from resources/css/app.css.
    'vessel_statuses' => [
        'active' => ['label' => 'সক্রিয়', 'badge' => 'lf-status lf-status-active'],
        'inactive' => ['label' => 'নিষ্ক্রিয়', 'badge' => 'lf-status lf-status-inactive'],
        'unverified' => ['label' => 'যাচাই হয়নি', 'badge' => 'lf-status lf-status-unverified'],
        'suspended' => ['label' => 'স্থগিত', 'badge' => 'lf-status lf-status-suspended'],
    ],

    'frequencies' => [
        'daily' => 'দৈনিক',
        'rotation' => 'রোটেশন',
        'alternate' => '১ দিন পরপর',
        'weekly' => 'সাপ্তাহিক',
        'irregular' => 'অনিয়মিত',
    ],

    'fare_units' => [
        'per_person' => 'জনপ্রতি',
        'per_seat' => 'প্রতি আসন',
        'per_berth' => 'প্রতি শয্যা',
        'per_cabin' => 'প্রতি কক্ষ',
    ],

    'waterways' => [
        'calm' => 'শান্ত নৌপথ',
        'rough' => 'অশান্ত নৌপথ',
    ],

    'rounding' => [
        'round' => 'নিকটতম পূর্ণ টাকা (০.৫ ও তার বেশি হলে উপরে)',
        'ceil' => 'সবসময় উপরের পূর্ণ টাকা',
        'floor' => 'সবসময় নিচের পূর্ণ টাকা',
    ],
];
