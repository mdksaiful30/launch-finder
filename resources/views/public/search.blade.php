@extends('layouts.app')
@section('title', $from->name_bn.' থেকে '.$to->name_bn)

@section('content')
    <section class="bg-deep-800 pb-6 pt-6 text-white">
        <div class="lf-container">
            <div class="rounded-md bg-white p-4 text-deep-950">
                <x-search-form :options="$ghatOptions" :from="$from->id" :to="$to->id" />
            </div>
            <h1 class="mt-6 text-2xl font-bold md:text-3xl">{{ $from->name_bn }} <span class="text-buoy-400">→</span> {{ $to->name_bn }}</h1>
            <p class="mt-1 text-sm text-deep-100">
                {{ bn($options->count()) }}টি সরকারি লঞ্চ নৌরুটে এই দুই ঘাট আছে
                @if ($speedboats->isNotEmpty()) · {{ bn($speedboats->count()) }}টি স্পিডবোট রুট @endif
            </p>
        </div>
    </section>

    <div class="lf-container mt-8 space-y-10">
        @if ($options->isEmpty() && $speedboats->isEmpty())
            <div class="lf-card-accent p-6">
                <h2 class="text-lg font-bold">সরাসরি নৌরুট পাওয়া যায়নি</h2>
                <p class="mt-2 text-sm text-deep-700">এই দুই ঘাটকে যুক্ত করে এমন কোনো সরকারি লঞ্চ রুট তালিকায় নেই। কাছাকাছি কোনো বড় ঘাট (যেমন জেলা সদর) দিয়ে আবার খুঁজুন, অথবা <a class="font-semibold text-buoy-600 underline" href="{{ route('routes.index') }}">সকল নৌরুট</a> দেখুন।</p>
            </div>
        @endif

        @foreach ($options as $opt)
            @php($route = $opt['route'])
            <article class="lf-card overflow-hidden">
                <header class="flex flex-wrap items-center justify-between gap-3 border-b border-sand-200 bg-sand-50 px-4 py-3">
                    <div>
                        <div class="text-xs font-semibold text-deep-500">{{ $route->code }} · {{ $route->category }}</div>
                        <h2 class="text-lg font-bold"><a class="hover:text-buoy-600" href="{{ route('routes.show', $route) }}">নৌপথ: {{ $route->name_bn }}</a></h2>
                    </div>
                    <div class="flex items-center gap-4 text-right">
                        <div><div class="text-xs text-deep-500">দূরত্ব</div><div class="text-lg font-bold">{{ bn_km($opt['fare']['km']) }} কি.মি.</div></div>
                        <div><div class="text-xs text-deep-500">ডেক ভাড়া</div><div class="text-lg font-bold text-buoy-600">৳{{ bn_money($opt['fare']['deck']) }}</div></div>
                    </div>
                </header>

                <div class="space-y-8 p-4">
                    <section>
                        <h3 class="lf-section-title">সরকার নির্ধারিত ভাড়া (শ্রেণিভিত্তিক)</h3>
                        @include('partials.fare-classes', ['fare' => $opt['fare']])
                        <p class="mt-2 text-xs text-deep-500">
                            প্রতিবন্ধী ব্যক্তি ও একজন সহযোগী: ডেক ভাড়ায় {{ bn($rate?->disabled_discount_percent ?? 50) }}% রেয়াত।
                            @if ($opt['fare']['override']) সরকারি তালিকায় মুদ্রিত ব্যতিক্রমী ভাড়া প্রয়োগ করা হয়েছে। @endif
                        </p>
                    </section>

                    <section>
                        <h3 class="lf-section-title">সরকারি ভাড়া বনাম কোম্পানির আদায়কৃত ভাড়া</h3>
                        @if ($opt['company']->isEmpty())
                            <p class="text-sm text-deep-500">এই রুটে কোম্পানির আদায়কৃত ভাড়ার তথ্য এখনো যুক্ত হয়নি।</p>
                        @else
                            <div class="overflow-x-auto">
                                <table class="lf-table lf-stack">
                                    <thead><tr><th>কোম্পানির শ্রেণি</th><th class="lf-num">কোম্পানির ভাড়া</th><th>সমতুল্য সরকারি শ্রেণি</th><th class="lf-num">সরকারি ভাড়া</th><th>পার্থক্য</th><th>তারিখ</th></tr></thead>
                                    <tbody>
                                        @foreach ($opt['company'] as $cf)
                                            @php($gov = $cf->fareClass ? ($opt['fare']['classes'][$cf->fareClass->code]['fare'] ?? null) : null)
                                            <tr>
                                                <td class="font-medium">{{ $cf->label }}@if ($cf->vessel)<div class="text-xs text-deep-500">{{ $cf->vessel->name_bn }}</div>@endif</td>
                                                <td class="lf-num font-semibold">৳{{ bn_money($cf->amount) }}</td>
                                                <td>{{ $cf->fareClass?->name_bn ?? '—' }}</td>
                                                <td class="lf-num">{{ $gov !== null ? '৳'.bn_money($gov) : '—' }}</td>
                                                <td>
                                                    @if ($gov !== null)
                                                        @if ($cf->amount > $gov)
                                                            <span class="lf-badge bg-red-100 text-red-800">৳{{ bn_money($cf->amount - $gov) }} বেশি</span>
                                                        @elseif ($cf->amount < $gov)
                                                            <span class="lf-badge-ok">৳{{ bn_money($gov - $cf->amount) }} কম</span>
                                                        @else
                                                            <span class="lf-badge-ok">সমান</span>
                                                        @endif
                                                    @endif
                                                </td>
                                                <td class="text-xs text-deep-500">@if ($cf->collected_on){{ bn($cf->collected_on->format('d-m-Y')) }}@endif</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </section>

                    <section>
                        <h3 class="lf-section-title">সময়সূচি ও লঞ্চ ({{ $from->name_bn }} থেকে {{ $to->name_bn }})</h3>
                        @if ($opt['trips']->isEmpty())
                            <p class="text-sm text-deep-500">এই দিকের ট্রিপের সময়সূচি এখনো যুক্ত হয়নি। <a class="font-semibold text-buoy-600 hover:underline" href="{{ route('routes.show', $route) }}">রুটের পাতায়</a> অন্য দিকের ট্রিপ দেখুন।</p>
                        @else
                            @include('partials.trips', ['trips' => $opt['trips']])
                        @endif
                    </section>
                </div>
            </article>
        @endforeach

        @if ($speedboats->isNotEmpty())
            <section>
                <h2 class="lf-section-title">স্পিডবোট</h2>
                <div class="lf-card overflow-x-auto">
                    <table class="lf-table lf-stack">
                        <thead><tr><th>নৌরুট</th><th>নদী বন্দর</th><th>নৌপথ</th><th class="lf-num">সরকার নির্ধারিত ভাড়া (জনপ্রতি)</th></tr></thead>
                        <tbody>
                            @foreach ($speedboats as $sb)
                                <tr><td class="font-medium">{{ $sb->name_bn }}</td><td>{{ $sb->riverPort?->name_bn }}</td><td>{{ config('launch.waterways.'.$sb->waterway) }}</td><td class="lf-num font-bold">৳{{ bn_money($sb->official_fare) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        <section class="grid gap-4 md:grid-cols-2">
            @foreach (['from' => $from, 'to' => $to] as $key => $ghat)
                <div class="lf-card p-4">
                    <h3 class="mb-2 font-bold">{{ $ghat->name_bn }} ঘাট — যোগাযোগ</h3>
                    @if ($ghat->phone)<a href="tel:{{ preg_replace('/[^0-9+]/', '', en_digits($ghat->phone)) }}" class="mb-1 block font-semibold">{{ $ghat->phone }}</a>@endif
                    @include('partials.contacts', ['contacts' => $endContacts[$key]])
                </div>
            @endforeach
        </section>
    </div>
@endsection
