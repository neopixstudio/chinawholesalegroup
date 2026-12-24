/**
 * Product image zoom, shop-style:
 *  - desktop: the main image magnifies under the mouse while hovering;
 *  - click / tap: a full-screen viewer with prev/next, thumbnails, keyboard,
 *    click or double-tap to zoom, drag to pan, wheel and pinch to zoom, swipe to change image.
 *
 * Markup: an element with data-zoom-gallery='["url1","url2"]' wrapping a main
 * image marked data-zoom-image (its src may change as thumbnails are picked).
 * Optional data-zoom-alts='["text1","text2"]' gives each image its alt text.
 * Kept in step with chinashoppingretail/resources/js/product-zoom.js (a compiled copy).
 */

const MAX_SCALE = 4;
const CLICK_SCALE = 2.5;
const HOVER_SCALE = 2.2;

const CSS = `
[data-zoom-image]{cursor:zoom-in;transition:transform .2s ease-out;will-change:transform}
.pz-hint{position:absolute;right:.6rem;bottom:.6rem;display:flex;align-items:center;gap:.3rem;padding:.3rem .55rem;border-radius:999px;background:rgba(17,17,17,.6);color:#fff;font-size:11px;line-height:1;pointer-events:none;transition:opacity .2s}
[data-pz-frame]:hover .pz-hint{opacity:0}
.pz-root{position:fixed;inset:0;z-index:9999;display:flex;flex-direction:column;background:rgba(10,10,10,.95);color:#fff;opacity:0;transition:opacity .2s}
.pz-root.pz-open{opacity:1}
.pz-bar{display:flex;align-items:center;justify-content:space-between;padding:.75rem 1rem;font-size:13px}
.pz-btn{display:inline-flex;align-items:center;justify-content:center;width:2.5rem;height:2.5rem;border-radius:999px;background:rgba(255,255,255,.1);color:#fff;border:0;cursor:pointer;transition:background .15s}
.pz-btn:hover{background:rgba(255,255,255,.22)}
.pz-btn:focus-visible{outline:2px solid #fff;outline-offset:2px}
.pz-tools{display:flex;gap:.5rem}
.pz-stage{position:relative;flex:1;min-height:0;overflow:hidden;touch-action:none;user-select:none;display:flex;align-items:center;justify-content:center}
.pz-img{max-width:calc(100% - 2rem);max-height:100%;object-fit:contain;transform-origin:center;cursor:zoom-in;-webkit-user-drag:none}
.pz-img.pz-zoomed{cursor:grab}
.pz-img.pz-dragging{cursor:grabbing}
.pz-img.pz-anim{transition:transform .25s ease-out}
.pz-nav{position:absolute;top:50%;transform:translateY(-50%)}
.pz-prev{left:1rem}.pz-next{right:1rem}
.pz-thumbs{display:flex;gap:.5rem;justify-content:center;padding:.75rem 1rem 1rem;overflow-x:auto}
.pz-thumb{flex:none;width:3.5rem;height:3.5rem;border-radius:.375rem;overflow:hidden;border:2px solid transparent;opacity:.55;padding:0;background:none;cursor:pointer;transition:opacity .15s,border-color .15s}
.pz-thumb:hover{opacity:.9}
.pz-thumb.pz-active{border-color:#fff;opacity:1}
.pz-thumb img{width:100%;height:100%;object-fit:cover}
@media (max-width:640px){.pz-nav{display:none}.pz-thumb{width:3rem;height:3rem}}
`;

const ICONS = {
    close: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>',
    prev: '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>',
    next: '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>',
    zoomIn: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3M11 8v6M8 11h6"/></svg>',
    zoomOut: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3M8 11h6"/></svg>',
};

const absolute = (url: string): string => new URL(url, window.location.href).href;
const clamp = (value: number, min: number, max: number): number => Math.min(max, Math.max(min, value));

let viewer: ReturnType<typeof createViewer> | null = null;

