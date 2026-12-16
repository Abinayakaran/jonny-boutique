// Alpine CSP build: no eval, so it runs under our strict nonce-based Content-Security-Policy.
import Alpine from '@alpinejs/csp';
import collapse from '@alpinejs/collapse';
import QRCode from 'qrcode';
import { registerSmartFit } from './smart-fit/component.js';

document.documentElement.classList.add('js');

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/* ---------- Wishlist (stored in this browser only; no account needed) ---------- */
const WISHLIST_KEY = 'jb.wishlist.v1';
const readWishlist = () => {
    try {
        const v = JSON.parse(localStorage.getItem(WISHLIST_KEY) || '[]');
        return Array.isArray(v) ? v : [];
    } catch {
        return [];
    }
};

Alpine.store('wishlist', {
    items: readWishlist(),
    get count() {
        return this.items.length;
    },
    has(slug) {
        return this.items.some((i) => i.slug === slug);
    },
    toggle(item) {
        this.items = this.has(item.slug) ? this.items.filter((i) => i.slug !== item.slug) : [...this.items, item].slice(-100);
        try {
            localStorage.setItem(WISHLIST_KEY, JSON.stringify(this.items));
        } catch {
            /* storage may be unavailable (private mode) */
        }
    },
});

Alpine.data('wishButton', () => ({
    item: null,
    init() {
        this.item = JSON.parse(this.$el.dataset.item);
    },
    get active() {
        return this.$store.wishlist.has(this.item.slug);
    },
    get label() {
        return this.active ? 'Remove from wishlist' : 'Add to wishlist';
    },
    get iconClass() {
        return this.active ? 'fill-brand-600 text-brand-600' : '';
    },
    toggle() {
        this.$store.wishlist.toggle(this.item);
        // A little heart "pop" (skipped under reduced motion by the global CSS rule).
        this.$el.classList.remove('animate-pop');
        void this.$el.offsetWidth;
        this.$el.classList.add('animate-pop');
    },
}));

Alpine.data('wishlistPage', () => ({
    get items() {
        return this.$store.wishlist.items;
    },
    get empty() {
        return this.$store.wishlist.count === 0;
    },
    remove(slug) {
        const item = this.items.find((i) => i.slug === slug);
        if (item) this.$store.wishlist.toggle(item);
    },
}));

Alpine.data('wishlistCount', () => ({
    get count() {
        return this.$store.wishlist.count;
    },
    get show() {
        return this.$store.wishlist.count > 0;
    },
}));

/* ---------- Header search with type-ahead suggestions ---------- */
Alpine.data('searchBox', () => ({
    q: '',
    results: [],
    open: false,
    active: -1,
    timer: null,
    controller: null,
    init() {
        this.q = this.$el.dataset.initial || '';
    },
    get hasResults() {
        return this.open && this.results.length > 0;
    },
    onInput() {
        clearTimeout(this.timer);
        this.timer = setTimeout(() => this.fetchResults(), 180);
    },
    async fetchResults() {
        const term = this.q.trim();
        if (term.length < 2) {
            this.results = [];
            this.open = false;
            return;
        }
        this.controller?.abort();
        this.controller = new AbortController();
        try {
            const res = await fetch(`${this.$root.dataset.endpoint}?q=${encodeURIComponent(term)}`, {
                headers: { Accept: 'application/json' },
                signal: this.controller.signal,
            });
            this.results = res.ok ? await res.json() : [];
            this.active = -1;
            this.open = true;
        } catch {
            /* aborted or offline */
        }
    },
    close() {
        this.open = false;
        this.active = -1;
    },
    down() {
        if (!this.results.length) return;
        this.open = true;
        this.active = (this.active + 1) % this.results.length;
    },
    up() {
        if (!this.results.length) return;
        this.active = this.active <= 0 ? this.results.length - 1 : this.active - 1;
    },
    choose(event) {
        if (this.open && this.active >= 0 && this.results[this.active]) {
            event.preventDefault();
            window.location.href = this.results[this.active].url;
        }
    },
    isActive(index) {
        return index === this.active;
    },
    itemClass(index) {
        return index === this.active ? 'bg-sand' : '';
    },
}));

