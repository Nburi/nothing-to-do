/**
 * The API reference page (/docs/api): the endpoint filter and every copy button.
 *
 * Usage: `x-data="apiDocs({ index })"` on the page. `index` maps a group id to the lowercase search texts of its
 * endpoints. Rows ask `match(text)` whether they stay visible, groups ask `groupHasMatch(id)`. A button copies with
 * `copy(text, key)`; `copied` / `failed` hold the key of the last button, so exactly that one shows its state.
 */
const FLASH_MS = 1800;

/** Copy through a hidden textarea, for pages without the async clipboard (plain http on a dev server). */
function copyWithTextarea(text) {
    const area = document.createElement('textarea');
    area.value = text;
    area.setAttribute('readonly', '');
    area.style.position = 'fixed';
    area.style.opacity = '0';
    document.body.appendChild(area);
    area.select();

    let ok = false;
    try {
        ok = document.execCommand('copy');
    } catch {
        ok = false;
    }
    area.remove();

    return ok;
}

document.addEventListener('alpine:init', () => {
    window.Alpine.data('apiDocs', ({ index = {} } = {}) => ({
        q: '',
        copied: null,
        failed: null,
        timer: null,

        get needle() {
            return this.q.trim().toLowerCase();
        },

        match(text) {
            return this.needle === '' || text.includes(this.needle);
        },

        groupHasMatch(id) {
            return (index[id] ?? []).some((text) => this.match(text));
        },

        get nothingFound() {
            return this.needle !== '' && Object.keys(index).every((id) => ! this.groupHasMatch(id));
        },

        /** Text for the screen-reader live region after a copy. */
        get announcement() {
            if (this.copied) return 'Kopiert';
            if (this.failed) return 'Kopieren hat nicht geklappt. Markiere den Text und kopiere ihn von Hand.';

            return '';
        },

        async copy(text, key) {
            let ok = false;

            if (navigator.clipboard && window.isSecureContext) {
                try {
                    await navigator.clipboard.writeText(text);
                    ok = true;
                } catch {
                    ok = copyWithTextarea(text);
                }
            } else {
                ok = copyWithTextarea(text);
            }

            this.copied = ok ? key : null;
            this.failed = ok ? null : key;

            clearTimeout(this.timer);
            this.timer = setTimeout(() => {
                this.copied = null;
                this.failed = null;
            }, FLASH_MS);
        },
    }));
});
