@extends('layouts.admin')
@section('title', $r['title'])

@section('content')
    @php
        $labelCol = collect($r['columns'])->keys()->first(fn ($k) => (is_array($r['columns'][$k]) ? ($r['columns'][$k]['type'] ?? '') : '') !== 'thumb');
    @endphp
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-deep-900">{{ $r['title'] }}</h1>
            @if (! empty($r['intro']))<p class="mt-1 max-w-3xl text-sm text-deep-600">{{ $r['intro'] }}</p>@endif
        </div>
        @if (($r['creatable'] ?? true) !== false)
            <a href="{{ route('admin.crud.create', $r['slug']) }}" class="lf-btn-primary">+ নতুন {{ $r['singular'] }}</a>
        @endif
    </div>

    <form method="GET" class="mb-4 flex flex-wrap gap-2">
        <input name="q" value="{{ request('q') }}" class="lf-input w-full sm:max-w-xs" placeholder="খুঁজুন…">
        @if ($filterOptions)
            <select name="filter" class="lf-input w-full sm:max-w-xs" onchange="this.form.submit()">
                <option value="">{{ $r['filter']['label'] }}: সব</option>
                @foreach ($filterOptions as $val => $label)
                    <option value="{{ $val }}" @selected((string) request('filter') === (string) $val)>{{ $label }}</option>
                @endforeach
            </select>
        @endif
        @if (! empty($r['status_filter']))
            <select name="status" class="lf-input w-full sm:max-w-xs" onchange="this.form.submit()" aria-label="অবস্থা">
                <option value="">অবস্থা: সব</option>
                @foreach ($r['status_filter'] as $val => $s)
                    <option value="{{ $val }}" @selected(request('status') === $val)>{{ $s['label'] }}</option>
                @endforeach
            </select>
        @endif
        @if ($routeOptions)
            <select name="route" class="lf-input w-full sm:max-w-xs" onchange="this.form.submit()" aria-label="রুট">
                <option value="">রুট: সব</option>
                @foreach ($routeOptions as $val => $label)
                    <option value="{{ $val }}" @selected((string) request('route') === (string) $val)>{{ $label }}</option>
                @endforeach
            </select>
        @endif
        <button class="lf-btn-deep flex-1 sm:flex-none">খুঁজুন</button>
        @if (request('q') || request('filter') || request('route') || request('status'))<a href="{{ route('admin.crud.index', $r['slug']) }}" class="lf-btn-ghost">মুছুন</a>@endif
    </form>

    <div class="lf-card overflow-x-auto">
        <table class="lf-table lf-stack">
            <thead>
                <tr>
                    @foreach ($r['columns'] as $col => $spec)
                        <th>{{ is_array($spec) ? $spec['label'] : $spec }}</th>
                    @endforeach
                    <th class="w-40 text-right">কাজ</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $item)
                    <tr>
                        @foreach ($r['columns'] as $col => $spec)
                            <td @class(['font-semibold text-deep-900' => $loop->first])>@include('admin.crud.cell')</td>
                        @endforeach
                        <td class="lf-actions whitespace-nowrap text-right">
                            @if ($r['slug'] === 'fare-rates' && ! $item->is_active)
                                <form method="POST" action="{{ route('admin.fare-rates.activate', $item->id) }}" class="inline">@csrf<button class="lf-btn-ghost lf-btn-sm">সক্রিয় করুন</button></form>
                            @endif
                            <a href="{{ route('admin.crud.edit', [$r['slug'], $item->id]) }}" class="lf-btn-ghost lf-btn-sm">সম্পাদনা</a>
                            @if (($r['deletable'] ?? true) !== false)
                            <form method="POST" action="{{ route('admin.crud.destroy', [$r['slug'], $item->id]) }}" class="inline" x-data>
                                @csrf @method('DELETE')
                                <button type="button" class="lf-btn-sm lf-btn border border-red-200 bg-white text-red-700 hover:bg-red-50"
                                        @click="$store.confirm.ask($el.closest('form'), @js($r['singular'].': '.\Illuminate\Support\Str::limit((string) data_get($item, $labelCol), 60)))">মুছুন</button>
                            </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="{{ count($r['columns']) + 1 }}" class="py-8 text-center text-deep-500">কিছু পাওয়া যায়নি।</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $items->links() }}
@endsection
