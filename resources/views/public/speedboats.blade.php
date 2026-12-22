@extends('layouts.app')
@section('title', 'স্পিডবোটের ভাড়া')

@section('content')
    <section class="bg-deep-800 py-8 text-white">
        <div class="lf-container">
            <h1 class="text-2xl font-bold md:text-3xl">স্পিডবোটের নৌরুট ও সরকার নির্ধারিত ভাড়া</h1>
            <p class="mt-1 text-deep-100">{{ bn($total) }}টি রুট · স্পিডবোটে শ্রেণিভেদ নেই, ভাড়া জনপ্রতি</p>
        </div>
    </section>

    <div class="lf-container mt-8 space-y-8">
        @if ($rate)
            <div class="lf-card overflow-x-auto">
                <table class="lf-table lf-stack">
                    <thead><tr><th>নৌপথের ধরন</th><th class="lf-num">প্রথম {{ bn_km($rate->speed_step_km) }} কি.মি.</th><th class="lf-num">পরবর্তী {{ bn_km($rate->speed_step_km) }} কি.মি.</th><th class="lf-num">অবশিষ্ট দূরত্ব</th></tr></thead>
                    <tbody>
                        <tr><td class="font-semibold">শান্ত</td><td class="lf-num">{{ bn($rate->speed_calm_first) }} টাকা/কি.মি.</td><td class="lf-num">{{ bn($rate->speed_calm_second) }} টাকা/কি.মি.</td><td class="lf-num">{{ bn($rate->speed_calm_rest) }} টাকা/কি.মি.</td></tr>
                        <tr><td class="font-semibold">অশান্ত</td><td class="lf-num">{{ bn($rate->speed_rough_first) }} টাকা/কি.মি.</td><td class="lf-num" colspan="2" data-label="{{ 'অবশিষ্ট দূরত্ব' }}">{{ bn($rate->speed_rough_rest) }} টাকা/কি.মি.</td></tr>
                    </tbody>
                </table>
            </div>
        @endif

        @foreach ($groups as $port => $list)
            <section>
                <h2 class="lf-section-title">{{ $port }}</h2>
                <div class="lf-card overflow-x-auto">
                    <table class="lf-table lf-stack">
                        <thead><tr><th class="w-24">কোড</th><th>নৌরুট</th><th>নৌপথ</th><th class="lf-num">নির্ধারিত ভাড়া</th><th></th></tr></thead>
                        <tbody>
                            @foreach ($list as $sb)
                                <tr>
                                    <td class="text-xs font-semibold text-deep-500">{{ $sb->code }}</td>
                                    <td class="font-medium">{{ $sb->name_bn }}</td>
                                    <td><span class="{{ $sb->waterway === 'rough' ? 'lf-badge-warn' : 'lf-badge-ac' }}">{{ config('launch.waterways.'.$sb->waterway) }}</span></td>
                                    <td class="lf-num text-base font-bold">৳{{ bn_money($sb->official_fare) }}</td>
                                    <td class="text-right">@if ($sb->from_ghat_id && $sb->to_ghat_id)<a class="text-xs font-semibold text-buoy-600 hover:underline" href="{{ route('search', ['from' => $sb->from_ghat_id, 'to' => $sb->to_ghat_id]) }}">বিস্তারিত</a>@endif</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endforeach
    </div>
@endsection
