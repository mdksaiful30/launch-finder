{{-- $fare = FareCalculator::between() result --}}
@php
    $groups = collect($fare['classes'])->groupBy(fn ($c) => $c['class']->group_bn);
@endphp
<div class="grid gap-3 lg:grid-cols-[auto_1fr_1fr]">
    @foreach ($groups as $group => $items)
        <div class="lf-card overflow-hidden">
            <div class="bg-deep-700 px-3 py-1.5 text-sm font-semibold text-white">{{ $group }}</div>
            <table class="w-full text-sm">
                @foreach ($items as $item)
                    <tr class="border-t border-sand-100 first:border-0">
                        <td class="px-3 py-1.5">
                            <div class="font-medium">{{ $item['class']->name_bn }}</div>
                            <div class="text-xs text-deep-500">{{ $item['class']->unit_label }}</div>
                        </td>
                        <td class="px-2 py-1.5"><span class="{{ $item['class']->is_ac ? 'lf-badge-ac' : 'lf-badge-nonac' }}">{{ $item['class']->is_ac ? 'এসি' : 'নন-এসি' }}</span></td>
                        <td class="lf-num px-3 py-1.5 text-base font-bold text-deep-900">৳{{ bn_money($item['fare']) }}</td>
                    </tr>
                @endforeach
            </table>
        </div>
    @endforeach
</div>
