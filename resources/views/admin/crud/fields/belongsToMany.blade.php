@php
    $current = array_map('strval', (array) old($field['name'], $selected[$field['name']] ?? []));
@endphp
<div x-data="{ q: '' }">
    <div class="mb-1 flex items-center justify-between">
        <span class="lf-label mb-0">{{ $field['label'] }}</span>
        @if (! empty($field['searchable']))<input x-model="q" type="search" class="lf-input max-w-[220px] py-1 text-xs" placeholder="খুঁজুন…">@endif
    </div>
    <div class="grid max-h-64 gap-1 overflow-y-auto rounded-md border border-sand-300 bg-white p-2 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($options[$field['name']] ?? [] as $val => $label)
            <label class="flex items-center gap-2 rounded px-2 py-1 text-sm hover:bg-sand-50" x-show="!q || @js(mb_strtolower($label)).includes(q.toLowerCase())">
                <input type="checkbox" name="{{ $field['name'] }}[]" value="{{ $val }}" class="accent-buoy-500" @checked(in_array((string) $val, $current, true))>
                <span>{{ $label }}</span>
            </label>
        @endforeach
    </div>
</div>
