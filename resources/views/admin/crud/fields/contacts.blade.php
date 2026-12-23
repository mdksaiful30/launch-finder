@php
    $rows = old('contacts_present')
        ? array_values(old('contacts', []))
        : ($item->exists ? $item->contacts()->orderByDesc('is_primary')->orderBy('id')->get(['id', 'phone', 'label', 'person', 'is_primary'])->toArray() : []);
@endphp
<div x-data="{ rows: @js($rows).map((r) => ({ ...r, is_primary: !! Number(r.is_primary), key: Math.random() })),
        add() { this.rows.push({ id: '', phone: '', label: @js($item->exists ? (string) $item->counterName() : ''), person: '', is_primary: this.rows.length === 0, key: Math.random() }) } }">
    <template x-if="true"><input type="hidden" name="contacts_present" value="1"></template>
    <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
        <span class="lf-label mb-0">{{ $field['label'] }}</span>
        <button type="button" class="lf-btn-ghost lf-btn-sm" @click="add()">+ নম্বর যোগ</button>
    </div>

    <div class="space-y-3">
        <template x-for="(row, i) in rows" :key="row.key">
            <div class="rounded-md border border-sand-300 bg-sand-50 p-3">
                <input type="hidden" :name="`contacts[${i}][id]`" :value="row.id">
                <div class="grid gap-3 sm:grid-cols-3">
                    <label class="block"><span class="lf-label">নম্বর</span><input type="text" inputmode="tel" :name="`contacts[${i}][phone]`" x-model="row.phone" class="lf-input" required maxlength="60"></label>
                    <label class="block"><span class="lf-label">বুকিং কাউন্টার</span><input type="text" :name="`contacts[${i}][label]`" x-model="row.label" class="lf-input" maxlength="120" placeholder="যেমন: সদরঘাট কাউন্টার"></label>
                    <label class="block"><span class="lf-label">ব্যক্তির নাম</span><input type="text" :name="`contacts[${i}][person]`" x-model="row.person" class="lf-input" maxlength="120"></label>
                </div>
                <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" value="1" :name="`contacts[${i}][is_primary]`" x-model="row.is_primary" class="accent-buoy-500"> প্রধান নম্বর</label>
                    <button type="button" class="lf-btn-sm lf-btn border border-red-200 bg-white text-red-700 hover:bg-red-50" @click="rows.splice(i, 1)">নম্বর মুছুন</button>
                </div>
            </div>
        </template>
    </div>
    <p class="text-sm text-deep-500" x-show="rows.length === 0">এই লঞ্চের কোনো নম্বর যোগ করা হয়নি।</p>
    <p class="lf-help">যোগ, পরিবর্তন বা মুছে ফেলার পর "সংরক্ষণ করুন" চাপুন।</p>
</div>
