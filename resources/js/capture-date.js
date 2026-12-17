/**
 * Decision 4 (Niels, 2026-12-17): a date in the capture line. "Steuern bis Freitag" becomes the title
 * "Steuern" with a deadline on the coming Friday, shown as a chip before anything is saved, with a way back.
 *
 * Rules (docs/steps/persona-decisions.md › 4):
 * - German words and the Swiss/German date format: heute, morgen, übermorgen, weekdays (Montag, Mo, Mo.),
 *   "nächsten Freitag", 12.1. / 12.01. / 12.1.27 / 12.1.2027, 12. Januar, 2027-01-12, in 3 Tagen, in 2 Wochen.
 * - The kind comes from the words before it: "muss bis", "spätestens", "bis", "am" → Muss bis (hard);
 *   "wäre schön bis", "am besten bis", "gern bis" → Wäre schön bis (soft); a bare date → Wäre schön bis.
 * - Never a silent guess: rather nothing than something wrong. So no match after "ab", "seit", "jeden",
 *   "Herr", … ("heute Morgen" is a time of day, "Herr Freitag" a name); the short weekdays (Mo, Fr) only
 *   after a marker or at the very end, and "So"/"Do" only after a marker; a date in the past is no match;
 *   a text that would be nothing but the date is no match.
 * - A weekday is its next one: on a Friday "bis Freitag" is in seven days (today is "heute"). "nächsten Freitag" is
 *   the Friday of next week (Monday to Sunday); "kommenden"/"diesen Freitag" the next one.
 *
 * Pure function, no DOM: `node --test tests/js` runs its cases.
 */

const WEEKDAYS = { sonntag: 0, montag: 1, dienstag: 2, mittwoch: 3, donnerstag: 4, freitag: 5, samstag: 6 };
const SHORT_DAYS = { So: 0, Mo: 1, Di: 2, Mi: 3, Do: 4, Fr: 5, Sa: 6 };
const MONTHS = {
    januar: 1, jänner: 1, jan: 1, februar: 2, feb: 2, märz: 3, maerz: 3, mär: 3, mrz: 3, april: 4, apr: 4,
    mai: 5, juni: 6, jun: 6, juli: 7, jul: 7, august: 8, aug: 8, september: 9, sept: 9, sep: 9,
    oktober: 10, okt: 10, november: 11, nov: 11, dezember: 12, dez: 12,
};
const COUNTS = { ein: 1, einen: 1, einem: 1, einer: 1, eine: 1, zwei: 2, drei: 3, vier: 4 };

const L = '\\p{L}\\p{N}';
const MONTH_NAMES = Object.keys(MONTHS).sort((a, b) => b.length - a.length).join('|');
const DAY_NAMES = Object.keys(WEEKDAYS).join('|');

/** Every date expression; the named group says which kind it is. */
const DATE = new RegExp(
    `(?<![${L}])(?:`
    + '(?<rel>heute|übermorgen|uebermorgen|morgen)'
    + `|(?:(?<next>nächsten|nächste|kommenden|kommende|diesen|diese)\\s+)?(?<day>${DAY_NAMES})`
    + '|(?<short>Mo|Di|Mi|Do|Fr|Sa|So)\\.?'
    + '|(?<d>\\d{1,2})\\.(?<m>\\d{1,2})\\.(?<y>\\d{4}|\\d{2})?'
    + `|(?<dn>\\d{1,2})\\.\\s?(?<mn>${MONTH_NAMES})\\.?(?:\\s+(?<yn>\\d{4}))?`
    + '|(?<iso>\\d{4}-\\d{2}-\\d{2})'
    + '|in\\s+(?<count>\\d{1,3}|ein|einen|einem|einer|eine|zwei|drei|vier)\\s+(?<unit>Tag|Tagen|Woche|Wochen)'
    + `)(?![${L}])`,
    'giu',
);

