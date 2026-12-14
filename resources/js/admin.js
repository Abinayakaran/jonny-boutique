// Admin portal: Alpine (CSP build) + Chart.js. Loaded only on /admin pages.
import Alpine from '@alpinejs/csp';
import collapse from '@alpinejs/collapse';
import { registerSmartFit } from './smart-fit/component.js';
import {
    Chart,
    LineController,
    BarController,
    DoughnutController,
    LineElement,
    BarElement,
    ArcElement,
    PointElement,
    CategoryScale,
    LinearScale,
    Tooltip,
    Legend,
    Filler,
} from 'chart.js';

Chart.register(LineController, BarController, DoughnutController, LineElement, BarElement, ArcElement, PointElement, CategoryScale, LinearScale, Tooltip, Legend, Filler);

const css = getComputedStyle(document.documentElement);
const token = (name, fallback) => css.getPropertyValue(name).trim() || fallback;
const COLORS = {
    views: '#e0457b',
    redirections: '#f08a3c',
    amazon: '#f0a92c',
    flipkart: token('--color-flipkart', '#2457d6'),
    meesho: token('--color-meesho', '#9b1f7f'),
    grid: '#f6e8ed',
    text: token('--color-muted', '#6b6266'),
};

Chart.defaults.font.family = token('--font-sans', 'system-ui');
Chart.defaults.color = COLORS.text;
Chart.defaults.plugins.legend.labels.usePointStyle = true;
Chart.defaults.plugins.legend.labels.boxWidth = 8;
Chart.defaults.plugins.legend.labels.boxHeight = 8;
Chart.defaults.plugins.legend.labels.padding = 18;
Chart.defaults.plugins.legend.labels.pointStyleWidth = 10;
Chart.defaults.plugins.tooltip.backgroundColor = '#4d0f27';
Chart.defaults.plugins.tooltip.padding = 10;
Chart.defaults.maintainAspectRatio = false;

const readJson = (id) => {
    const el = document.getElementById(id);
    return el ? JSON.parse(el.textContent) : null;
};

/* ---------- Charts: <canvas x-data="chart" data-type="line" data-source="json-script-id"> ---------- */
Alpine.data('chart', () => ({
    instance: null,
    init() {
        const data = readJson(this.$el.dataset.source);
        if (!data) return;
        const type = this.$el.dataset.type || 'line';
        const datasets = data.datasets.map((d) => {
            const color = COLORS[d.key] || d.color || COLORS.views;
            if (type === 'line') {
                return { ...d, yAxisID: d.axis === 'right' ? 'y1' : 'y', borderColor: color, backgroundColor: `${color}22`, fill: d.fill ?? false, tension: 0.35, pointRadius: data.labels.length > 45 ? 0 : 3, pointHoverRadius: 5, borderWidth: 2.5 };
            }
            if (type === 'doughnut') {
                return { ...d, backgroundColor: d.keys.map((k) => COLORS[k] || '#c9b8be'), borderWidth: 2, borderColor: '#fff' };
            }
            return { ...d, backgroundColor: color, borderRadius: 6, maxBarThickness: 38 };
        });

        const stacked = this.$el.dataset.stacked === 'true';
        const scales = {
            x: { grid: { display: false }, stacked, ticks: { maxRotation: 0, autoSkipPadding: 14 } },
            y: { beginAtZero: true, grid: { color: COLORS.grid }, stacked, ticks: { precision: 0 } },
        };
        // A second axis keeps low-volume series (redirections) readable next to views.
        const right = datasets.find((d) => d.yAxisID === 'y1');
        if (right) {
            scales.y.title = { display: true, text: datasets.find((d) => d.yAxisID === 'y').label };
            scales.y1 = { position: 'right', beginAtZero: true, grid: { display: false }, ticks: { precision: 0 }, title: { display: true, text: right.label } };
        }

        this.instance = new Chart(this.$el, {
            type,
            data: { labels: data.labels, datasets },
            options: {
                interaction: { mode: 'index', intersect: false },
                cutout: type === 'doughnut' ? '68%' : undefined,
                scales: type === 'doughnut' ? {} : scales,
                plugins: { legend: { position: type === 'doughnut' ? 'bottom' : 'top', align: 'end' } },
                animation: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? false : { duration: 700 },
            },
        });
    },
    destroy() {
        this.instance?.destroy();
    },
}));

