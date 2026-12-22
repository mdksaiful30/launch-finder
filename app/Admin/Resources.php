<?php

namespace App\Admin;

use App\Models\CompanyFare;
use App\Models\Contact;
use App\Models\FareClass;
use App\Models\FareOverride;
use App\Models\FareRate;
use App\Models\FooterMenu;
use App\Models\FooterSetting;
use App\Models\Ghat;
use App\Models\MenuItem;
use App\Models\Operator;
use App\Models\Report;
use App\Models\RiverPort;
use App\Models\Schedule;
use App\Models\SpeedboatRoute;
use App\Models\User;
use App\Models\Vessel;
use App\Models\WaterRoute;

/**
 * Admin dashboard resource registry.
 *
 * Every entry becomes a full add / edit / delete screen under /admin/{slug}.
 * Field types: text, textarea, number, decimal, date, time, email, url, password,
 * select, checkbox, belongsTo, belongsToMany, image, gallery (vessel photos), stops (route ghat list).
 */
class Resources
{
    public static function groups(): array
    {
        return [
            'ভাড়া নিয়ন্ত্রণ' => ['fare-rates', 'fare-classes', 'fare-overrides'],
            'নৌরুট ও ঘাট' => ['routes', 'ghats', 'river-ports', 'speedboat-routes'],
            'লঞ্চ ও সময়সূচি' => ['vessels', 'schedules', 'operators', 'company-fares', 'contacts'],
            'হেডার ও ফুটার' => ['header-menu', 'footer-menus', 'footer-items', 'footer-settings'],
            'অন্যান্য' => ['reports', 'users'],
        ];
    }

    public static function get(string $slug): ?array
    {
        $all = static::all();

        return isset($all[$slug]) ? $all[$slug] + ['slug' => $slug] : null;
    }

