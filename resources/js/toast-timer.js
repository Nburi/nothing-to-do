/**
 * One shared way for a confirmation to leave the screen by itself (TEST_NOTES item 1: "… rückgängig
 * gemacht" stayed until it was closed by hand, because every page had its own copy of the bar and
 * several copies had no timer at all).
 *
 * The clock only runs while nobody is using the message: it stops while the pointer is over it, while
 * focus is inside it (keyboard users reaching "Rückgängig") and while the tab is in the background, and
 * it never resumes with less than RESUME_MIN_MS left, so "Rückgängig" can always still be hit. Motion is
 * not this file's business: the fade is a CSS transition, and the global reduced-motion rule in app.css
 * already turns it into an instant change.
 */

/** How long a message stays when nobody touches it. */
export const TOAST_MS = {
    /** A plain confirmation ("Gespeichert.", "Rückgängig gemacht."). */
    plain: 6000,
    /** A confirmation with a "Rückgängig" button: time to read it, decide and reach the button. */
    undo: 10000,
    /** Something did not work: longer, because it says what to do next. */
    error: 10000,
};

const RESUME_MIN_MS = 2000;

/**
 * Run onExpire after `ms` of the message being on screen and left alone.
 *
 * @param {HTMLElement|null} el the message; without one the timer just runs (and still pauses in a background tab)
 * @param {number} ms
 * @param {() => void} onExpire
 * @returns {{ stop(): void, restart(ms?: number): void }}
 */
export function dismissTimer(el, ms, onExpire) {
    let remaining = ms;
    let startedAt = 0;
    let handle = 0;
    let hovered = false;
    let focused = false;
    let stopped = false;

    const paused = () => hovered || focused || document.hidden;

    const halt = () => {
        if (!handle) return;
        clearTimeout(handle);
        handle = 0;
        remaining -= Date.now() - startedAt;
    };

    const run = () => {
        if (stopped || handle || paused()) return;
        startedAt = Date.now();
        handle = setTimeout(() => {
            handle = 0;
            if (stopped) return;
            stop();
            onExpire();
        }, Math.max(remaining, 0));
    };

    const resume = () => {
        remaining = Math.max(remaining, RESUME_MIN_MS);
        run();
    };

    const enter = () => { hovered = true; halt(); };
    const leave = () => { hovered = false; resume(); };
    const focusIn = () => { focused = true; halt(); };
    const focusOut = (e) => {
        if (el && e.relatedTarget && el.contains(e.relatedTarget)) return;
        focused = false;
        resume();
    };
    const visibility = () => (document.hidden ? halt() : resume());

    function stop() {
        stopped = true;
        clearTimeout(handle);
        handle = 0;
        el?.removeEventListener('pointerenter', enter);
        el?.removeEventListener('pointerleave', leave);
        el?.removeEventListener('focusin', focusIn);
        el?.removeEventListener('focusout', focusOut);
        document.removeEventListener('visibilitychange', visibility);
    }

    el?.addEventListener('pointerenter', enter);
    el?.addEventListener('pointerleave', leave);
    el?.addEventListener('focusin', focusIn);
    el?.addEventListener('focusout', focusOut);
    document.addEventListener('visibilitychange', visibility);

    // A message can appear right under the pointer or around the focused button (the "Rückgängig"
    // that was just clicked is replaced in place); pointerenter/focusin never fire for that.
    hovered = !!el?.matches(':hover');
    focused = !!el && el.contains(document.activeElement);
    run();

    return {
        stop,
        /** A new message in the same element: start the full time again. */
        restart(next = ms) {
            halt();
            remaining = next;
            run();
        },
    };
}

/**
 * Alpine side: `x-data="autoDismiss({ undo: true, call: 'dismiss' })"` plus `x-show="show"` on the
 * message. When the time is up the message hides itself and, if asked, tells the server:
 * `call` names a $wire method, `clear` a property to set to null. `ms` overrides the duration;
 * `error: true` picks the error duration.
 */
document.addEventListener('alpine:init', () => {
    window.Alpine.data('autoDismiss', (cfg = {}) => ({
        show: true,
        _timer: null,
        init() {
            const ms = cfg.ms ?? (cfg.error ? TOAST_MS.error : cfg.undo ? TOAST_MS.undo : TOAST_MS.plain);
            this._timer = dismissTimer(this.$el, ms, () => this.expire());
        },
        expire() {
            this.show = false;
            if (cfg.call) this.$wire[cfg.call]();
            else if (cfg.clear) this.$wire.$set(cfg.clear, null);
        },
        destroy() {
            this._timer?.stop();
        },
    }));
});