/* ---------- Sidebar / generic toggles ---------- */
Alpine.data('toggle', () => ({
    open: false,
    init() {
        this.open = this.$el.dataset.open === '1';
    },
    toggle() {
        this.open = !this.open;
    },
    close() {
        this.open = false;
    },
}));

/* ---------- Confirm one particular submit button: <button x-data="confirmAction" data-message="…" @click="confirm"> ---------- */
Alpine.data('confirmAction', () => ({
    confirm(event) {
        if (!window.confirm(this.$el.dataset.message || 'Are you sure?')) event.preventDefault();
    },
}));

/* ---------- Confirm before destructive submits: <form x-data="confirmSubmit" data-message="…"> ---------- */
Alpine.data('confirmSubmit', () => ({
    check(event) {
        if (!window.confirm(this.$root.dataset.message || 'Are you sure?')) event.preventDefault();
    },
}));

/* ---------- Character counter for SEO fields ---------- */
Alpine.data('counter', () => ({
    count: 0,
    max: 0,
    ideal: 0,
    init() {
        this.max = Number(this.$el.dataset.max);
        this.ideal = Number(this.$el.dataset.ideal || this.max);
        const input = this.$el.querySelector('input,textarea');
        this.count = input.value.length;
        input.addEventListener('input', () => (this.count = input.value.length));
    },
    get state() {
        if (this.count === 0) return 'text-muted';
        if (this.count > this.max) return 'text-deal font-bold';
        return this.count >= this.ideal * 0.7 ? 'text-brand-700' : 'text-amber-700';
    },
    get text() {
        return `${this.count} / ${this.max}`;
    },
}));

/* ---------- Live Google search-result preview ---------- */
Alpine.data('seoPreview', () => ({
    title: '',
    description: '',
    slug: '',
    fallbackTitle: '',
    fallbackDescription: '',
    base: '',
    init() {
        const f = (name) => document.querySelector(`[name="${name}"]`);
        this.base = this.$el.dataset.base;
        const sync = () => {
            this.fallbackTitle = f('name')?.value || f('title')?.value || '';
            this.title = f('meta_title')?.value || '';
            this.fallbackDescription = f('short_description')?.value || '';
            this.description = f('meta_description')?.value || '';
            this.slug = f('slug')?.value || this.slugify(this.fallbackTitle);
        };
        sync();
        document.addEventListener('input', sync);
    },
    slugify(v) {
        return v.toLowerCase().normalize('NFKD').replace(/[^\w\s-]/g, '').trim().replace(/[\s_-]+/g, '-');
    },
    get shownTitle() {
        const t = this.title || this.fallbackTitle || 'Page title';
        return t.length > 60 ? `${t.slice(0, 58)}…` : t;
    },
    get shownDescription() {
        const d = this.description || this.fallbackDescription || 'Add a meta description so Google shows a compelling summary.';
        return d.length > 158 ? `${d.slice(0, 156)}…` : d;
    },
    get url() {
        return `${this.base}/${this.slug}`;
    },
}));

/* ---------- Bulk selection in tables ---------- */
Alpine.data('bulk', () => ({
    selected: [],
    toggleAll(event) {
        const boxes = [...this.$root.querySelectorAll('input[data-bulk-item]')];
        boxes.forEach((b) => (b.checked = event.target.checked));
        this.sync();
    },
    sync() {
        this.selected = [...this.$root.querySelectorAll('input[data-bulk-item]:checked')].map((b) => b.value);
    },
    get count() {
        return this.selected.length;
    },
    get any() {
        return this.selected.length > 0;
    },
}));

/* ---------- Colour swatch picker syncs with the hex text field ---------- */
Alpine.data('swatch', () => ({
    value: '',
    init() {
        this.value = this.$el.dataset.value || '#102070';
    },
}));

