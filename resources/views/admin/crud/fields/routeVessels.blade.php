@php
    $all = $options['routeVessels'];
    $trips = $options['routeTrips'];
    $ticked = old('route_vessels_present') ? array_map('intval', (array) old('route_vessels', [])) : $options['routeTicked'];
    // Selected launches first, so the current list of the route is visible without scrolling.
    $sorted = $all->sortByDesc(fn ($v) => isset($trips[$v->id]) || in_array($v->id, $ticked, true))->values();
    $initial = $all->filter(fn ($v) => isset($trips[$v->id]) || in_array($v->id, $ticked, true))->count();
@endphp
<div x-data="{ q: '', only: false, total: {{ $initial }} }"
     @change="total = $root.querySelectorAll('input[data-launch]:checked').length">
    <input type="hidden" name="route_vessels_present" value="1">
    <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
        <span class="lf-label mb-0">{{ $field['label'] }} (নির্বাচিত: <span x-text="total.toLocaleString('bn-BD')">{{ bn($initial) }}</span>টি)</span>
        <span class="flex flex-wrap items-center gap-3">
            <label class="inline-flex items-center gap-1.5 text-xs"><input type="checkbox" x-model="only" @change.stop class="accent-buoy-500"> শুধু নির্বাচিত</label>
            <input x-model="q" type="search" class="lf-input max-w-[220px] py-1 text-xs" placeholder="লঞ্চ খুঁজুন…" @keydown.enter.prevent @change.stop>
        </span>
    </div>
    <div class="grid max-h-96 gap-1 overflow-y-auto rounded-md border border-sand-300 bg-white p-2 sm:grid-cols-2">
        @forelse ($sorted as $v)
            @php($locked = isset($trips[$v->id]))
            <div class="flex items-start gap-2 rounded px-2 py-1.5 text-sm hover:bg-sand-50"
                 x-show="(!q || @js(mb_strtolower($v->name_bn.' '.$v->name_en.' '.$v->registration_no)).includes(q.toLowerCase())) && (!only || $el.querySelector('input').checked)">
                <label class="flex min-w-0 flex-1 items-start gap-2">
                    <input type="checkbox" data-launch name="route_vessels[]" value="{{ $v->id }}" class="mt-1 accent-buoy-500"
                           @checked($locked || in_array($v->id, $ticked, true)) @disabled($locked)>
                    <span class="min-w-0">
                        <span class="font-medium">{{ $v->name_bn }}</span>
                        <span class="block text-xs text-deep-500">
                            {{ $v->type_label }}@if ($v->name_en) · {{ $v->name_en }}@endif
                            @if ($v->status !== 'active') · {{ $v->status_info['label'] }}@endif
                            @if (! $v->is_active) · ওয়েবসাইটে লুকানো@endif
                            @if ($locked) · সময়সূচিতে {{ bn($trips[$v->id]) }}টি ট্রিপ@endif
                        </span>
                    </span>
                </label>
                <a href="{{ route('admin.crud.edit', ['vessels', $v->id]) }}" target="_blank" class="shrink-0 text-xs text-deep-500 hover:text-buoy-600">সম্পাদনা ↗</a>
            </div>
        @empty
            <p class="p-2 text-sm text-deep-500">এখনো কোনো লঞ্চ যোগ করা হয়নি।</p>
        @endforelse
    </div>
    <p class="lf-help">এই রুটের লঞ্চগুলোতে টিক দিয়ে "সংরক্ষণ করুন" চাপুন। যে লঞ্চের এই রুটে সময়সূচি আছে সেটি আপনাআপনি নির্বাচিত থাকে; বাদ দিতে হলে আগে তার ট্রিপ মুছতে হবে।</p>
</div>
