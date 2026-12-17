# Persona review: Niels' decisions (2026-12-17)

Branch `feature/persona-decisions`, stacked on `feature/focus-and-family` (PR #61). The numbers are the ones of
`docs/steps/persona-review.md` › „For Niels“. Built in the order sink, 6, 8, 4, 1, 2, 3, 5, 7.

## Sink `appointments`: the Kalender's newer fields

See `docs/steps/family.md` › „Termine aus dem Kalender“: `color`, `location`, `description` are kept and shown,
a date-only `end` is the last day itself (inclusive), times without an offset are the person's time. Old
deliveries without the new fields still work. Migration `2026_12_17_000004` (additive).

## 6 Glossar

`CONVENTIONS.md` › „Glossar“ is the one list. Applied to every text in `lang/de` (and the matching concepts in
`lang/en`), the new app's views, the help texts in the settings and the tour. `GlossaryTest` fails on the retired
words in `lang/de` (Sitzung, Arbeitsblock/Arbeitszeit, Pomodoro outside „Pomodoro-Rhythmus“, Frist, Eingang,
Abschalten, To-do); there are no exceptions.

Choices to look at:

| Where | Now |
|---|---|
| Deadlines | „Muss bis“ / „Wäre schön bis“ stay; where one word is needed: „Muss“-Deadline, „Wäre schön“-Deadline. The hub link's „Feste Frist: :date“ is „Muss bis :date“. |
| Login expired | „Du wurdest abgemeldet.“ plus „melde dich bei Bedarf wieder an“. |
| Category switch | „Blöcke sind Fokuszeit“ (EN „Blocks are focus time“); the lang keys keep their old names. |
| Feierabend | Button and reset „Feierabend“, push title „Zeit für den Feierabend“, settings card „Feierabend“; EN „Call it a day“. The arrival answers of the API (`NudgeHold`) say Feierabend too. |
| Bereich | One sentence where it is chosen (sort details in the item editor and the inbox sort, and once in the categories): Bereich = Thema der Tasks, Kategorie = Zeit im Wochenplan (`sort.area_hint`). |
| Aufgabe | Kept only as the umbrella word (focus plan, projects, pick, export); „Task“ where one sized task is meant. |

Not changed: the old app under `/app` (retired at the switch), the anchor `#abschalten` in the settings (an
address, not a text), help-centre articles in the database (the admin edits them; see TODO).

## 8 „Wartet auf“ only inside a project or group (option b)

- `Task::canWait()` / `Task::canWaitOn()` hold the rule: two tasks of the same person in the same project or
  the same group. Loose tasks and loose To-Dos neither wait nor block.
- `ProjectEditor::setWaitsOn` (project page, group page, API `PUT /api/tasks/{task}/waits-on`, MCP
  `set_step_waits_on`) refuses anything else.
- „Blockiert durch …“ when taking a task out of the session plan: offered only for a task in a project or group;
  the candidates are only its project's or group's open tasks; a blocker typed on the spot lands in the same
  project (and stage) or group. „Zu gross“ on a loose task still makes the first piece, without the link.
- Groups get „Wartet auf“ in the ⋯ menu like projects; a waiting step is quiet and never one of the next two
  (group page and board bundle).
- **Existing links across the line are not touched**: no migration changes data. Such a link stays visible on the
  row („wartet auf „…““) and „Nicht mehr warten“ lets it go, as before. Releasing a step from its project or group
  still lets its links go (undoable). `WaitsInsideTest` covers all of this.

## 4 Datum beim Erfassen

- `resources/js/capture-date.js` reads a date in the text while typing: heute, morgen, übermorgen, weekdays
  (Montag, Mo, Mo.), „nächsten Freitag“, 12.1. / 12.01. / 12.1.27 / 12.1.2027, „31. März“, 2027-01-12,
  „in 3 Tagen“, „in 2 Wochen“. The words before it decide the kind: „muss bis“, „spätestens“, „bis“ → Muss bis;
  „wäre schön bis“, „am besten bis“, „gern bis“ → Wäre schön bis; a bare date → Wäre schön bis.
- Rather nothing than wrong: no date after „ab“, „seit“, „jeden“, „Herr“, „Frau“ …; „am Morgen“ / „heute Morgen“
  are times of day; the short weekdays only after a marker or at the very end („So“ and „Do“ only after a marker);
  no date in the past; no match if nothing would be left as the title. A weekday is its next one (on a Friday
  „bis Freitag“ is in seven days).
- The chip under the line shows the kind (two buttons, one tap apart), the date („Fr 18.12.“), × („Kein Datum“,
  stays off for these words) and „Erkannt aus „bis Freitag““. On save the date words leave the title.
- „Datum“ (sheet) or the calendar button (top-bar line) picks a date by hand: today and the next six days, or any
  date. Not for „Erinnerung“, which has its own day.
- The server never reads the text: it takes `due_on` + `due_kind` (validated: a date, not in the past, hard or
  soft) and says it in the answer („In der Inbox. Muss bis morgen.“).
- Tests: `tests/js/capture-date.test.js` (40 cases, `npm run test:js`, also in CI) and `CaptureDueTest`.

## 1 Engpass ohne Fokuszeit für einen Bereich

- `CrunchOverview` names the late tasks' areas that no category with „Blöcke sind Fokuszeit“ takes
  (`CrunchView::$unserved`).
- „Mehr Zeit“ is offered only in a category that takes the area of a late task; before, it fell back to any
  category, which could not help (R3d-1). With no such category it is not offered at all.
- The crunch screen says „Für „Lehre“ hat keine Kategorie Fokuszeit.“, why more time or a later date cannot help,
  and offers „Mit „BM lernen“ verknüpfen“ (a choice when there are several). The link is undoable. Such a task's
  row says „Braucht Fokuszeit für „Lehre““ and offers no later date.

## 2 „Session beenden“ with „Rückgängig“

`FocusSession::stopForUndo` / `undoStop`: the notice after „Session beenden“ has „Rückgängig“; the session runs
on where it stopped (task, plan, timer, counters). The stopped minutes count as a pause; a paused session stays
paused. Not after 10 minutes, not when another session started meanwhile, not when its task was finished or
deleted („Die Session lässt sich nicht mehr fortsetzen. Starte einfach eine neue.“).

## 3 Pomodoro → frei, 15 und 20 Minuten

- „Ohne Takt weiter“ under the pomodoro ring: this session goes on free at once (no breaks; to the end of its
  block or open). In a break the work starts again, free, on the same task. The setting stays as it is.
- The length chips of a free session start at 15 and 20 minutes (then 25, 45, 60, 90, 120).

## 5 „Nur Liste“

- Without a single block (no repeating block, no Termin, no one-off block, no Kalender appointment) the board
  hides the time line, the battery, „Feierabend“ (button and the evening offer) and the block card; the card says
  „Nimm dir etwas aus deinen Listen.“ with a quiet „Feste Zeiten zum Arbeiten? Wochenplan öffnen“.
- The first block switches them on by itself. Einstellungen › Fokus-Sessions has „Zeitlinie, Akku und Feierabend
  auch ohne Wochenplan zeigen“ (`users.show_time_tools`, migration `2026_12_17_000005`, additive, false).

## 7 Erster Lauf des Wochenplans, dann Rundgänge

**Erstlauf** (`App\Livewire\Shell\WeekFirstRun`): an account without categories and blocks sees it instead of the
empty hint, on Zeitplan and Wochenplan, the same on the Werkbank and the phone.

1. „Wofür planst du Zeit?“ – one to three categories, each with „Blöcke sind Fokuszeit“ (the first on). With
   Bereiche, a focus category takes all of them at first, so no task is left without time (decision 1), with the
   Bereich sentence under the chips.
2. „Wann?“ – days and time per category. Defaults: focus Mon–Fri 18:00–19:30 (three sessions), other categories
   one evening hour without days (only the category is made).
3. „Wochenplan anlegen“ makes the categories and repeating blocks through the same services as the settings and the
   grid, scrolls to the first block and offers „Rückgängig“ (everything goes again). „Selbst einrichten“ hides it
   for this visit. Nothing is forced: no focus category is required.

**Rundgänge** (`App\Shell\Tours`, `resources/js/guided-tour.js`, `resources/views/shell/guided-tour.blade.php`):

- Six tours: Erfassen und Board; Session und Fokus; Wochenplan, Kategorien und Bereiche; Projekte, Gruppen und
  „Wartet auf“; Deadlines und „Demnächst fällig“; Nur Liste. Texts in `lang/*/onboarding.php` › tours.
- Started only from Einstellungen › Rundgänge (`?rundgang=<id>`); the old three-step introduction stays as it was
  (new accounts, „Einführung“). No compulsory tour, no confetti, nothing dimmed: a frame around the real element
  (`data-guide="…"`) and a small card with Zurück / Weiter / ×, Esc ends. A tour that needs another page goes there.
  The first visible match counts, so one target serves the Werkbank and the phone; a target that is not on screen
  gets a centred card. On the phone the card sits at the bottom or the top, away from the element.
- While a tour runs on the board, the evening offer does not cover it.
- `FirstRunAndToursTest` renders every tour page and checks that each target is there.

## From the hub's persona review („Für die App-Sessions“)

- **Honest „Verbunden“**: Einstellungen › Konto asks the hub whether it still knows the connection
  (`App\Hub\HubConnection`, the launcher API the app switcher uses; one call, 2 s, cached a minute). 403/404/410:
  „Der nothing-to-do hub kennt diese Verbindung nicht mehr.“ with „Neu verbinden“ (not cached, so it clears right
  after reconnecting). No answer: „Verbunden …“ plus „(Der Hub ist gerade nicht erreichbar, der Stand ist
  unbekannt.)“. No SDK change.
- **Widget links**: the cards of „Demnächst fällig“ and „Heute“ link to `/board?item=ID`, which opens that entry's
  sheet (`ItemEditor::mount`); an entry that is gone says so.
- **Widget deadlines**: the subtitle uses the app's own words and the binding date: „muss bis 11.11. · Tasks“,
  „wäre schön bis 12.11. · To-Dos“.
- Natural dates at capture are decision 4; „Inbox“ instead of „Eingang“ is in the glossary.

## Not done / for Niels

- Help-centre articles in the database still use the old words (Sitzung, Frist, …); the admin edits them.
- `#abschalten` stays as the settings anchor (an address).
- EN wording for the deadline kinds: „Due by“ / „Nice by“.
- The recognised date shows „morgen“ for tomorrow (not „Fr 18.12.“); say if both should show.
