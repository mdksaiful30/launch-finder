<label class="lf-label" for="f_{{ $field['name'] }}">{{ $field['label'] }}</label>
<div class="flex flex-wrap items-start gap-4" x-data="{ preview: null }">
    @if ($value)
        <div class="text-center">
            @if (\Illuminate\Support\Str::endsWith(strtolower($value), '.pdf'))
                <a href="{{ asset($value) }}" target="_blank" class="flex h-24 w-32 items-center justify-center rounded border border-sand-300 bg-sand-50 text-sm font-semibold text-deep-700">PDF দেখুন</a>
            @else
                <img src="{{ asset($value) }}" alt="" class="h-24 w-32 rounded border border-sand-300 object-cover">
            @endif
            <label class="mt-1 inline-flex items-center gap-1 text-xs text-red-700"><input type="checkbox" name="remove_{{ $field['name'] }}" value="1"> মুছুন</label>
        </div>
    @endif
    <template x-if="preview"><img :src="preview" alt="" class="h-24 w-32 rounded border border-buoy-300 object-cover"></template>
    <div class="flex-1">
        <input id="f_{{ $field['name'] }}" type="file" name="{{ $field['name'] }}" accept="{{ $field['accept'] ?? 'image/*' }}" class="lf-input"
               @change="const f = $event.target.files[0]; preview = f && f.type.startsWith('image/') ? URL.createObjectURL(f) : null">
        <p class="lf-help">{{ $value ? 'নতুন ফাইল দিলে আগেরটি বদলে যাবে।' : 'JPG, PNG বা WEBP; সর্বোচ্চ ৫ MB।' }}</p>
    </div>
</div>
