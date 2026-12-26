@php
    $spec = is_array($spec) ? $spec : ['label' => $spec];
    $type = $spec['type'] ?? 'text';
    $value = data_get($item, $col);
@endphp
@switch($type)
    @case('bool')
        @if ($value)
            <span class="lf-badge-ok">{{ $spec['true'] ?? 'হ্যাঁ' }}</span>
        @else
            <span class="text-deep-400">{{ $spec['false'] ?? 'না' }}</span>
        @endif
        @break
    @case('date')
        {{ $value ? bn(\Illuminate\Support\Carbon::parse($value)->format('d-m-Y')) : '—' }}
        @break
    @case('map')
        {{ $spec['map'][$value] ?? $value ?? '—' }}
        @break
    @case('status')
        <span class="{{ $spec['map'][$value]['badge'] ?? 'lf-badge-nonac' }}">{{ $spec['map'][$value]['label'] ?? $value ?? '—' }}</span>
        @break
    @case('money')
        {{ $value !== null ? '৳'.bn_money($value) : '—' }}
        @break
    @case('km')
        {{ bn_km($value) }}
        @break
    @case('num')
        {{ bn($value ?? 0) }}
        @break
    @case('thumb')
        @php($src = $value ?: $item->images?->first()?->path)
        @if ($src)
            <img src="{{ asset($src) }}" alt="" class="h-10 w-14 rounded object-cover">
        @else
            <span class="inline-flex h-10 w-14 items-center justify-center rounded bg-deep-50 text-deep-200"><x-logo :mono="true" class="h-6 w-6" /></span>
        @endif
        @break
    @case('list')
        {{ collect($value)->pluck($spec['attr'] ?? 'name')->implode(', ') ?: '—' }}
        @break
    @default
        {{ \Illuminate\Support\Str::limit((string) ($value ?? '—'), 70) }}
@endswitch