    public static function all(): array
    {
        $categories = array_combine(config('launch.categories'), config('launch.categories'));

        return [
            // ───────────────────────── ভাড়া নিয়ন্ত্রণ ─────────────────────────
            'fare-rates' => [
                'model' => FareRate::class,
                'title' => 'কেন্দ্রীয় ভাড়ার হার',
                'singular' => 'ভাড়ার হার (প্রজ্ঞাপন)',
                'intro' => 'সরকার/বিআইডব্লিউটিএ ভাড়া পরিবর্তন করলে এখানে নতুন প্রজ্ঞাপন যোগ করে "সক্রিয়" করুন। সক্রিয় হারটি দিয়েই সব রুটের সব শ্রেণির ভাড়া স্বয়ংক্রিয়ভাবে হিসাব হয়।',
                'order' => ['is_active', 'desc'],
                'search' => ['title', 'memo_no'],
                'columns' => [
                    'title' => 'শিরোনাম',
                    'memo_no' => 'স্মারক নং',
                    'effective_from' => ['label' => 'কার্যকর', 'type' => 'date'],
                    'launch_rate_first' => 'প্রথম ধাপ (টাকা/কি.মি.)',
                    'launch_rate_after' => 'পরবর্তী (টাকা/কি.মি.)',
                    'launch_min_fare' => 'সর্বনিম্ন',
                    'is_active' => ['label' => 'অবস্থা', 'type' => 'bool', 'true' => 'সক্রিয়', 'false' => '—'],
                ],
                'sections' => [
                    'প্রজ্ঞাপনের তথ্য' => [
                        ['name' => 'title', 'label' => 'শিরোনাম', 'type' => 'text', 'rules' => 'required|string|max:255', 'help' => 'যেমন: যাত্রীভাড়া পুনঃনির্ধারণ — সেপ্টেম্বর ২০২৬'],
                        ['name' => 'memo_no', 'label' => 'স্মারক/প্রজ্ঞাপন নম্বর', 'type' => 'text', 'rules' => 'nullable|string|max:255'],
                        ['name' => 'issued_on', 'label' => 'জারির তারিখ', 'type' => 'date', 'rules' => 'nullable|date'],
                        ['name' => 'effective_from', 'label' => 'কার্যকর তারিখ', 'type' => 'date', 'rules' => 'nullable|date'],
                        ['name' => 'document', 'label' => 'প্রজ্ঞাপনের কপি (PDF/ছবি)', 'type' => 'image', 'accept' => '.pdf,image/*', 'rules' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:10240', 'dir' => 'notifications'],
                        ['name' => 'is_active', 'label' => 'এই হারটি সক্রিয় করুন (অন্যগুলো নিষ্ক্রিয় হবে)', 'type' => 'checkbox'],
                    ],
                    'লঞ্চ (ডেক শ্রেণি) ভাড়ার হার' => [
                        ['name' => 'threshold_km', 'label' => 'প্রথম ধাপের দূরত্ব (কি.মি.)', 'type' => 'decimal', 'rules' => 'required|numeric|min:0', 'default' => 100],
                        ['name' => 'launch_rate_first', 'label' => 'প্রথম ধাপে প্রতি কি.মি. (টাকা)', 'type' => 'decimal', 'rules' => 'required|numeric|min:0', 'default' => 3.17],
                        ['name' => 'launch_rate_after', 'label' => 'পরবর্তী প্রতি কি.মি. (টাকা)', 'type' => 'decimal', 'rules' => 'required|numeric|min:0', 'default' => 2.71],
                        ['name' => 'launch_min_fare', 'label' => 'জনপ্রতি সর্বনিম্ন ভাড়া (টাকা)', 'type' => 'decimal', 'rules' => 'required|numeric|min:0', 'default' => 35],
                        ['name' => 'rounding', 'label' => 'রাউন্ডিং', 'type' => 'select', 'options' => config('launch.rounding'), 'rules' => 'required|in:round,ceil,floor', 'default' => 'round'],
                        ['name' => 'disabled_discount_percent', 'label' => 'প্রতিবন্ধী রেয়াত (ডেক, %)', 'type' => 'number', 'rules' => 'required|integer|min:0|max:100', 'default' => 50],
                    ],
                    'স্পিডবোট ভাড়ার হার (টাকা/কি.মি.)' => [
                        ['name' => 'speed_step_km', 'label' => 'ধাপের দৈর্ঘ্য (কি.মি.)', 'type' => 'decimal', 'rules' => 'required|numeric|min:1', 'default' => 10],
                        ['name' => 'speed_calm_first', 'label' => 'শান্ত: প্রথম ধাপ', 'type' => 'decimal', 'rules' => 'required|numeric|min:0', 'default' => 16.35],
                        ['name' => 'speed_calm_second', 'label' => 'শান্ত: দ্বিতীয় ধাপ', 'type' => 'decimal', 'rules' => 'required|numeric|min:0', 'default' => 11.77],
                        ['name' => 'speed_calm_rest', 'label' => 'শান্ত: অবশিষ্ট দূরত্ব', 'type' => 'decimal', 'rules' => 'required|numeric|min:0', 'default' => 9.42],
                        ['name' => 'speed_rough_first', 'label' => 'অশান্ত: প্রথম ধাপ', 'type' => 'decimal', 'rules' => 'required|numeric|min:0', 'default' => 18.53],
                        ['name' => 'speed_rough_rest', 'label' => 'অশান্ত: অবশিষ্ট দূরত্ব', 'type' => 'decimal', 'rules' => 'required|numeric|min:0', 'default' => 16.35],
                    ],
                    'মন্তব্য' => [
                        ['name' => 'notes', 'label' => 'মন্তব্য', 'type' => 'textarea', 'rules' => 'nullable|string'],
                    ],
                ],
                'preview' => 'fare-rate',
            ],

            'fare-classes' => [
                'model' => FareClass::class,
                'title' => 'শ্রেণি ও গুণিতক',
                'singular' => 'ভাড়ার শ্রেণি',
                'intro' => 'ডেক ভাড়ার কত গুণ হবে তা এখানে নির্ধারিত। ফ্যামিলি/ভিআইপি কেবিনে "২ জন × গুণিতক" একসাথে লিখুন (যেমন ২ × ৫.৫০ = ১১.০০)।',
                'order' => ['sort', 'asc'],
                'search' => ['code', 'name_bn', 'group_bn'],
                'columns' => [
                    'code' => 'কোড',
                    'group_bn' => 'শ্রেণি',
                    'name_bn' => 'নাম',
                    'multiplier' => 'গুণিতক',
                    'unit' => ['label' => 'একক', 'type' => 'map', 'map' => config('launch.fare_units')],
                    'is_ac' => ['label' => 'এসি', 'type' => 'bool', 'true' => 'এসি', 'false' => 'নন-এসি'],
                    'is_active' => ['label' => 'দেখাবে', 'type' => 'bool'],
                ],
                'fields' => [
                    ['name' => 'code', 'label' => 'কোড (ইংরেজি, ইউনিক)', 'type' => 'text', 'rules' => 'required|string|max:10|unique:fare_classes,code,{id}'],
                    ['name' => 'group_bn', 'label' => 'শ্রেণি গ্রুপ', 'type' => 'text', 'rules' => 'required|string|max:50', 'help' => 'ডেক / ২য় শ্রেণি / ১ম শ্রেণি'],
                    ['name' => 'name_bn', 'label' => 'নাম', 'type' => 'text', 'rules' => 'required|string|max:120'],
                    ['name' => 'description', 'label' => 'বিবরণ (সরকারি তালিকা অনুযায়ী)', 'type' => 'textarea', 'rules' => 'nullable|string'],
                    ['name' => 'multiplier', 'label' => 'ডেক ভাড়ার গুণিতক', 'type' => 'decimal', 'rules' => 'required|numeric|min:0'],
                    ['name' => 'unit', 'label' => 'একক', 'type' => 'select', 'options' => config('launch.fare_units'), 'rules' => 'required'],
                    ['name' => 'is_ac', 'label' => 'এসি', 'type' => 'checkbox'],
                    ['name' => 'sort', 'label' => 'ক্রম', 'type' => 'number', 'rules' => 'nullable|integer|min:0'],
                    ['name' => 'is_active', 'label' => 'পাবলিক সাইটে দেখাবে', 'type' => 'checkbox', 'default' => true],
                ],
            ],

            'fare-overrides' => [
                'model' => FareOverride::class,
                'title' => 'ব্যতিক্রমী ভাড়া',
                'singular' => 'ব্যতিক্রমী ভাড়া',
                'intro' => 'সরকারি তালিকায় কোনো দুই ঘাটের ভাড়া সূত্রের চেয়ে আলাদা মুদ্রিত থাকলে এখানে রাখুন। "ভাড়ার হার" খালি রাখলে সব হারে প্রযোজ্য হবে।',
                'with' => ['route', 'fromGhat', 'toGhat', 'fareRate'],
                'search' => ['reason'],
                'columns' => [
                    'route.name_bn' => 'রুট',
                    'fromGhat.name_bn' => 'থেকে',
                    'toGhat.name_bn' => 'পর্যন্ত',
                    'deck_fare' => ['label' => 'ডেক ভাড়া', 'type' => 'money'],
                    'fareRate.title' => 'যে হারের জন্য',
                ],
                'fields' => [
                    ['name' => 'water_route_id', 'label' => 'রুট', 'type' => 'belongsTo', 'model' => WaterRoute::class, 'display' => 'label', 'order' => 'code', 'rules' => 'required|exists:water_routes,id'],
                    ['name' => 'from_ghat_id', 'label' => 'থেকে (ঘাট)', 'type' => 'belongsTo', 'model' => Ghat::class, 'display' => 'label', 'order' => 'name_bn', 'rules' => 'required|exists:ghats,id'],
                    ['name' => 'to_ghat_id', 'label' => 'পর্যন্ত (ঘাট)', 'type' => 'belongsTo', 'model' => Ghat::class, 'display' => 'label', 'order' => 'name_bn', 'rules' => 'required|exists:ghats,id'],
                    ['name' => 'deck_fare', 'label' => 'ডেক ভাড়া (টাকা)', 'type' => 'number', 'rules' => 'required|integer|min:0'],
                    ['name' => 'fare_rate_id', 'label' => 'যে ভাড়ার হারের সময় প্রযোজ্য', 'type' => 'belongsTo', 'model' => FareRate::class, 'display' => 'title', 'rules' => 'nullable|exists:fare_rates,id'],
                    ['name' => 'reason', 'label' => 'কারণ/সূত্র', 'type' => 'text', 'rules' => 'nullable|string|max:255'],
                ],
            ],

            // ───────────────────────── নৌরুট ও ঘাট ─────────────────────────
            'routes' => [
                'model' => WaterRoute::class,
                'title' => 'নৌরুট',
                'singular' => 'নৌরুট',
                'intro' => 'রুটের ঘাটগুলো উৎস থেকে ক্রমানুসারে দিন; প্রতিটি ঘাটের "উৎস হতে দূরত্ব" থেকে সব শ্রেণির ভাড়া স্বয়ংক্রিয়ভাবে হিসাব হবে।',
                'with' => ['origin', 'destination'],
                'withCount' => ['stops', 'schedules'],
                'order' => ['code', 'asc'],
                'search' => ['code', 'name_bn', 'name_en', 'category'],
                'filter' => ['name' => 'category', 'label' => 'শ্রেণি', 'options' => $categories],
                'columns' => [
                    'code' => 'কোড',
                    'name_bn' => 'নৌপথ',
                    'category' => 'শ্রেণি',
                    'total_km' => ['label' => 'দূরত্ব (কি.মি.)', 'type' => 'km'],
                    'stops_count' => ['label' => 'ঘাট', 'type' => 'num'],
                    'schedules_count' => ['label' => 'ট্রিপ', 'type' => 'num'],
                    'is_active' => ['label' => 'সক্রিয়', 'type' => 'bool'],
                ],
                'fields' => [
                    ['name' => 'code', 'label' => 'রুট কোড', 'type' => 'text', 'rules' => 'required|string|max:20|unique:water_routes,code,{id}', 'help' => 'যেমন LR-091'],
                    ['name' => 'name_bn', 'label' => 'নৌপথের নাম (বাংলা)', 'type' => 'text', 'rules' => 'required|string|max:255'],
                    ['name' => 'name_en', 'label' => 'নৌপথের নাম (ইংরেজি)', 'type' => 'text', 'rules' => 'nullable|string|max:255'],
                    ['name' => 'category', 'label' => 'শ্রেণি', 'type' => 'select', 'options' => $categories, 'rules' => 'required|string'],
                    ['name' => 'source_list', 'label' => 'সূত্র (সরকারি তালিকা)', 'type' => 'text', 'rules' => 'nullable|string|max:255'],
                    ['name' => 'notes', 'label' => 'মন্তব্য', 'type' => 'textarea', 'rules' => 'nullable|string'],
                    ['name' => 'is_active', 'label' => 'সক্রিয়', 'type' => 'checkbox', 'default' => true],
                    ['name' => 'stops', 'label' => 'ঘাটসমূহ (উৎস থেকে ক্রমানুসারে)', 'type' => 'stops'],
                ],
            ],

            'ghats' => [
                'model' => Ghat::class,
                'title' => 'ঘাট',
                'singular' => 'ঘাট',
                'with' => ['riverPort'],
                'withCount' => ['stops'],
                'order' => ['name_bn', 'asc'],
                'search' => ['name_bn', 'name_en', 'district', 'aliases'],
                'columns' => [
                    'name_bn' => 'ঘাটের নাম',
                    'name_en' => 'English',
                    'district' => 'জেলা',
                    'riverPort.name_bn' => 'নদী বন্দর',
                    'stops_count' => ['label' => 'রুট', 'type' => 'num'],
                    'phone' => 'ফোন',
                ],
                'fields' => [
                    ['name' => 'name_bn', 'label' => 'ঘাটের নাম (বাংলা)', 'type' => 'text', 'rules' => 'required|string|max:150'],
                    ['name' => 'name_en', 'label' => 'ঘাটের নাম (ইংরেজি)', 'type' => 'text', 'rules' => 'nullable|string|max:150'],
                    ['name' => 'aliases', 'label' => 'বিকল্প নাম (কমা দিয়ে)', 'type' => 'text', 'rules' => 'nullable|string|max:255', 'help' => 'অনুসন্ধানে কাজে লাগে, যেমন: সদরঘাট, Sadarghat'],
                    ['name' => 'river_port_id', 'label' => 'নদী বন্দর', 'type' => 'belongsTo', 'model' => RiverPort::class, 'display' => 'name_bn', 'rules' => 'nullable|exists:river_ports,id'],
                    ['name' => 'district', 'label' => 'জেলা', 'type' => 'text', 'rules' => 'nullable|string|max:100'],
                    ['name' => 'upazila', 'label' => 'উপজেলা', 'type' => 'text', 'rules' => 'nullable|string|max:100'],
                    ['name' => 'phone', 'label' => 'ঘাট/কাউন্টারের ফোন', 'type' => 'text', 'rules' => 'nullable|string|max:60'],
                    ['name' => 'latitude', 'label' => 'অক্ষাংশ (Latitude)', 'type' => 'decimal', 'rules' => 'nullable|numeric|between:-90,90'],
                    ['name' => 'longitude', 'label' => 'দ্রাঘিমাংশ (Longitude)', 'type' => 'decimal', 'rules' => 'nullable|numeric|between:-180,180'],
                    ['name' => 'notes', 'label' => 'মন্তব্য', 'type' => 'textarea', 'rules' => 'nullable|string'],
                ],
            ],

            'river-ports' => [
                'model' => RiverPort::class,
                'title' => 'নদী বন্দর',
                'singular' => 'নদী বন্দর',
                'withCount' => ['ghats'],
                'order' => ['name_bn', 'asc'],
                'search' => ['name_bn', 'name_en', 'district'],
                'columns' => [
                    'name_bn' => 'নাম',
                    'district' => 'জেলা',
                    'phone' => 'ফোন',
                    'ghats_count' => ['label' => 'ঘাট', 'type' => 'num'],
                ],
                'fields' => [
                    ['name' => 'name_bn', 'label' => 'নাম (বাংলা)', 'type' => 'text', 'rules' => 'required|string|max:150'],
                    ['name' => 'name_en', 'label' => 'নাম (ইংরেজি)', 'type' => 'text', 'rules' => 'nullable|string|max:150'],
                    ['name' => 'district', 'label' => 'জেলা', 'type' => 'text', 'rules' => 'nullable|string|max:100'],
                    ['name' => 'address', 'label' => 'ঠিকানা', 'type' => 'text', 'rules' => 'nullable|string|max:255'],
                    ['name' => 'phone', 'label' => 'ফোন', 'type' => 'text', 'rules' => 'nullable|string|max:60'],
                ],
            ],

            'speedboat-routes' => [
                'model' => SpeedboatRoute::class,
                'title' => 'স্পিডবোট রুট',
                'singular' => 'স্পিডবোট রুট',
                'with' => ['riverPort', 'fromGhat', 'toGhat'],
                'order' => ['code', 'asc'],
                'search' => ['code', 'name_bn'],
                'filter' => ['name' => 'waterway', 'label' => 'নৌপথ', 'options' => config('launch.waterways')],
                'columns' => [
                    'code' => 'কোড',
                    'name_bn' => 'নৌরুট',
                    'riverPort.name_bn' => 'নদী বন্দর',
                    'waterway' => ['label' => 'নৌপথ', 'type' => 'map', 'map' => config('launch.waterways')],
                    'official_fare' => ['label' => 'সরকারি ভাড়া', 'type' => 'money'],
                    'is_active' => ['label' => 'সক্রিয়', 'type' => 'bool'],
                ],
                'fields' => [
                    ['name' => 'code', 'label' => 'কোড', 'type' => 'text', 'rules' => 'required|string|max:20|unique:speedboat_routes,code,{id}'],
                    ['name' => 'name_bn', 'label' => 'নৌরুটের নাম', 'type' => 'text', 'rules' => 'required|string|max:255'],
                    ['name' => 'river_port_id', 'label' => 'নদী বন্দর', 'type' => 'belongsTo', 'model' => RiverPort::class, 'display' => 'name_bn', 'rules' => 'nullable|exists:river_ports,id'],
                    ['name' => 'from_ghat_id', 'label' => 'এক প্রান্ত (ঘাট)', 'type' => 'belongsTo', 'model' => Ghat::class, 'display' => 'label', 'order' => 'name_bn', 'rules' => 'nullable|exists:ghats,id'],
                    ['name' => 'to_ghat_id', 'label' => 'অপর প্রান্ত (ঘাট)', 'type' => 'belongsTo', 'model' => Ghat::class, 'display' => 'label', 'order' => 'name_bn', 'rules' => 'nullable|exists:ghats,id'],
                    ['name' => 'waterway', 'label' => 'নৌপথের ধরন', 'type' => 'select', 'options' => config('launch.waterways'), 'rules' => 'required|in:calm,rough'],
                    ['name' => 'distance_km', 'label' => 'দূরত্ব (কি.মি., জানা থাকলে)', 'type' => 'decimal', 'rules' => 'nullable|numeric|min:0'],
                    ['name' => 'official_fare', 'label' => 'সরকার নির্ধারিত ভাড়া (টাকা)', 'type' => 'number', 'rules' => 'required|integer|min:0'],
                    ['name' => 'notes', 'label' => 'মন্তব্য', 'type' => 'textarea', 'rules' => 'nullable|string'],
                    ['name' => 'is_active', 'label' => 'সক্রিয়', 'type' => 'checkbox', 'default' => true],
                ],
            ],

            // ───────────────────────── লঞ্চ ও সময়সূচি ─────────────────────────
            'vessels' => [
                'model' => Vessel::class,
                'title' => 'লঞ্চ/নৌযান',
                'singular' => 'লঞ্চ',
                'intro' => 'প্রতিটি লঞ্চের প্রচ্ছদ ছবি ও একাধিক ছবি (গ্যালারি) যোগ, পরিবর্তন ও মুছে ফেলা যাবে।',
                'with' => ['operator', 'images'],
                'withCount' => ['schedules', 'images'],
                'order' => ['name_bn', 'asc'],
                'search' => ['name_bn', 'name_en', 'registration_no'],
                'filter' => ['name' => 'vessel_type', 'label' => 'ধরন', 'options' => config('launch.vessel_types')],
                'columns' => [
                    'cover_image' => ['label' => 'ছবি', 'type' => 'thumb'],
                    'name_bn' => 'নাম',
                    'operator.name_bn' => 'মালিক/কোম্পানি',
                    'vessel_type' => ['label' => 'ধরন', 'type' => 'map', 'map' => config('launch.vessel_types')],
                    'images_count' => ['label' => 'গ্যালারি', 'type' => 'num'],
                    'schedules_count' => ['label' => 'ট্রিপ', 'type' => 'num'],
                    'is_active' => ['label' => 'সক্রিয়', 'type' => 'bool'],
                ],
                'sections' => [
                    'মূল তথ্য' => [
                        ['name' => 'name_bn', 'label' => 'নাম (বাংলা)', 'type' => 'text', 'rules' => 'required|string|max:255', 'help' => 'যেমন: এম ভি সুন্দরবন-১০'],
                        ['name' => 'name_en', 'label' => 'নাম (ইংরেজি)', 'type' => 'text', 'rules' => 'nullable|string|max:255'],
                        ['name' => 'vessel_type', 'label' => 'ধরন', 'type' => 'select', 'options' => config('launch.vessel_types'), 'rules' => 'required', 'default' => 'launch'],
                        ['name' => 'operator_id', 'label' => 'মালিক/কোম্পানি', 'type' => 'belongsTo', 'model' => Operator::class, 'display' => 'name_bn', 'rules' => 'nullable|exists:operators,id'],
                        ['name' => 'registration_no', 'label' => 'নিবন্ধন নম্বর', 'type' => 'text', 'rules' => 'nullable|string|max:80'],
                        ['name' => 'decks', 'label' => 'তলা/ডেক সংখ্যা', 'type' => 'number', 'rules' => 'nullable|integer|min:0|max:20'],
                        ['name' => 'capacity', 'label' => 'যাত্রী ধারণক্ষমতা', 'type' => 'number', 'rules' => 'nullable|integer|min:0'],
                        ['name' => 'fareClasses', 'label' => 'এই লঞ্চে যেসব শ্রেণি আছে', 'type' => 'belongsToMany', 'model' => FareClass::class, 'display' => 'name_bn', 'order' => 'sort'],
                        ['name' => 'description', 'label' => 'বিবরণ', 'type' => 'textarea', 'rules' => 'nullable|string'],
                        ['name' => 'source', 'label' => 'তথ্যসূত্র', 'type' => 'text', 'rules' => 'nullable|string|max:255'],
                        ['name' => 'is_active', 'label' => 'সক্রিয়', 'type' => 'checkbox', 'default' => true],
                    ],
                    'ছবি' => [
                        ['name' => 'cover_image', 'label' => 'প্রচ্ছদ ছবি', 'type' => 'image', 'accept' => 'image/*', 'rules' => 'nullable|image|max:5120', 'dir' => 'vessels'],
                        ['name' => 'gallery', 'label' => 'গ্যালারি (একাধিক ছবি)', 'type' => 'gallery'],
                    ],
                ],
            ],

            'schedules' => [
                'model' => Schedule::class,
                'title' => 'সময়সূচি',
                'singular' => 'সময়সূচি (ট্রিপ)',
                'intro' => 'রোটেশনে চলা ট্রিপে একাধিক লঞ্চ বাছাই করুন।',
                'with' => ['route', 'fromGhat', 'toGhat', 'vessels'],
                'order' => ['departure_time', 'asc'],
                'search' => ['time_label', 'remarks', 'route.name_bn', 'vessels.name_bn'],
                'filter' => ['name' => 'water_route_id', 'label' => 'রুট', 'model' => WaterRoute::class, 'display' => 'label'],
                'columns' => [
                    'route.name_bn' => 'রুট',
                    'fromGhat.name_bn' => 'থেকে',
                    'toGhat.name_bn' => 'গন্তব্য',
                    'display_time' => 'ছাড়ার সময়',
                    'vessels' => ['label' => 'লঞ্চ', 'type' => 'list', 'attr' => 'name_bn'],
                    'frequency' => ['label' => 'ধরন', 'type' => 'map', 'map' => config('launch.frequencies')],
                    'is_verified' => ['label' => 'যাচাইকৃত', 'type' => 'bool'],
                ],
                'fields' => [
                    ['name' => 'water_route_id', 'label' => 'রুট', 'type' => 'belongsTo', 'model' => WaterRoute::class, 'display' => 'label', 'order' => 'code', 'rules' => 'required|exists:water_routes,id'],
                    ['name' => 'from_ghat_id', 'label' => 'ছাড়ার ঘাট', 'type' => 'belongsTo', 'model' => Ghat::class, 'display' => 'label', 'order' => 'name_bn', 'rules' => 'required|exists:ghats,id'],
                    ['name' => 'to_ghat_id', 'label' => 'গন্তব্য ঘাট', 'type' => 'belongsTo', 'model' => Ghat::class, 'display' => 'label', 'order' => 'name_bn', 'rules' => 'required|exists:ghats,id|different:from_ghat_id'],
                    ['name' => 'departure_time', 'label' => 'ছাড়ার সময়', 'type' => 'time', 'rules' => 'required|date_format:H:i'],
                    ['name' => 'time_label', 'label' => 'সময় যেভাবে দেখাবে (ঐচ্ছিক)', 'type' => 'text', 'rules' => 'nullable|string|max:60', 'help' => 'খালি রাখলে স্বয়ংক্রিয়, যেমন "রাত ৮:১৫"'],
                    ['name' => 'arrival_time', 'label' => 'পৌঁছানোর সময় (আনুমানিক)', 'type' => 'time', 'rules' => 'nullable|date_format:H:i'],
                    ['name' => 'frequency', 'label' => 'চলাচলের ধরন', 'type' => 'select', 'options' => config('launch.frequencies'), 'rules' => 'required', 'default' => 'daily'],
                    ['name' => 'days', 'label' => 'চলার দিন (সাপ্তাহিক হলে)', 'type' => 'text', 'rules' => 'nullable|string|max:100'],
                    ['name' => 'vessels', 'label' => 'লঞ্চ (রোটেশনে একাধিক)', 'type' => 'belongsToMany', 'model' => Vessel::class, 'display' => 'name_bn', 'order' => 'name_bn', 'searchable' => true],
                    ['name' => 'remarks', 'label' => 'মন্তব্য', 'type' => 'text', 'rules' => 'nullable|string|max:255'],
                    ['name' => 'source', 'label' => 'তথ্যসূত্র', 'type' => 'text', 'rules' => 'nullable|string|max:255'],
                    ['name' => 'is_verified', 'label' => 'তথ্য যাচাইকৃত', 'type' => 'checkbox'],
                    ['name' => 'is_active', 'label' => 'সক্রিয়', 'type' => 'checkbox', 'default' => true],
                ],
            ],

            'operators' => [
                'model' => Operator::class,
                'title' => 'মালিক/কোম্পানি',
                'singular' => 'মালিক/কোম্পানি',
                'withCount' => ['vessels'],
                'order' => ['name_bn', 'asc'],
                'search' => ['name_bn', 'name_en', 'phone'],
                'columns' => [
                    'name_bn' => 'নাম',
                    'phone' => 'ফোন',
                    'website' => 'ওয়েবসাইট',
                    'vessels_count' => ['label' => 'লঞ্চ', 'type' => 'num'],
                ],
                'fields' => [
                    ['name' => 'name_bn', 'label' => 'নাম (বাংলা)', 'type' => 'text', 'rules' => 'required|string|max:255'],
                    ['name' => 'name_en', 'label' => 'নাম (ইংরেজি)', 'type' => 'text', 'rules' => 'nullable|string|max:255'],
                    ['name' => 'phone', 'label' => 'ফোন', 'type' => 'text', 'rules' => 'nullable|string|max:60'],
                    ['name' => 'email', 'label' => 'ইমেইল', 'type' => 'email', 'rules' => 'nullable|email|max:255'],
                    ['name' => 'website', 'label' => 'ওয়েবসাইট', 'type' => 'url', 'rules' => 'nullable|url|max:255'],
                    ['name' => 'address', 'label' => 'ঠিকানা', 'type' => 'text', 'rules' => 'nullable|string|max:255'],
                    ['name' => 'notes', 'label' => 'মন্তব্য', 'type' => 'textarea', 'rules' => 'nullable|string'],
                ],
            ],

            'company-fares' => [
                'model' => CompanyFare::class,
                'title' => 'কোম্পানির আদায়কৃত ভাড়া',
                'singular' => 'কোম্পানির ভাড়া',
                'intro' => 'লঞ্চ কোম্পানি বাস্তবে যে ভাড়া নেয়। সরকারি শ্রেণির সাথে মিলিয়ে দিলে পাবলিক সাইটে সরকারি ভাড়ার পাশে তুলনা দেখাবে।',
                'with' => ['route', 'vessel', 'fromGhat', 'toGhat', 'fareClass'],
                'search' => ['label', 'source', 'route.name_bn'],
                'columns' => [
                    'route.name_bn' => 'রুট',
                    'fromGhat.name_bn' => 'থেকে',
                    'toGhat.name_bn' => 'পর্যন্ত',
                    'label' => 'শ্রেণি (কোম্পানির নাম)',
                    'amount' => ['label' => 'ভাড়া', 'type' => 'money'],
                    'vessel.name_bn' => 'লঞ্চ',
                    'collected_on' => ['label' => 'সংগ্রহের তারিখ', 'type' => 'date'],
                ],
                'fields' => [
                    ['name' => 'water_route_id', 'label' => 'রুট', 'type' => 'belongsTo', 'model' => WaterRoute::class, 'display' => 'label', 'order' => 'code', 'rules' => 'required|exists:water_routes,id'],
                    ['name' => 'from_ghat_id', 'label' => 'থেকে', 'type' => 'belongsTo', 'model' => Ghat::class, 'display' => 'label', 'order' => 'name_bn', 'rules' => 'nullable|exists:ghats,id'],
                    ['name' => 'to_ghat_id', 'label' => 'পর্যন্ত', 'type' => 'belongsTo', 'model' => Ghat::class, 'display' => 'label', 'order' => 'name_bn', 'rules' => 'nullable|exists:ghats,id'],
                    ['name' => 'vessel_id', 'label' => 'লঞ্চ (নির্দিষ্ট হলে)', 'type' => 'belongsTo', 'model' => Vessel::class, 'display' => 'name_bn', 'order' => 'name_bn', 'rules' => 'nullable|exists:vessels,id'],
                    ['name' => 'operator_id', 'label' => 'কোম্পানি', 'type' => 'belongsTo', 'model' => Operator::class, 'display' => 'name_bn', 'rules' => 'nullable|exists:operators,id'],
                    ['name' => 'label', 'label' => 'শ্রেণি (কোম্পানি যে নামে ডাকে)', 'type' => 'text', 'rules' => 'required|string|max:120', 'help' => 'যেমন: ডেক, সিঙ্গেল কেবিন, ডাবল কেবিন, ভিআইপি'],
                    ['name' => 'fare_class_id', 'label' => 'সমতুল্য সরকারি শ্রেণি', 'type' => 'belongsTo', 'model' => FareClass::class, 'display' => 'name_bn', 'order' => 'sort', 'rules' => 'nullable|exists:fare_classes,id'],
                    ['name' => 'amount', 'label' => 'ভাড়া (টাকা)', 'type' => 'number', 'rules' => 'required|integer|min:0'],
                    ['name' => 'collected_on', 'label' => 'সংগ্রহের তারিখ', 'type' => 'date', 'rules' => 'nullable|date'],
                    ['name' => 'source', 'label' => 'উৎস', 'type' => 'text', 'rules' => 'nullable|string|max:255'],
                    ['name' => 'notes', 'label' => 'মন্তব্য', 'type' => 'text', 'rules' => 'nullable|string|max:255'],
                    ['name' => 'is_published', 'label' => 'পাবলিক সাইটে দেখাবে', 'type' => 'checkbox', 'default' => true],
                ],
            ],

            'contacts' => [
                'model' => Contact::class,
                'title' => 'যোগাযোগ নম্বর',
                'singular' => 'যোগাযোগ নম্বর',
                'intro' => 'ঘাট, নদী বন্দর, লঞ্চ বা কোম্পানির যেকোনো একটির সাথে নম্বর যুক্ত করুন।',
                'with' => ['ghat', 'riverPort', 'vessel', 'operator'],
                'search' => ['phone', 'label', 'person', 'vessel.name_bn', 'ghat.name_bn'],
                'columns' => [
                    'owner_label' => 'কার নম্বর',
                    'label' => 'ধরন',
                    'person' => 'ব্যক্তি',
                    'phone' => 'নম্বর',
                    'is_primary' => ['label' => 'প্রধান', 'type' => 'bool'],
                ],
                'fields' => [
                    ['name' => 'phone', 'label' => 'মোবাইল/ফোন নম্বর', 'type' => 'text', 'rules' => 'required|string|max:60'],
                    ['name' => 'label', 'label' => 'ধরন', 'type' => 'text', 'rules' => 'nullable|string|max:120', 'help' => 'কাউন্টার, সুপারভাইজার, ম্যানেজার, কেবিন বুকিং …'],
                    ['name' => 'person', 'label' => 'ব্যক্তির নাম', 'type' => 'text', 'rules' => 'nullable|string|max:120'],
                    ['name' => 'vessel_id', 'label' => 'লঞ্চ', 'type' => 'belongsTo', 'model' => Vessel::class, 'display' => 'name_bn', 'order' => 'name_bn', 'rules' => 'nullable|exists:vessels,id'],
                    ['name' => 'ghat_id', 'label' => 'ঘাট', 'type' => 'belongsTo', 'model' => Ghat::class, 'display' => 'label', 'order' => 'name_bn', 'rules' => 'nullable|exists:ghats,id'],
                    ['name' => 'river_port_id', 'label' => 'নদী বন্দর', 'type' => 'belongsTo', 'model' => RiverPort::class, 'display' => 'name_bn', 'rules' => 'nullable|exists:river_ports,id'],
                    ['name' => 'operator_id', 'label' => 'কোম্পানি', 'type' => 'belongsTo', 'model' => Operator::class, 'display' => 'name_bn', 'rules' => 'nullable|exists:operators,id'],
                    ['name' => 'is_primary', 'label' => 'প্রধান নম্বর', 'type' => 'checkbox'],
                ],
            ],

            // ───────────────────────── অন্যান্য ─────────────────────────
            // ───────────────────────── হেডার ও ফুটার ─────────────────────────
            'header-menu' => [
                'model' => MenuItem::class,
                'scope' => ['location' => 'header'],
                'title' => 'হেডার মেনু',
                'singular' => 'হেডার মেনু আইটেম',
                'intro' => 'পাবলিক সাইটের উপরের মেনু। "ক্রম" যত ছোট, আইটেমটি তত আগে দেখাবে।',
                'order' => ['sort', 'asc'],
                'search' => ['label', 'url'],
                'columns' => [
                    'label' => 'নাম',
                    'url' => 'লিংক',
                    'sort' => 'ক্রম',
                    'is_active' => ['label' => 'দেখাবে', 'type' => 'bool'],
                ],
                'fields' => static::menuItemFields(),
            ],

            'footer-menus' => [
                'model' => FooterMenu::class,
                'title' => 'ফুটার মেনু (কলাম)',
                'singular' => 'ফুটার মেনু',
                'intro' => 'ফুটারের প্রতিটি মেনু একটি আলাদা কলাম। মেনু মুছলে তার সব লিংকও মুছে যাবে।',
                'withCount' => ['items'],
                'order' => ['sort', 'asc'],
                'search' => ['title'],
                'columns' => [
                    'title' => 'শিরোনাম',
                    'items_count' => ['label' => 'লিংক', 'type' => 'num'],
                    'sort' => 'ক্রম',
                    'is_active' => ['label' => 'দেখাবে', 'type' => 'bool'],
                ],
                'fields' => [
                    ['name' => 'title', 'label' => 'মেনুর শিরোনাম', 'type' => 'text', 'rules' => 'required|string|max:100'],
                    ['name' => 'sort', 'label' => 'ক্রম', 'type' => 'number', 'rules' => 'required|integer|min:0', 'default' => 10],
                    ['name' => 'is_active', 'label' => 'সাইটে দেখাবে', 'type' => 'checkbox', 'default' => true],
                ],
            ],

            'footer-items' => [
                'model' => MenuItem::class,
                'scope' => ['location' => 'footer'],
                'title' => 'ফুটার লিংক',
                'singular' => 'ফুটার লিংক',
                'with' => ['footerMenu'],
                'order' => ['sort', 'asc'],
                'search' => ['label', 'url', 'footerMenu.title'],
                'columns' => [
                    'label' => 'নাম',
                    'footerMenu.title' => 'কোন মেনুতে (খালি = নিচের সারি)',
                    'url' => 'লিংক',
                    'sort' => 'ক্রম',
                    'is_active' => ['label' => 'দেখাবে', 'type' => 'bool'],
                ],
                'fields' => array_merge([
                    ['name' => 'footer_menu_id', 'label' => 'কোন ফুটার মেনুতে', 'type' => 'belongsTo', 'model' => FooterMenu::class, 'display' => 'title', 'order' => 'sort', 'rules' => 'nullable|exists:footer_menus,id', 'help' => 'খালি রাখলে কপিরাইটের সাথে নিচের সারিতে দেখাবে'],
                ], static::menuItemFields()),
            ],

            'footer-settings' => [
                'model' => FooterSetting::class,
                'title' => 'কপিরাইট ও ফুটার লেখা',
                'singular' => 'ফুটার সেটিংস',
                'creatable' => false,
                'deletable' => false,
                'columns' => [
                    'copyright' => 'কপিরাইট লেখা',
                    'report_title' => 'অভিযোগ অংশের শিরোনাম',
                    'show_report' => ['label' => 'অভিযোগ অংশ', 'type' => 'bool'],
                ],
                'fields' => [
                    ['name' => 'copyright', 'label' => 'কপিরাইট লেখা', 'type' => 'text', 'rules' => 'nullable|string|max:255', 'help' => '{year} লিখলে চলতি সাল, {site} লিখলে সাইটের নাম বসবে'],
                    ['name' => 'about', 'label' => 'পরিচিতি (লোগোর নিচের লেখা)', 'type' => 'textarea', 'rules' => 'nullable|string|max:2000'],
                    ['name' => 'show_report', 'label' => 'অভিযোগ/তথ্য জানান অংশ দেখাবে', 'type' => 'checkbox'],
                    ['name' => 'report_title', 'label' => 'অভিযোগ অংশের শিরোনাম', 'type' => 'text', 'rules' => 'nullable|string|max:150'],
                    ['name' => 'report_button', 'label' => 'বাটনের লেখা', 'type' => 'text', 'rules' => 'nullable|string|max:60'],
                    ['name' => 'report_text', 'label' => 'অভিযোগ অংশের লেখা', 'type' => 'textarea', 'rules' => 'nullable|string|max:1000'],
                ],
            ],

            'reports' => [
                'model' => Report::class,
                'title' => 'জনগণের অভিযোগ/সংশোধনী',
                'singular' => 'অভিযোগ',
                'order' => ['created_at', 'desc'],
                'search' => ['subject', 'message', 'reporter_phone'],
                'filter' => ['name' => 'status', 'label' => 'অবস্থা', 'options' => ['new' => 'নতুন', 'seen' => 'দেখা হয়েছে', 'resolved' => 'নিষ্পত্তি']],
                'creatable' => false,
                'columns' => [
                    'created_at' => ['label' => 'তারিখ', 'type' => 'date'],
                    'subject' => 'বিষয়',
                    'reporter_name' => 'নাম',
                    'reporter_phone' => 'ফোন',
                    'status' => ['label' => 'অবস্থা', 'type' => 'map', 'map' => ['new' => 'নতুন', 'seen' => 'দেখা হয়েছে', 'resolved' => 'নিষ্পত্তি']],
                ],
                'fields' => [
                    ['name' => 'subject', 'label' => 'বিষয়', 'type' => 'text', 'rules' => 'required|string|max:255'],
                    ['name' => 'message', 'label' => 'বার্তা', 'type' => 'textarea', 'rules' => 'required|string'],
                    ['name' => 'reporter_name', 'label' => 'নাম', 'type' => 'text', 'rules' => 'nullable|string|max:120'],
                    ['name' => 'reporter_phone', 'label' => 'ফোন', 'type' => 'text', 'rules' => 'nullable|string|max:40'],
                    ['name' => 'page_url', 'label' => 'কোন পাতা থেকে', 'type' => 'text', 'rules' => 'nullable|string|max:255'],
                    ['name' => 'status', 'label' => 'অবস্থা', 'type' => 'select', 'options' => ['new' => 'নতুন', 'seen' => 'দেখা হয়েছে', 'resolved' => 'নিষ্পত্তি'], 'rules' => 'required'],
                ],
            ],

            'users' => [
                'model' => User::class,
                'title' => 'অ্যাডমিন ব্যবহারকারী',
                'singular' => 'ব্যবহারকারী',
                'order' => ['name', 'asc'],
                'search' => ['name', 'email', 'phone'],
                'columns' => [
                    'name' => 'নাম',
                    'email' => 'ইমেইল',
                    'phone' => 'ফোন',
                    'is_admin' => ['label' => 'অ্যাডমিন', 'type' => 'bool'],
                ],
                'fields' => [
                    ['name' => 'name', 'label' => 'নাম', 'type' => 'text', 'rules' => 'required|string|max:255'],
                    ['name' => 'email', 'label' => 'ইমেইল (লগইন)', 'type' => 'email', 'rules' => 'required|email|max:255|unique:users,email,{id}'],
                    ['name' => 'phone', 'label' => 'ফোন', 'type' => 'text', 'rules' => 'nullable|string|max:30'],
                    ['name' => 'password', 'label' => 'পাসওয়ার্ড', 'type' => 'password', 'rules' => 'nullable|string|min:8', 'rules_create' => 'required|string|min:8', 'help' => 'পরিবর্তন না করতে চাইলে খালি রাখুন'],
                    ['name' => 'is_admin', 'label' => 'অ্যাডমিন অধিকার', 'type' => 'checkbox', 'default' => true],
                ],
            ],
        ];
    }

    protected static function menuItemFields(): array
    {
        return [
            ['name' => 'label', 'label' => 'মেনুর নাম', 'type' => 'text', 'rules' => 'required|string|max:100'],
            ['name' => 'url', 'label' => 'লিংক', 'type' => 'text', 'rules' => 'required|string|max:255|starts_with:/,http://,https://,tel:,mailto:,#', 'help' => 'সাইটের পাতা: / , /routes , /launches , /speedboats , /fares — অথবা https:// দিয়ে বাইরের লিংক'],
            ['name' => 'sort', 'label' => 'ক্রম', 'type' => 'number', 'rules' => 'required|integer|min:0', 'default' => 10],
            ['name' => 'new_tab', 'label' => 'নতুন ট্যাবে খুলবে', 'type' => 'checkbox'],
            ['name' => 'is_active', 'label' => 'সাইটে দেখাবে', 'type' => 'checkbox', 'default' => true],
        ];
    }

    /** Flatten fields of a resource (sections or plain list). */
    public static function fields(array $resource): array
    {
        if (isset($resource['sections'])) {
            return array_merge(...array_values($resource['sections']));
        }

        return $resource['fields'] ?? [];
    }

    public static function sections(array $resource): array
    {
        return $resource['sections'] ?? ['' => $resource['fields'] ?? []];
    }
}
