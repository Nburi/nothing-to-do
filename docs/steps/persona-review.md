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

