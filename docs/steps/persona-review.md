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
