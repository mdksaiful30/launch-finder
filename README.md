# Launch Finder (লঞ্চ ফাইন্ডার)

নৌপথের লঞ্চ/স্পিডবোটের সময়সূচি, সরকার নির্ধারিত শ্রেণিভিত্তিক ভাড়া, কোম্পানির আদায়কৃত ভাড়া ও যোগাযোগ নম্বর —
Laravel 13 + Blade + Tailwind CSS v4 + Alpine.js।

## প্রথমবার চালু করা (Laragon, Windows)

Laragon Terminal খুলে:

```bat
cd G:\laragon\www\launch-time-schedule\launch-finder
composer install
php artisan migrate --seed
php artisan serve
```

তারপর ব্রাউজারে http://127.0.0.1:8000 খুলুন। অথবা `setup.bat` দুইবার ক্লিক করুন।

* ডাটাবেস: `.env` ফাইলে `DB_DATABASE=launch-info`, `DB_USERNAME=root`, `DB_PASSWORD=` (Laragon ডিফল্ট)। ভিন্ন হলে `.env` বদলান।
* অ্যাডমিন: http://127.0.0.1:8000/login — ইমেইল `admin@launchfinder.local`, পাসওয়ার্ড `admin12345`
  (প্রথম লগইনের পর ড্যাশবোর্ড → অ্যাডমিন ব্যবহারকারী থেকে পাসওয়ার্ড বদলান)।
* CSS/JS আগে থেকেই `public/build`-এ তৈরি করা আছে, তাই `npm` লাগবে না। ডিজাইন বদলালে `npm install` ও `npm run build` চালান।

## কোথায় কী

| কাজ | ফাইল |
| --- | --- |
| রং ও ফন্ট (থিম) | `resources/css/app.css` → `@theme` (`--font-sans`, `deep-*`, `buoy-*`, `sand-*`) এবং লেআউটের Google Fonts লিংক |
| পাবলিক লেআউট / অ্যাডমিন লেআউট | `resources/views/layouts/app.blade.php`, `layouts/admin.blade.php` |
| সাইটের নাম, শ্রেণির তালিকা ইত্যাদি | `config/launch.php` |
| ভাড়ার হিসাব | `app/Services/FareCalculator.php` (হার আসে ড্যাশবোর্ডের "কেন্দ্রীয় ভাড়ার হার" থেকে) |
| অ্যাডমিনের সব অপশন (যোগ/সম্পাদনা/মুছুন) | `app/Admin/Resources.php` — নতুন ফিল্ড/কলাম এখানে যোগ করুন |
| প্রাথমিক ডেটা (৯০ রুট, ৪৪ স্পিডবোট, লঞ্চ, সময়সূচি) | `database/seeders/data/launch_finder.json` |
| আপলোড করা ছবি | `public/uploads/…` (storage:link লাগে না) |

## সরকার ভাড়া বদলালে

ড্যাশবোর্ড → **কেন্দ্রীয় ভাড়ার হার** → নতুন হার যোগ (স্মারক নং, কার্যকর তারিখ, প্রথম ১০০ কি.মি.-এর হার, পরবর্তী হার,
সর্বনিম্ন ভাড়া, স্পিডবোটের হার) → "সক্রিয় করুন"। সব রুটের সব শ্রেণির ভাড়া সাথে সাথে নতুন হারে দেখাবে; পুরনো হার রেকর্ডে থাকবে।
শ্রেণির গুণিতক (২য় ক–ঙ, ১ম ক–ঙ) বদলালে **শ্রেণি ও গুণিতক** অংশে।
