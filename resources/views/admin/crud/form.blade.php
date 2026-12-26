@extends('layouts.admin')
@section('title', ($item->exists ? 'সম্পাদনা' : 'নতুন').' — '.$r['singular'])

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('admin.crud.index', $r['slug']) }}" class="text-sm text-deep-600 hover:text-buoy-600">← {{ $r['title'] }}</a>
            <h1 class="text-2xl font-bold text-deep-900">{{ $item->exists ? $r['singular'].' সম্পাদনা' : 'নতুন '.$r['singular'] }}</h1>
        </div>
        @if ($item->exists && $r['slug'] === 'routes')
            <a href="{{ route('routes.show', $item) }}" target="_blank" class="lf-btn-ghost">পাবলিক পাতা ↗</a>
        @elseif ($item->exists && $r['slug'] === 'vessels')
            <a href="{{ route('vessels.show', $item) }}" target="_blank" class="lf-btn-ghost">পাবলিক পাতা ↗</a>
        @endif
    </div>

    @if ($errors->any())
        <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <div class="font-semibold">ফর্মে কিছু ভুল আছে:</div>
            <ul class="mt-1 list-inside list-disc">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" enctype="multipart/form-data"
          action="{{ $item->exists ? route('admin.crud.update', [$r['slug'], $item->id]) : route('admin.crud.store', $r['slug']) }}"
          @if (($r['preview'] ?? null) === 'fare-rate') x-data="ratePreview(@js(\App\Models\FareClass::query()->ordered()->get(['code', 'name_bn', 'multiplier', 'is_ac'])))" @input="tick++" @change="tick++" @endif
          class="grid gap-6 xl:grid-cols-[1fr_320px]">
        @csrf
        @if ($item->exists) @method('PUT') @endif

        <div class="space-y-6">
            @foreach (\App\Admin\Resources::sections($r) as $title => $fields)
                <section class="lf-card p-5">
                    @if ($title)<h2 class="mb-4 text-lg font-bold text-deep-900">{{ $title }}</h2>@endif
                    <div class="grid gap-4 md:grid-cols-2">
                        @foreach ($fields as $field)
                            @php($wide = in_array($field['type'], ['textarea', 'belongsToMany', 'gallery', 'stops', 'contacts', 'schedules', 'routeVessels', 'checkbox'], true))
                            <div @class(['md:col-span-2' => $wide])>
                                @include('admin.crud.fields.'.$field['type'], ['field' => $field, 'value' => old($field['name'], $item->{$field['name']} ?? null)])
                                @if (! empty($field['help']))<p class="lf-help">{{ $field['help'] }}</p>@endif
                                @error($field['name'])<p class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>

        <aside class="space-y-4">
            <div class="lf-card sticky top-4 p-4">
                <button class="lf-btn-primary w-full">সংরক্ষণ করুন</button>
                <a href="{{ route('admin.crud.index', $r['slug']) }}" class="lf-btn-ghost mt-2 w-full">বাতিল</a>
                @if ($item->exists)
                    <p class="mt-3 text-xs text-deep-500">সর্বশেষ পরিবর্তন: {{ bn(optional($item->updated_at)->format('d-m-Y H:i')) }}</p>
                @endif

                @if (($r['preview'] ?? null) === 'fare-rate')
                    <div class="mt-5 border-t border-sand-200 pt-4">
                        <div class="mb-2 text-sm font-bold">তাৎক্ষণিক পরীক্ষা</div>
                        <label class="lf-label">দূরত্ব (কি.মি.)</label>
                        <input type="number" step="0.25" min="0" x-model.number="km" class="lf-input">
                        <table class="mt-3 w-full text-xs">
                            <template x-for="c in classes" :key="c.code">
                                <tr class="border-b border-sand-100"><td class="py-1" x-text="c.name_bn"></td><td class="py-1 text-right font-semibold" x-text="'৳' + bnMoney(fare(parseFloat(c.multiplier)))"></td></tr>
                            </template>
                        </table>
                    </div>
                @endif
            </div>
        </aside>
    </form>

    @if ($item->exists && ($r['deletable'] ?? true) !== false)
        <form method="POST" action="{{ route('admin.crud.destroy', [$r['slug'], $item->id]) }}" class="mt-6" x-data>
            @csrf @method('DELETE')
            <button type="button" class="text-sm font-semibold text-red-700 hover:underline" @click="$store.confirm.ask($el.closest('form'), @js($r['singular']))">এই {{ $r['singular'] }} মুছে ফেলুন</button>
        </form>
    @endif
@endsection
