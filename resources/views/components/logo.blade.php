{{-- Launch Finder mark: a river launch inside a magnifier, in the Antigravity colours.
     Use <x-logo :mono="true" /> for a single-colour version that follows the text colour. --}}
@props(['mono' => false])
@php
    $id = 'lf'.uniqid(); // unique per copy, so a hidden logo never breaks a visible one
    $shape = 'M10.4 22.44H23.6L25.88 18.48H23.48V14.16H21.08V10.32H14.12V14.16H11.72V18.48H8.12Z';
@endphp
<svg {{ $attributes }} viewBox="0 0 40 40" fill="none" aria-hidden="true">
    @unless ($mono)
        <defs>
            <mask id="{{ $id }}m" maskUnits="userSpaceOnUse" x="0" y="0" width="40" height="40">
                <circle cx="17" cy="17" r="13" stroke="#fff" stroke-width="2.8" />
                <path d="M26.2 26.2 35.5 35.5" stroke="#fff" stroke-width="3.6" stroke-linecap="round" />
                <path fill="#fff" d="{{ $shape }}" />
            </mask>
            @foreach (['g' => ['#8cc75a', 4, 11, 19], 'y' => ['#e8b530', 17, 1, 14], 'r' => ['#f4514a', 30, 8, 18]] as $k => [$color, $x, $y, $r])
                <radialGradient id="{{ $id.$k }}" gradientUnits="userSpaceOnUse" cx="{{ $x }}" cy="{{ $y }}" r="{{ $r }}">
                    <stop offset="0.2" stop-color="{{ $color }}" />
                    <stop offset="1" stop-color="{{ $color }}" stop-opacity="0" />
                </radialGradient>
            @endforeach
        </defs>
        <g mask="url(#{{ $id }}m)">
            <rect width="40" height="40" fill="#3186ff" />
            <rect width="40" height="40" fill="url(#{{ $id }}g)" />
            <rect width="40" height="40" fill="url(#{{ $id }}y)" />
            <rect width="40" height="40" fill="url(#{{ $id }}r)" />
        </g>
    @else
        <circle cx="17" cy="17" r="13" stroke="currentColor" stroke-width="2.8" />
        <path d="M26.2 26.2 35.5 35.5" stroke="currentColor" stroke-width="3.6" stroke-linecap="round" />
        <path fill="currentColor" d="{{ $shape }}" />
    @endunless
</svg>
