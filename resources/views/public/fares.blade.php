@extends('layouts.app')
@section('title', 'ভাড়ার চার্ট ও ক্যালকুলেটর')

@section('content')
    <section class="bg-deep-800 py-8 text-white">
        <div class="lf-container">
            <h1 class="text-2xl font-bold md:text-3xl">শ্রেণিভিত্তিক সরকারি ভাড়ার চার্ট</h1>
            @if ($rate)
                <p class="mt-1 text-deep-100">{{ $rate->title }}@if ($rate->memo_no) · স্মারক {{ $rate->memo_no }}@endif</p>
            @endif
        </div>
    </section>

    <div class="lf-container mt-8 grid gap-8 lg:grid-cols-[3fr_2fr]">
        <section>
            <h2 class="lf-section-title">ভাড়া নির্ধারণ পদ্ধতি</h2>
            @if ($rate)
                <div class="lf-card-accent mb-4 p-4 text-sm leading-relaxed">
                    <strong>ডেক (৩য়) শ্রেণি:</strong> প্রথম {{ bn_km($rate->threshold_km) }} কিলোমিটার পর্যন্ত প্রতি কি.মি. জনপ্রতি {{ bn($rate->launch_rate_first) }} টাকা,
                    পরবর্তী প্রতি কি.মি. {{ bn($rate->launch_rate_after) }} টাকা; জনপ্রতি সর্বনিম্ন ভাড়া {{ bn_money($rate->launch_min_fare) }} টাকা।
                    প্রতিবন্ধী ব্যক্তি ও একজন সহযোগীর জন্য ডেক ভাড়ায় {{ bn($rate->disabled_discount_percent) }}% রেয়াত।
                    @if ($rate->document)<a href="{{ asset($rate->document) }}" target="_blank" class="ml-1 font-semibold text-buoy-600 underline">প্রজ্ঞাপন দেখুন</a>@endif
                </div>
            @endif
            <div class="lf-card overflow-x-auto">
                <table class="lf-table lf-stack">
                    <thead><tr><th>শ্রেণি</th><th>বিবরণ</th><th>এসি/নন-এসি</th><th>একক</th><th class="lf-num">ডেক ভাড়ার গুণ</th></tr></thead>
                    <tbody>
                        @foreach ($classes as $c)
                            <tr>
                                <td class="whitespace-nowrap font-semibold">{{ $c->name_bn }}<div class="text-xs font-normal text-deep-500">{{ $c->group_bn }}</div></td>
                                <td class="text-xs text-deep-700">{{ $c->description }}</td>
                                <td><span class="{{ $c->is_ac ? 'lf-badge-ac' : 'lf-badge-nonac' }}">{{ $c->is_ac ? 'এসি' : 'নন-এসি' }}</span></td>
                                <td class="whitespace-nowrap">{{ $c->unit_label }}</td>
                                <td class="lf-num font-bold">× {{ bn(rtrim(rtrim(number_format($c->multiplier, 2), '0'), '.')) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section x-data="fareCalc(@js($calcConfig), 68)">
            <h2 class="lf-section-title">ভাড়া ক্যালকুলেটর</h2>
            <div class="lf-card p-4">
                <label class="lf-label" for="km">দূরত্ব (কিলোমিটার)</label>
                <input id="km" type="number" min="0" step="0.25" x-model.number="km" class="lf-input text-lg">
                <div class="mt-4 flex items-baseline justify-between rounded bg-deep-800 px-4 py-3 text-white">
                    <span>ডেক ভাড়া (জনপ্রতি)</span>
                    <span class="text-2xl font-bold">৳<span x-text="bnMoney(deck)"></span></span>
                </div>
                <table class="mt-3 w-full text-sm">
                    <template x-for="c in cfg.classes.filter(c => c.mult !== 1)" :key="c.code">
                        <tr class="border-b border-sand-100">
                            <td class="py-1.5"><span class="font-medium" x-text="c.name"></span> <span class="text-xs text-deep-500" x-text="'· ' + c.unit"></span></td>
                            <td class="py-1.5"><span :class="c.ac ? 'lf-badge-ac' : 'lf-badge-nonac'" x-text="c.ac ? 'এসি' : 'নন-এসি'"></span></td>
                            <td class="py-1.5 text-right font-semibold tabular-nums">৳<span x-text="bnMoney(fare(c.mult))"></span></td>
                        </tr>
                    </template>
                </table>
                <p class="mt-3 text-xs text-deep-500">দুই ঘাটের দূরত্ব জানতে রুটের পাতা দেখুন। সরকারি তালিকায় কোনো ঘাটের ব্যতিক্রমী ভাড়া থাকলে অনুসন্ধানের ফলাফলে সেটি দেখানো হয়।</p>
            </div>
        </section>
    </div>
@endsection
