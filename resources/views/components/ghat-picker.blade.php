@props(['name', 'label', 'options', 'value' => null, 'placeholder' => 'ঘাটের নাম লিখুন…'])
<div x-data="ghatPicker(@js($options), @js($value))" class="relative" @click.outside="open = false">
    <label class="lf-label">{{ $label }}</label>
    <input type="hidden" name="{{ $name }}" :value="selected ? selected.id : ''">
    <div x-show="selected" x-cloak class="flex items-center justify-between rounded-md border border-deep-300 bg-deep-50 px-3 py-2.5">
        <span class="font-semibold text-deep-900" x-text="selected && selected.name"></span>
        <button type="button" class="text-xs font-semibold text-buoy-600 hover:underline" @click="clear()">পরিবর্তন</button>
    </div>
    <div x-show="!selected">
        <input x-ref="input" type="text" class="lf-input py-2.5" placeholder="{{ $placeholder }}" autocomplete="off"
               x-model="query" @focus="open = true" @input="open = true; active = 0"
               @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)"
               @keydown.enter.prevent="enter()" @keydown.escape="open = false">
        <ul x-show="open" x-cloak class="absolute z-30 mt-1 max-h-72 w-full overflow-auto rounded-md border border-sand-200 bg-white py-1 text-sm shadow-lg">
            <template x-for="(o, i) in results" :key="o.id">
                <li>
                    <button type="button" class="flex w-full items-center justify-between px-3 py-2 text-left"
                            :class="i === active ? 'bg-deep-50' : 'hover:bg-sand-50'" @mouseenter="active = i" @click="choose(o)">
                        <span class="font-medium" x-text="o.name"></span>
                        <span class="text-xs text-deep-400" x-text="o.hint"></span>
                    </button>
                </li>
            </template>
            <li x-show="results.length === 0" class="px-3 py-2 text-deep-400">কোনো ঘাট পাওয়া যায়নি</li>
        </ul>
    </div>
</div>
