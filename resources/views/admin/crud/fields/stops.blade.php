@php
    $initial = old('stops') ? array_values(old('stops')) : $stops;
@endphp
<div x-data="stopsEditor(@js($initial), @js($options['ghats'] ?? []), @js(app(\App\Services\FareCalculator::class)->clientConfig()))">
    <div class="mb-2 flex items-center justify-between">
        <span class="lf-label mb-0">{{ $field['label'] }}</span>
        <button type="button" class="lf-btn-ghost lf-btn-sm" @click="add()">+ ঘাট যোগ</button>
    </div>
    @error('stops')<p class="mb-2 text-xs text-red-700">{{ $message }}</p>@enderror
    <div class="overflow-x-auto rounded-md border border-sand-300">
        <table class="lf-table">
            <thead>
                <tr><th class="w-10">#</th><th>ঘাট</th><th class="w-36">উৎস হতে দূরত্ব (কি.মি.)</th><th class="w-24 lf-num">আগের ঘাট থেকে</th><th class="w-28 lf-num">ডেক ভাড়া (হিসাব)</th><th class="w-32">মুদ্রিত ভাড়া (ঐচ্ছিক)</th><th class="w-32"></th></tr>
            </thead>
            <tbody>
                <template x-for="(row, i) in rows" :key="row.key">
                    <tr>
                        <td class="text-deep-500" x-text="bn(i + 1)"></td>
                        <td>
                            <select :name="`stops[${i}][ghat_id]`" x-model="row.ghat_id" class="lf-input py-1.5" required>
                                <option value="">— ঘাট বাছাই —</option>
                                <template x-for="g in ghats" :key="g.id"><option :value="g.id" x-text="g.name" :selected="String(g.id) === String(row.ghat_id)"></option></template>
                            </select>
                        </td>
                        <td><input type="number" step="any" min="0" :name="`stops[${i}][km]`" x-model="row.km" class="lf-input py-1.5" required :readonly="i === 0"></td>
                        <td class="lf-num text-deep-500" x-text="segment(i) === '' ? '' : bn(segment(i))"></td>
                        <td class="lf-num font-semibold" x-text="i === 0 ? '—' : (deck(row) === '' ? '' : '৳' + bnMoney(deck(row)))"></td>
                        <td><input type="number" min="0" :name="`stops[${i}][printed]`" x-model="row.printed" class="lf-input py-1.5"></td>
                        <td class="whitespace-nowrap text-right">
                            <button type="button" class="rounded px-1.5 py-1 hover:bg-sand-100" title="উপরে" @click="up(i)">↑</button>
                            <button type="button" class="rounded px-1.5 py-1 hover:bg-sand-100" title="নিচে" @click="down(i)">↓</button>
                            <button type="button" class="rounded px-1.5 py-1 hover:bg-sand-100" title="নিচে নতুন" @click="add(i)">＋</button>
                            <button type="button" class="rounded px-1.5 py-1 text-red-700 hover:bg-red-50" title="মুছুন" @click="remove(i)">✕</button>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>
    <p class="lf-help">প্রথম ঘাট (উৎস) এর দূরত্ব ০। মুদ্রিত ভাড়া শুধু রেকর্ডের জন্য; সূত্র থেকে ভিন্ন হলে "ব্যতিক্রমী ভাড়া" অংশে যোগ করুন।</p>
</div>
