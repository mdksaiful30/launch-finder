@extends('layouts.admin')
@section('title', 'সারসংক্ষেপ')

@section('content')
    <h1 class="mb-5 text-2xl font-bold text-deep-900">সারসংক্ষেপ</h1>

    <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
        @foreach ($stats as $s)
            <a href="{{ route('admin.crud.index', $s['slug']) }}" class="lf-card-accent px-4 py-3 hover:bg-sand-50">
                <div class="text-2xl font-bold text-deep-800">{{ bn($s['value']) }}</div>
                <div class="text-sm text-deep-600">{{ $s['label'] }}</div>
            </a>
        @endforeach
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-[3fr_2fr]">
        <section class="lf-card p-5">
            <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold">কেন্দ্রীয় ভাড়ার হার</h2>
                    <p class="text-sm text-deep-600">সরকার/বিআইডব্লিউটিএ ভাড়া পরিবর্তন করলে নতুন প্রজ্ঞাপন যোগ করে সক্রিয় করুন — সব রুটের সব শ্রেণির ভাড়া সাথে সাথে বদলে যাবে।</p>
                </div>
                <div class="flex gap-2">
                    <a href="{{ route('admin.crud.create', 'fare-rates') }}" class="lf-btn-primary">নতুন হার যোগ</a>
                    @if ($rate)<a href="{{ route('admin.crud.edit', ['fare-rates', $rate->id]) }}" class="lf-btn-ghost">সক্রিয় হার সম্পাদনা</a>@endif
                </div>
            </div>
            @if ($rate)
                <div class="grid gap-3 sm:grid-cols-4">
                    <div class="rounded bg-deep-50 p-3"><div class="text-xs text-deep-500">প্রথম {{ bn_km($rate->threshold_km) }} কি.মি.</div><div class="text-xl font-bold">৳{{ bn($rate->launch_rate_first) }}<span class="text-sm font-normal">/কি.মি.</span></div></div>
                    <div class="rounded bg-deep-50 p-3"><div class="text-xs text-deep-500">পরবর্তী</div><div class="text-xl font-bold">৳{{ bn($rate->launch_rate_after) }}<span class="text-sm font-normal">/কি.মি.</span></div></div>
                    <div class="rounded bg-deep-50 p-3"><div class="text-xs text-deep-500">সর্বনিম্ন</div><div class="text-xl font-bold">৳{{ bn_money($rate->launch_min_fare) }}</div></div>
                    <div class="rounded bg-deep-50 p-3"><div class="text-xs text-deep-500">কার্যকর</div><div class="text-lg font-bold">{{ $rate->effective_from ? bn($rate->effective_from->format('d-m-Y')) : '—' }}</div></div>
                </div>
                <div class="mt-4 overflow-x-auto">
                    <table class="lf-table">
                        <thead><tr><th>নমুনা দূরত্ব</th>@foreach ($sample as $s)<th class="lf-num">{{ bn_km($s['km']) }} কি.মি.</th>@endforeach</tr></thead>
                        <tbody><tr><td>ডেক ভাড়া</td>@foreach ($sample as $s)<td class="lf-num font-bold">৳{{ bn_money($s['deck']) }}</td>@endforeach</tr></tbody>
                    </table>
                </div>
            @else
                <div class="rounded bg-red-50 p-4 text-sm text-red-800">কোনো ভাড়ার হার সক্রিয় নেই। একটি হার যোগ করে সক্রিয় করুন।</div>
            @endif

            @if ($rates->count() > 1)
                <h3 class="mb-2 mt-6 text-sm font-semibold text-deep-700">পূর্ববর্তী/অন্যান্য হার</h3>
                <ul class="divide-y divide-sand-100 text-sm">
                    @foreach ($rates as $r)
                        <li class="flex items-center justify-between gap-3 py-2">
                            <span>{{ $r->title }} <span class="text-deep-500">({{ bn($r->launch_rate_first) }}/{{ bn($r->launch_rate_after) }})</span></span>
                            @if ($r->is_active)
                                <span class="lf-badge-ok">সক্রিয়</span>
                            @else
                                <form method="POST" action="{{ route('admin.fare-rates.activate', $r->id) }}">@csrf<button class="lf-btn-ghost lf-btn-sm">সক্রিয় করুন</button></form>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <div class="space-y-6">
            <section class="lf-card p-5">
                <h2 class="mb-3 text-lg font-bold">তথ্যের ঘাটতি</h2>
                <ul class="space-y-2 text-sm">
                    <li class="flex justify-between"><a class="hover:text-buoy-600" href="{{ route('admin.crud.index', 'routes') }}">সময়সূচি নেই এমন রুট</a><strong>{{ bn($gaps['routesWithoutSchedules']) }}</strong></li>
                    <li class="flex justify-between"><a class="hover:text-buoy-600" href="{{ route('admin.crud.index', 'vessels') }}">মোবাইল নম্বর নেই এমন লঞ্চ</a><strong>{{ bn($gaps['vesselsWithoutPhone']) }}</strong></li>
                    <li class="flex justify-between"><a class="hover:text-buoy-600" href="{{ route('admin.crud.index', 'vessels') }}">ছবি নেই এমন লঞ্চ</a><strong>{{ bn($gaps['vesselsWithoutImage']) }}</strong></li>
                    <li class="flex justify-between"><a class="hover:text-buoy-600" href="{{ route('admin.crud.index', 'schedules') }}">যাচাই বাকি সময়সূচি</a><strong>{{ bn($gaps['unverifiedSchedules']) }}</strong></li>
                </ul>
            </section>

            <section class="lf-card p-5">
                <div class="mb-3 flex items-center justify-between"><h2 class="text-lg font-bold">সাম্প্রতিক অভিযোগ</h2><a href="{{ route('admin.crud.index', 'reports') }}" class="text-sm text-buoy-600 hover:underline">সব দেখুন</a></div>
                @forelse ($reports as $rep)
                    <a href="{{ route('admin.crud.edit', ['reports', $rep->id]) }}" class="block border-b border-sand-100 py-2 text-sm last:border-0 hover:text-buoy-600">
                        <span class="font-medium">{{ $rep->subject }}</span>
                        <span class="block text-xs text-deep-500">{{ bn($rep->created_at->format('d-m-Y H:i')) }} · {{ $rep->status === 'new' ? 'নতুন' : ($rep->status === 'seen' ? 'দেখা হয়েছে' : 'নিষ্পত্তি') }}</span>
                    </a>
                @empty
                    <p class="text-sm text-deep-500">কোনো অভিযোগ নেই।</p>
                @endforelse
            </section>
        </div>
    </div>
@endsection