function createViewer() {
    const root = document.createElement('div');
    root.className = 'pz-root';
    root.setAttribute('role', 'dialog');
    root.setAttribute('aria-modal', 'true');
    root.setAttribute('aria-label', 'Product images');
    root.hidden = true;
    root.innerHTML = `
        <div class="pz-bar">
            <span class="pz-count" aria-live="polite"></span>
            <div class="pz-tools">
                <button type="button" class="pz-btn pz-out" aria-label="Zoom out">${ICONS.zoomOut}</button>
                <button type="button" class="pz-btn pz-in" aria-label="Zoom in">${ICONS.zoomIn}</button>
                <button type="button" class="pz-btn pz-close" aria-label="Close">${ICONS.close}</button>
            </div>
        </div>
        <div class="pz-stage">
            <img class="pz-img" alt="" draggable="false">
            <button type="button" class="pz-btn pz-nav pz-prev" aria-label="Previous image">${ICONS.prev}</button>
            <button type="button" class="pz-btn pz-nav pz-next" aria-label="Next image">${ICONS.next}</button>
        </div>
        <div class="pz-thumbs"></div>`;
    document.body.appendChild(root);

    const q = <T extends HTMLElement>(selector: string) => root.querySelector(selector) as T;
    const stage = q<HTMLDivElement>('.pz-stage');
    const img = q<HTMLImageElement>('.pz-img');
    const count = q<HTMLSpanElement>('.pz-count');
    const thumbs = q<HTMLDivElement>('.pz-thumbs');
    const prevBtn = q<HTMLButtonElement>('.pz-prev');
    const nextBtn = q<HTMLButtonElement>('.pz-next');

    let images: string[] = [];
    let index = 0;
    let alts: string[] = [];
    let scale = 1;
    let tx = 0;
    let ty = 0;
    let returnFocus: HTMLElement | null = null;
    let bodyOverflow = '';

    const render = (animate = false) => {
        // Keep the zoomed image covering the stage: it may not be dragged past its own edges.
        const maxX = Math.max(0, (img.offsetWidth * scale - stage.clientWidth) / 2);
        const maxY = Math.max(0, (img.offsetHeight * scale - stage.clientHeight) / 2);
        tx = clamp(tx, -maxX, maxX);
        ty = clamp(ty, -maxY, maxY);
        img.classList.toggle('pz-anim', animate);
        img.classList.toggle('pz-zoomed', scale > 1);
        img.style.transform = `translate(${tx}px, ${ty}px) scale(${scale})`;
    };

    /** Zoom to `next`, keeping the stage point (clientX, clientY) still. */
    const zoomTo = (next: number, clientX?: number, clientY?: number, animate = true) => {
        next = clamp(next, 1, MAX_SCALE);
        const rect = stage.getBoundingClientRect();
        const px = (clientX ?? rect.left + rect.width / 2) - (rect.left + rect.width / 2);
        const py = (clientY ?? rect.top + rect.height / 2) - (rect.top + rect.height / 2);
        tx = px - ((px - tx) * next) / scale;
        ty = py - ((py - ty) * next) / scale;
        scale = next;
        if (scale === 1) {
            tx = ty = 0;
        }
        render(animate);
    };

    const show = (next: number) => {
        index = (next + images.length) % images.length;
        scale = 1;
        tx = ty = 0;
        img.src = images[index];
        img.alt = alts[index] ?? '';
        render();
        count.textContent = images.length > 1 ? `${index + 1} / ${images.length}` : '';
        prevBtn.hidden = nextBtn.hidden = images.length < 2;
        thumbs.querySelectorAll('.pz-thumb').forEach((thumb, i) => thumb.classList.toggle('pz-active', i === index));
        thumbs.children[index]?.scrollIntoView({ block: 'nearest', inline: 'center' });
    };

    const onKey = (event: KeyboardEvent) => {
        if (event.key === 'Escape') close();
        else if (event.key === 'ArrowLeft') show(index - 1);
        else if (event.key === 'ArrowRight') show(index + 1);
        else if (event.key === '+' || event.key === '=') zoomTo(scale * 1.5);
        else if (event.key === '-') zoomTo(scale / 1.5);
        else if (event.key === 'Tab') {
            // Keep focus inside the viewer.
            const focusable = [...root.querySelectorAll<HTMLElement>('button:not([hidden])')];
            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    };

    const open = (list: string[], start: number, texts: string[]) => {
        images = list;
        alts = texts;
        returnFocus = document.activeElement as HTMLElement | null;
        thumbs.innerHTML = '';
        thumbs.hidden = list.length < 2;
        list.forEach((url, i) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'pz-thumb';
            button.setAttribute('aria-label', `Show image ${i + 1}`);
            const thumb = document.createElement('img');
            thumb.src = url;
            thumb.alt = '';
            thumb.loading = 'lazy';
            button.appendChild(thumb);
            button.addEventListener('click', () => show(i));
            thumbs.appendChild(button);
        });

        bodyOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        root.hidden = false;
        requestAnimationFrame(() => root.classList.add('pz-open'));
        show(start);
        document.addEventListener('keydown', onKey);
        q<HTMLButtonElement>('.pz-close').focus();
    };

    const close = () => {
        root.classList.remove('pz-open');
        document.removeEventListener('keydown', onKey);
        document.body.style.overflow = bodyOverflow;
        window.setTimeout(() => (root.hidden = true), 200);
        returnFocus?.focus();
    };

    q<HTMLButtonElement>('.pz-close').addEventListener('click', close);
    q<HTMLButtonElement>('.pz-in').addEventListener('click', () => zoomTo(scale * 1.5));
    q<HTMLButtonElement>('.pz-out').addEventListener('click', () => zoomTo(scale / 1.5));
    prevBtn.addEventListener('click', () => show(index - 1));
    nextBtn.addEventListener('click', () => show(index + 1));
    img.addEventListener('load', () => render());
    window.addEventListener('resize', () => !root.hidden && render());

    stage.addEventListener('wheel', (event) => {
        event.preventDefault();
        zoomTo(scale * (event.deltaY < 0 ? 1.25 : 0.8), event.clientX, event.clientY, false);
    }, { passive: false });

    // Pointer gestures: tap toggles zoom, drag pans (or swipes when not zoomed), two fingers pinch.
    const pointers = new Map<number, { x: number; y: number }>();
    let start = { x: 0, y: 0, tx: 0, ty: 0, time: 0 };
    let pinch = { distance: 0, scale: 1 };
    let moved = false;
    let lastTap = 0;

    const distance = () => {
        const [a, b] = [...pointers.values()];
        return Math.hypot(a.x - b.x, a.y - b.y);
    };

    stage.addEventListener('pointerdown', (event) => {
        if ((event.target as HTMLElement).closest('button')) return;
        stage.setPointerCapture(event.pointerId);
        pointers.set(event.pointerId, { x: event.clientX, y: event.clientY });
        if (pointers.size === 1) {
            start = { x: event.clientX, y: event.clientY, tx, ty, time: Date.now() };
            moved = false;
        } else if (pointers.size === 2) {
            pinch = { distance: distance(), scale };
            moved = true;
        }
    });

    stage.addEventListener('pointermove', (event) => {
        if (!pointers.has(event.pointerId)) return;
        pointers.set(event.pointerId, { x: event.clientX, y: event.clientY });

        if (pointers.size === 2) {
            const [a, b] = [...pointers.values()];
            zoomTo((pinch.scale * distance()) / pinch.distance, (a.x + b.x) / 2, (a.y + b.y) / 2, false);
            return;
        }

        const dx = event.clientX - start.x;
        const dy = event.clientY - start.y;
        if (Math.hypot(dx, dy) > 6) moved = true;
        if (!moved) return;

        if (scale > 1) {
            img.classList.add('pz-dragging');
            tx = start.tx + dx;
            ty = start.ty + dy;
            render();
        } else {
            img.style.transform = `translateX(${dx}px)`;
        }
    });

    const end = (event: PointerEvent) => {
        if (!pointers.has(event.pointerId)) return;
        const wasPinch = pointers.size > 1;
        pointers.delete(event.pointerId);
        img.classList.remove('pz-dragging');
        if (wasPinch) {
            if (pointers.size === 1) {
                const [rest] = [...pointers.values()];
                start = { x: rest.x, y: rest.y, tx, ty, time: Date.now() };
            }
            return;
        }
        if (pointers.size) return;

        const dx = event.clientX - start.x;

        if (!moved && event.type === 'pointerup') {
            // A tap on the image zooms in at that point (or back out); a tap on the dark area closes.
            if (event.target === img) {
                const now = Date.now();
                if (event.pointerType !== 'mouse' && now - lastTap < 300) return;
                lastTap = now;
                zoomTo(scale > 1 ? 1 : CLICK_SCALE, event.clientX, event.clientY);
            } else if (scale === 1) {
                close();
            }
        } else if (scale === 1) {
            if (Math.abs(dx) > 60 && images.length > 1) show(index + (dx < 0 ? 1 : -1));
            else render(true);
        }
    };
    stage.addEventListener('pointerup', end);
    stage.addEventListener('pointercancel', end);

    return { open };
}

