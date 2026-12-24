/**
 * Storefront (Blade) entry point. Pages are rendered on the server; Alpine
 * only adds the interactive bits (slider, search suggestions, modals, ...).
 */
import Alpine from 'alpinejs';
import './tracking';

// Cookie banner (CSS + JS) only downloads when it's switched on in Admin → SEO → Tracking events.
if (window.__consent?.enabled) {
    void import('./consent');
}

declare global {
    interface Window {
        Alpine: typeof Alpine;
        storeCurrency?: { code: string; symbol: string; rate: number; decimals: number };
        firebasePush?: { config: Record<string, string>; vapidKey: string; subscribeUrl: string };
    }
}

type Variant = { id: number; name: string; price: string | number; original_price?: string | number | null; stock: number };
type ProductOption = { id: number; type: string; values: Array<{ label: string; price?: string | number | null; price_type?: string | null }> | null };

// ─── Prices in the shopper's currency (amounts arrive in the base currency) ──
const money = (value: string | number | null | undefined): string => {
    const currency = window.storeCurrency ?? { symbol: '৳', rate: 1, decimals: 2 };
    const amount = Number(value || 0) / currency.rate;
    const rounded = Math.round(amount * 10 ** currency.decimals) / 10 ** currency.decimals;

    return currency.symbol + rounded.toLocaleString('en-US', { maximumFractionDigits: Number.isInteger(rounded) ? 0 : 2, minimumFractionDigits: Number.isInteger(rounded) ? 0 : 2 });
};
Alpine.magic('money', () => money);

const csrfToken = (): string => document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';

// ─── Keep the scroll position when a form posts back to the same page ───────
const SCROLL_KEY = 'storefront:scroll';
const currentPath = (): string => window.location.pathname + window.location.search;

document.addEventListener('submit', (event) => {
    const form = event.target as HTMLFormElement;

    if (!event.defaultPrevented && form.hasAttribute('data-preserve-scroll')) {
        try {
            sessionStorage.setItem(SCROLL_KEY, JSON.stringify({ path: currentPath(), y: window.scrollY }));
        } catch {
            // Storage may be unavailable (private mode); scrolling back is a nicety.
        }
    }
});

try {
    const saved = JSON.parse(sessionStorage.getItem(SCROLL_KEY) ?? 'null');
    sessionStorage.removeItem(SCROLL_KEY);

    if (saved && saved.path === currentPath()) {
        window.addEventListener('DOMContentLoaded', () => window.scrollTo(0, saved.y));
    }
} catch {
    // Ignore unreadable storage.
}

// ─── Components ──────────────────────────────────────────────────────────────

Alpine.data('searchBox', (initialQuery: string = '') => ({
    query: initialQuery,
    suggestions: [] as Array<{ id: number; title: string; slug: string; price: string; image: string | null }>,
    open: false,
    timer: undefined as number | undefined,

    fetchSuggestions() {
        window.clearTimeout(this.timer);

        if (this.query.trim().length < 2) {
            this.suggestions = [];
            this.open = false;

            return;
        }

        this.timer = window.setTimeout(async () => {
            try {
                const response = await fetch(`/products/suggestions?search=${encodeURIComponent(this.query)}`, {
                    headers: { Accept: 'application/json' },
                });
                const data = await response.json();
                this.suggestions = data.products ?? [];
                this.open = this.suggestions.length > 0;
            } catch (error) {
                console.error('Failed to fetch suggestions', error);
            }
        }, 300);
    },
}));

Alpine.data('heroSlider', (count: number) => ({
    current: 0,
    interval: undefined as number | undefined,

    init() {
        this.start();
    },

    destroy() {
        window.clearInterval(this.interval);
    },

    start() {
        if (count > 1) {
            this.interval = window.setInterval(() => {
                this.current = (this.current + 1) % count;
            }, 5000);
        }
    },

    go(index: number) {
        this.current = index;
        window.clearInterval(this.interval);
        this.start();
    },
}));

// The share sheet and clipboard API only exist on HTTPS, so fall back to a hidden textarea copy.
Alpine.data('shareLink', (title: string, url: string) => ({
    copied: false,

    async share() {
        if (navigator.share) {
            try {
                await navigator.share({ title, url });
                return;
            } catch (error) {
                if ((error as DOMException).name === 'AbortError') {
                    return;
                }
            }
        }

        if (!(await copyText(url))) {
            window.prompt('Copy this link', url);
            return;
        }

        this.copied = true;
        window.setTimeout(() => (this.copied = false), 2000);
    },
}));

