@extends('layouts.app')
@section('title', $route->name_bn)

@section('content')
    <section class="bg-deep-800 py-8 text-white">
        <div class="lf-container">
            <a href="{{ route('routes.index') }}" class="text-sm text-deep-200 hover:text-white">← সকল নৌরুট</a>
            <div class="mt-2 text-xs font-semibold text-buoy-200">{{ $route->code }} · {{ $route->category }}</div>
            <h1 class="text-2xl font-bold md:text-3xl">নৌপথ: {{ $route->name_bn }}</h1>
            <div class="mt-3 flex flex-wrap gap-x-6 gap-y-1 text-sm text-deep-100">
                <span>মোট দূরত্ব: <strong class="text-white">{{ bn_km($route->total_km) }} কি.মি.</strong></span>
                <span>ঘাট: <strong class="text-white">{{ bn($route->stops->count()) }}টি</strong></span>
                <span>নির্ধারিত ট্রিপ: <strong class="text-white">{{ bn($route->schedules->count()) }}টি</strong></span>
            </div>
        </div>
    </section>

    <div class="lf-container mt-8 space-y-10">
        <section>
            <h2 class="lf-section-title">{{ $route->stops->first()?->ghat?->name_bn }} থেকে প্রতিটি ঘাটের শ্রেণিভিত্তিক সরকারি ভাড়া (টাকা)</h2>
            {{-- One collapsible panel per ghat, so no sideways scrolling on any screen --}}
            <div class="space-y-3">
                @forelse ($rows as $row)
                    <details class="lf-card group" @if ($loop->first) open @endif>
                        <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-x-4 gap-y-1 px-4 py-3 [&::-webkit-details-marker]:hidden">
                            <span class="flex items-center gap-3">
                                <span class="text-buoy-600 transition-transform group-open:rotate-90" aria-hidden="true">▶</span>
                                <span class="font-bold text-deep-900">{{ $row['stop']->ghat->name_bn }}</span>
                                <span class="text-sm text-deep-500">{{ bn_km($row['stop']->km_from_origin) }} কি.মি.</span>
                            </span>
                            @if (isset($row['fare']['classes']['DECK']['fare']))
                                <span class="text-sm text-deep-500">ডেক <strong class="text-base text-deep-900">৳{{ bn_money($row['fare']['classes']['DECK']['fare']) }}</strong></span>
                            @endif
                        </summary>
                        <div class="grid items-start gap-3 border-t border-sand-100 p-3 md:grid-cols-2 lg:grid-cols-3">
                            @foreach ($classes->groupBy('group_bn') as $group => $items)
                                <div class="rounded-md border border-deep-100">
                                    <h3 class="border-b border-deep-100 bg-deep-50 px-3 py-1.5 text-sm font-bold text-deep-800">{{ $group }}</h3>
                                    <ul class="divide-y divide-sand-100">
                                        @foreach ($items as $c)
                                            <li class="flex items-center justify-between gap-3 px-3 py-2">
                                                <span class="min-w-0 text-sm">{{ $c->name_bn }}<span class="block text-xs text-deep-500">{{ $c->is_ac ? 'এসি' : 'নন-এসি' }} · {{ $c->unit_label }}</span></span>
                                                <span class="shrink-0 font-bold tabular-nums text-deep-900">{{ isset($row['fare']['classes'][$c->code]['fare']) ? '৳'.bn_money($row['fare']['classes'][$c->code]['fare']) : '—' }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endforeach
                        </div>
                    </details>
                @empty
                    <div class="lf-card p-4 text-sm text-deep-500">এই রুটে কোনো ঘাট যুক্ত হয়নি।</div>
                @endforelse
            </div>
            <p class="mt-2 text-xs text-deep-500">মধ্যবর্তী দুই ঘাটের ভাড়া জানতে নিচের ক্যালকুলেটর ব্যবহার করুন অথবা হোম পেজে উৎস-গন্তব্য বেছে খুঁজুন।</p>
        </section>

        <section x-data="{ a: '{{ $route->stops->first()?->ghat_id }}', b: '{{ $route->stops->last()?->ghat_id }}' }" class="lf-card p-4">
            <h2 class="lf-section-title">এই রুটের যেকোনো দুই ঘাটের ভাড়া</h2>
            <form method="GET" action="{{ route('search') }}" class="grid items-end gap-3 sm:grid-cols-[1fr_1fr_auto]">
                <div><label class="lf-label">থেকে</label><select name="from" x-model="a" class="lf-input">@foreach ($route->stops as $s)<option value="{{ $s->ghat_id }}">{{ $s->ghat->name_bn }} ({{ bn_km($s->km_from_origin) }} কি.মি.)</option>@endforeach</select></div>
                <div><label class="lf-label">পর্যন্ত</label><select name="to" x-model="b" class="lf-input">@foreach ($route->stops as $s)<option value="{{ $s->ghat_id }}">{{ $s->ghat->name_bn }} ({{ bn_km($s->km_from_origin) }} কি.মি.)</option>@endforeach</select></div>
                <button class="lf-btn-primary" :disabled="a === b">ভাড়া ও লঞ্চ দেখুন</button>
            </form>
        </section>

        <section>
            <h2 class="lf-section-title">সময়সূচি ও লঞ্চের তালিকা</h2>
            @forelse ($directions as $label => $trips)
                <h3 class="mb-2 mt-6 font-bold text-deep-800">{{ $label }} <span class="text-sm font-normal text-deep-500">({{ bn($trips->count()) }}টি ট্রিপ)</span></h3>
                <div class="lf-card">@include('partials.trips', ['trips' => $trips])</div>
            @empty
                <div class="lf-card-accent p-4 text-sm text-deep-600">এই রুটে চলাচলকারী লঞ্চের সময়সূচি এখনো যুক্ত হয়নি।</div>
            @endforelse
        </section>

        @if ($route->companyFares->isNotEmpty())
            <section>
                <h2 class="lf-section-title">কোম্পানির আদায়কৃত ভাড়া</h2>
                <div class="lf-card overflow-x-auto">
                    <table class="lf-table lf-stack">
                        <thead><tr><th>যাত্রাপথ</th><th>শ্রেণি</th><th class="lf-num">ভাড়া</th><th>সমতুল্য সরকারি শ্রেণি</th></tr></thead>
                        <tbody>
                            @foreach ($route->companyFares as $cf)
                                <tr>
                                    <td>{{ $cf->fromGhat?->name_bn }} → {{ $cf->toGhat?->name_bn }}</td>
                                    <td class="font-medium">{{ $cf->label }}</td>
                                    <td class="lf-num font-semibold">৳{{ bn_money($cf->amount) }}</td>
                                    <td>{{ $cf->fareClass?->name_bn ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        <section>
            <h2 class="lf-section-title">ঘাটসমূহ</h2>
            <ol class="lf-card divide-y divide-sand-100">
                @foreach ($route->stops as $s)
                    <li class="flex items-center justify-between gap-3 px-4 py-2 text-sm">
                        <span class="flex items-center gap-3">
                            <span class="flex h-6 w-6 items-center justify-center rounded-full bg-deep-100 text-xs font-bold text-deep-700">{{ bn($loop->iteration) }}</span>
                            <span class="font-medium">{{ $s->ghat->name_bn }}</span>
                        </span>
                        <span class="flex items-center gap-4 text-deep-500">
                            @foreach ($s->ghat->contacts->take(2) as $c)<a class="hover:text-buoy-600" href="{{ $c->tel }}">{{ $c->phone }}</a>@endforeach
                            <span class="tabular-nums">{{ bn_km($s->km_from_origin) }} কি.মি.</span>
                        </span>
                    </li>
                @endforeach
            </ol>
        </section>
    </div>
@endsection
