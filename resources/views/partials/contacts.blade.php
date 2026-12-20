@if ($contacts->isEmpty())
    <p class="text-sm text-deep-400">এখনো নম্বর যুক্ত হয়নি।</p>
@else
    <ul class="space-y-1 text-sm">
        @foreach ($contacts as $c)
            <li class="flex flex-wrap items-baseline gap-x-2">
                <a href="{{ $c->tel }}" class="font-semibold text-deep-800 hover:text-buoy-600">{{ $c->phone }}</a>
                @if ($c->label)<span class="text-xs text-deep-500">{{ $c->label }}</span>@endif
                @if ($c->person)<span class="text-xs text-deep-500">· {{ $c->person }}</span>@endif
            </li>
        @endforeach
    </ul>
@endif
