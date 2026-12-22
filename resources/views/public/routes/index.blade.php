@extends('layouts.app')
@section('title', 'সকল নৌরুট')

@section('content')
    <section class="bg-deep-800 py-8 text-white">
        <div class="lf-container">
            <h1 class="text-2xl font-bold md:text-3xl">সকল নৌরুট</h1>
            <p class="mt-1 text-deep-100">বিআইডব্লিউটিএ-র ঘাটভিত্তিক যাত্রীভাড়ার তালিকা অনুযায়ী {{ bn($total) }}টি লঞ্চ নৌরুট</p>
        </div>
    </section>

    <div class="lf-container mt-6" x-data="{ q: '' }">
        <input x-model="q" type="search" class="lf-input mb-6 max-w-md" placeholder="রুট বা ঘাটের নাম দিয়ে খুঁজুন…">

        @foreach ($grouped as $category => $routes)
            <section id="cat-{{ $loop->index }}" class="mb-10">
                <h2 class="lf-section-title">{{ $category }} <span class="text-sm font-normal text-deep-500">({{ bn($routes->count()) }}টি)</span></h2>
                <div class="lf-card overflow-x-auto">
                    <table class="lf-table lf-stack">
                        <thead>
                            <tr><th class="w-24">রুট কোড</th><th>নৌপথ</th><th>উৎস</th><th>শেষ গন্তব্য</th><th class="lf-num">দূরত্ব</th><th class="lf-num">ঘাট</th><th class="lf-num">ট্রিপ</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($routes as $route)
                                <tr x-show="!q || @js(mb_strtolower($route->name_bn.' '.$route->code.' '.$route->origin?->name_bn.' '.$route->destination?->name_bn)).includes(q.toLowerCase())">
                                    <td class="text-xs font-semibold text-deep-500">{{ $route->code }}</td>
                                    <td><a href="{{ route('routes.show', $route) }}" class="font-semibold text-deep-800 hover:text-buoy-600">{{ $route->name_bn }}</a></td>
                                    <td>{{ $route->origin?->name_bn }}</td>
                                    <td>{{ $route->destination?->name_bn }}</td>
                                    <td class="lf-num">{{ bn_km($route->total_km) }} কি.মি.</td>
                                    <td class="lf-num">{{ bn($route->stops_count) }}</td>
                                    <td class="lf-num">{{ $route->schedules_count ? bn($route->schedules_count) : '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endforeach
    </div>
@endsection
