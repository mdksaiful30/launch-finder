@php
    $rows = old('trips_present')
        ? array_values(old('trips', []))
        : ($item->exists ? $item->schedules()->withCount('vessels')->orderBy('departure_time')->get()->map(fn ($s) => [
            'id' => $s->id,
            'water_route_id' => $s->water_route_id,
            'from_ghat_id' => $s->from_ghat_id,
            'to_ghat_id' => $s->to_ghat_id,
            'departure_time' => substr((string) $s->departure_time, 0, 5),
            'arrival_time' => substr((string) $s->arrival_time, 0, 5),
            'time_label' => $s->time_label,
            'frequency' => $s->frequency,
            'days' => $s->days,
            'remarks' => $s->remarks,
            'is_active' => $s->is_active,
            'shared' => $s->vessels_count - 1,
        ])->all() : []);
@endphp
<div x-data="{ trips: @js($rows).map((r) => ({ ...r, is_active: !! Number(r.is_active), key: Math.random() })),
        ghats: @js($options['routeGhats']),
        add() { this.trips.push({ id: '', water_route_id: '', from_ghat_id: '', to_ghat_id: '', departure_time: '', arrival_time: '', time_label: '', frequency: 'daily', days: '', remarks: '', is_active: true, shared: 0, key: Math.random() }) } }">
    <template x-if="true"><input type="hidden" name="trips_present" value="1"></template>
    <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
        <span class="lf-label mb-0">{{ $field['label'] }}</span>
        <button type="button" class="lf-btn-ghost lf-btn-sm" @click="add()">+ ট্রিপ যোগ</button>
    </div>

    <div class="space-y-3">
        <template x-for="(t, i) in trips" :key="t.key">
            <div class="rounded-md border border-sand-300 bg-sand-50 p-3">
                <input type="hidden" :name="`trips[${i}][id]`" :value="t.id">
                <div class="grid gap-3 sm:grid-cols-3">
                    <label class="block sm:col-span-3"><span class="lf-label">রুট</span>
                        <select :name="`trips[${i}][water_route_id]`" class="lf-input" required @change="t.water_route_id = $event.target.value; t.from_ghat_id = ''; t.to_ghat_id = ''">
                            <option value="">— বাছাই করুন —</option>
                            @foreach ($options['routes'] as $route)
                                <option value="{{ $route['id'] }}" :selected="t.water_route_id == {{ $route['id'] }}">{{ $route['name'] }}</option>
                            @endforeach
                        </select>
                    </label>
                    @foreach (['from_ghat_id' => 'ছাড়ার ঘাট', 'to_ghat_id' => 'গন্তব্য ঘাট'] as $key => $label)
                        <label class="block"><span class="lf-label">{{ $label }}</span>
                            <select :name="`trips[${i}][{{ $key }}]`" class="lf-input" required @change="t.{{ $key }} = $event.target.value">
                                <option value="">— বাছাই করুন —</option>
                                <template x-for="g in (ghats[t.water_route_id] || [])" :key="g.id">
                                    <option :value="g.id" :selected="t.{{ $key }} == g.id" x-text="g.name"></option>
                                </template>
                            </select>
                        </label>
                    @endforeach
                    <label class="block"><span class="lf-label">চলাচলের ধরন</span>
                        <select :name="`trips[${i}][frequency]`" class="lf-input" @change="t.frequency = $event.target.value">
                            @foreach (config('launch.frequencies') as $value => $label)
                                <option value="{{ $value }}" :selected="t.frequency === @js($value)">{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block"><span class="lf-label">ছাড়ার সময়</span><input type="time" :name="`trips[${i}][departure_time]`" x-model="t.departure_time" class="lf-input" required></label>
                    <label class="block"><span class="lf-label">পৌঁছানোর সময় (আনুমানিক)</span><input type="time" :name="`trips[${i}][arrival_time]`" x-model="t.arrival_time" class="lf-input"></label>
                    <label class="block"><span class="lf-label">সময় যেভাবে দেখাবে (ঐচ্ছিক)</span><input type="text" :name="`trips[${i}][time_label]`" x-model="t.time_label" class="lf-input" maxlength="60" placeholder="খালি রাখলে স্বয়ংক্রিয়"></label>
                    <label class="block"><span class="lf-label">চলার দিন (সাপ্তাহিক হলে)</span><input type="text" :name="`trips[${i}][days]`" x-model="t.days" class="lf-input" maxlength="100"></label>
                    <label class="block"><span class="lf-label">মন্তব্য</span><input type="text" :name="`trips[${i}][remarks]`" x-model="t.remarks" class="lf-input" maxlength="255"></label>
                </div>
                <p class="mt-2 text-xs text-deep-500" x-show="t.shared > 0">এই ট্রিপ আরও অন্য লঞ্চের সাথে রোটেশনে চলে। এখানে পরিবর্তন করলে শুধু এই লঞ্চের সময় বদলাবে।</p>
                <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" value="1" :name="`trips[${i}][is_active]`" x-model="t.is_active" class="accent-buoy-500"> সক্রিয়</label>
                    <button type="button" class="lf-btn-sm lf-btn border border-red-200 bg-white text-red-700 hover:bg-red-50" @click="trips.splice(i, 1)">ট্রিপ মুছুন</button>
                </div>
            </div>
        </template>
    </div>
    <p class="text-sm text-deep-500" x-show="trips.length === 0">এই লঞ্চের কোনো সময়সূচি যোগ করা হয়নি।</p>
    <p class="lf-help">যোগ, পরিবর্তন বা মুছে ফেলার পর "সংরক্ষণ করুন" চাপুন।</p>
</div>
