# Persona review of focus-flex and the family step (2026-12-17)

Branch `feature/focus-and-family`, part 4 of the overnight run. Several review agents per round, one after the
other (they share one Playwright browser). Each agent got only the app URL, a test login and its goal or requirement
list, never the plan, the diff or these notes.

## Setup

- This app on `http://127.0.0.1:8101` (worktree DB `database/focus-flex.sqlite`), the hub worktree `family-87a28b` on
  `http://127.0.0.1:8190` (four processes behind the proxy, queue worker), queue worker here.
- `APP_SWITCHED=true` in the local `.env` only, so the app behaves as after the release (everyone on the new board).
  `phpunit.xml` now forces it off for the tests.
- Accounts (local, throwaway, logins in the session's shared notes, never in the repo): one fresh account per agent;
  „voll“ accounts hold about three weeks of an apprentice's life (week plan with Arbeit, BM-Schule, Training, BM lernen
  and Projekte; areas; the project „motionmodules“ with two stages; deadlines; 20 done tasks), seeded by a local
  script outside the repo. The Schülerin has a hub account (`schuelerin@hub.test`) and comes in through the hub.

## In short

Ten review agents ran one after the other (R0 2×, R1 2×, R3 2×, R4 4×), then a fix verifier (R2). Nothing lost data;
one dialog could not be used (delete account, fixed); a deleted task had no way back after its toast (fixed with
„Zuletzt gelöscht“). The focus wishes F1–F6 are met (the blocker's deadline now shows). The family checklist passes
where it can be seen in a browser; the rest rests on the tests. The biggest open themes are product decisions:
the crunch when no work category serves an area, dates at capture, a running pomodoro session turning free, a
„nur Liste“ mode for people who want no sessions, and one glossary for the week pages and sessions.

### What the personas taught (3–5 sentences each)

- **Lina, 16, Gymnasium, from the hub (phone):** The hub is clear to her as „my one account for the school apps“, and
  „Muss bis“ / „Wäre schön bis“ made sense at once. Getting from the hub into the app took three logins' worth of taps
  and a „Kein Zugriff“ right after „verbunden“; the app now opens at /board, so the hub's link lands on the login with
  the hub button. She captured her homework quickly but could not give it a date while capturing and did not learn when
  to do it: with no work block, „2 Sessions fehlen“ only stressed her; the board now says that no work time is planned
  and leads to the week plan. Words like Task, Short, Session, Arbeitsblock stay foreign to a 16-year-old.
- **Thomas, 48, wants a plain list (laptop):** He reached his goal without touching sessions, battery, „Abschalten“ or
  the week plan — nobody pushed him. Capture with the line kept open and ticking off with undo felt quick and calm. A
  date he set did not show on the Inbox card (fixed). The time line, battery, „Abschalten“, the block card and a
  pomodoro switch already on are noise for him; a „nur Liste“ mode would suit this kind of user.
- **Luca, 17, apprentice with BM and sport (laptop and phone, three weeks of data):** The week plan, the project with
  next steps, pausing Christmas Day and „Demnächst fällig“ fit his life well; on the phone he got tonight's block and
  the week's deadlines in seconds and would use it in the bus. The free session was the hard part: ▷ starts a pomodoro
  at once, the switch lived only in the settings (the session now links to it), it only counts from the next session,
  and there is no 15/20 minute length. He clicked cards to open them (now opens Bearbeiten) and wanted „bis Freitag“
  in the text to be a date.

## For Niels (decisions, not built)

1. **Crunch without work time for an area** (R3d-1/2, R3m-2): when no work category serves the late tasks' area, „Mehr
   Zeit“ and „Lockern“ cannot close the gap. Say which area has no time and offer to link a category, or count only
   what can help.
2. **„Session beenden“** (R0a, R1d, R3d, R3m): it now says what happened; an undo (restart the session) is open.
3. **A running pomodoro session turning free** and **shorter lengths (15/20 min)** (R4m-1, R1d-M4).
4. **Dates at capture** („bis Freitag“, a date chip) (R4s-4, R4e-2, R4m-2).
5. **„Nur Liste“ mode**: hide time line, battery, „Abschalten“ and the block card until a first block exists (R4e-6).
6. **One glossary**: Kalender/Zeitplan/Wochenplan, Session/Sitzung, Quick/Short/Long/Block, „Arbeitsblock“ vs the
   category „Arbeit“, the two pomodoro switches, hub and app both called „nothing-to-do“ (R1d-M3/M4, R1m-M7, R3m-7,
   R4s-3/5).
7. **The week plan's first run** for an empty account (categories first, two „+ Block“ with other defaults) (R1d-M2/M3,
   R1m-M5).