function enhance(gallery: HTMLElement) {
    const main = gallery.querySelector<HTMLImageElement>('[data-zoom-image]');
    const frame = main?.parentElement;
    if (!main || !frame || gallery.dataset.zoomReady) return;
    gallery.dataset.zoomReady = '1';

    let images: string[] = [];
    const alts = new Map<string, string>();
    try {
        images = JSON.parse(gallery.dataset.zoomGallery || '[]');
        const texts: string[] = JSON.parse(gallery.dataset.zoomAlts || '[]');
        images.forEach((url, i) => texts[i] && alts.set(url, texts[i]));
    } catch {
        // Fall back to the main image alone.
    }
    images = images.filter((url) => url && !url.endsWith('placeholder.svg'));
    if (!images.length) {
        main.style.cursor = 'default';
        return;
    }

    frame.dataset.pzFrame = '';
    frame.style.overflow = 'hidden';
    if (getComputedStyle(frame).position === 'static') frame.style.position = 'relative';
    main.setAttribute('role', 'button');
    main.setAttribute('tabindex', '0');
    // No aria-label: it would replace the alt text for screen readers.
    main.setAttribute('aria-haspopup', 'dialog');

    const canHover = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
    const hint = document.createElement('span');
    hint.className = 'pz-hint';
    hint.innerHTML = `${ICONS.zoomIn.replace(/18/g, '13')}<span>${canHover ? 'Hover to zoom · click to expand' : 'Tap to expand'}</span>`;
    frame.appendChild(hint);

    const openViewer = () => {
        const current = absolute(main.currentSrc || main.src);
        const start = Math.max(0, images.findIndex((url) => absolute(url) === current));
        viewer ??= createViewer();
        viewer.open(images, start, images.map((url, i) => alts.get(url) ?? `${main.alt} image ${i + 1}`));
    };

    main.addEventListener('click', openViewer);
    main.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            openViewer();
        }
    });

    if (canHover) {
        frame.addEventListener('mousemove', (event) => {
            const rect = frame.getBoundingClientRect();
            main.style.transformOrigin = `${((event.clientX - rect.left) / rect.width) * 100}% ${((event.clientY - rect.top) / rect.height) * 100}%`;
            main.style.transform = `scale(${HOVER_SCALE})`;
        });
        frame.addEventListener('mouseleave', () => {
            main.style.transform = '';
        });
    }
}

export function initProductZoom(root: ParentNode = document): void {
    if (!document.getElementById('pz-style')) {
        const style = document.createElement('style');
        style.id = 'pz-style';
        style.textContent = CSS;
        document.head.appendChild(style);
    }
    root.querySelectorAll<HTMLElement>('[data-zoom-gallery]').forEach(enhance);
}
