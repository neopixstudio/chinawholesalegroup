/**
 * Storefront analytics. Events queued by the server (App\Support\Tracking) and
 * custom events from Admin → SEO → Custom events are pushed to the GTM
 * dataLayer and, when enabled, mirrored to GA4 (gtag), Meta Pixel and TikTok.
 */
type QueuedEvent = { event: string; params: Record<string, unknown>; meta: string | null; tiktok: string | null; ecommerce: boolean; dedupe: string | null };
type CustomEvent = { id: number; event: string; trigger: string; url: string | null; selector: string | null; threshold: number | null; once: boolean; meta: string | null; params: Record<string, string> };
type Payload = { events: QueuedEvent[]; custom: CustomEvent[]; currency: string; ga4: boolean; meta: boolean; tiktok: boolean; debug: boolean };

declare global {
    interface Window {
        __tracking?: Payload;
        dataLayer: Record<string, unknown>[];
        gtag?: (...args: unknown[]) => void;
        fbq?: (...args: unknown[]) => void;
        ttq?: { track: (event: string, params?: Record<string, unknown>) => void };
        track?: (event: string, params?: Record<string, unknown>) => void;
    }
}

const config = window.__tracking;

/** Purchases are only reported once per order, even if the order page is reloaded. */
const alreadySent = (key: string | null): boolean => {
    if (!key) return false;
    try {
        const sent: string[] = JSON.parse(localStorage.getItem('trk_sent') || '[]');
        if (sent.includes(key)) return true;
        localStorage.setItem('trk_sent', JSON.stringify([...sent.slice(-49), key]));
    } catch {
        /* storage blocked: send anyway */
    }
    return false;
};

/** GA4 ecommerce → Meta / TikTok parameter shape. */
const pixelParams = (params: Record<string, unknown>): Record<string, unknown> => {
    const items = (params.items as Array<Record<string, unknown>> | undefined) ?? [];
    const out: Record<string, unknown> = {};
    if (params.value !== undefined) out.value = params.value;
    if (params.currency) out.currency = params.currency;
    if (items.length) {
        out.content_ids = items.map((i) => i.item_id);
        out.content_type = 'product';
        out.contents = items.map((i) => ({ id: i.item_id, quantity: i.quantity ?? 1, item_price: i.price }));
        out.num_items = items.reduce((n, i) => n + Number(i.quantity ?? 1), 0);
        if (items.length === 1) out.content_name = items[0].item_name;
    }
    if (params.search_term) out.search_string = params.search_term;
    if (params.transaction_id) out.order_id = params.transaction_id;
    return out;
};

// ─── Debug panel (admins only, when enabled) ────────────────────────────────
let panel: HTMLElement | null = null;
const debugLog = (name: string, params: Record<string, unknown>, targets: string[]) => {
    if (!config?.debug) return;
    console.info('%c[tracking]', 'color:#0d9488;font-weight:bold', name, params, '→', targets.join(', '));
    if (!panel) {
        panel = document.createElement('div');
        panel.setAttribute('style', 'position:fixed;left:12px;bottom:12px;z-index:99999;width:340px;max-height:45vh;overflow:auto;background:#111827;color:#e5e7eb;font:12px/1.4 ui-monospace,monospace;border-radius:10px;box-shadow:0 10px 30px rgba(0,0,0,.35);padding:10px');
        panel.innerHTML = '<div style="display:flex;justify-content:space-between;margin-bottom:6px;color:#5eead4;font-weight:bold"><span>Tracking debug (admin only)</span><button type="button" style="color:#9ca3af">✕</button></div><div data-list></div>';
        panel.querySelector('button')!.addEventListener('click', () => panel?.remove());
        document.body.appendChild(panel);
    }
    const row = document.createElement('details');
    row.setAttribute('style', 'border-top:1px solid #374151;padding:4px 0');
    const summary = document.createElement('summary');
    summary.textContent = `${new Date().toLocaleTimeString()}  ${name}  → ${targets.join(', ') || 'nothing configured'}`;
    const pre = document.createElement('pre');
    pre.setAttribute('style', 'white-space:pre-wrap;color:#9ca3af;margin:4px 0 0');
    pre.textContent = JSON.stringify(params, null, 2);
    row.append(summary, pre);
    panel.querySelector('[data-list]')!.prepend(row);
};

// ─── Send one event everywhere it is configured to go ───────────────────────
const send = (name: string, params: Record<string, unknown>, opts: { ecommerce?: boolean; meta?: string | null; tiktok?: string | null; metaCustom?: boolean } = {}) => {
    const targets: string[] = [];
    window.dataLayer = window.dataLayer || [];

    if (opts.ecommerce) {
        window.dataLayer.push({ ecommerce: null }); // GA4: clear the previous ecommerce object
        window.dataLayer.push({ event: name, ecommerce: params });
    } else {
        window.dataLayer.push({ event: name, ...params });
    }
    targets.push('dataLayer');

    if (config?.ga4 && typeof window.gtag === 'function') {
        window.gtag('event', name, params);
        targets.push('GA4');
    }
    if (config?.meta && typeof window.fbq === 'function' && opts.meta) {
        window.fbq(opts.metaCustom ? 'trackCustom' : 'track', opts.meta, pixelParams(params));
        targets.push(`Meta:${opts.meta}`);
    }
    if (config?.tiktok && window.ttq && opts.tiktok) {
        window.ttq.track(opts.tiktok, pixelParams(params));
        targets.push(`TikTok:${opts.tiktok}`);
    }

    debugLog(name, params, targets);
};

// Public helper so other scripts / GTM custom HTML can fire events too.
window.track = (event, params = {}) => send(event, params);