/** The words in front of a date that say its kind. Longest first, so "bis spätestens" wins over "bis". */
const SOFT = /(?:^|[\s,;:(])((?:wäre schön|waere schoen|wär schön|am besten|gerne?|idealerweise|möglichst|moeglichst)\s+bis(?:\s+(?:zum|am))?)\s+$/iu;
const HARD = /(?:^|[\s,;:(])((?:muss\s+bis|bis\s+spätestens|bis\s+spaetestens|spätestens|spaetestens|bis)(?:\s+(?:zum|am))?)\s+$/iu;
const ON = /(?:^|[\s,;:(])(am)\s+$/iu;

/** A date right after one of these words is not a deadline (or not a date at all). */
const NOT_AFTER = /(?:^|[\s,;:(])(ab|seit|nach|vor|jeden|jede|jeder|immer|letzten|letzte|vergangenen|guten|herr|frau|heute|gestern|diesen|den)\s+$/iu;

/**
 * @param {string} text what was typed
 * @param {string} today the person's today, "YYYY-MM-DD"
 * @returns {null|{date: string, kind: 'hard'|'soft', phrase: string, title: string, start: number, end: number}}
 */
export function parseCaptureDate(text, today) {
    if (typeof text !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(today || '')) return null;
    const base = utc(today);
    const hits = [];

    for (const match of text.matchAll(DATE)) {
        const g = match.groups;
        const before = text.slice(0, match.index);
        const after = text.slice(match.index + match[0].length);
        const soft = before.match(SOFT);
        const hard = soft ? null : before.match(HARD);
        const on = soft || hard ? null : before.match(ON);
        const marker = soft || hard || on;
        const atEnd = /^[\s.,;:!?)]*$/u.test(after);

        if (!marker && NOT_AFTER.test(before)) continue;
        if (on && g.rel !== undefined) continue; // "am Morgen" is a time of day, not tomorrow
        if (g.short !== undefined && (!/^[A-Z]/.test(g.short) || (!marker && !atEnd) || (['So', 'Do'].includes(g.short) && !marker))) continue;

        const date = resolve(g, base);
        // „am Montag“ names a fixed day (a test, an appointment): that is a „Muss bis“, like „bis“ (review R4 Lina).
        if (date === null || date < base) continue;

        hits.push({
            date: iso(date),
            kind: hard || on ? 'hard' : 'soft',
            marked: Boolean(soft || hard),
            start: marker ? marker.index + marker[0].indexOf(marker[1]) : match.index,
            end: match.index + match[0].length,
        });
    }

    if (hits.length === 0) return null;
    const hit = hits.filter((h) => h.marked).pop() || hits.pop();
    const phrase = text.slice(hit.start, hit.end).trim();
    const title = (text.slice(0, hit.start) + ' ' + text.slice(hit.end))
        .replace(/\s+([,.;:!?])/gu, '$1')
        .replace(/\s{2,}/gu, ' ')
        .replace(/^[\s,;:–-]+|[\s,;:–-]+$/gu, '')
        .trim();
    if (title === '') return null;

    return { date: hit.date, kind: hit.kind, phrase, title, start: hit.start, end: hit.end };
}

function resolve(g, base) {
    if (g.rel !== undefined) {
        const word = g.rel.toLowerCase();
        return addDays(base, word === 'heute' ? 0 : word === 'morgen' ? 1 : 2);
    }
    if (g.day !== undefined || g.short !== undefined) {
        const target = g.day !== undefined ? WEEKDAYS[g.day.toLowerCase()] : SHORT_DAYS[g.short];
        if (g.next !== undefined && /^nächste/i.test(g.next)) {
            // „nächsten Freitag“ is the Friday of next week (Monday to Sunday), not tomorrow (review R4 Lina).
            const monday = addDays(base, 7 - ((base.getUTCDay() + 6) % 7));
            return addDays(monday, (target + 6) % 7);
        }
        const ahead = (target - base.getUTCDay() + 7) % 7;
        return addDays(base, ahead === 0 ? 7 : ahead);
    }
    if (g.d !== undefined) {
        return calendarDate(Number(g.d), Number(g.m), g.y, base);
    }
    if (g.dn !== undefined) {
        return calendarDate(Number(g.dn), MONTHS[g.mn.toLowerCase()], g.yn, base);
    }
    if (g.iso !== undefined) {
        const [y, m, d] = g.iso.split('-').map(Number);
        return valid(y, m, d);
    }
    if (g.count !== undefined) {
        const n = COUNTS[g.count.toLowerCase()] ?? Number(g.count);
        const days = /^woche/i.test(g.unit) ? n * 7 : n;
        return n > 0 && days <= 366 ? addDays(base, days) : null;
    }
    return null;
}

/** Day and month with an optional year; without a year the next such day (this year or the next). */
function calendarDate(d, m, y, base) {
    if (y !== undefined) {
        const year = y.length === 2 ? 2000 + Number(y) : Number(y);
        return valid(year, m, d);
    }
    const thisYear = valid(base.getUTCFullYear(), m, d);
    if (thisYear !== null && thisYear >= base) return thisYear;
    return valid(base.getUTCFullYear() + 1, m, d);
}

function valid(y, m, d) {
    if (m < 1 || m > 12 || d < 1 || d > 31) return null;
    const date = new Date(Date.UTC(y, m - 1, d));
    return date.getUTCMonth() === m - 1 && date.getUTCDate() === d ? date : null;
}

function utc(isoDate) {
    const [y, m, d] = isoDate.split('-').map(Number);
    return new Date(Date.UTC(y, m - 1, d));
}

function addDays(date, days) {
    return new Date(date.getTime() + days * 86400000);
}

function iso(date) {
    return date.toISOString().slice(0, 10);
}
