/**
 * Decision 7 (Niels, 2026-12-17): guided tours on the real interface, one per main feature
 * (App\Shell\Tours defines them, the layout ships them as JSON in #tour-config).
 *
 * - Started only on purpose: from the help (Einstellungen › Rundgänge), with `?rundgang=<id>` in the URL.
 *   Never by itself, no confetti, no dimmed screen: a quiet frame around the real element and a small card.
 * - A step names a page and a CSS target. On another page the tour goes there (`?rundgang=<id>&schritt=<n>`).
 *   The first visible match is used, so one selector serves the Werkbank and the Stapel; a step whose target is
 *   not on screen (e.g. only in the other layout) shows its card in the middle instead of pointing at nothing.
 * - "Weiter", "Zurück", "Beenden" and Esc; focus moves to the card and back where it was. Reduced motion: no
 *   smooth scrolling.
 */

const PARAM = 'rundgang';
const STEP_PARAM = 'schritt';

function config() {
    try {
        return JSON.parse(document.getElementById('tour-config')?.textContent || '{}');
    } catch (e) {
        return {};
    }
}

function visible(el) {
    if (!el || el.closest('[inert]') || el.closest('[aria-hidden="true"]')) return false;
    const rects = el.getClientRects();
    if (rects.length === 0) return false;
    const style = getComputedStyle(el);
    return style.visibility !== 'hidden' && style.display !== 'none';
}

function samePage(page) {
    if (!page) return true;
    try {
        return new URL(page, location.origin).pathname.replace(/\/$/, '') === location.pathname.replace(/\/$/, '');
    } catch (e) {
        return true;
    }
}

document.addEventListener('alpine:init', () => {
    window.Alpine.data('guidedTour', () => ({
        tour: null,
        id: null,
        index: 0,
        frame: null,
        card: { top: null, left: null, centered: true },
        returnFocus: null,

        init() {
            // A page change (wire:navigate) builds the layout anew, so each page's instance reads the URL itself.
            this.fromUrl();
            window.addEventListener('resize', () => this.place());
            window.addEventListener('scroll', () => this.place(), { passive: true, capture: true });
        },

        get step() {
            return this.tour?.steps?.[this.index] || null;
        },

        get labels() {
            return config().labels || {};
        },

        get count() {
            return this.tour?.steps?.length || 0;
        },

        fromUrl() {
            const params = new URLSearchParams(location.search);
            const id = params.get(PARAM);
            if (!id) return;
            const step = Math.max(0, parseInt(params.get(STEP_PARAM) || '0', 10) || 0);
            params.delete(PARAM);
            params.delete(STEP_PARAM);
            const rest = params.toString();
            const clean = location.pathname + (rest ? '?' + rest : '') + location.hash;
            history.replaceState(history.state, '', clean);
            // Livewire may write its own URL right after a page change: clean it again, so a reload does not restart.
            setTimeout(() => { if (location.search.includes(PARAM + '=')) history.replaceState(history.state, '', clean); }, 500);
            this.start(id, step);
        },

        start(id, index = 0) {
            const tour = config().tours?.[id];
            if (!tour || !tour.steps?.length) return;
            this.returnFocus = this.returnFocus || document.activeElement;
            this.tour = tour;
            this.id = id;
            this.show(Math.min(index, tour.steps.length - 1));
        },

        show(index) {
            this.index = index;
            const step = this.step;
            if (!step) return this.end();

            if (!samePage(step.page)) {
                const url = new URL(step.page, location.origin);
                url.searchParams.set(PARAM, this.id);
                url.searchParams.set(STEP_PARAM, String(index));
                this.tour = null;
                window.Livewire?.navigate ? window.Livewire.navigate(url.pathname + url.search + url.hash) : (location.href = url.toString());
                return;
            }

            this.$nextTick(() => {
                const target = this.target();
                if (target) {
                    const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
                    target.scrollIntoView({ block: 'center', inline: 'nearest', behavior: reduce ? 'auto' : 'smooth' });
                }
                this.place();
                setTimeout(() => this.place(), 350);
                this.$nextTick(() => this.$refs.card?.focus());
            });
        },

        target() {
            const selector = this.step?.target;
            if (!selector) return null;
            return [...document.querySelectorAll(selector)].find(visible) || null;
        },

        place() {
            if (!this.tour) return;
            const target = this.target();
            const narrow = window.innerWidth < 720;
            if (!target) {
                this.frame = null;
                this.card = { top: null, left: null, centered: true };
                return;
            }
            const r = target.getBoundingClientRect();
            const pad = 6;
            this.frame = { top: r.top - pad, left: r.left - pad, width: r.width + pad * 2, height: r.height + pad * 2 };
            if (narrow) {
                // The phone: the card sits at the bottom (or the top, when the element is down there).
                this.card = { top: null, left: null, centered: false, bottom: r.bottom > window.innerHeight * 0.55 ? false : true };
                return;
            }
            const width = 340;
            const below = r.bottom + 14;
            const fitsBelow = below + 220 < window.innerHeight;
            this.card = {
                top: fitsBelow ? below : Math.max(12, r.top - 14 - 220),
                left: Math.min(Math.max(12, r.left), window.innerWidth - width - 12),
                centered: false,
            };
        },

        next() {
            this.index + 1 < this.count ? this.show(this.index + 1) : this.end();
        },

        back() {
            if (this.index > 0) this.show(this.index - 1);
        },

        end() {
            this.tour = null;
            this.id = null;
            this.frame = null;
            const focus = this.returnFocus;
            this.returnFocus = null;
            if (focus && document.contains(focus)) focus.focus?.();
        },
    }));
});
