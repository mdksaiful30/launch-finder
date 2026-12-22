import Alpine from 'alpinejs';

/* ── Ghat picker: searchable combobox for the from/to boxes ───────────── */
Alpine.data('ghatPicker', (options = [], initialId = null, placeholder = '') => ({
    options,
    open: false,
    query: '',
    active: 0,
    selected: options.find((o) => String(o.id) === String(initialId)) || null,
    placeholder,
    get results() {
        const q = this.query.trim().toLowerCase();
        const list = q ? this.options.filter((o) => o.keys.includes(q)) : this.options;
        return list.slice(0, 40);
    },
    choose(option) {
        this.selected = option;
        this.query = '';
        this.open = false;
        this.$dispatch('ghat-picked', { id: option.id });
    },
    clear() {
        this.selected = null;
        this.$nextTick(() => this.$refs.input && this.$refs.input.focus());
    },
    move(step) {
        if (!this.open) { this.open = true; return; }
        const n = this.results.length;
        if (n) this.active = (this.active + step + n) % n;
    },
    enter() {
        const pick = this.results[this.active];
        if (this.open && pick) this.choose(pick);
    },
}));

/* ── Fare calculator (same formula as App\Services\FareCalculator) ────── */
const roundFare = (value, mode) => {
    if (mode === 'ceil') return Math.ceil(value - 1e-9);
    if (mode === 'floor') return Math.floor(value + 1e-9);
    return Math.floor(value + 0.5 + 1e-9);
};
window.deckFare = (km, cfg) => {
    km = Math.abs(parseFloat(km) || 0);
    if (!cfg || !cfg.first) return 0;
    const t = parseFloat(cfg.threshold) || 100;
    const raw = km <= t ? km * cfg.first : t * cfg.first + (km - t) * cfg.after;
    return Math.max(Math.round(cfg.min || 0), roundFare(raw, cfg.rounding));
};
window.classFare = (deck, mult, cfg) => roundFare(deck * mult, cfg && cfg.rounding);
window.bn = (v) => String(v).replace(/[0-9]/g, (d) => '০১২৩৪৫৬৭৮৯'[d]);
window.bnMoney = (n) => window.bn(Number(n).toLocaleString('en-IN'));

Alpine.data('fareCalc', (cfg, km = 68) => ({
    cfg,
    km,
    get deck() { return window.deckFare(this.km, this.cfg); },
    fare(mult) { return window.classFare(this.deck, mult, this.cfg); },
}));

/* ── Live preview on the admin "fare rate" form ─────────────────────── */
Alpine.data('ratePreview', (classes = []) => ({
    classes,
    km: 68,
    read(name) {
        const el = document.querySelector(`[name="${name}"]`);
        return el ? el.value : 0;
    },
    get cfg() {
        return {
            threshold: parseFloat(this.read('threshold_km')),
            first: parseFloat(this.read('launch_rate_first')),
            after: parseFloat(this.read('launch_rate_after')),
            min: parseFloat(this.read('launch_min_fare')),
            rounding: this.read('rounding') || 'round',
        };
    },
    tick: 0,
    get deck() { this.tick; return window.deckFare(this.km, this.cfg); },
    fare(mult) { this.tick; return window.classFare(this.deck, mult, this.cfg); },
}));

/* ── Route stops editor (admin) ─────────────────────────────────────── */
Alpine.data('stopsEditor', (initial = [], ghats = [], cfg = null) => ({
    rows: initial.length ? initial.map((r) => ({ ...r, key: Math.random() })) : [
        { ghat_id: '', km: 0, printed: '', key: Math.random() },
        { ghat_id: '', km: '', printed: '', key: Math.random() },
    ],
    ghats,
    cfg,
    add(index = null) {
        const row = { ghat_id: '', km: '', printed: '', key: Math.random() };
        if (index === null) this.rows.push(row); else this.rows.splice(index + 1, 0, row);
    },
    remove(i) { if (this.rows.length > 2) this.rows.splice(i, 1); },
    up(i) { if (i > 0) [this.rows[i - 1], this.rows[i]] = [this.rows[i], this.rows[i - 1]]; },
    down(i) { if (i < this.rows.length - 1) [this.rows[i + 1], this.rows[i]] = [this.rows[i], this.rows[i + 1]]; },
    deck(row) { return row.km === '' ? '' : window.deckFare(row.km, this.cfg); },
    segment(i) {
        if (i === 0) return '';
        const d = (parseFloat(this.rows[i].km) || 0) - (parseFloat(this.rows[i - 1].km) || 0);
        return Math.round(d * 100) / 100;
    },
}));

/* ── Simple confirm dialog (used for delete) ────────────────────────── */
Alpine.store('confirm', {
    open: false,
    title: '',
    form: null,
    ask(form, title) { this.form = form; this.title = title; this.open = true; },
    yes() { if (this.form) this.form.submit(); this.open = false; },
});

/* ── Phone layout for tables: copy each column heading onto its cells ── */
document.querySelectorAll('table.lf-stack').forEach((table) => {
    const heads = [...table.querySelectorAll('thead th')].map((th) => th.textContent.trim());
    table.querySelectorAll(':scope > tbody > tr > td:not([colspan]):not([data-label])').forEach((td) => {
        td.dataset.label = heads[td.cellIndex] || '';
    });
});

window.Alpine = Alpine;
Alpine.start();
