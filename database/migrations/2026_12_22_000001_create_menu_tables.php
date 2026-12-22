<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('footer_menus', function (Blueprint $t) {
            $t->id();
            $t->string('title', 100);
            $t->unsignedInteger('sort')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('menu_items', function (Blueprint $t) {
            $t->id();
            $t->string('location', 10)->index(); // header | footer
            $t->foreignId('footer_menu_id')->nullable()->constrained()->cascadeOnDelete(); // footer + null = bottom row
            $t->string('label', 100);
            $t->string('url');
            $t->boolean('new_tab')->default(false);
            $t->unsignedInteger('sort')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('footer_settings', function (Blueprint $t) {
            $t->id();
            $t->text('about')->nullable();
            $t->boolean('show_report')->default(true);
            $t->string('report_title', 150)->nullable();
            $t->text('report_text')->nullable();
            $t->string('report_button', 60)->nullable();
            $t->string('copyright')->nullable();
            $t->timestamps();
        });

        // Default content = what the site showed before. Lives here (not in a seeder)
        // so that servers which only run migrations keep their header and footer.
        $now = now();
        $stamp = ['created_at' => $now, 'updated_at' => $now];

        $quick = DB::table('footer_menus')->insertGetId(['title' => 'দ্রুত লিংক', 'sort' => 1] + $stamp);

        $items = [
            ['header', null, 'অনুসন্ধান', '/'],
            ['header', null, 'নৌরুট', '/routes'],
            ['header', null, 'লঞ্চ', '/launches'],
            ['header', null, 'স্পিডবোট', '/speedboats'],
            ['header', null, 'ভাড়ার চার্ট', '/fares'],
            ['footer', $quick, 'সকল নৌরুট', '/routes'],
            ['footer', $quick, 'স্পিডবোটের ভাড়া', '/speedboats'],
            ['footer', $quick, 'শ্রেণিভিত্তিক ভাড়ার চার্ট ও ক্যালকুলেটর', '/fares'],
            ['footer', $quick, 'অ্যাডমিন লগইন', '/login'],
        ];
        foreach ($items as $i => [$location, $menu, $label, $url]) {
            DB::table('menu_items')->insert([
                'location' => $location, 'footer_menu_id' => $menu, 'label' => $label, 'url' => $url, 'sort' => $i + 1,
            ] + $stamp);
        }

        DB::table('footer_settings')->insert([
            'about' => 'সরকার নির্ধারিত ভাড়া বিআইডব্লিউটিএ-র ঘাটভিত্তিক যাত্রীভাড়ার তালিকা ও নৌপরিবহন মন্ত্রণালয়ের সর্বশেষ প্রজ্ঞাপন থেকে হিসাব করা। যাত্রার আগে ঘাট/কাউন্টারে সময়সূচি নিশ্চিত হয়ে নিন।',
            'report_title' => 'ভুল তথ্য বা অতিরিক্ত ভাড়া?',
            'report_text' => 'সময়সূচি, নম্বর বা ভাড়ায় ভুল দেখলে বা সরকার নির্ধারিত ভাড়ার বেশি আদায় হলে আমাদের জানান।',
            'report_button' => 'তথ্য জানান',
            'copyright' => '© {year} {site}',
        ] + $stamp);
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_items');
        Schema::dropIfExists('footer_menus');
        Schema::dropIfExists('footer_settings');
    }
};
