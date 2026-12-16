# Step focus-flex · Work sessions without pomodoro, the session plan, reasons, „Demnächst fällig“

Built 2026-12-16 on `feature/focus-and-family` (from `refactor/refactor`), overnight while Niels was away, so every
decision below was made without him and is listed under „Entscheide für Niels“. Version `2.1.0_1`.

## What Niels asked for

1. „If you want your work-sessions with the pomodoro system or not should be toggle able in the settings. If you don't,
   there should be the same screen as in the pomodoro sessions, just with the timer counting up […] or down […].“
2. „In the focus-screen you should see everything that is planned for this work session. You should quickly can edit
   these (edit length, remove, add other things).“
3. „Removals should be can reasoned (e.g. blocked by -> nothing-to-do suggests this task before it suggests this one again).“
4. „You may should also see whats due in the next days (or seperate view).“

## What was built

| Piece | What |
|---|---|
| Settings | Einstellungen › „Fokus-Sitzungen“ (`Shell\FocusSettings`): Pomodoro-Rhythmus on (default) / off, and how the free timer reads (time left / time worked). `users.focus_pomodoro`, `users.focus_timer_up`. |
| Free session | `SessionState::$mode` = `free`: one work phase, no break screens, „Fertig“ moves on at once. The timer (`shell/focus-timer`, Alpine `freeTimer`) counts up or down to the session's end; a tap switches and is remembered; past the end it shows `+mm:ss` „über der Zeit“, nothing stops by itself. |
| Session end | Started inside a pomodoro block: the block's end (a wall-clock time). Outside: open (counted up) until a length is picked with „Wie lange?“ (25 / 45 / 60 / 90 / 120 min / Offen) on the focus screen (`shell/focus-length`); a length is work time, so a pause moves it. „Länge ändern“ later. |
| Session plan | `SessionState::$plan` (what follows the current task) and `$planMinutes`. Filled when a work session starts (`Suggestions::fillSession`: the same picks and rules as „Fertig“ would hand out, until the work time is planned). „Fertig“ takes the next planned task; only an empty plan asks the engine (as before). |
| Focus screen | `shell/session-plan` next to the card (≥ 1200 px; below it on narrower screens and on the phone): current task, then the rest; minutes − / + (5 … 480), ↑ / ↓, „Jetzt machen“, „Rausnehmen“, „Hinzufügen“ (search the four lists, or plan a new To-do), planned minutes against the work time left with a quiet „x min mehr geplant, als Zeit bleibt“. |
| Reasons | „Rausnehmen“ opens one-tap chips, always skippable („Ohne Grund rausnehmen“): Blockiert durch … · Wartet auf … · Heute nicht · Zu gross · Nicht mehr nötig. `SetAside` writes the reason, `TakeOut` (shared by UI, REST, MCP) edits the plan; „Rückgängig“ in the toast undoes both. |
| Blockiert durch | `tasks.waits_on_id` (the project „wartet auf“, step 4.3) now links any two open tasks. Pick an open task (search) or type a new one (a To-do in the same area, project and stage). The waiting task is not suggested while the blocker is open; the blocker carries its urgency (`Blocking::inherit`: earlier deadline, hard stays hard, „Wichtig“; along chains) and says so („Davon hängt etwas ab …“). Loops are refused (`Blocking::wouldLoop`). The blocker takes the freed place in the plan. |
| Wartet auf / Heute nicht | `tasks.snoozed_until` (+ `tasks.waiting_for`): the engine leaves the task out until that day. Board rows say „ruht bis Fr“ / „wartet auf Anna · bis Fr“, „wartet auf „…““ for blocked ones. |
| Zu gross | Optional first piece → a Quick To-do the big task waits on; it takes the freed place in the plan. |
| Nicht mehr nötig | Soft delete (undoable, CONVENTIONS 7). |
| Back in the running | A set-aside row's ⋯ menu has „Wieder vorschlagen“: no link, no snooze, undoable (`ItemEditor` `item-wake`). |
| Demnächst fällig | `DueSoon` + `shell/due-soon`: one panel over both layouts (right panel / bottom sheet), deadlines of the next 7 days (hard „muss“, soft „wäre schön“, project stage dates included), overdue first. In a session „In diese Sitzung“, on the board „Starten“. Read only while open. |
| Registry | New actions `plan` (session only: actions may now name their modes) and `due_soon` (both modes). A11 follows. |
| API / MCP | REST: session payload (mode, clock, plan), `/session/plan…`, `/session/length`, `/due-soon`, `/tasks/{id}/set-aside`, `/me` flags. MCP: `edit_session_plan`, `set_aside_task`, `get_due_soon`; `get_session`/`control_session` carry the plan; `get/update_settings` the flags. |

