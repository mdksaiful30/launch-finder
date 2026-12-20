@props(['options', 'from' => null, 'to' => null, 'compact' => false])
<form method="GET" action="{{ route('search') }}" x-data="{ swap() { const f = this.$root.querySelectorAll('[x-data]'); const a = Alpine.$data(f[0]), b = Alpine.$data(f[1]); const t = a.selected; a.selected = b.selected; b.selected = t; } }"
      @class(['grid items-end gap-3', 'md:grid-cols-[1fr_auto_1fr_auto]' => true])>
    <x-ghat-picker name="from" label="কোথা থেকে" :options="$options" :value="$from" placeholder="যেমন: ঢাকা" />
    <button type="button" @click="swap()" class="mb-0.5 hidden h-10 w-10 items-center justify-center self-end rounded-full border border-sand-300 bg-white text-deep-700 hover:bg-sand-100 md:inline-flex" title="উল্টে দিন" aria-label="উল্টে দিন">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M7 7h11l-3-3M17 17H6l3 3"/></svg>
    </button>
    <x-ghat-picker name="to" label="কোথায় যাবেন" :options="$options" :value="$to" placeholder="যেমন: চাঁদপুর" />
    <button class="lf-btn-primary h-[42px] px-6 text-base">খুঁজুন</button>
</form>
@if ($errors->any())
    <div class="mt-3 rounded bg-red-50 px-3 py-2 text-sm text-red-800">{{ $errors->first() }}</div>
@endif