/* ---------- Simple toggles (menus, drawers) ---------- */
Alpine.data('toggle', () => ({
    open: false,
    toggle() {
        this.open = !this.open;
        document.documentElement.classList.toggle('overflow-hidden', this.open && this.$el.dataset.lock === 'true');
    },
    close() {
        this.open = false;
        document.documentElement.classList.remove('overflow-hidden');
    },
}));

/* ---------- Submit a filter/sort form as soon as a control changes ---------- */
Alpine.data('autoSubmit', () => ({
    submit() {
        this.$root.requestSubmit ? this.$root.requestSubmit() : this.$root.submit();
    },
}));

/* ---------- Announcement marquee: a pause control (WCAG 2.2.2) ---------- */
Alpine.data('marquee', () => ({
    paused: false,
    togglePause() {
        this.paused = !this.paused;
    },
    get pauseLabel() {
        return this.paused ? 'Play announcements' : 'Pause announcements';
    },
}));

/* ---------- Product gallery: swipe (scroll-snap) on touch, arrows / thumbnails / keys elsewhere ---------- */
Alpine.data('gallery', () => ({
    current: 0,
    count: 0,
    init() {
        this.count = this.$refs.track ? this.$refs.track.children.length : 0;
    },
    go(index) {
        const track = this.$refs.track;
        if (!track || !this.count) return;
        this.current = (index + this.count) % this.count;
        track.scrollTo({ left: this.current * track.clientWidth, behavior: reducedMotion ? 'auto' : 'smooth' });
    },
    select(event) {
        this.go(Number(event.currentTarget.dataset.index));
    },
    prev() {
        this.go(this.current - 1);
    },
    next() {
        this.go(this.current + 1);
    },
    // Keeps the thumbnails and dots in step when the shopper swipes.
    onScroll() {
        const track = this.$refs.track;
        if (track && track.clientWidth) this.current = Math.round(track.scrollLeft / track.clientWidth);
    },
    isCurrent(i) {
        return this.current === Number(i);
    },
    get position() {
        return `${this.current + 1} / ${this.count}`;
    },
}));

/* ---------- Size chart picture in a dialog ---------- */
Alpine.data('sizeChartTrigger', () => ({
    open() {
        window.dispatchEvent(new CustomEvent('open-size-chart'));
    },
}));
Alpine.data('sizeChart', () => ({
    open() {
        this.$refs.dialog.showModal();
    },
    close() {
        this.$refs.dialog.close();
    },
    // A click on the dark backdrop (the dialog element itself) closes it.
    backdrop(event) {
        if (event.target === this.$refs.dialog) this.close();
    },
}));

/* ---------- Buy box: size selection switches marketplace links to size-specific listings ---------- */
Alpine.data('buyBox', () => ({
    size: '',
    links: {},
    channelSizes: {},
    stock: {},
    low: 3,
    fitSize: '',
    init() {
        this.links = JSON.parse(this.$el.dataset.sizeLinks || '{}');
        this.channelSizes = JSON.parse(this.$el.dataset.channelSizes || '{}');
        this.stock = JSON.parse(this.$el.dataset.stock || '{}');
        this.low = Number(this.$el.dataset.low || 3);
    },
    /* ---- Buying on this website (stock per size comes from the server) ---- */
    get left() {
        return this.stock[this.size] ? this.stock[this.size].stock : 0;
    },
    get variantId() {
        return this.stock[this.size] ? this.stock[this.size].id : '';
    },
    get canBuy() {
        return this.size !== '' && this.left > 0;
    },
    get stockText() {
        if (!this.size) return '';
        if (this.left < 1) return `Size ${this.size} is sold out here. Try a marketplace below.`;
        if (this.left <= this.low) return `Hurry, only ${this.left} left in size ${this.size}!`;
        return `In stock in size ${this.size}. Ready to ship.`;
    },
    get stockClass() {
        if (this.left < 1) return 'text-deal';
        return this.left <= this.low ? 'text-[#14244a]' : 'text-[#15803d]';
    },
    openFit() {
        window.dispatchEvent(new CustomEvent('open-fit'));
    },
    /** Smart Fit picked a size: select it so the marketplace buttons route to that size. */
    applyFit(event) {
        this.size = event.detail.size;
        this.fitSize = event.detail.size;
    },
    get hasFitSize() {
        return this.fitSize !== '';
    },
    get fitMatchesSelection() {
        return this.fitSize !== '' && this.fitSize === this.size;
    },
    /** The size label to choose on the marketplace (its own wording when mapped, e.g. "Medium"). */
    channelLabel(marketplace) {
        return (this.channelSizes[this.size] && this.channelSizes[this.size][marketplace]) || this.size;
    },
    pick(event) {
        const value = event.currentTarget.dataset.size;
        this.size = this.size === value ? '' : value;
    },
    isPicked(value) {
        return this.size === value;
    },
    get hasSize() {
        return this.size !== '';
    },
    hrefFor(marketplace, fallback) {
        return (this.size && this.links[this.size] && this.links[this.size][marketplace]) || fallback;
    },
    exact(marketplace) {
        return Boolean(this.size && this.links[this.size] && this.links[this.size][marketplace]);
    },
}));

