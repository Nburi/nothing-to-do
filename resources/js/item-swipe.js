/**
 * TEST_NOTES item 4 (mockup approved by Niels, 2026-12-10): swipe one row of the phone's lists.
 *
 *  - Inbox row: right = To-do, left = Task (the same move as "Verschieben nach", with its undo toast).
 *  - To-do / Task row: left = Bearbeiten (the item editor), right = Starten (clicks the row's own start
 *    button, so a locked session or the board's fold behave exactly as a tap on it).
 *
 * Only touch and pen; a mouse has the buttons and the grip. It must never fight the other gestures:
 *  - a vertical move first is a scroll, the swipe stays out of it;
 *  - the long press of board-order.js (350 ms, cancelled after 9 px) lifts the row only while the
 *    finger has not moved; the swipe locks after LOCK_PX, past that cancel distance, and does nothing
 *    once a row is lifted;
 *  - a press that starts on a button or link (flag, ⋯, start) is left to that button.
 * The row itself moves; a coloured panel inside it fills the gap it opens, so no wrapper is needed and
 * board-order.js, the fold and every list keep the row they know.
 */
const LOCK_PX = 12;
const COMMIT_SHARE = 0.4; // of the row width
const STRETCH = 1.5; // past the commit point the row follows with resistance from here (times the commit point)

document.addEventListener('alpine:init', () => {
    window.Alpine.data('itemSwipe', (cfg = {}) => ({
        dx: 0,
        moving: false,
        flying: false,
        springing: false,
        springTimer: null,
        start: null,
        locked: null,

        get width() {
            return this.$el.offsetWidth || 320;
        },
        get commitAt() {
            return Math.max(64, Math.round(this.width * COMMIT_SHARE));
        },
        get dir() {
            return this.dx > 0 ? 'right' : this.dx < 0 ? 'left' : null;
        },
        get progress() {
            return Math.min(Math.abs(this.dx) / this.commitAt, 1);
        },
        // An object, not a string: a string binding would replace the row's own border style.
        // No transform at rest: it would make every row its own stacking context, and the ⋯ menu would slip under the next row.
        get rowStyle() {
            if (this.dx === 0 && !this.moving && !this.springing && !this.flying) return { transform: '', transition: '' };
            return {
                transform: `translateX(${this.dx}px)`,
                transition: this.moving ? 'none' : 'transform 200ms cubic-bezier(.2,.8,.2,1)',
            };
        },
        get panelStyle() {
            return { width: `${Math.abs(this.dx)}px`, opacity: String(0.55 + this.progress * 0.45) };
        },

        /** The action of a side, or null when that side does nothing right now. */
        actionOf(side) {
            const action = side === 'right' ? cfg.right : cfg.left;
            if (action === 'start') {
                const button = this.$el.querySelector('[data-action="start"]');
                return button && !button.disabled ? action : null;
            }

            return action || null;
        },

        down(event) {
            if (event.pointerType === 'mouse' || this.flying || event.button > 0) return;
            if (event.target.closest('button, a, input, select, textarea, [data-grip]')) return;
            this.start = { x: event.clientX, y: event.clientY, id: event.pointerId };
            this.locked = null;
        },

        move(event) {
            if (!this.start || event.pointerId !== this.start.id) return;
            if (this.$el.hasAttribute('data-lifted')) return this.reset();
            const x = event.clientX - this.start.x;
            const y = event.clientY - this.start.y;

            if (this.locked === null) {
                if (Math.abs(y) > LOCK_PX && Math.abs(y) >= Math.abs(x)) return this.reset();
                if (Math.abs(x) <= LOCK_PX || Math.abs(x) < Math.abs(y)) return;
                this.locked = 'h';
                this.moving = true;
            }

            if (event.cancelable) event.preventDefault();
            const side = x > 0 ? 'right' : 'left';
            if (!this.actionOf(side)) {
                this.dx = x * 0.15; // a dead side resists and never commits
                return;
            }
            const max = this.commitAt * STRETCH;
            const abs = Math.abs(x);
            this.dx = Math.sign(x) * (abs <= max ? abs : max + (abs - max) * 0.2);
        },

        up(event) {
            if (!this.start || (event && event.pointerId !== this.start.id)) return;
            const side = this.dir;
            const action = this.locked === 'h' && Math.abs(this.dx) >= this.commitAt ? this.actionOf(side) : null;
            this.start = null;
            this.locked = null;
            this.moving = false;
            if (!action) {
                this.springBack();
                return;
            }
            this.fire(action, side);
        },

        reset() {
            this.start = null;
            this.locked = null;
            this.moving = false;
            this.springBack();
        },

        springBack() {
            if (this.dx === 0) return;
            this.springing = true;
            this.dx = 0;
            clearTimeout(this.springTimer);
            this.springTimer = setTimeout(() => { this.springing = false; }, 220);
        },

        fire(action, side) {
            if (action === 'edit') {
                this.springBack();
                window.Livewire.dispatch('item-edit', { id: cfg.id });
                return;
            }
            if (action === 'start') {
                this.dx = 0;
                this.$el.querySelector('[data-action="start"]')?.click();
                return;
            }
            // A move: the row flies off its side, then the server moves it (the toast offers "Rückgängig").
            this.flying = true;
            this.dx = (side === 'right' ? 1 : -1) * (this.width + 24);
            setTimeout(() => window.Livewire.dispatch('item-move', { id: cfg.id, list: action }), 160);
            // Still here after the re-render (the move was refused or the item is gone): come back.
            setTimeout(() => {
                if (this.$el.isConnected) {
                    this.flying = false;
                    this.springBack();
                }
            }, 1600);
        },
    }));
});