## Data (prod)

Additive only, nothing renamed or dropped, nothing migrated:

| Migration | What |
|---|---|
| `2026_12_16_000001` | `users.focus_pomodoro` (bool, default true) and `users.focus_timer_up` (bool, default false). Every existing user keeps pomodoro. |
| `2026_12_16_000002` | `tasks.snoozed_until` (date, null) and `tasks.waiting_for` (string 120, null). |

The session row (`pomodoro_sessions.state`, JSON) gains fields with defaults; a row stored before the deploy reads as a
pomodoro session without plan and carries on unchanged (`FreeSessionTest`). Rollback: the two migrations' `down()`;
old code ignores the extra JSON fields. The data export carries the four new columns.

## Rules worth knowing

- The mode is chosen when a work session starts; switching the setting changes the next session, never the running one.
- Pomodoro mode is untouched: 25 / 5 / 15, the 5-minute rule, carry-over, the long-break counter.
- The plan's „time left“: free = to the session's end; pomodoro inside a block = the work of the pomodoros that still
  fit before the block ends (breaks are not work); pomodoro outside a block = the running pomodoro. An open free session
  plans the current task and 25 more minutes.
- A task taken out stays out for the rest of that session (`removedIds`), also when the plan runs empty; adding it by
  hand brings it back.
- Set-aside tasks stay on the board; only the suggestion, „Another“, the To-do session, the block plan and the session
  plan leave them out. Capacity and the crunch forecast still count them (the work is still there).
- Removing the last task of a session ends it („Nichts mehr geplant: die Sitzung ist zu Ende.“).

## Entscheide für Niels

