<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') — @endif{{ config('launch.site_name') }}</title>
    <meta name="description" content="{{ config('launch.tagline') }}">
    {{-- Fonts: change here and in resources/css/app.css (--font-sans) --}}
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" href="{{ asset('icon.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <meta name="theme-color" content="#161e36">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Sans+Bengali:wght@400;500;600;700&family=Noto+Serif+Bengali:wght@400;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="flex min-h-screen flex-col">
    <div class="lf-rainbow h-1"></div>
    <header class="bg-deep-900 text-white" x-data="{ menu: false }" @keydown.escape.window="menu = false">
        <div class="lf-container flex items-center justify-between gap-4 py-3">
            <a href="{{ route('home') }}" class="flex items-center gap-3">
                <x-logo class="h-9 w-9 text-buoy-400" />
                <span class="leading-tight">
                    <span class="block text-lg font-bold tracking-wide">{{ config('launch.site_name') }}</span>
                    <span class="hidden text-xs text-deep-200 sm:block">{{ config('launch.tagline') }}</span>
                </span>
            </a>
            <button class="rounded p-2 hover:bg-deep-800 lg:hidden" :aria-expanded="menu" @click="menu = !menu" aria-label="মেনু">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
            <nav class="hidden flex-wrap items-center justify-end gap-1 text-sm lg:flex">
                @foreach ($headerMenu as $link)
                    <a href="{{ $link->href }}" @if ($link->new_tab) target="_blank" rel="noopener" @endif @class(['rounded px-3 py-2 font-medium hover:bg-deep-800', 'bg-deep-800 text-buoy-200' => $link->is_current])>{{ $link->label }}</a>
                @endforeach
            </nav>
        </div>
        <nav x-cloak x-show="menu" class="max-h-[70vh] overflow-y-auto border-t border-deep-800 lg:hidden">
            <div class="lf-container flex flex-col py-2 text-sm">
                @foreach ($headerMenu as $link)
                    <a href="{{ $link->href }}" @if ($link->new_tab) target="_blank" rel="noopener" @endif @class(['rounded px-2 py-2.5 hover:bg-deep-800', 'bg-deep-800 text-buoy-200' => $link->is_current])>{{ $link->label }}</a>
                @endforeach
            </div>
        </nav>
        @if ($activeFareRate)
            <div class="border-t border-deep-800 bg-deep-950/60 text-xs text-deep-100">
                <div class="lf-container flex flex-wrap items-center gap-x-4 gap-y-1 py-1.5">
                    <span class="font-semibold text-buoy-200">সরকার নির্ধারিত লঞ্চ ভাড়া:</span>
                    <span>প্রথম {{ bn_km($activeFareRate->threshold_km) }} কি.মি. {{ bn($activeFareRate->launch_rate_first) }} টাকা/কি.মি.</span>
                    <span>পরবর্তী {{ bn($activeFareRate->launch_rate_after) }} টাকা/কি.মি.</span>
                    <span>সর্বনিম্ন {{ bn_money($activeFareRate->launch_min_fare) }} টাকা</span>
                    @if ($activeFareRate->effective_from)
                        <span class="text-deep-300">কার্যকর {{ bn($activeFareRate->effective_from->format('d-m-Y')) }}</span>
                    @endif
                </div>
            </div>
        @endif
    </header>

    @if (session('status'))
        <div class="bg-emerald-50 text-emerald-900"><div class="lf-container py-3 text-sm">{{ session('status') }}</div></div>
    @endif

    <main class="flex-1">
        @yield('content')
    </main>

    <footer class="mt-12 bg-deep-950 text-deep-200" x-data="{ report: false }">
        <div class="lf-container grid gap-8 py-10 text-sm" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr))">
            <div>
                <div class="mb-2 flex items-center gap-2 text-white"><x-logo class="h-6 w-6 text-buoy-400" /><span class="font-bold">{{ config('launch.site_name') }}</span></div>
                <p class="leading-relaxed" style="white-space: pre-line">{{ $footer->about }}</p>
            </div>
            @foreach ($footerMenus as $menu)
                <div>
                    <div class="mb-2 font-semibold text-white">{{ $menu->title }}</div>
                    <ul class="space-y-1">
                        @foreach ($menu->items as $link)
                            <li><a class="hover:text-white" href="{{ $link->href }}" @if ($link->new_tab) target="_blank" rel="noopener" @endif>{{ $link->label }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
            @if ($footer->show_report)
                <div>
                    <div class="mb-2 font-semibold text-white">{{ $footer->report_title }}</div>
                    <p class="mb-3" style="white-space: pre-line">{{ $footer->report_text }}</p>
                    <button type="button" class="lf-btn-primary" @click="report = true">{{ $footer->report_button ?: 'তথ্য জানান' }}</button>
                </div>
            @endif
        </div>
        <div class="border-t border-deep-900 py-3 text-center text-xs text-deep-400">
            @if ($bottomLinks->isNotEmpty())
                <div class="mb-1 flex flex-wrap justify-center gap-x-4 gap-y-1">
                    @foreach ($bottomLinks as $link)
                        <a class="hover:text-white" href="{{ $link->href }}" @if ($link->new_tab) target="_blank" rel="noopener" @endif>{{ $link->label }}</a>
                    @endforeach
                </div>
            @endif
            {{ $footer->copyright_line }}
        </div>

        {{-- report dialog --}}
        <div x-cloak x-show="report" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-deep-950/70 p-4" @keydown.escape.window="report = false">
            <form method="POST" action="{{ route('reports.store') }}" class="max-h-full w-full max-w-lg overflow-y-auto rounded-md bg-white p-5 text-deep-950" @click.outside="report = false">
                @csrf
                <input type="hidden" name="page_url" value="{{ request()->fullUrl() }}">
                <input type="text" name="website" class="hidden" tabindex="-1" autocomplete="off">
                <h3 class="mb-4 text-lg font-bold">তথ্য সংশোধন / অভিযোগ</h3>
                <div class="space-y-3">
                    <div><label class="lf-label">বিষয়</label><input name="subject" class="lf-input" required maxlength="255" placeholder="যেমন: এম ভি ... এর সময় পরিবর্তন হয়েছে"></div>
                    <div><label class="lf-label">বিস্তারিত</label><textarea name="message" rows="4" class="lf-input" required maxlength="3000"></textarea></div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div><label class="lf-label">আপনার নাম (ঐচ্ছিক)</label><input name="reporter_name" class="lf-input"></div>
                        <div><label class="lf-label">মোবাইল (ঐচ্ছিক)</label><input name="reporter_phone" class="lf-input"></div>
                    </div>
                </div>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" class="lf-btn-ghost" @click="report = false">বাতিল</button>
                    <button class="lf-btn-primary">পাঠান</button>
                </div>
            </form>
        </div>
    </footer>
    @stack('scripts')
</body>
</html>