8. **Project „wartet auf“ only within the project** vs „Blockiert durch …“ between any tasks (R4l-3).
9. **Prod `.env`**: check `APP_NAME=nothing-to-do` (R0b-3).

## Found before the rounds

| Finding | Severity | Fix |
|---|---|---|
| After the switch a new registration still went to the old `/app/onboarding` (pass (a) showed it) | high (release) | New registrations land on the new board, which runs its own tour; before the switch nothing changes (`SwitchLandingTest`). |

## Rounds

### R0a Requirements: focus (fs-anforderungs-pruefer, desktop and phone, 19 min)

F1 to F6 met (pomodoro switch with default on, per device, from the next session; free timer up / down to block end /
chosen length / open, tap to switch, overtime; the session plan with − / +, order, remove, search, new To-do, „Jetzt
machen“, planned against left, „Fertig“ follows the plan; the reason question with all five reasons and undo;
„Demnächst fällig“ on board and in a session; phone checked by sample), except F4d.

| # | Finding | Severity | State |
|---|---|---|---|
| R0a-1 | A blocker does not visibly carry the deadline of the task waiting on it: „Bearbeiten“ shows no date and „Demnächst fällig“ leaves it out (the engine did carry it, derived, never shown) | high | fixed: „Demnächst fällig“ lists every open blocker with the earlier date of what waits on it (also along a chain, hard before soft) and says „damit „X“ weitergeht“. The edit form stays the task's own dates (derived, never written, like a stage date). |
| R0a-2 | In the last minute the plan head says „Zeit um seit 03:15“ while the timer still shows 00:17 | low | fixed: the last seconds count as 1 minute in the plan. |
| R0a-3 | „Demnächst fällig“ offers „In diese Sitzung“ for a blocked or waiting task, which gets round the reason | low | fixed: such a row shows its reason and no button; „Wieder vorschlagen“ stays in the row's ⋯ menu. |
| R0a-4 | Plan titles at 1280 px are cut hard („Wettkampfanmeld…“), the area dot sits alone on a line | low | partly: long German words now hyphenate in plan rows; the narrow plan column itself is a layout question (open). |
| R0a-5 | The ⋯ menu on a board card opened only on the second click right after the list was rebuilt | low | not reproduced (the agent suspects the test tool), open. |
| R0a-6 | On the phone the round „+“ covers the end of a help text in the settings while scrolling | low | open (the end of the page is free, see 4.5 #11). |
| side | Tapping the timer also changes the setting „Der Timer zeigt“ for good | note | as designed (one setting, everywhere); for Niels if it surprises. |
| side | „Session beenden“ ends at once, no question, no undo (the tasks stay) | note | as designed (nothing is lost); for Niels. |

### R0b Requirements: family checklist A–E, row nothing-to-do (fs-anforderungs-pruefer, 11 min)

Of 18 points 11 met, 2 partly (C1 switcher not on `/profile`, D2 reports not visible without a running Kalender), 1 broken
(B5 delete dialog), 4 not checkable in the browser (A1, A3, C2, D3, D5 rest on the tests; `--filter=Family` 19/19 green).
Connect, disconnect with a password, „Passwort festlegen“, the refusal for an email that has an account and for a hub
account linked elsewhere, the switcher on every board page, logout through the hub only after a hub login, the widgets
with data and empty states, the settings text and the version were all seen working.

| # | Finding | Severity | State |
|---|---|---|---|
| R0b-1 | „Konto löschen“ on `/profile` cannot be used: the dimmed backdrop lies over the dialog (Tailwind 4: `transform` no longer makes a layer) | high | fixed: the panel is `relative`, so it lies above its backdrop (all `x-modal` dialogs). |
| R0b-2 | The delete dialog of a hub account asks for the password and then shows an email field | medium | fixed: a hub account is only asked for its address. |
| R0b-3 | Visible texts say „Laravel“ (refusal texts, titles of `/login`, `/register`, `/profile`) | medium | fixed for new setups: `config/app.php` defaults to „nothing-to-do“ and `.env.example` sets it. **Niels: check `APP_NAME` in the prod `.env`.** |
| R0b-4 | On the phone the open app switcher's last entry lies under the tab bar | low | fixed: the bar lifts above the tab bar while the switcher is open. |
| R0b-5 | `/profile` has no app switcher (old layout, title „Laravel“) | low | open: `/profile` is a page of the old app; moving it into the new shell is its own step. |
| H1 | Hub shows „Verbunden: nothing-to-do“ after the app refused the hub login | medium | hub side, reported. |
| H2 | „Trennen“ in the app does not reach the hub (hub keeps „Verbunden“, widgets show an old empty state until a reload) | medium | interface: the SDK has no disconnect call to the hub; reported to the hub session. |
| H3 | Hub widgets „Nicht erreichbar“ on the first load (hub `livewire/update` 500 in the console) | medium | hub side, reported (seen in part 3 too). |
| H4 | „Konto erstellen“ during a connect from the app ends on the hub dashboard instead of back at the connect | low | hub side, reported. |
| side | The hub logout URL carries `id_token_hint` (a JWT with name and email) in the query string | note | OIDC standard; for the hub owner. |
| side | The switcher lists Agenda and Voci even when they do not run | note | the hub's list; nothing to do here. |

### R1 Flow, desktop 1280 (fs-ablauf-tester, empty / full / misused, 13 min)

No finding blocks or loses data. Worked: capture with C (empty input gets an inline message, 437 characters with
umlauts and emoji are kept), sorting by keyboard, delete and undo, double clicks finish one task only, a reload keeps the
session, the block form's inline errors.

| # | Finding | Severity | State |
|---|---|---|---|
| R1d-M1 | „Wartet auf …“ lets a task with a hard deadline sleep past it, without a word | medium (near high) | fixed: it comes back on its hard deadline at the latest; the notice says „– früher, weil die Frist dann ist“ (also through the API, same service). |
| R1d-M2 | Empty account: the way to the first work block crosses several pages with contradicting hints (crunch panel „im Wochenplan anlegen“, the Zeitplan „Zuerst Kategorien anlegen (Einstellungen)“, a link that leaves the block form, no way back after creating a category) | medium | open for Niels (first-run flow of the week plan; ties in with 4.5 #14). |
| R1d-M3 | „Woche“ opens „Zeitplan“; the repeating plan is the tab „Wochenplan“; both have „+ Block“ with other defaults (Termin vs category) and other buttons | medium | open for Niels (information architecture of the week pages). |
| R1d-M4 | „Pomodoro“ means two things: the person's rhythm switch and the category switch „Pomodoro-Sessions · Arbeitszeit“; a session without pomodoro can only be chosen in the settings | medium | open for Niels (wording of the category switch). |
| R1d-M5 | „1 min mehr geplant, als Zeit bleibt.“ appears 15 s after starting a plan that fits exactly | medium | fixed: the time left is rounded up. |
| R1d-M6 | After sorting: „Das Board schlägt dir jetzt etwas vor.“, but outside a block it suggests nothing | medium | fixed: „In deinen Arbeitsblöcken schlägt dir das Board vor, was dran ist.“ |
| R1d-M7 | At 03:30 in an account without blocks: „Heute kommt kein Arbeitsblock mehr. Der Rest des Abends gehört dir.“ | medium | fixed: without any block the card says how to get suggestions and links „Wochenplan öffnen“; otherwise „Der Rest des Tages gehört dir.“ |
| R1d-M8 | The To-do session preview says „2 · 20 min“, the started plan has 3 tasks and 30 min (the plan fills the 25 minutes) | medium | open for Niels (should the preview show the fill-up?). |
| R1d-M9 | The To-dos column is hard to read: „+3 To-dos warten“ with 2 visible (the third sits in „Wichtig“), „Heute im Block“ lists Tasks too | medium | open for Niels. |
| R1d-M10 | A running session is invisible on the project pages; their Start buttons are disabled with the reason only in a tooltip | medium | open. |
| R1d-low | English size and phase labels (IN SESSION, Quick/Short/Long/Block); „Pausetage …“ vs „Pausentage“; „Akku: Okay“ is cryptic without a click; the board time line colours blocks unlike the week plan; „Session beenden“ without feedback; in the remove panel „Ohne Grund rausnehmen“ is the dark main button; after „Beiseitelegen“ the search opens by itself; a dangling „BM ·“ before a line break; hover icons over the title (C192); toasts sometimes top, sometimes bottom (bottom ones cover „Session starten“); 21× `day is not defined` in the console after leaving the week page (nothing visible) | low | open, listed for the next pass; the Laravel tab title is fixed (R0b-3). |

### R1 Flow, phone 390 (fs-ablauf-tester, empty / full / misused, 15 min)

Worked: capture through the plus (umlauts, emoji, 400 characters, an empty entry gets an inline message), swiping and
dragging to sort, the first category and block, a free session with plan, search, „Blockiert durch …“ with a new To-do,
„Fertig“; a reload keeps the session; double taps finish or capture once; „Rückgängig“ after a delete brings it back.

| # | Finding | Severity | State |
|---|---|---|---|
| R1m-H1 | A deleted task cannot be found again once its toast is gone (no question before deleting, no trash), although it is kept for 30 days | high | fixed: Einstellungen › „Zuletzt gelöscht“ lists the open tasks deleted in the last 30 days with „Wiederherstellen“ (back where they were). Deleting stays without a question (undo instead of confirm, CONVENTIONS 7). |
| R1m-M1 | The browser's back button with a list sheet open leaves the board instead of closing the sheet | medium | open (sheets do not use the history yet). |
| R1m-M2 | The sheet's × drops edits without a word (edit title; size and first step in the sort) | medium | open for Niels (keep a draft, or ask). |
| R1m-M3 | „Fertig“ finishes a whole Long task after under a minute, without asking | medium | as designed („Fertig“ means done; „Kleiner machen“ is the other way); for Niels. |
| R1m-M4 | After „Blockiert durch …“ the blocker becomes the next task of the session and starts on „Fertig“; the notice says „wartet jetzt auf“ | medium | as designed (the blocker comes first, F4c); the wording is right (the task waits on the blocker). Two search fields can be open at once there: low, open. |
| R1m-M5 | The first block needs a detour through the settings and has no way back; after „Zurück“ the old hint stays | medium | open for Niels (same as R1d-M2). |
| R1m-M6 | Times contradict: „kein Arbeitsblock“ next to „Frei ab 06:00“, „nächster 20:00“ next to „Frei 06:00–07:30“, „Frei …“ during a session | medium | partly: the card now says what to do without blocks (R1d-M7); the free line under the time line is open. |
| R1m-M7 | Words differ: Kalender / Zeitplan / Wochenplan, Session / Sitzung, Quick/Short/Long/Block in English, two pomodoro switches | medium | open for Niels (one glossary pass). |
| R1m-M8 | „Später sortieren“ sits right above the pile „Später“ and reads both ways | medium | open for Niels (wording). |
| R1m-N1 | The tour says „Taste C“ on the phone | low | fixed: „das Plus (am Computer auch die Taste C)“. Its third title „Abends faltet sich das Board weg“ stays (the signature moment). |
| R1m-low | The moon icon reads like dark mode; „Short“ is preset in the sort; „0×/2ד in the week plan is not explained; counters differ between board, sort and search; toasts arrive 2–3 s before the list changes; the digit of „1 erledigt heute“ is cut; the „+“ covers a card; „diktier“ without a dictation button; „Session beenden“ without a summary; the newest inbox card is not on top of its pile | low | open, listed. |

### R3 Where the UI lies, desktop 1280 (fs-ui-luegenpruefer, 9 min)

Worked as promised: „Demnächst fällig“ (days and dates right), „Heute nicht“ with undo, a paused session survives a
reload, pausing a day in the week with undo, the disabled „Kleiner“ in the crunch panel has its tooltip, the board folds
away and back.

| # | Finding | Severity | State |
|---|---|---|---|
| R3d-1 | Crunch panel: „Mehr Zeit: heute 17:00–18:30 (+2 Sessions)“ for „Fehlt: 2 Sessions“ adds the block, Thursday goes from 3 to 5 S, yet „2 Sessions fehlen“ stays; the next offer, as long, says +3 | high | open for Niels: the late tasks are in an area („Lehre“) that no work category serves, so time in „BM lernen“ cannot help them; „Mehr Zeit“ should offer a category that serves the late tasks, or say why it cannot (engine of step 4.2, beyond this step). The +2/+3 is the pomodoro count of 90 minutes with and without a long break. |
| R3d-2 | Crunch „Zuerst lockern“ → „Auf 25.12.“ moves the deadline but the gap stays and only gets longer; the 9-day strip cuts the day labels | medium | open for Niels (same engine question; the strip's labels are a layout fix for the next pass). |
| R3d-3 | „Kleiner machen“ (arrows inward) reads as „minimise“ but changes the task's size for good, with no undo | high | fixed: called „Kleiner einstufen“, the notice „Jetzt als Short eingestuft.“ has „Rückgängig“. |
| R3d-4 | A failed action shows its error („Das hat gerade nicht geklappt …“) with the ✓ of a success | medium | fixed: an error toast has no check. |
| R3d-5 | In the plan search a project step reads „· To-dos“ while the board shows it in the Tasks column (its project's card) | low | open (label of the list vs the card's column). |
| R3d-6 | After „+ 5 min“ the plan head lags about a second without a loading sign | low | open. |
| R3d-7 | „Session beenden“ without question, message or summary | low | as designed (nothing is lost), for Niels (same as R0a, R1). |
| R3d-8 | The settings subtitle names three of eleven sections | low | open (copy). |
| R3d-9 | Login tab titled „Laravel“ | low | fixed with R0b-3. |
| R3d-10 | Flag and ⋯ stay over the title after a click | low | open (C192, Niels' call). |

### R3 Where the UI lies, phone 390 (fs-ui-luegenpruefer, 12 min)

Held what it promised: the block form refuses an end before the start, a tap in the empty grid makes one hour, „Heute
nicht“ with undo, „Nicht mehr nötig – löschen“ with undo and then „Zuletzt gelöscht“ → „Wiederherstellen“, offline
„Pause“ says so and the timer stays honest, the timer keeps time, „Demnächst fällig“ has the right days.

| # | Finding | Severity | State |
|---|---|---|---|
| R3m-1 | „Zuletzt gelöscht“ showed the deletion time in UTC (one hour early) | medium | fixed: the person's time. |
| R3m-2 | Crunch: „Zuerst lockern“ only pushes the gap to a later date; the bars add up to 8 sessions for 55 minutes and still „2 Sessions fehlen“, without saying capacity is tied to categories; „2 Sessions (45 min)“ reads odd | medium | open for Niels (same as R3d-1/2: the crunch should say which area has no work time). |
| R3m-3 | The To-dos pile says 5 and „+ 3 warten“, the sheet shows 4 (the fifth sits in „Wichtig“, a project step labelled „To-dos“ sits in its project under Tasks) | medium | open for Niels (what a list counts; same as R1d-M9). |
| R3m-4 | „Nach Tasks“ offered on a project step that already shows under Tasks (it was a To-do inside a project card in the Tasks column) | medium | open (the move menu should follow where the card is shown, or the card should follow the step's list). |
| R3m-5 | The „Wichtig“ strip on the „Heute“ card disappeared after a session ended while the task stayed marked | medium | open (the marked To-do moved into the To-do session card, which the strip leaves out); to check in the next pass. |
| R3m-6 | „Session beenden“ without a question, message, undo or word about the task begun | medium | partly fixed (fourth time: R0a, R1d, R3d, R3m): it now says „Session beendet. „X“ bleibt offen.“ An undo (restart the session) is for Niels. |
| R3m-7 | „Gerade kein Arbeitsblock“ while the week plan has a block named „Arbeit“ at 07:30 (a job block, not work time) | medium | open for Niels (wording „Arbeitsblock“ vs the category „Arbeit“; same family as R1d-M4). |
| R3m-8 | „Aus dem Wochenplan entfernen“ on Thursday removes the block on all its days without naming them | low | open. |
| R3m-9 | After restoring, the empty line said „In den letzten 30 Tagen hast du nichts gelöscht.“ | low | fixed: „Hier liegt gerade nichts zum Wiederherstellen.“ |
| R3m-10 | The phone tab bar loses „Projekte“ on the week pages; the current tab does not look current | low | open. |
| R3m-11 | The „+“ cuts the hint line in the week grid | low | open. |
| R3m-12 | For about a second after „Rückgängig“ the crunch hint shows the old date | low | open. |

### R4 Persona 1: Lina, 16, Gymnasium, phone, comes from the hub (fs-nutzer-simulant, 5 min, stopped by its action limit)

Lina signed in at the hub, connected nothing-to-do there, added its three widgets, followed „In nothing-to-do anmelden“,
signed in with the hub button, read the tour, captured her three homeworks, set „muss bis“ on Mathe and „wäre schön
bis“ on Französisch, and signed out of both. She understood the hub as „my one account for the school apps with their
widgets“ and liked „Muss bis“ / „Wäre schön bis“ at once. She did not find out when to do what.

| # | Finding | Severity | State |
|---|---|---|---|
| R4s-1 | Right after „nothing-to-do ist verbunden“ in the hub, the widgets say „Kein Zugriff in nothing-to-do“ (the app account is only made at the first hub login in the app) | medium | hub side (the connect in the hub could sign her in once, or the widget could say „Einmal in nothing-to-do anmelden“); reported. |
| R4s-2 | „In nothing-to-do anmelden“ opened the landing page; she needed „Anmelden“ and then the hub button: three logins for one thing | medium | fixed in the app: the manifest's `start_url` is `/board`, so a signed-out person lands on the login with „Mit nothing-to-do hub anmelden“ (one tap). Takes effect when the hub reads the manifest again. |
| R4s-3 | Hub and app are both „nothing-to-do …“; she thought she was already in the app | medium | for Niels (naming of the family). |
| R4s-4 | No date when capturing; „bis Freitag“ in the text is not understood; the date is only in ⋯ › Bearbeiten, a tap on the card opens nothing | medium | open for Niels (date at capture or natural-language dates; tap to edit). |
| R4s-5 | To-do vs Task, „Short“, „Session“, „Arbeitsblock“, „Frei ab 06:00“, „Abends“ stay unexplained | medium | open for Niels (glossary pass, same as R1m-M7). |
| R4s-6 | With three deadlines and no block: „Engpass bis Montag: 2 Sessions fehlen“, which alarmed her without telling her what to do | medium | fixed: without any block the line says „Für deine Fristen ist noch keine Arbeitszeit geplant“ with „Wochenplan öffnen“. |
| R4s-7 | The hub's „Auch im Hub abmelden?“ page runs off the screen at 390 px (horizontal scroll) | low | hub side, reported. |

Would she come back? „Eher vielleicht“: capturing was quick and the two kinds of dates are good, but after ten minutes she
still does not know when she does Mathe, and „2 Sessions fehlen“ without a plan stressed her.

### R4 Persona 2: Thomas, 48, wants a plain list, laptop (fs-nutzer-simulant, 5 min)

Note: the agent says its run saw the developer's project context (refactor plan, commit list) beside the brief; it
says it played the user anyway. Read its judgement with that in mind.

Thomas registered (straight onto the new board, no mail), skipped through the tour, captured ten things in one go with
the line kept open, ticked off three with „Rückgängig“ each, deleted one (later found it in „Zuletzt gelöscht“), gave
the tax return „Muss bis 31.03.2027“ and signed out. **Nobody pushed him into sessions, battery, „Abschalten“ or the
week plan; he never had to touch them.** They stay visible though: the 25:00 timer in the tour, the time line with
„Frei ab 06:00“, „Abschalten“, „Akku: Okay“, the card about the week plan, and a pomodoro switch already on.

| # | Finding | Severity | State |
|---|---|---|---|
| R4e-1 | A „Muss bis“ set on an Inbox item showed nowhere on its card | medium | fixed: an Inbox card shows its date (still no size, it is unsorted). |
| R4e-2 | „Steuererklärung bis 31. März“ in the text is not understood as a date | low | open for Niels (natural-language dates, same as R4s-4). |
| R4e-3 | A click on a card's text opens nothing; the date is only in ⋯ › Bearbeiten | medium | open for Niels (same as R4s-4). |
| R4e-4 | After a tick the next row slides under the pointer and shows the green hover check, which looks ticked | low | open (hover look of the circle). |
| R4e-5 | „Abmelden“ is hard to find: mid-page in Einstellungen › Konto, under colour themes | low | open (an „Abmelden“ near the top or in a menu). |
| R4e-6 | Time line, „Abschalten“, „Akku“, „Arbeitsblock“ and the switched-on pomodoro mean nothing to someone who only wants a list | medium | for Niels: a „nur Liste“ mode (hide the time line, battery, reset and the block card until the first block exists) would fit this person; product decision. |

Would he come back? „Eher ja, mit Vorbehalt“: capture and ticking off are quick and calm; the hidden date was the one
real annoyance (now shown), the rest he would ignore as long as it does not interrupt him.

### R4 Persona 3a: Luca, 17, apprentice with BM and competitive sport, laptop, three weeks of data (fs-nutzer-simulant, 6 min)

Note: like Thomas' run, the agent saw project notes beside its brief and says it played the user anyway.

Luca checked his week (Arbeit, BM-Schule, Training, Projekte, BM lernen: „passt zu meiner Woche“), paused Christmas Day
with one click (with undo, „hat mich gefreut“), added a next step to „motionmodules“ and let it wait on another step,
found his deadlines on the cards and in „Demnächst fällig“ („genau das wollte ich“), and knew in the end what tonight's
block holds and what is due this week. He did not find how to work without the 25-minute rhythm.

| # | Finding | Severity | State |
|---|---|---|---|
| R4l-1 | ▷ starts a 25-minute pomodoro at once; he found neither a length nor a way without pomodoro (the switch is only in the settings) | medium | fixed: a pomodoro session's plan says „Lieber ohne 25-Minuten-Takt? Umstellen“ (to Einstellungen › Fokus-Sitzungen). Whether the start itself should offer the choice is for Niels (R1d-M4). |
| R4l-2 | A click on a card opens nothing; details only via ⋯ › Bearbeiten, and the hover icons cover the title (third persona with this) | medium | fixed: a click on a card's text opens Bearbeiten (buttons keep their own click, a swipe or drag fires none; ⋯ stays the keyboard way). The icons over the title stay C192. |
| R4l-3 | A project step's „Wartet auf“ lists only steps of the same project; the Inbox task he waited on was not offered | medium | open for Niels (project „wartet auf“ of step 4.3 vs „Blockiert durch …“ between any tasks). |
| R4l-4 | The week view: Wednesday and Friday headers say „keine Sessions“ although school and training are there (blocks without work time); evening blocks are cut and Page Down does not scroll | low | open (wording of the header; scroll of the grid). |
| R4l-5 | „Abmelden“ hard to find (same as R4e-5) | low | open. |

Would he go on? „Ja“: week plan, project and „Demnächst fällig“ worked well; the focus mode without the rhythm was the gap
(now pointed to from the session).

### R4 Persona 3b: Luca on the phone, in the bus at 19:40 (fs-nutzer-simulant, 6 min)

This run already saw the fixes of the desktop run (the „Umstellen“ link, the card click). Luca read tonight's block
and „Demnächst fällig“ („genau, was ich wissen wollte“), captured two things one after the other, set a „Muss bis“ via
⋯ › Bearbeiten, started a session, followed „Lieber ohne 25-Minuten-Takt? Umstellen“, switched the rhythm off, ended
and restarted to get an open session, added a task from the search, took one out with „Heute nicht“ (liked it),
finished a To-do with „Fertig“ and signed out.

| # | Finding | Severity | State |
|---|---|---|---|
| R4m-1 | The new „Umstellen“ link works, but the switch only counts from the next session: he had to end and start again; and „Wie lange?“ has no 15 or 20 minutes | medium | open for Niels: let a running pomodoro session turn free on the spot, and offer shorter lengths (15/20 min). |
| R4m-2 | „bis Freitag“ in the capture text is not a date (third time: R4s-4, R4e-2) | medium | open for Niels (natural-language dates at capture). |
| R4m-3 | „Spikes für Hallensaison kaufen“ (no area) shows in tonight's plan of the block „BM lernen“ | low | as designed (a task without area fits any work block); for Niels if areas should be asked at capture. |
| R4m-4 | Back from the settings into the running session the timer showed 24:59 again although about 30 s had passed | low | to check: likely the page restored from the browser history before the timer's next tick; not reproduced here. |
| R4m-5 | In Bearbeiten the chosen size is not marked although the card says „Quick“; the Save bar sits over „Notizen“ | low | open (same as R1m-M2 notes). |
| R4m-6 | The category switches „Pomodoro-Sessions“ under the rhythm switch confuse (same as R1d-M4) | medium | open for Niels. |

Would he use it on the way again? „Ja“, for quick capture and „Demnächst fällig“; a session he would set up at home.

### R2 Fix verifier (fs-fix-verifizierer, 15 min, then my own recheck)

19 fixes checked in the browser: 14 proven fixed (registration lands on the board; the blocker in „Demnächst fällig“
with „damit … weitergeht“; no start for blocked or resting rows; no „1 min mehr geplant“ at the start; the delete
dialog usable, also for a hub account; the switcher above the phone tabs; „Wartet auf“ capped by the deadline with its
notice; the texts without a block and the crunch line; „Zuletzt gelöscht“ in local time with restore and an honest empty
line; the tour on the phone; no ✓ on an error; „Session beendet …“; the Inbox date; a card click opens Bearbeiten while
flag, ⋯, start and circle keep their own click; the rhythm link; the top bar from 720 to 1280 px and the phone tabs).
„Alle zeigen“ was not checked by it (seen in part 3 with 43 tasks). `--filter=PersonaReview` 20/20.

| # | Finding | Severity | State |
|---|---|---|---|
| R2-1 | „Rückgängig“ after „Kleiner einstufen“ did nothing in the browser: a public property and the method were both `undoShrink`, so `wire:click` found the property (the server-side test passed) | high (new, from the R3d-3 fix) | fixed: the state is `shrinkUndo`; checked in the browser („Wieder als Short eingestuft.“); a new test fails for any shell component whose public property shares a method's name. |
| R2-2 | Sorting an Inbox item wiped a date (and area, first step) set on it before: the sort form started empty and wrote that over the task (older, from step 2.3; the Inbox date fix invites the flow) | high (deadlines lost silently) | fixed: the sort form starts from the item's own size, dates, area and first step and opens its details when any is set. |
| R2-3 | Tab titles still „Laravel“ on the running server (it had read the old `.env` at start) | — | restarted; `/login` and `/register` are titled „nothing-to-do“. |