// ─── Server-queued events (product view, add to cart, purchase, …) ──────────
const META_STANDARD = ['AddPaymentInfo', 'AddToCart', 'AddToWishlist', 'CompleteRegistration', 'Contact', 'CustomizeProduct', 'Donate', 'FindLocation', 'InitiateCheckout', 'Lead', 'Purchase', 'Schedule', 'Search', 'StartTrial', 'SubmitApplication', 'Subscribe', 'ViewContent'];

const pageEvents: QueuedEvent[] = [];

const runQueued = () => {
    for (const e of config?.events ?? []) {
        if (alreadySent(e.dedupe)) continue;
        pageEvents.push(e);
        send(e.event, e.params, { ecommerce: e.ecommerce, meta: e.meta, tiktok: e.tiktok });
    }
};

/**
 * Meta / TikTok pixels are blocked until the visitor accepts marketing cookies.
 * When they accept on this page, give the pixels the events they missed (e.g. the product view).
 */
let pixelsReplayed = false;
const replayToPixels = (attempt = 0) => {
    if (pixelsReplayed) return;
    const fbq = config?.meta && typeof window.fbq === 'function';
    const ttq = config?.tiktok && window.ttq;
    if (!fbq && !ttq) {
        if (attempt < 10) window.setTimeout(() => replayToPixels(attempt + 1), 300);
        return;
    }
    pixelsReplayed = true;
    for (const e of pageEvents) {
        const targets: string[] = [];
        if (fbq && e.meta) {
            window.fbq!('track', e.meta, pixelParams(e.params));
            targets.push(`Meta:${e.meta}`);
        }
        if (ttq && e.tiktok) {
            window.ttq!.track(e.tiktok, pixelParams(e.params));
            targets.push(`TikTok:${e.tiktok}`);
        }
        if (targets.length) debugLog(`${e.event} (after consent)`, e.params, targets);
    }
};

const onConsent = (event: Event) => {
    // Not `as CustomEvent`: Inertia declares a global type by that name.
    const detail = (event as Event & { detail?: unknown }).detail as { cookie?: { categories?: string[] }; changedCategories?: string[] } | undefined;
    const justAccepted = detail?.cookie?.categories?.includes('marketing') && (event.type === 'cc:onFirstConsent' || detail.changedCategories?.includes('marketing'));
    if (justAccepted) replayToPixels();
};
window.addEventListener('cc:onFirstConsent', onConsent);
window.addEventListener('cc:onChange', onConsent);

// ─── Custom events from the admin panel ─────────────────────────────────────
const urlMatches = (pattern: string | null): boolean => {
    if (!pattern) return true;
    const here = window.location.pathname + window.location.search;
    if (!pattern.includes('*')) return here.includes(pattern);
    const regex = new RegExp('^' + pattern.split('*').map((p) => p.replace(/[.+?^${}()|[\]\\]/g, '\\$&')).join('.*') + '$');
    return regex.test(window.location.pathname) || regex.test(here);
};

const fill = (params: Record<string, string>, ctx: { clickText?: string; clickUrl?: string }): Record<string, unknown> => {
    const vars: Record<string, string> = {
        page_url: window.location.href,
        page_path: window.location.pathname,
        page_title: document.title,
        click_text: (ctx.clickText ?? '').trim().slice(0, 100),
        click_url: ctx.clickUrl ?? '',
    };
    return Object.fromEntries(Object.entries(params).map(([k, v]) => [k, String(v).replace(/\{(\w+)\}/g, (_, key) => vars[key] ?? '')]));
};

const runCustom = () => {
    const fired = new Set<number>();
    const fire = (c: CustomEvent, ctx: { clickText?: string; clickUrl?: string } = {}) => {
        if (c.once && fired.has(c.id)) return;
        fired.add(c.id);
        send(c.event, fill(c.params, ctx), { meta: c.meta, metaCustom: c.meta ? !META_STANDARD.includes(c.meta) : false });
    };

    const active = (config?.custom ?? []).filter((c) => urlMatches(c.url));

    for (const c of active) {
        switch (c.trigger) {
            case 'page_view':
                fire(c);
                break;
            case 'time_on_page':
                window.setTimeout(() => fire(c), (c.threshold ?? 30) * 1000);
                break;
        }
    }

    const clicks = active.filter((c) => c.trigger === 'click' && c.selector);
    if (clicks.length) {
        document.addEventListener('click', (event) => {
            const target = event.target as Element | null;
            for (const c of clicks) {
                let el: Element | null = null;
                try {
                    el = target?.closest(c.selector!) ?? null;
                } catch {
                    continue; // invalid selector entered in admin
                }
                if (el) fire(c, { clickText: (el as HTMLElement).innerText, clickUrl: (el as HTMLAnchorElement).href ?? '' });
            }
        }, true);
    }

    const forms = active.filter((c) => c.trigger === 'form_submit' && c.selector);
    if (forms.length) {
        document.addEventListener('submit', (event) => {
            const form = event.target as Element;
            for (const c of forms) {
                try {
                    if (form.matches(c.selector!) || form.closest(c.selector!)) fire(c);
                } catch {
                    /* invalid selector */
                }
            }
        }, true);
    }

    const scrolls = active.filter((c) => c.trigger === 'scroll_depth');
    if (scrolls.length) {
        const onScroll = () => {
            const max = document.documentElement.scrollHeight - window.innerHeight;
            const pct = max > 0 ? (window.scrollY / max) * 100 : 100;
            for (const c of scrolls) if (pct >= (c.threshold ?? 50)) fire(c);
        };
        window.addEventListener('scroll', onScroll, { passive: true });
    }
};

if (config) {
    const start = () => {
        runQueued();
        runCustom();
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
}

export {};