/* ---------- Analytics date-range form ---------- */
Alpine.data('rangeForm', () => ({
    preset: '30d',
    init() {
        this.preset = this.$root.dataset.preset || '30d';
    },
    get custom() {
        return this.preset === 'custom';
    },
}));

/* ---------- Submit the surrounding form when a filter changes ---------- */
Alpine.data('autoSubmit', () => ({
    submit() {
        this.$root.requestSubmit();
    },
}));

/* ---------- Simple tabs: data-default="key" ---------- */
Alpine.data('tabs', () => ({
    tab: '',
    init() {
        this.tab = this.$root.dataset.default;
    },
    show(key) {
        this.tab = key;
    },
    is(key) {
        return this.tab === key;
    },
}));

/* ---------- Form split into tabs: data-default="key" data-tabs="a,b,c". A matching #hash opens its tab;
   buttons carry data-tab and call pick. ---------- */
Alpine.data('formTabs', () => ({
    tab: '',
    init() {
        const keys = (this.$root.dataset.tabs || '').split(',');
        const hash = window.location.hash.replace('#', '');
        this.tab = keys.includes(hash) ? hash : this.$root.dataset.default;
    },
    is(key) {
        return this.tab === key;
    },
    pick() {
        this.tab = this.$el.dataset.tab;
        history.replaceState(null, '', '#' + this.tab);
        this.$root.scrollIntoView({ behavior: 'smooth', block: 'start' });
    },
}));

/* ---------- New-product photo picker: previews the chosen files before they upload. ---------- */
Alpine.data('photoPicker', () => ({
    previews: [],
    chosen: 0,
    pick() {
        this.previews.forEach((p) => URL.revokeObjectURL(p.url));
        const files = Array.from(this.$refs.input.files || []);
        this.chosen = files.length;
        this.previews = files.slice(0, Number(this.$root.dataset.max || 8)).map((f) => ({ url: URL.createObjectURL(f), name: f.name }));
    },
    get has() {
        return this.previews.length > 0;
    },
    get count() {
        return this.chosen === 1 ? '1 photo' : `${this.chosen} photos`;
    },
    get tooMany() {
        return this.chosen > Number(this.$root.dataset.max || 8);
    },
}));

registerSmartFit(Alpine);
Alpine.data('fitTrigger', () => ({
    open() {
        window.dispatchEvent(new CustomEvent('open-fit'));
    },
}));

/* ---------- Smart Fit chart editor: garment values vs body ranges ---------- */
Alpine.data('chartForm', () => ({
    type: 'garment',
    category: 'kurta',
    required: {},
    init() {
        this.type = this.$root.dataset.type;
        this.category = this.$root.dataset.category;
        this.required = JSON.parse(this.$root.dataset.required || '{}');
    },
    setType(event) {
        this.type = event.target.value;
    },
    setCategory(event) {
        this.category = event.target.value;
    },
    isType(type) {
        return this.type === type;
    },
    isRequired(measure) {
        return (this.required[this.category] || []).includes(measure);
    },
}));

Alpine.plugin(collapse);
window.Alpine = Alpine;
/* ---------- Stock sheet: + / − buttons and a live "N sizes changed" count ---------- */
Alpine.data('stockSheet', () => ({
    changed: 0,
    step(event) {
        const input = document.getElementById(event.currentTarget.dataset.target);
        if (!input) return;
        const next = Math.max(0, (parseInt(input.value, 10) || 0) + Number(event.currentTarget.dataset.step));
        input.value = String(next);
        this.mark();
    },
    mark() {
        let n = 0;
        this.$root.querySelectorAll('input[data-was]').forEach((input) => {
            const differs = String(parseInt(input.value, 10) || 0) !== input.dataset.was;
            input.classList.toggle('ring-2', differs);
            input.classList.toggle('ring-brand-500', differs);
            if (differs) n += 1;
        });
        this.changed = n;
    },
    get changedText() {
        if (this.changed === 0) return 'No changes yet';
        return this.changed === 1 ? '1 size changed' : `${this.changed} sizes changed`;
    },
}));

Alpine.start();
