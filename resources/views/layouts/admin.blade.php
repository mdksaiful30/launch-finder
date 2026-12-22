<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>@yield('title', 'ড্যাশবোর্ড') — অ্যাডমিন · {{ config('launch.site_name') }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" href="{{ asset('icon.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <meta name="theme-color" content="#161e36">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Sans+Bengali:wght@400;500;600;700&family=Noto+Serif+Bengali:wght@400;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-sand-100" x-data="{ nav: false }" :class="nav && 'max-lg:overflow-hidden'" @keydown.escape.window="nav = false">
    <div class="flex min-h-screen">
        {{-- sidebar --}}
        <aside :class="nav ? 'translate-x-0' : '-translate-x-full'" class="fixed inset-y-0 left-0 z-40 w-64 max-w-[85vw] shrink-0 overflow-y-auto bg-deep-950 text-deep-100 transition-transform lg:static lg:translate-x-0">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2 border-b border-deep-900 px-4 py-4">
                <x-logo class="h-8 w-8 text-buoy-400" />
                <span><span class="block font-bold text-white">{{ config('launch.site_name') }}</span><span class="text-xs text-deep-300">অ্যাডমিন ড্যাশবোর্ড</span></span>
            </a>
            <nav class="px-2 py-3 text-sm">
                <a href="{{ route('admin.dashboard') }}" @class(['mb-2 flex items-center gap-2 rounded px-3 py-2 font-semibold', 'bg-buoy-500 text-white' => request()->routeIs('admin.dashboard'), 'hover:bg-deep-900' => ! request()->routeIs('admin.dashboard')])>সারসংক্ষেপ</a>
                @foreach (\App\Admin\Resources::groups() as $group => $slugs)
                    <div class="mb-1 mt-4 px-3 text-xs font-semibold uppercase tracking-wider text-deep-400">{{ $group }}</div>
                    @foreach ($slugs as $slug)
                        @php($res = \App\Admin\Resources::get($slug))
                        @php($on = request()->route('resource') === $slug)
                        <a href="{{ route('admin.crud.index', $slug) }}" @class(['flex items-center justify-between rounded px-3 py-2.5 lg:py-1.5', 'bg-deep-800 text-white' => $on, 'hover:bg-deep-900' => ! $on])>
                            <span>{{ $res['title'] }}</span>
                            @if ($slug === 'fare-rates')<span class="rounded bg-buoy-500 px-1.5 text-[10px] font-bold text-white">কেন্দ্রীয়</span>@endif
                        </a>
                    @endforeach
                @endforeach
            </nav>
        </aside>
        <div x-cloak x-show="nav" class="fixed inset-0 z-30 bg-deep-950/50 lg:hidden" @click="nav = false"></div>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="flex flex-wrap items-center justify-between gap-3 border-b border-sand-200 bg-white px-4 py-3">
                <div class="flex items-center gap-3">
                    <button class="rounded p-1.5 hover:bg-sand-100 lg:hidden" @click="nav = true" aria-label="মেনু"><svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
                    <div @class(['text-sm text-deep-600', 'hidden sm:block' => $activeFareRate])>
                        @if ($activeFareRate)
                            সক্রিয় ভাড়ার হার: <strong class="text-deep-900">{{ bn($activeFareRate->launch_rate_first) }} / {{ bn($activeFareRate->launch_rate_after) }} টাকা প্রতি কি.মি.</strong>, সর্বনিম্ন {{ bn_money($activeFareRate->launch_min_fare) }}
                        @else
                            <span class="font-semibold text-red-700">কোনো ভাড়ার হার সক্রিয় নেই — ভাড়া হিসাব হবে না।</span>
                        @endif
                    </div>
                </div>
                <div class="ml-auto flex items-center gap-3 whitespace-nowrap text-sm">
                    <a href="{{ route('home') }}" target="_blank" class="text-deep-600 hover:text-buoy-600">সাইট দেখুন ↗</a>
                    <span class="hidden text-deep-400 sm:inline">|</span>
                    <span class="hidden sm:inline">{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="lf-btn-ghost lf-btn-sm">লগআউট</button></form>
                </div>
            </header>

            <main class="flex-1 p-4 md:p-6">
                @if (session('status'))
                    <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">{{ session('status') }}</div>
                @endif
                @if (session('error'))
                    <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
                @endif
                @yield('content')
            </main>
        </div>
    </div>

    {{-- shared delete confirmation --}}
    <div x-data x-cloak x-show="$store.confirm.open" class="fixed inset-0 z-50 flex items-center justify-center bg-deep-950/60 p-4" @keydown.escape.window="$store.confirm.open = false">
        <div class="w-full max-w-sm rounded-md bg-white p-5" @click.outside="$store.confirm.open = false">
            <h3 class="text-lg font-bold">মুছে ফেলবেন?</h3>
            <p class="mt-2 text-sm text-deep-700" x-text="$store.confirm.title"></p>
            <p class="mt-1 text-xs text-red-700">এটি ফেরত আনা যাবে না।</p>
            <div class="mt-5 flex justify-end gap-2">
                <button type="button" class="lf-btn-ghost" @click="$store.confirm.open = false">না</button>
                <button type="button" class="lf-btn-danger" @click="$store.confirm.yes()">হ্যাঁ, মুছে ফেলুন</button>
            </div>
        </div>
    </div>
</body>
</html>