| # | Decision | Rejected alternative (why) |
|---|---|---|
| 1 | **Pomodoro stays the default**, the switch is per user and applies from the next session. | Default off, or switching a running session (would change a timer under your hands). |
| 2 | **Categories with „Pomodoro-Sessions“ keep meaning „work time“.** Capacity and forecast keep counting 25-minute sessions in free mode too; the settings card says so. | Free mode counting the whole block as capacity (the forecast and the early warning would jump just because of a display preference). Renaming the category switch to „Arbeitszeit“: worth doing, but it touches the categories UI; proposed as a follow-up. |
| 3 | **The length is chosen on the focus screen after Start** (chips under the timer; open until then). | Asking „Wie lange?“ before starting (would put a question in front of the signature moment „The board folds away“). |
| 4 | **Reaching the end does nothing by itself**: the timer runs into overtime. | Ending the session or forcing a break at the end (free mode is about not being stopped). |
| 5 | **The plan is fixed when the session starts** and only changes by your edits; „Fertig“ follows it. | A live preview recomputed on every read (new tasks would jump in mid-session and your edits would shift). Side effect: a task created during the session is not added by itself (use „Hinzufügen“). |
| 6 | **Blockiert durch reuses `waits_on_id`** for every task. | A second column (two names for the same idea; the project page already shows „wartet auf“). |
| 7 | The blocker carries the **deadline and „Wichtig“** of what waits on it (also along chains). | Only the deadline tier (a marked task's blocker would wait behind unmarked work). |
| 8 | **„Wartet auf …“ is waiting on someone/something outside**: a note and back in 1 / 3 / 7 days (preset 3). | Modelling it as a blocker task (it would be suggested as work). |
| 9 | **„Zu gross“ asks for an optional first piece** that becomes a Quick To-do the big task waits on. | Splitting by size automatically (the app cannot know the pieces). |
| 10 | **A new blocker / piece takes the freed place in the plan**, so „what comes first“ is right there. | Only putting it on the board (you would have to add it by hand). |
| 11 | **„Demnächst fällig“ = Inbox, To-dos, Tasks, 7 days, overdue first**; Later is left out (someday, its dates live on the Ideen page). | Including Later (ideas are offered only in free time, R6). |
| 12 | **The plan sits beside the card from 1200 px**, below it on narrower screens and on the phone; the card flight aims at the new spot from 1200 px. Below 1200 px the card glides a few pixels after the flight (the plan's height is unknown before the server answers). | Plan in a drawer (Niels asked to *see* everything planned). |
| 13 | The registry lets an action name its modes; `plan` is **session only**. | A fake plan entry on the idle board just to satisfy A11. |
| 14 | The refactor status board artifact is **not republished** from this session; the orchestrator opens the PR and updates it, to avoid two sessions overwriting `docs/STATUS.html`. | Republishing from here (parallel sessions). |

## Open questions

- Should the category switch be renamed from „Pomodoro-Sessions“ to „Arbeitszeit“ now that pomodoro is optional?
- Should a stage's target date or a blocker's inherited date also feed the early warning text („wegen „…““)?

## Review on the running app

**Round 1, flow (`fs-ablauf-tester`, empty / full / misused, 1280 and 390, light and dark; 31 points, none blocking).**
Fixed in `FIX: focus screen findings of the flow review`: search ignores case, accents and ß and never offers a
duplicate of an exact title, planned matches show „Im Plan“, „N weitere“ when more than 8 match; set-aside tasks sort
last and say why (search, „Demnächst fällig“, notice when planned by hand); a longer length says what it planned in;
„Länge ändern“ closes (choice, Escape, „Schliessen“) and offers „Bis Blockende“; the reason panel no longer reopens
after „Rückgängig“; the preset day is visibly chosen; „Nicht mehr nötig – löschen“; no „23.12..“; taking out the current
task names the next one; focus stays on − / + and the arrows; sticky plan header, wider plan column, „noch X“ on the
current row, „noch X min Arbeitszeit bis 21:30“, the same rounding as the timer; free-mode start labels and ghost;
„Dann:“ clamped; dated due-soon groups; „Demnächst fällig“ in the phone's session header.

Left as they are, with the reason:
- Reordering is one step per tap (↑ / ↓), no drag in the plan. Plans are short (the session's time); the board's drag
  and drop could come later.
- The phone's back button leaves the page while „Demnächst fällig“ is open: same as every other sheet of the shell
  (list sheet, edit sheet); a history entry per sheet would be a shell-wide change.
- „Session beenden“ ends the session and its plan without asking: as before (CONVENTIONS 7, no confirmations); the
  next session gets a fresh plan.
- A task planned again by hand keeps its „ruht bis …“ (the plan is your choice for now, the snooze is for the
  suggestions); the row menu „Wieder vorschlagen“ ends it.
- A second tab shows a stale plan until its next action (no live push; the session itself was like that before).
- In a free session that ends with its block, the countdown keeps running during „Abschalten“: the block's end is a
  wall-clock time (by design, see the FIX for paused block ends).
- The toast covers the top bar for a few seconds: the shell's toast, unchanged here.
- Side finding outside this step: after 181 captures the Inbox count said 180 (TODO).

**Round 2, where the UI lies (`fs-ui-luegenpruefer`, 1280 and 390, light and dark, slow and broken requests; 22
points).** Fixed in `FIX: focus screen findings of the UI review`: the plan refreshes every minute while visible
(header, „noch …“, edits from another device); pomodoro wording „Arbeit in Pomodoros bis …“ / „in diesem Pomodoro“,
„Zeit um seit …“ after the end; „+N darüber“ for a current task past its minutes; „Jetzt machen“ keeps only the
minutes still needed; „Rückgängig“ after „Fertig“ makes the task current again; „sollte“ for a soft blocker date;
the notice says where the blocker went; Enter takes the one match, creates only when nothing matches; stale results
are disabled while a search loads; result buttons are named „„…“ einplanen“; plan rows say „wartet auf …“; long
words wrap; „Gespeichert.“ only after a save that worked; the settings intro says the timer reading applies at once;
„Zu gross“ no longer calls the piece optional; the pause-days week link says „Pausentage“.

The one HTTP 500 the round saw at Start came from a view half-way through an edit during the review (log: a view
error at that minute); later starts were fine. Not changed here, they belong to older steps (TODO): an overdue hard
deadline is called „bis heute … knapp“ / „muss heute“ in the suggestion and the crunch; the shell's error toast has a
check icon and always blames the connection; „Kleiner machen“ looks like „shrink the view“; the block preview lists
start times already past; the toast covers the top bar.

## Tests and checks

Automatic: `FreeSessionTest`, `SessionPlanEngineTest`, `BlockingTest` (unit), `FocusFlexTest`, `FocusScreenTest`,
`FocusFlexApiTest` (feature), `ActionParityTest` (A11, adapted). Full suite 2910 / 2910 (locally with
`OPENSSL_CONF` for `PushDoctorTest`, see ERRORS.md). TESTBERICHT A220–A224, B160, B161, C210–C215.
Visual: Playwright at 1280 and 390, light and dark, pomodoro and free (`docs/screens/focus-flex-*`).
