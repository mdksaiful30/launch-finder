@if ($paginator->hasPages())
    <nav class="mt-6 flex flex-wrap items-center justify-between gap-3 text-sm" role="navigation">
        <div class="text-deep-600">
            মোট {{ bn($paginator->total()) }}টির মধ্যে {{ bn($paginator->firstItem()) }}–{{ bn($paginator->lastItem()) }}
        </div>
        <div class="flex flex-wrap gap-1">
            @if ($paginator->onFirstPage())
                <span class="rounded border border-sand-200 px-3 py-1.5 text-deep-300">আগে</span>
            @else
                <a class="rounded border border-sand-300 bg-white px-3 py-1.5 hover:bg-sand-100" href="{{ $paginator->previousPageUrl() }}">আগে</a>
            @endif
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="px-2 py-1.5 text-deep-400">{{ $element }}</span>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="rounded bg-deep-700 px-3 py-1.5 font-semibold text-white">{{ bn($page) }}</span>
                        @else
                            <a class="rounded border border-sand-300 bg-white px-3 py-1.5 hover:bg-sand-100" href="{{ $url }}">{{ bn($page) }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach
            @if ($paginator->hasMorePages())
                <a class="rounded border border-sand-300 bg-white px-3 py-1.5 hover:bg-sand-100" href="{{ $paginator->nextPageUrl() }}">পরে</a>
            @else
                <span class="rounded border border-sand-200 px-3 py-1.5 text-deep-300">পরে</span>
            @endif
        </div>
    </nav>
@endif