async function copyText(text: string): Promise<boolean> {
    if (navigator.clipboard && window.isSecureContext) {
        try {
            await navigator.clipboard.writeText(text);
            return true;
        } catch {
            // fall through to the legacy copy
        }
    }

    const field = document.createElement('textarea');
    field.value = text;
    field.setAttribute('readonly', '');
    field.style.position = 'fixed';
    field.style.opacity = '0';
    document.body.appendChild(field);
    field.select();
    const ok = document.execCommand('copy');
    field.remove();

    return ok;
}

// Browser push through Firebase, turned on from System settings. Asks only when the shopper clicks.
const FIREBASE_SDK = 'https://www.gstatic.com/firebasejs/10.12.2';

Alpine.data('pushOptIn', () => ({
    supported: Boolean(window.firebasePush) && 'Notification' in window && 'serviceWorker' in navigator && window.isSecureContext,
    state: 'Notification' in window ? Notification.permission : 'denied',
    busy: false,

    async enable() {
        const push = window.firebasePush;
        if (!push || this.busy) {
            return;
        }
        this.busy = true;

        try {
            this.state = await Notification.requestPermission();
            if (this.state !== 'granted') {
                return;
            }

            const registration = await navigator.serviceWorker.register('/firebase-messaging-sw.js');
            const { initializeApp } = await import(/* @vite-ignore */ `${FIREBASE_SDK}/firebase-app.js`);
            const { getMessaging, getToken } = await import(/* @vite-ignore */ `${FIREBASE_SDK}/firebase-messaging.js`);
            const token: string = await getToken(getMessaging(initializeApp(push.config)), { vapidKey: push.vapidKey, serviceWorkerRegistration: registration });

            await fetch(push.subscribeUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '' },
                body: JSON.stringify({ token }),
            });
        } catch (error) {
            console.error('Push notifications could not be turned on', error);
        } finally {
            this.busy = false;
        }
    },
}));

/** Customer login page: email + password, email code, SMS code (Google/Facebook are plain links). */
Alpine.data('customerLogin', (config: { tab: 'email' | 'phone'; emailMode: 'password' | 'code'; step: number; email: string; phone: string; errors?: Record<string, string> }) => ({
    tab: config.tab,
    emailMode: config.emailMode,
    step: config.step,
    email: config.email,
    phone: config.phone,
    otp: '',
    errors: (config.errors ?? {}) as Record<string, string>,
    processing: false,
    countdown: 0,
    timer: undefined as number | undefined,

    init() {
        if (this.step === 2) {
            this.startCountdown();
        }
    },

    destroy() {
        window.clearInterval(this.timer);
    },

    switchTab(tab: 'email' | 'phone') {
        this.tab = tab;
        this.errors = {};
    },

    startCountdown() {
        this.countdown = 60;
        window.clearInterval(this.timer);
        this.timer = window.setInterval(() => {
            if (this.countdown > 0) {
                this.countdown--;
            } else {
                window.clearInterval(this.timer);
            }
        }, 1000);
    },

    async sendOtp(channel: 'email' | 'phone') {
        const value = channel === 'phone' ? this.phone : this.email;
        if (!value) {
            this.errors = { [channel]: channel === 'phone' ? 'Enter your mobile number' : 'Enter your email' };

            return;
        }

        this.processing = true;
        this.errors = {};

        try {
            const response = await fetch('/login/send-otp', {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken(),
                },
                body: JSON.stringify({ channel, [channel]: value }),
            });

            if (response.ok) {
                this.step = 2;
                this.otp = '';
                this.startCountdown();
            } else {
                const data = await response.json().catch(() => ({}));
                const errors: Record<string, string[]> = data.errors ?? {};
                this.errors = Object.keys(errors).length
                    ? Object.fromEntries(Object.entries(errors).map(([key, messages]) => [key, messages[0]]))
                    : { [channel]: 'An error occurred. Please try again.' };
            }
        } catch {
            this.errors = { [channel]: 'An error occurred. Please try again.' };
        } finally {
            this.processing = false;
        }
    },

    verifyOtp(event: SubmitEvent) {
        if (!this.otp || this.otp.length < 4) {
            event.preventDefault();
            this.errors = { otp: 'Please enter the 6-digit code' };

            return;
        }

        this.processing = true;
    },

    goBack() {
        this.step = 1;
        this.otp = '';
        this.errors = {};
    },
}));

