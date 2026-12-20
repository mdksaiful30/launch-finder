<span class="lf-label">{{ $field['label'] }}</span>
@php
    $images = $item->exists ? $item->images()->get() : collect();
@endphp
@if ($images->isNotEmpty())
    <div class="mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($images as $img)
            <div class="rounded-md border border-sand-300 bg-white p-2" x-data="{ del: false }" :class="del && 'opacity-50 ring-2 ring-red-300'">
                <img src="{{ $img->url }}" alt="" class="aspect-[4/3] w-full rounded object-cover">
                <input type="text" name="gallery_caption[{{ $img->id }}]" value="{{ $img->caption }}" class="lf-input mt-2 py-1 text-xs" placeholder="ক্যাপশন">
                <div class="mt-2 flex items-center justify-between text-xs">
                    <label class="flex items-center gap-1">ক্রম <input type="number" name="gallery_sort[{{ $img->id }}]" value="{{ $img->sort }}" class="lf-input w-16 py-0.5 text-xs"></label>
                    <label class="flex items-center gap-1 font-semibold text-red-700"><input type="checkbox" name="gallery_delete[]" value="{{ $img->id }}" x-model="del"> মুছুন</label>
                </div>
            </div>
        @endforeach
    </div>
@endif
<div x-data="{ files: [] }" class="rounded-md border-2 border-dashed border-sand-300 bg-sand-50 p-4">
    <input type="file" name="gallery_new[]" multiple accept="image/*" class="lf-input bg-white"
           @change="files = Array.from($event.target.files).map(f => URL.createObjectURL(f))">
    <p class="lf-help">একসাথে একাধিক ছবি বাছাই করা যাবে (প্রতিটি সর্বোচ্চ ৫ MB)। সংরক্ষণ করলে যুক্ত হবে।</p>
    <div class="mt-3 flex flex-wrap gap-2" x-show="files.length">
        <template x-for="src in files" :key="src"><img :src="src" class="h-20 w-28 rounded object-cover" alt=""></template>
    </div>
</div>
@error('gallery_new.*')<p class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
