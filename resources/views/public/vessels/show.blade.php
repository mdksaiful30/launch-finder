@extends('layouts.app')
@section('title', $vessel->name_bn)

@section('content')
    @php
        $photos = collect($vessel->cover_image ? [['url' => asset($vessel->cover_image), 'caption' => $vessel->name_bn]] : [])
            ->merge($vessel->images->map(fn ($i) => ['url' => $i->url, 'caption' => $i->caption])->all());
    @endphp
    <section class="bg-deep-800 py-8 text-white">
        <div class="lf-container">
            <a href="{{ route('vessels.index') }}" class="text-sm text-deep-200 hover:text-white">← সকল লঞ্চ</a>
            <h1 class="mt-2 text-2xl font-bold md:text-3xl">{{ $vessel->name_bn }}</h1>
            <div class="mt-1 text-sm text-deep-100">{{ $vessel->type_label }}@if ($vessel->operator) · {{ $vessel->operator->name_bn }}@endif</div>
            <div class="mt-2"><span class="{{ $vessel->status_info['badge'] }}">{{ $vessel->status_info['label'] }}</span></div>
        </div>
    </section>

    <div class="lf-container mt-8 grid gap-8 lg:grid-cols-[3fr_2fr]">
        <div class="space-y-8">
            <section x-data="{ i: 0, photos: @js($photos->values()), zoom: false }">
                @if ($photos->isEmpty())
                    <div class="lf-card flex aspect-[16/9] items-center justify-center bg-deep-50 text-deep-200"><x-logo :mono="true" class="h-24 w-24" /></div>
                @else
                    <button type="button" class="lf-card block w-full overflow-hidden" @click="zoom = true">
                        <img :src="photos[i].url" :alt="photos[i].caption || ''" class="aspect-[16/9] w-full object-cover">
                    </button>
                    <p class="mt-1 text-xs text-deep-500" x-text="photos[i].caption"></p>
                    <div class="mt-2 flex gap-2 overflow-x-auto" x-show="photos.length > 1">
                        <template x-for="(p, n) in photos" :key="n">
                            <button type="button" @click="i = n" class="shrink-0 overflow-hidden rounded border-2" :class="n === i ? 'border-buoy-500' : 'border-transparent'">
                                <img :src="p.url" class="h-16 w-24 object-cover" alt="">
                            </button>
                        </template>
                    </div>
                    <div x-cloak x-show="zoom" class="fixed inset-0 z-50 flex items-center justify-center bg-deep-950/90 p-4" @click="zoom = false" @keydown.escape.window="zoom = false">
                        <img :src="photos[i].url" class="max-h-full max-w-full rounded" alt="">
                    </div>
                @endif
            </section>

            <section>
                <h2 class="lf-section-title">সময়সূচি</h2>
                @php $extraRoutes = $vessel->routes->whereNotIn('id', $vessel->schedules->pluck('water_route_id')); @endphp
                @if ($extraRoutes->isNotEmpty())
                    <p class="mb-3 text-sm text-deep-700">চলাচলের রুট:
                        @foreach ($extraRoutes as $r)<a class="font-medium hover:text-buoy-600" href="{{ route('routes.show', $r) }}">{{ $r->name_bn }}</a>{{ $loop->last ? '' : ', ' }}@endforeach
                    </p>
                @endif
                @if ($vessel->schedules->isEmpty())
                    <p class="text-sm text-deep-500">সময়সূচি যুক্ত হয়নি।</p>
                @else
                    <div class="lf-card overflow-x-auto">
                        <table class="lf-table lf-stack">
                            <thead><tr><th>নৌপথ</th><th>যাত্রাপথ</th><th>ছাড়ার সময়</th><th>ধরন</th></tr></thead>
                            <tbody>
                                @foreach ($vessel->schedules as $s)
                                    <tr>
                                        <td><a class="font-medium hover:text-buoy-600" href="{{ route('routes.show', $s->route) }}">{{ $s->route->name_bn }}</a></td>
                                        <td>{{ $s->fromGhat?->name_bn }} → {{ $s->toGhat?->name_bn }}</td>
                                        <td class="whitespace-nowrap font-semibold">{{ $s->display_time }}</td>
                                        <td><span class="lf-badge-nonac">{{ $s->frequency_label }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @php $remarks = $vessel->schedules->filter(fn ($s) => filled($s->remarks))->groupBy(fn ($s) => trim($s->remarks)); @endphp
                    @if ($remarks->isNotEmpty())
                        <div class="lf-card-accent mt-3 p-4 text-sm text-deep-700">
                            <h3 class="mb-1 font-bold text-deep-900">বিশেষ মন্তব্য</h3>
                            @foreach ($remarks as $text => $trips)
                                <p>
                                    {{-- name the trips only when the remark does not apply to all of them --}}
                                    @if ($trips->count() < $vessel->schedules->count())
                                        <span class="font-semibold">{{ $trips->map(fn ($s) => $s->fromGhat?->name_bn.' → '.$s->toGhat?->name_bn.' ('.$s->display_time.')')->implode(', ') }}:</span>
                                    @endif
                                    {{ $text }}
                                </p>
                            @endforeach
                        </div>
                    @endif
                @endif
            </section>
        </div>

        <aside class="space-y-6">
            <div class="lf-card-accent p-4">
                <h2 class="mb-3 font-bold">যোগাযোগ / কেবিন বুকিং</h2>
                @include('partials.contacts', ['contacts' => $vessel->contacts->merge($vessel->operator?->contacts ?? collect())])
                @if ($vessel->operator?->phone)<p class="mt-2 text-sm">কোম্পানি: <a class="font-semibold" href="tel:{{ preg_replace('/[^0-9+]/', '', en_digits($vessel->operator->phone)) }}">{{ $vessel->operator->phone }}</a></p>@endif
                @if ($vessel->operator?->website)<p class="mt-1 text-sm"><a class="text-buoy-600 underline" href="{{ $vessel->operator->website }}" target="_blank" rel="noopener">অনলাইন বুকিং/ওয়েবসাইট</a></p>@endif
            </div>
            @php
                $operator = $vessel->operator;
                $facts = array_filter([
                    'মালিক/কোম্পানি' => $operator?->name_bn,
                    'কোম্পানির ঠিকানা' => $operator?->address,
                    'ইমেইল' => $operator?->email,
                    'নিবন্ধন নম্বর' => $vessel->registration_no,
                    'তলা/ডেক সংখ্যা' => $vessel->decks ? bn($vessel->decks) : null,
                    'যাত্রী ধারণক্ষমতা' => $vessel->capacity ? bn($vessel->capacity).' জন' : null,
                ], fn ($value) => filled($value));
            @endphp
            @if ($facts || $classes->isNotEmpty() || filled($vessel->description))
                <div class="lf-card p-4 text-sm">
                    <h2 class="mb-3 font-bold">তথ্য</h2>
                    <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1.5">
                        @foreach ($facts as $label => $value)
                            <dt class="text-deep-500">{{ $label }}</dt><dd class="break-words">{{ $value }}</dd>
                        @endforeach
                    </dl>
                    {{-- Only the classes ticked for this launch in the admin form --}}
                    @if ($classes->isNotEmpty())
                        <h3 class="mt-4 mb-1 text-deep-500">শ্রেণি ও {{ $fareBlocks->isNotEmpty() && $fareBlocks->every(fn ($b) => $b['fare']['pending']) ? 'আনুমানিক' : 'সরকারি' }} ভাড়া</h3>
                        @forelse ($fareBlocks as $block)
                            <div class="mb-2 rounded-md border border-deep-100">
                                <h4 class="bg-deep-50 px-3 py-1.5 font-bold text-deep-800">{{ $block['label'] }} @if ($block['fare']['pending'])<span class="lf-badge-warn">{{ $block['fare']['deck'] === null ? 'ভাড়া নির্ধারিত হয়নি' : 'আনুমানিক' }}</span>@endif</h4>
                                @if ($block['fare']['pending'])
                                    <div class="p-2">@include('partials.fare-pending', ['estimated' => $block['fare']['deck'] !== null])</div>
                                @endif
                                <ul class="divide-y divide-sand-100">
                                    @foreach ($classes as $c)
                                        <li class="flex items-center justify-between gap-3 px-3 py-2">
                                            <span class="min-w-0">{{ $c->name_bn }}<span class="block text-xs text-deep-500">{{ $c->is_ac ? 'এসি' : 'নন-এসি' }} · {{ $c->unit_label }}</span></span>
                                            <span class="shrink-0 font-bold tabular-nums text-deep-900">{{ isset($block['fare']['classes'][$c->code]['fare']) ? '৳'.bn_money($block['fare']['classes'][$c->code]['fare']) : '—' }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @empty
                            <div class="flex flex-wrap gap-1">@foreach ($classes as $c)<span class="{{ $c->is_ac ? 'lf-badge-ac' : 'lf-badge-nonac' }}">{{ $c->name_bn }}</span>@endforeach</div>
                            <p class="mt-1 text-xs text-deep-500">এই লঞ্চের সময়সূচি যুক্ত হলে ভাড়া দেখাবে।</p>
                        @endforelse
                    @endif
                    @if (filled($vessel->description))
                        <h3 class="mt-4 mb-1 text-deep-500">বিবরণ</h3>
                        <p class="whitespace-pre-line break-words text-deep-700">{{ $vessel->description }}</p>
                    @endif
                </div>
            @endif
        </aside>
    </div>
@endsection