/** Guest checkout: text a code to the phone number in the form. */
Alpine.data('phoneCode', (phone: string, confirmedPhone: string | null) => ({
    phone,
    sending: false,
    failed: false,
    message: '',
    wait: 0,

    /** Already proved earlier in this visit. */
    get confirmed(): boolean {
        return !!confirmedPhone && this.phone.replace(/\D/g, '').replace(/^88/, '') === confirmedPhone;
    },

    async send() {
        this.sending = true;
        this.failed = true;
        this.message = '';

        try {
            const response = await fetch('/checkout/phone-code', {
                method: 'POST',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken() },
                body: JSON.stringify({ phone: this.phone }),
            });
            const data = await response.json().catch(() => ({}));
            this.failed = !response.ok;
            this.message = response.ok ? 'We sent a code to this number. It works for 10 minutes.' : (data.errors?.phone?.[0] ?? 'The code could not be sent. Reload the page and try again.');
        } catch {
            this.message = 'The code could not be sent. Check your connection and try again.';
        } finally {
            this.sending = false;
        }

        if (!this.failed) {
            this.wait = 60;
            const timer = window.setInterval(() => --this.wait <= 0 && window.clearInterval(timer), 1000);
        }
    },
}));

Alpine.data('productPage', (config: { shippingMethod?: string; variants: Variant[]; basePrice: string | number; baseStock: number | null; advancePercent: number; options: ProductOption[] }) => ({
    variants: config.variants,
    // Checkbox options hold a list of labels; the rest hold one value.
    optionValues: Object.fromEntries((config.options ?? []).map((o) => [o.id, o.type === 'checkbox' ? [] : ''])) as Record<number, string | string[]>,
    activeVariantIndex: 0,
    variantQuantities: {} as Record<number, number>,
    shippingMethod: config.shippingMethod ?? 'air',
    quantity: 1,

    get selectedVariant(): Variant | null {
        return this.variants[this.activeVariantIndex] ?? null;
    },

    get basePrice(): number {
        return parseFloat(String(this.selectedVariant ? this.selectedVariant.price : config.basePrice));
    },

    /** What the chosen options add to one unit, mirroring ProductOptions::extra on the server. */
    get optionsExtra(): number {
        return (config.options ?? []).reduce((sum, option) => {
            const chosen = this.optionValues[option.id];
            const values = option.values ?? [];
            const picked = ['text', 'textarea'].includes(option.type)
                ? (String(chosen ?? '').trim() && values[0] ? [values[0]] : [])
                : values.filter((v) => (Array.isArray(chosen) ? chosen.includes(v.label) : chosen === v.label));

            return sum + picked.reduce((s, v) => s + (v.price_type === 'percent' ? (this.basePrice * Number(v.price || 0)) / 100 : Number(v.price || 0)), 0);
        }, 0);
    },

    get unitPrice(): number {
        return Math.round((this.basePrice + this.optionsExtra) * 100) / 100;
    },

    /** Hidden inputs that send the chosen options with either add-to-cart form. */
    get optionInputs(): Array<{ name: string; value: string }> {
        return Object.entries(this.optionValues).flatMap(([id, value]) => Array.isArray(value)
            ? value.map((v) => ({ name: `options[${id}][]`, value: v }))
            : value === '' ? [] : [{ name: `options[${id}]`, value: String(value) }]);
    },

    get stock(): number | null {
        return this.selectedVariant ? this.selectedVariant.stock : config.baseStock;
    },

    get subtotal(): number {
        return Math.round(this.unitPrice * this.quantity);
    },

    get payNow(): number {
        return Math.round((this.subtotal * config.advancePercent) / 100);
    },

    get payOnDelivery(): number {
        return this.subtotal - this.payNow;
    },

    changeQty(delta: number) {
        this.quantity = Math.max(1, Math.min(999, (Number(this.quantity) || 1) + delta));
    },

    variantQty(id: number): number {
        return this.variantQuantities[id] ?? 1;
    },

    setVariantQty(id: number, value: string | number) {
        this.variantQuantities = { ...this.variantQuantities, [id]: Math.max(1, Math.min(999, parseInt(String(value)) || 1)) };
    },
}));

// ─── Shipping cost calculator ───────────────────────────────────────────────
type ShippingForm = {
    order_type: string;
    source_country_id: number | string | null;
    destination_country_id: number | string | null;
    postal_code: string;
    shipping_category_id: number | string | null;
    shipping_content_type_id: number | string | null;
    weight: string;
    length: string;
    width: string;
    height: string;
};
type ShippingQuote = { id: number; mode: string; mode_label: string; total: number; transit_min: number | null; transit_max: number | null; [key: string]: unknown };

