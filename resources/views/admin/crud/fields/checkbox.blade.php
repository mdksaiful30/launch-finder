<input type="hidden" name="{{ $field['name'] }}" value="0">
<label class="inline-flex items-center gap-2 text-sm font-semibold text-deep-800">
    <input type="checkbox" name="{{ $field['name'] }}" value="1" class="h-4 w-4 rounded border-sand-300 accent-buoy-500" @checked($value)>
    {{ $field['label'] }}
</label>
