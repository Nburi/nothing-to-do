// Decision 4: the date in the capture line. Run with `npm run test:js` (node's own test runner, no package).
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { parseCaptureDate } from '../../resources/js/capture-date.js';

const THURSDAY = '2026-12-17';

const cases = [
    // [typed, today, expected date, kind, title]
    ['Steuern bis Freitag', THURSDAY, '2026-12-18', 'hard', 'Steuern'],
    ['Steuern bis Freitag', '2026-12-18', '2026-12-25', 'hard', 'Steuern'],
    ['Steuern muss bis freitag', THURSDAY, '2026-12-18', 'hard', 'Steuern'],
    ['Arzt anrufen morgen', THURSDAY, '2026-12-18', 'soft', 'Arzt anrufen'],
    ['morgen Arzt anrufen', THURSDAY, '2026-12-18', 'soft', 'Arzt anrufen'],
    ['Pflanzen giessen übermorgen', THURSDAY, '2026-12-19', 'soft', 'Pflanzen giessen'],
    ['Wäsche Sa', THURSDAY, '2026-12-19', 'soft', 'Wäsche'],
    ['Kuchen backen bis So', THURSDAY, '2026-12-20', 'hard', 'Kuchen backen'],
    ['Rechnung 12.1. zahlen', THURSDAY, '2027-01-12', 'soft', 'Rechnung zahlen'],
    ['Rechnung bis 12.01.2027', THURSDAY, '2027-01-12', 'hard', 'Rechnung'],
    ['Rechnung bis 12.1.27', THURSDAY, '2027-01-12', 'hard', 'Rechnung'],
    ['Abgabe muss bis 20. Januar', THURSDAY, '2027-01-20', 'hard', 'Abgabe'],
    ['Abgabe bis am 20. Jan.', THURSDAY, '2027-01-20', 'hard', 'Abgabe'],
    ['Englisch Buch lesen am 8.1.', THURSDAY, '2027-01-08', 'hard', 'Englisch Buch lesen'],
    ['Präsentation wäre schön bis Mittwoch', THURSDAY, '2026-12-23', 'soft', 'Präsentation'],
    ['Präsentation, am besten bis Mi', THURSDAY, '2026-12-23', 'soft', 'Präsentation'],
    ['Bericht, spätestens Fr.', THURSDAY, '2026-12-18', 'hard', 'Bericht'],
    ['Meeting am Freitag vorbereiten', THURSDAY, '2026-12-18', 'hard', 'Meeting vorbereiten'], // „am“ names a fixed day
    ['Vortrag in 2 Wochen', THURSDAY, '2026-12-31', 'soft', 'Vortrag'],
    ['Vortrag in einer Woche', THURSDAY, '2026-12-24', 'soft', 'Vortrag'],
    ['Projekt 2027-02-01', THURSDAY, '2027-02-01', 'soft', 'Projekt'],
    ['Steuern bis nächsten Freitag', THURSDAY, '2026-12-25', 'hard', 'Steuern'], // the Friday of next week
    ['Steuern bis kommenden Freitag', THURSDAY, '2026-12-18', 'hard', 'Steuern'],
    ['Vortrag nächsten Montag', '2026-12-14', '2026-12-21', 'soft', 'Vortrag'], // on a Monday: next week's Monday
    ['Mathe-Test am Montag', THURSDAY, '2026-12-21', 'hard', 'Mathe-Test'],
    ['Geschenk kaufen heute', THURSDAY, '2026-12-17', 'soft', 'Geschenk kaufen'],
    ['Steuern bis Freitag, nicht Montag', THURSDAY, '2026-12-18', 'hard', 'Steuern, nicht Montag'],
    ['Steuererklärung bis 31. März', THURSDAY, '2027-03-31', 'hard', 'Steuererklärung'], // persona review R4e-2
    // Round 2 (Niels 2026-12-18): „am <Wochentag>“ is a deadline like „am 19.12.“, the next such day within 7 days.
    ['Geburtstag Oma am Samstag', THURSDAY, '2026-12-19', 'hard', 'Geburtstag Oma'],
    ['Geburtstag Oma am 19.12.', THURSDAY, '2026-12-19', 'hard', 'Geburtstag Oma'],
    ['Probe am Donnerstag', THURSDAY, '2026-12-24', 'hard', 'Probe'], // on a Thursday: in seven days, not today
    ['Abgabe am Mittwoch', THURSDAY, '2026-12-23', 'hard', 'Abgabe'],
];

for (const [typed, today, date, kind, title] of cases) {
    test(`„${typed}“ → ${kind} ${date}`, () => {
        const hit = parseCaptureDate(typed, today);
        assert.ok(hit, 'recognised');
        assert.equal(hit.date, date);
        assert.equal(hit.kind, kind);
        assert.equal(hit.title, title);
    });
}

// Rather nothing than something wrong.
const none = [
    'Mo anrufen',            // a short weekday in front: could be a name
    'Mail an Mo schicken',
    'Kuchen So',             // "So" without a marker is a word
    'Dinge Do',
    'Herr Freitag anrufen',
    'ab Montag joggen',
    'jeden Montag joggen',
    'am Morgen lesen',       // a time of day, not tomorrow
    'Kapitel 12.1 lesen',    // no second dot: a number
    'Termin 31.2.',
    'Steuern bis 3.1.2026',  // in the past
    'bis Freitag',           // nothing would be left as a title
    'Freitagsmeeting',
    '',
];

for (const typed of none) {
    test(`„${typed}“ → nothing`, () => {
        assert.equal(parseCaptureDate(typed, THURSDAY), null);
    });
}

test('the phrase says what was recognised, with its words', () => {
    const hit = parseCaptureDate('Steuern bis spätestens Freitag', THURSDAY);
    assert.equal(hit.phrase, 'bis spätestens Freitag');
    assert.equal(hit.kind, 'hard');
});

test('a bad today recognises nothing', () => {
    assert.equal(parseCaptureDate('Steuern bis Freitag', 'gestern'), null);
});