const SHIPPING_FIELDS: Array<keyof ShippingForm> = ['order_type', 'source_country_id', 'destination_country_id', 'postal_code', 'shipping_category_id', 'shipping_content_type_id', 'weight', 'length', 'width', 'height'];

Alpine.data('shippingCalculator', (config: { endpoint: string; defaults: Partial<ShippingForm> }) => ({
    form: {} as ShippingForm,
    results: [] as ShippingQuote[],
    searched: false,
    loading: false,
    errors: {} as Record<string, string>,
    mode: '',
    sort: 'cost' as 'cost' | 'time',
    direction: 'asc' as 'asc' | 'desc',
    open: {} as Record<number, boolean>,

    init() {
        this.reset(false);

        // A shared link (?weight=…&shipping_category_id=…) fills the form and quotes straight away.
        const params = new URLSearchParams(window.location.search);
        SHIPPING_FIELDS.forEach((field) => {
            if (params.has(field)) {
                (this.form as Record<string, unknown>)[field] = params.get(field) ?? '';
            }
        });

        if (params.has('weight') && params.has('shipping_category_id')) {
            void this.calculate();
        }
    },

    reset(clearUrl = true) {
        this.form = {
            order_type: 'buy_ship', source_country_id: null, destination_country_id: null, postal_code: '',
            shipping_category_id: null, shipping_content_type_id: null, weight: '', length: '', width: '', height: '',
            ...config.defaults,
        } as ShippingForm;
        this.results = [];
        this.searched = false;
        this.errors = {};
        this.mode = '';

        if (clearUrl) {
            window.history.replaceState(null, '', window.location.pathname);
        }
    },

    get cbm(): number {
        const [l, w, h] = [this.form.length, this.form.width, this.form.height].map(Number);

        return l > 0 && w > 0 && h > 0 ? Math.round((l * w * h) / 10000) / 100 : 0;
    },

    get modes(): Array<{ value: string; label: string }> {
        const seen = new Map<string, string>();
        this.results.forEach((r) => seen.set(r.mode, r.mode_label));

        return [...seen].map(([value, label]) => ({ value, label }));
    },

    get visible(): ShippingQuote[] {
        const sign = this.direction === 'asc' ? 1 : -1;
        const days = (r: ShippingQuote) => r.transit_max ?? r.transit_min ?? Number.MAX_SAFE_INTEGER;

        return this.results
            .filter((r) => !this.mode || r.mode === this.mode)
            .slice()
            .sort((a, b) => sign * (this.sort === 'cost' ? a.total - b.total : days(a) - days(b)) || a.total - b.total);
    },

    sortBy(key: 'cost' | 'time') {
        this.direction = this.sort === key && this.direction === 'asc' ? 'desc' : 'asc';
        this.sort = key;
    },

    toggle(id: number) {
        this.open = { ...this.open, [id]: !this.open[id] };
    },

    async calculate() {
        this.loading = true;
        this.errors = {};

        const payload: Record<string, string | number | null> = {};
        SHIPPING_FIELDS.forEach((field) => {
            const value = this.form[field];
            payload[field] = value === '' || value === undefined ? null : value;
        });

        try {
            const response = await fetch(config.endpoint, {
                method: 'POST',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken() },
                body: JSON.stringify(payload),
            });
            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                const errors: Record<string, string[]> = data.errors ?? {};
                this.errors = Object.keys(errors).length
                    ? Object.fromEntries(Object.entries(errors).map(([key, messages]) => [key, messages[0]]))
                    : { general: response.status === 429 ? 'Too many requests. Please wait a minute and try again.' : 'Something went wrong. Please try again.' };

                return;
            }

            this.results = data.results ?? [];
            this.searched = true;
            this.mode = '';
            this.open = this.results.length ? { [this.results[0].id]: true } : {};

            const query = new URLSearchParams(Object.entries(payload).filter(([, v]) => v !== null).map(([k, v]) => [k, String(v)]));
            window.history.replaceState(null, '', `${window.location.pathname}?${query}`);

            this.$nextTick(() => (this.$refs.results as HTMLElement | undefined)?.scrollIntoView({ behavior: 'smooth', block: 'start' }));
        } catch {
            this.errors = { general: 'Could not reach the server. Check your connection and try again.' };
        } finally {
            this.loading = false;
        }
    },
}));

window.Alpine = Alpine;
Alpine.start();

// Product page image zoom: only downloaded where a gallery is on the page.
if (document.querySelector('[data-zoom-gallery]')) {
    void import('./product-zoom').then(({ initProductZoom }) => initProductZoom());
}
