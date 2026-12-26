@extends('layouts.app')
@section('title', 'লঞ্চের তালিকা')

@section('content')
    <section class="bg-deep-800 py-8 text-white">
        <div class="lf-container flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold md:text-3xl">লঞ্চ ও নৌযান</h1>
                <p class="mt-1 text-deep-100">ছবি, সময়সূচি ও যোগাযোগ নম্বরসহ</p>
            </div>
        </div>
    </section>

    <div class="lf-container mt-8">
        <form method="GET" class="lf-card mb-4 flex flex-wrap gap-2 p-3">
            <input name="q" value="{{ $term }}" class="lf-input w-full sm:max-w-xs" placeholder="নাম, নম্বর বা রেজিস্ট্রেশন…" aria-label="খুঁজুন">
            <select name="type" class="lf-input w-full sm:max-w-xs" onchange="this.form.submit()" aria-label="ধরন">
                <option value="">ধরন: সব</option>
                @foreach (config('launch.vessel_types') as $val => $label)
                    <option value="{{ $val }}" @selected($type === (string) $val)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="route" class="lf-input w-full sm:max-w-xs" onchange="this.form.submit()" aria-label="রুট">
                <option value="">রুট: সব</option>
                @foreach ($routeOptions as $val => $label)
                    <option value="{{ $val }}" @selected($route === $val)>{{ $label }}</option>
                @endforeach
            </select>
            <button class="lf-btn-primary flex-1 sm:flex-none">খুঁজুন</button>
            @if ($term || $type || $route)<a href="{{ route('vessels.index') }}" class="lf-btn-ghost">মুছুন</a>@endif
        </form>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @forelse ($vessels as $v)
                <a href="{{ route('vessels.show', $v) }}" class="lf-card group overflow-hidden hover:border-deep-300">
                    <div class="relative aspect-[4/3] bg-deep-50">
                        <span class="absolute left-3 top-3"><span class="{{ $v->status_info['badge'] }}">{{ $v->status_info['label'] }}</span></span>
                        @if ($v->cover_url)
                            <img src="{{ $v->cover_url }}" alt="{{ $v->name_bn }}" class="h-full w-full object-cover" loading="lazy">
                        @else
                            <div class="flex h-full items-center justify-center text-deep-200"><x-logo :mono="true" class="h-16 w-16" /></div>
                        @endif
                    </div>
                    <div class="p-3">
                        <div class="font-bold group-hover:text-buoy-600">{{ $v->name_bn }}</div>
                        <div class="mt-0.5 text-xs text-deep-500">{{ $v->operator?->name_bn ?? $v->type_label }}</div>
                        <div class="mt-2 flex flex-wrap gap-1 text-xs"><span class="lf-badge-nonac">{{ bn($v->schedules_count) }}টি ট্রিপ</span></div>
                    </div>
                </a>
            @empty
                <p class="text-deep-500">কোনো লঞ্চ পাওয়া যায়নি।</p>
            @endforelse
        </div>
        {{ $vessels->links() }}
    </div>
@endsection