/* ---------- Razorpay Checkout (payment page only; checkout.js is loaded there with the CSP nonce) ---------- */
// Direct UPI payment: draws the QR for the upi:// link (amount included) and copies the UPI ID.
Alpine.data('upiQr', () => ({
    copyLabel: 'Copy',
    init() {
        QRCode.toCanvas(this.$refs.canvas, this.$el.dataset.link, { width: 240, margin: 1, errorCorrectionLevel: 'M', color: { dark: '#0a1330', light: '#ffffff' } });
    },
    copy() {
        navigator.clipboard?.writeText(this.$refs.id.textContent.trim()).then(() => {
            this.copyLabel = 'Copied';
            setTimeout(() => { this.copyLabel = 'Copy'; }, 2000);
        });
    },
}));

Alpine.data('razorpayPay', () => ({
    options: {},
    busy: false,
    failed: false,
    failure: '',
    dismissed: false,
    unavailable: false,
    init() {
        this.options = JSON.parse(this.$el.dataset.options || '{}');
        // Open straight away once the script is ready; the button reopens it.
        if (window.Razorpay) {
            this.open();
        } else {
            window.addEventListener('load', () => this.open(), { once: true });
        }
    },
    open() {
        if (this.busy) return;
        if (!window.Razorpay) {
            this.unavailable = true;
            return;
        }
        this.unavailable = false;
        this.failed = false;
        this.dismissed = false;

        const rzp = new window.Razorpay({
            ...this.options,
            handler: (response) => {
                // Our server checks the signature before marking the order paid.
                this.busy = true;
                this.$refs.orderId.value = response.razorpay_order_id;
                this.$refs.paymentId.value = response.razorpay_payment_id;
                this.$refs.signature.value = response.razorpay_signature;
                this.$refs.verify.submit();
            },
            modal: {
                ondismiss: () => {
                    if (!this.busy) this.dismissed = true;
                },
            },
        });
        rzp.on('payment.failed', (response) => {
            const reason = response && response.error && response.error.description;
            this.failed = true;
            this.failure = `Payment failed${reason ? `: ${reason}` : ''}. If money was deducted for this attempt, your bank returns it automatically. Please try again or use another method.`;
        });
        rzp.open();
    },
}));

registerSmartFit(Alpine);

Alpine.data('fitTrigger', () => ({
    open() {
        window.dispatchEvent(new CustomEvent('open-fit'));
    },
}));

/* ---------- Horizontal product rows ---------- */
Alpine.data('scroller', () => ({
    scroll(event) {
        const row = this.$refs.row;
        const dir = Number(event.currentTarget.dataset.dir);
        row.scrollBy({ left: dir * row.clientWidth * 0.85, behavior: reducedMotion ? 'auto' : 'smooth' });
    },
}));

Alpine.plugin(collapse);
window.Alpine = Alpine;
Alpine.start();

/* ---------- One-time section moments (.reveal adds .is-visible once) ---------- */
const revealables = document.querySelectorAll('.reveal');
if ('IntersectionObserver' in window && !reducedMotion) {
    const io = new IntersectionObserver(
        (entries) => {
            entries.forEach((e) => {
                if (e.isIntersecting) {
                    e.target.classList.add('is-visible');
                    io.unobserve(e.target);
                }
            });
        },
        { rootMargin: '0px 0px -8% 0px' },
    );
    revealables.forEach((el) => io.observe(el));
} else {
    revealables.forEach((el) => el.classList.add('is-visible'));
}
