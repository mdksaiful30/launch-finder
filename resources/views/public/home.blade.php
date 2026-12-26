@extends('layouts.app')

@section('content')
    <section class="lf-hero relative bg-deep-800 text-white">
        <div class="lf-container pb-14 pt-10 md:pt-14">
            <p class="mb-2 text-sm font-semibold uppercase tracking-wider text-buoy-200">নৌপথে যাত্রা পরিকল্পনা</p>
            <h1 class="max-w-3xl text-3xl font-bold leading-snug md:text-4xl">কোন লঞ্চ কখন ছাড়ে, সরকারি ভাড়া কত — উৎস ও গন্তব্য বেছে নিন</h1>
            <p class="mt-3 max-w-2xl text-deep-100">ডেক থেকে ভিআইপি কেবিন পর্যন্ত প্রতিটি শ্রেণির সরকার নির্ধারিত ভাড়া, সময়সূচি এবং দুই প্রান্তের যোগাযোগ নম্বর একসাথে।</p>

            <div class="mt-8 rounded-md bg-white p-4 text-deep-950 shadow-xl md:p-6">
                <x-search-form :options="$ghatOptions" />
                @if (count($popular))
                    <div class="mt-4 flex flex-wrap items-center gap-2 text-sm">
                        <span class="text-deep-500">জনপ্রিয়:</span>
                        @foreach ($popular as $p)
                            <a href="{{ route('search', ['from' => $p['from']->id, 'to' => $p['to']->id]) }}" class="rounded-full border border-sand-300 px-3 py-1 hover:border-buoy-400 hover:bg-buoy-50">{{ $p['from']->name_bn }} → {{ $p['to']->name_bn }}</a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
        <div class="lf-wave absolute inset-x-0 bottom-0"></div>
    </section>

    <section class="lf-container mt-10">
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-5">
            @foreach ([['নৌরুট', $counts['routes'], route('routes.index')], ['ঘাট', $counts['ghats'], route('routes.index')], ['লঞ্চ/নৌযান', $counts['vessels'], route('vessels.index')], ['নির্ধারিত ট্রিপ', $counts['trips'], route('routes.index')], ['স্পিডবোট রুট', $counts['speedboats'], route('speedboats.index')]] as [$label, $value, $url])
                <a href="{{ $url }}" class="lf-card-accent px-4 py-3 hover:bg-sand-50">
                    <div class="text-2xl font-bold text-deep-800">{{ bn($value) }}</div>
                    <div class="text-sm text-deep-600">{{ $label }}</div>
                </a>
            @endforeach
        </div>
    </section>

    <section class="lf-container mt-10 grid gap-6 md:grid-cols-[2fr_1fr]">
        <div>
            <h2 class="lf-section-title">নৌরুটের শ্রেণি</h2>
            <div class="grid gap-3 sm:grid-cols-2">
                @foreach ($categories as $name => $total)
                    <a href="{{ route('routes.index') }}#cat-{{ array_search($name, config('launch.categories')) }}" class="lf-card flex items-center justify-between px-4 py-3 hover:border-deep-300">
                        <span class="font-medium">{{ $name }}</span>
                        <span class="lf-badge-ac">{{ bn($total) }}টি</span>
                    </a>
                @endforeach
            </div>
        </div>
        <div>
            <h2 class="lf-section-title">ভাড়া কীভাবে হিসাব হয়</h2>
            <div class="lf-card p-4 text-sm leading-relaxed">
                <p>সরকার শুধু <strong>ডেক শ্রেণির</strong> ভাড়া দূরত্ব অনুযায়ী নির্ধারণ করে। চেয়ার, কেবিন, ফ্যামিলি ও ভিআইপি কেবিনের ভাড়া ডেক ভাড়ার নির্দিষ্ট গুণ।</p>
                <a href="{{ route('fares') }}" class="mt-3 inline-block font-semibold text-buoy-600 hover:underline">ভাড়ার চার্ট ও ক্যালকুলেটর দেখুন →</a>
            </div>
        </div>
    </section>
@endsection
