// Smart Fit panel component (Alpine CSP). Shared by the storefront and the admin preview.
import { recommend, explainSize, display } from './engine.js';

/* ---------- Smart Fit: size recommendation computed in this browser only ---------- */
const FIT_STORE = 'jb.smartfit.v1';
const FIT_FIELDS = ['bust', 'waist', 'hip', 'shoulder', 'length'];
const storage = {
    read() {
        try {
            return JSON.parse(localStorage.getItem(FIT_STORE) || 'null');
        } catch {
            return null;
        }
    },
    write(value) {
        try {
            value ? localStorage.setItem(FIT_STORE, JSON.stringify(value)) : localStorage.removeItem(FIT_STORE);
        } catch {
            /* private mode: ignore */
        }
    },
};

export function registerSmartFit(Alpine) {
    Alpine.data('smartFit', () => ({
    open: false,
    chart: null,
    mode: 'body',
    unit: 'in',
    fit: 'regular',
    lengthPref: 'any',
    bust: '',
    waist: '',
    hip: '',
    shoulder: '',
    length: '',
    remember: false,
    result: null,
    compare: '',
    lastFocus: null,
    init() {
        const el = document.getElementById(this.$root.dataset.chart);
        this.chart = el ? JSON.parse(el.textContent) : null;
        const saved = storage.read();
        if (saved) {
            this.remember = true;
            ['mode', 'unit', 'fit', 'lengthPref', ...FIT_FIELDS].forEach((k) => {
                if (saved[k] !== undefined) this[k] = String(saved[k]);
            });
        }
        if (window.location.hash === '#fit') this.$nextTick(() => this.show());
    },
    show() {
        if (!this.chart) return;
        this.lastFocus = document.activeElement;
        this.open = true;
        document.documentElement.classList.add('overflow-hidden');
        this.$nextTick(() => this.$root.querySelector('[data-autofocus]')?.focus());
    },
    hide() {
        if (!this.open) return;
        this.open = false;
        document.documentElement.classList.remove('overflow-hidden');
        this.lastFocus?.focus?.();
    },
    needs(key) {
        return Boolean(this.chart && this.chart.measures.includes(key));
    },
    required(key) {
        return Boolean(this.chart && this.chart.required.includes(key));
    },
    isMode(mode) {
        return this.mode === mode;
    },
    setMode(event) {
        this.mode = event.currentTarget.dataset.mode;
        this.clear();
    },
    isUnit(unit) {
        return this.unit === unit;
    },
    /** Switching units converts anything already typed. */
    setUnit(event) {
        const next = event.currentTarget.dataset.unit;
        if (next === this.unit) return;
        FIT_FIELDS.forEach((k) => {
            const v = Number(String(this[k]).replace(',', '.'));
            if (this[k] !== '' && Number.isFinite(v)) {
                const converted = next === 'cm' ? v * 2.54 : v / 2.54;
                this[k] = String(next === 'cm' ? Math.round(converted) : Math.round(converted * 2) / 2);
            }
        });
        this.unit = next;
        this.clear();
    },
    labelFor(key) {
        const garment = this.mode === 'garment';
        return {
            bust: garment ? 'Bust / chest (flat, armpit to armpit)' : 'Bust / chest',
            waist: garment ? 'Waist (flat, side to side)' : 'Waist',
            hip: garment ? 'Hip (flat, side to side)' : 'Hip',
            shoulder: 'Shoulder (seam to seam)',
            length: garment ? 'Length (shoulder to hem)' : 'Your preferred length',
        }[key];
    },
    placeholderFor(key) {
        const ex = { bust: 36, waist: 30, hip: 39, shoulder: 15, length: 42 }[key];
        const v = this.mode === 'garment' && ['bust', 'waist', 'hip'].includes(key) ? ex / 2 : ex;
        return 'e.g. ' + (this.unit === 'cm' ? Math.round(v * 2.54) : v);
    },
    get howTo() {
        return this.mode === 'garment'
            ? 'Lay a garment that fits you well flat and smooth. Measure straight across — we double the width for you. Shoulder and length are measured as they are.'
            : 'Measure around the fullest part, keeping the tape level and snug but not tight. Wear light clothing.';
    },
    clear() {
        this.result = null;
        this.compare = '';
    },
    input() {
        const values = {};
        FIT_FIELDS.forEach((k) => (values[k] = this[k]));
        return { mode: this.mode, unit: this.unit, fit: this.fit, length: this.lengthPref, values };
    },
    submit() {
        this.result = recommend(this.chart, this.input());
        storage.write(this.remember ? { mode: this.mode, unit: this.unit, fit: this.fit, lengthPref: this.lengthPref, ...this.input().values } : null);
        this.$nextTick(() => this.$root.querySelector('[data-result-focus]')?.focus());
    },
    forget() {
        this.remember = false;
        storage.write(null);
        FIT_FIELDS.forEach((k) => (this[k] = ''));
        this.clear();
    },
    errorFor(key) {
        return (this.result && this.result.errors && this.result.errors[key]) || '';
    },
    hasError(key) {
        return this.errorFor(key) !== '';
    },
    get status() {
        return this.result ? this.result.status : '';
    },
    get isOk() {
        return this.status === 'ok';
    },
    get isNoMatch() {
        return this.status === 'no_match' || this.status === 'unavailable';
    },
    get showForm() {
        return !this.result || this.status === 'invalid';
    },
    get message() {
        return (this.result && this.result.message) || '';
    },
    get rec() {
        return (this.result && this.result.recommended) || {};
    },
    get alt() {
        return (this.result && this.result.alternative) || null;
    },
    get hasAlt() {
        return Boolean(this.alt);
    },
    get altText() {
        if (!this.alt) return '';
        const why = this.rec.available === false ? 'in stock' : this.alt.comparedToRecommended || 'also fits';
        return `${this.alt.size} — ${why}`;
    },
    get recRows() {
        return this.rows(this.rec.details || []);
    },
    get notes() {
        return (this.result && this.result.notes) || [];
    },
    get rejectedList() {
        return ((this.result && this.result.rejected) || []).map((r) => ({ key: r.size, text: `${r.size}: ${r.reasons.join(' ')}` }));
    },
    get sizes() {
        return this.chart ? this.chart.rows.map((r) => r.size) : [];
    },
    get compared() {
        return this.compare ? explainSize(this.chart, this.input(), this.compare) : null;
    },
    get comparedRows() {
        return this.compared ? this.rows(this.compared.details) : [];
    },
    get comparedSummary() {
        const c = this.compared;
        if (!c) return '';
        return c.fits ? `Size ${c.size} would also fit — ${c.fitLabel.toLowerCase()}${c.available ? '' : ' (currently unavailable)'}.` : `Size ${c.size} is not recommended: ${c.reasons.join(' ')}`;
    },
    rows(details) {
        const u = this.unit;
        const you = this.mode === 'garment' ? 'your garment' : 'you';
        return details
            .filter((d) => d.you !== undefined || d.garment !== undefined)
            .map((d) => {
                let product = '—';
                if (Array.isArray(d.range)) product = `made for ${display(d.range[0], u)}–${display(d.range[1], u)} ${u}`;
                else if (typeof d.garment === 'number') product = `${display(d.garment, u)} ${u} garment`;
                const yours = typeof d.you === 'number' ? `${display(d.you, u)} ${u} ${you}` : '—';
                let diff = '';
                if (typeof d.diff === 'number') {
                    const v = display(Math.abs(d.diff), u);
                    diff = d.diff >= 0 ? `+${v}` : `−${v}`;
                }
                return { key: d.measure, label: d.label, yours, product, diff };
            });
    },
    choose() {
        this.pickSize(this.rec.size);
    },
    chooseAlt() {
        if (this.alt) this.pickSize(this.alt.size);
    },
    pickSize(size) {
        window.dispatchEvent(new CustomEvent('fit-size', { detail: { size } }));
        this.hide();
        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        document.getElementById('compare-heading')?.scrollIntoView({ behavior: reduced ? 'auto' : 'smooth', block: 'start' });
    },
}));
}
