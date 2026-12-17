# FUNCTIONS

What the app can do and how it works. This file was listed in CLAUDE.md but did not exist; it starts here with
the board order and grows with every step. The step notes in `docs/steps/` stay the detailed source.

## Deadline flow (decisions d-bis-wann, d-stage-soft, d-reset-pause; notes in `docs/steps/deadline-flow.md`)

- **„Bis wann?" after marking „Wichtig".** Marking a task that has no date of its own (no hard, soft or stage date, not in
  Later) shows one quiet card: Heute · Morgen · Diese Woche · Ohne Datum. A date is written as the *soft* deadline;
  „Rückgängig" takes it back. It is a bottom sheet on the phone and a small floating card on the desktop, never modal, gone after
  14 s, and works in board and session mode. **Asked once per task, ever** (`tasks.deadline_asked_at`). „Diese Woche" is the
  Sunday and is left out when it would repeat Heute or Morgen.
- **A stage's target date is a soft deadline for its open steps.** The planning engine (pick, start-by, crunch forecast)
  uses the earlier of the step's own soft date and its stage's target date. Derived, never written to the step; moving
  the stage date moves the steps. The hard deadline is not touched.
- **„Abschalten" by hand pauses the pomodoro.** Started while work runs, the timer waits for the ten minutes and runs on
  afterwards (time up, „Schon fertig", a stopped session and a reload are all covered). A break and a pause the
  user made are left alone.
- **„Zuletzt gelöscht“ (2.4.0).** Einstellungen lists the open tasks deleted in the last 30 days (newest first, 20 at
  most, in the person's time) with „Wiederherstellen“; a task comes back where it was. After 30 days `app:purge-deleted`
  removes them for good.
- **A click on a card opens „Bearbeiten“ (2.4.0).** On the card's text; buttons inside keep their own click.
- **A blocker carries its deadline into „Demnächst fällig“ (2.4.0)**, with „damit „X“ weitergeht“; blocked or resting rows
  there offer no start. „Wartet auf …“ never rests past a hard deadline.
- **A new, empty account sees its board first.** On the evening an account was made, with no task and no block yet,
  the evening reset is not offered by itself (the nudge link and „Abschalten" still work); from the second evening as
  usual (2.3.0, 4.5 #14).

## Board order and the calm board (step 4.8)

- **One order for everything on the board.** Loose tasks, projects and groups share one order per user
  (`board_position`). Weiter oben = tends to be more important; the pick engine reads it last, after deadline and
  „Wichtig". A project or group is one slot with its next two steps.
- **Reorder:** drag the grip (desktop, appears on hover), press and hold a card or row (phone, 350 ms), or focus the
  grip and press Space, move with ↑ ↓, Space again to drop, Escape to cancel. A drop only reorders the entries of that
  column (or of the band); other columns keep their order. Saved at once; a failed save puts the entry back.
- **„Wichtig" band:** marked To-dos and Tasks stand in a band at the top of the board (right of the timeline on the
  desktop, in the tray on the phone) and leave their column. Marked To-dos that are in the To-do session card stay in
  the card. The „Wichtig" tab shows every marked task.
- **Calm board:** at most two project or group cards at once. More wait in „Weitere Karten · n ruhen" under their
  column and are not suggested. „Nach oben holen" puts one at the top; the lowest card on show then rests.
- New tasks, projects and groups go to the bottom of the order.

## Editing, moving and deleting single items (step 4.9)

- **The ⋯ button** on every row of a list (Inbox, To-dos, Tasks, Später, the „Wichtig" band, the phone's list sheets, the
  session peek) and on every card of the Ideen page. Desktop: shows on hover or focus; touch: always there.
  Menu: **Bearbeiten**, **Verschieben nach** (every other list), **Löschen**.
- **Bearbeiten** opens one sheet (card on the desktop, bottom sheet on the phone) with title, list, size, hard and soft
  date, area, first step and notes. Enter in the title saves, Esc closes. Later has no hard date.
- **Every change leaves a toast with „Rückgängig"** (10 s): a save, a move, a delete and a check-off. Undo puts the item back exactly,
  also its place in the list. There is no confirm dialog.
- **The circle** at the start of every row ticks the item off without a session (action `done`, event `item-done`): it
  lands in „erledigt heute", with a toast and „Rückgängig". The task of a running session is finished from its session
  card and refused here.
- **Delete is a soft delete** (`tasks.deleted_at`): day plans and parts stay, so undo loses nothing. The task of a running
  session cannot be deleted. The REST API and MCP `delete_task` still delete for real.
- **A deleted task is kept for 30 days, then removed for good.** The daily command `app:purge-deleted` (03:30) force-deletes
  only tasks whose `deleted_at` is more than 30 days old (a task deleted exactly 30 days ago is still kept); its day plans,
  parts and links go with it. Projects and groups are not soft-deleted, soft-deleted categories are left alone.
  `app:purge-deleted --dry-run` only counts. The Datenschutz page says so.
- A move goes to the bottom of the new list; an edit that keeps the list keeps the place. A date already in the past is
  only refused when it is changed.
- Rules live in `App\Services\Planning\ItemEditor`; the sheet and the toast in `App\Livewire\Shell\ItemEditor`.

## Swipe on the phone's rows and capture targets (TEST_NOTES items 4 and 6, mockup approved 2026-12-10)

- **Swipe a row on the phone** (Stapel list sheets and the „Wichtig" tab; not the desktop, not a mouse):
  - Inbox row: **right = To-do, left = Task.** The same move as „Verschieben nach" in the ⋯ menu, with its toast and
    „Rückgängig". The Inbox tab says it once: „← Task · wischen zum Sortieren · To-do →". The sort deck stays.
  - To-do or Task row: **left = Bearbeiten** (the item editor), **right = Starten** (presses the row's own start button,
    so a running session blocks it the same way).
  - Later rows have no swipe.
- **Gestures do not fight:** a vertical move first is a scroll; the long press that lifts a row (350 ms, cancelled after
  9 px) wins while the finger has not moved, the swipe only locks after 12 px and stops once a row is lifted; a press on
  a button (flag, ⋯, start) belongs to the button. It commits at 40 % of the row width and springs back otherwise.
  Code: `resources/js/item-swipe.js`, the row is `resources/views/shell/item.blade.php`.
- **Capture with a target:** the capture sheet (phone, and `C` on the desktop while a session runs) has optional chips
  **To-do, Task, Später, Erinnerung**. None picked = the Inbox, as before; tapping a picked chip again clears it, and the
  chip stays picked for the next capture. Erinnerung shows day chips (Morgen, Übermorgen, then weekday names) and makes
  a reminder, not a task. The desktop top-bar line, the REST API and MCP still capture into the Inbox only.
- The server validates the target (`ShellCaptureController::TARGETS`, a reminder needs `remind_on`); filing into a list
  is a capture plus a move in one transaction (`Capture::into`), so it lands where a move would put it.
- **„Rückgängig" uses a signed URL** from the capture's answer, valid 10 minutes, for exactly the item or reminder it
  made. The unsigned undo still only takes back an untouched Inbox item.

## Board follow-ups (step 5.4)

- **The work block under the To-do session card.** Below the card the board lists what the engine plans for the rest of
  today's work block (the pomodoro block running now, else the next one today): session after session, the tasks of the
  pick engine's ranking filled into the block's 25 minute slots, with the time of each session and the minutes of each
  task. The heading folds the list. Tasks that do not fit today are counted ("+ n weitere …"). No work block left today:
  no list. Same ranking as the pick (area filter, category link, only the steps the board shows), always at battery Okay.
- **Stages by drag.** On a project page a stage's heading has a grip next to the arrow buttons: drag it with the mouse,
  press and hold the heading on the phone, or Space / ↑ ↓ / Space on the grip. The arrow buttons stay. Same saving, same
  "Rückgängig" and same release of contradicting „wartet auf" links as the buttons.
- **Category links.** In Einstellungen › Kategorien every work-time category can be pointed at a project or a group
  ("Nächste Schritte vorschlagen aus"). In that category's blocks its next steps are suggested first, after everything with
  a deadline and ahead of „Wichtig"; a linked step is also found when its area is not one of the category's. Old links to a
  project or group from the old app work as they are; Agenda links become a text hint.
## API and MCP in the new app (api parity, 2026-11-27)
What the app can do is possible over REST and MCP too; `docs/steps/api-parity.md` has the full audit and the open gaps.
- **Board order:** `board_position` is on every task, project and group (`ref` on cards: `project:3`). `POST /api/board/order`
  (`refs`) and `POST /api/board/top` (`ref`, „Nach oben holen“); MCP `set_task_order` (`ids` or `refs`) and `bring_to_top`.
  The old entry points (REST `tasks/reorder`, `set_task_order`, the old board's drops) write `sort_order` and move the board order too:
  the tasks swap the places they already hold, nothing else moves.
- **Crunch:** `POST /api/tasks/{id}/move` / `move_task` („Verschieben“: with `date` the hard deadline, without it the soft one a
  week on) and `POST /api/forecast/more-time` / `add_more_time` („Mehr Zeit“: one block of a pomodoro category within 14 days).
- **Projects and groups:** `DELETE /api/projects/{id}`, `DELETE /api/task-groups/{id}` (MCP `delete_project`,
  `dissolve_task_group`, confirmed by name): steps always stay as plain tasks. `PUT /api/tasks/{id}/bundle` / `set_task_bundle`
  moves a board task in or out; `position` on `PATCH /api/stages/{id}` / `update_project_stage` moves a stage in the roadmap.
- **Areas over MCP:** `list_areas`, `create_area`, `update_area`, `delete_area`; `area_ids` on `create_category`, `update_category`.
- **Settings:** `locale` and `nudge_times` (evening nudge per ISO weekday) on `GET/PATCH /api/me`, `get_settings`, `update_settings`.
- `DELETE /api/tasks/{id}` and `delete_task` stay permanent (no 30 days, no undo); the docs page says so.
- **API documentation page (`/docs/api`, 2026-12-02):** a short guide to the first request (token, curl, answer), a Shortcut example
  (dictate → `POST /capture`, step by step with copy buttons) and the list of every REST endpoint with a filter, a copy button
  for the URL, and per endpoint the fields and a curl example (also copyable). The content lives in `App\Support\ApiReference`;
  `ApiReferenceTest` fails when a route is added without an entry. Linked from the settings of the new app. German only, like `/docs/mcp`.
## Release preparation: version, landing, tour, privacy (feature/release-prep)

- **Version number** `r.f.h_b` in `config('app.version')` (now `2.0.0_1`). A quiet line at the bottom of
  `/board/settings` shows it („Version 2.0.0_1“). It is bumped together with `CHANGELOG.md`; the rules are in
  `docs/VERSIONING.md`, and `AppVersionTest` fails if the two differ.
- **Landing page after the switch.** `config('app.switched')` (`APP_SWITCHED`, default `false`). Off, `/`, `/dashboard`
  and the redirect after login go where they always did (`User::defaultLandingRouteName()`, the old board `/app` or
  the chosen default page). On, they all end in the new board `/board` for everybody; a default page chosen in the old
  app no longer applies. `/app` stays reachable. Guests are unaffected.
- **Tour once at the switch.** `php artisan app:reset-tour` clears `users.shell_tour_seen_at` of every account that
  has it, so the three-tap tour opens once more on the next visit. `--dry-run` only counts. It refuses on a live app
  (only in maintenance mode) unless `--force`, so a rerun cannot show the tour twice by accident. New accounts and
  all other columns are untouched.
- **Datenschutz page** (`/datenschutz`, `resources/views/legal/datenschutz.blade.php`) describes the new app: tasks,
  projects, areas, categories, week plan, sessions, evening row, reminders, push subscriptions, arrival trigger,
  capture token, API and MCP tokens, support requests, session and error log. It is a **draft** until Niels has had
  it reviewed (marker `ENTWURF` in the page source).

## Review findings pass (feature/review-findings, 2026-12-01)
- **Start button = timer.** „Start · 25 min“ (and „Session starten · 25 min“): the number is the session length. The size estimate stays on the card's size chip and in the „why“ line.
- **Fertig is undoable.** The notice „Erledigt: …“ carries „Rückgängig“, which brings the task back open. At battery „Leer“ a big task that is late does not roll in after Fertig (`Suggestions::nextInSession`): the session ends, the board shows the suggestion, the notice says so. Okay and Voll are unchanged (R9.4).
- **Free-time card.** „Doch eine Idee zeigen“ only appears when it would show an idea. The Stapel pile says „Heute“; „Heute Abend kommt keine Idee mehr“ only from 17:00; no „Meins behalten“ before 06:00.
- **Areas page.** Settings → Kategorien has a „Bereiche“ section: rename (Enter or blur; empty and duplicate names are refused), delete with „Rückgängig“ (tasks lose only the area; undo restores area, tasks and category links).
- **Week.** The block chips add up to the day chip when blocks of one category overlap. A block of one hour or less is one line. The week summary says „10 Sessions“. The copy says „Änderungen gelten ab jetzt“ (the template is read live; rows changed on purpose stay).
- **Board.** The column count has a tooltip about the „Wichtig“ band; „+ N weitere“ in the Inbox opens the sort; another list with more than 40 loose tasks ends in „Alle zeigen (+ N)“, which shows the rest in place („Weniger zeigen“ folds back; page state, 2.3.0); on the desktop board every startable row shows its Start in the row (2.3.0); long titles are clamped (the full title is the tooltip); the phone lists say once how to move a card; the block plan shows only the minutes that fit into the block.
- **Wording (German).** Hard deadline = „Muss bis“, soft = „Wäre schön bis“, also in the crunch screen. The reset question uses the board's battery words.
- **Failed action.** After a server error a Livewire component is re-rendered once (the button no longer stays disabled); the calm toast stays.

## Push subscription and `app:push-doctor` (feature/push-subscribe)

- **The card.** "Mitteilungen erlauben" (new settings, `/board/settings`) and "Aktivieren" (old settings) run the same
  browser code, `window.pushCard` in `resources/js/app.js`. States: checking, on, off, enabling, denied, unsupported,
  failed. Every cause ends in one German sentence with what to do (`lang/de/push.php`, English in `lang/en/push.php`):
  no push keys on the server, wrong keys, plain http, iPhone without the Home Screen app, blocked permission, closed prompt,
  service worker not ready (8 s), push service refused or hung (20 s), server did not save. A server without usable keys says so
  at once and shows no button, because pressing it cannot help.
- **No half subscription.** If the server does not save (the Livewire call must answer `true`), the browser subscription is taken
  back. A browser subscription made with an older VAPID key is replaced on the next tap.
- **`php artisan app:push-doctor`** (read-only): the three VAPID values, public key = 65 byte P-256 point, private key belongs to
  it, subject, `APP_URL` over https, `public/sw.js`, subscription count; one `Fix:` line per problem, exit code 1 with problems.
  `--generate` prints a fresh pair and the `.env` lines, writes nothing. The checks live in `App\Support\PushKeys`.

## Focus sessions with or without pomodoro, the session plan, reasons, „Demnächst fällig“ (step focus-flex, 2026-12-16)

Notes and decisions: `docs/steps/focus-flex.md`.

- **Mode** (Einstellungen › „Fokus-Sitzungen“): Pomodoro-Rhythmus on (default: 25 / 5 / 15) or off. Off = free sessions:
  no break screens, „Fertig“ moves on at once. Applies from the next session, on every device.
- **Free timer**: counts the session up (time worked) or down to its end: the end of the work block it started in, or a
  length chosen with „Wie lange?“ (25 / 45 / 60 / 90 / 120 min, „Offen“ = only up). A tap on the timer switches the
  reading (remembered). Past the end it shows „+mm:ss über der Zeit“; nothing stops by itself.
- **Plan dieser Sitzung** (next to the card from 1200 px, below it otherwise): the current task, then what follows, each
  with its minutes. − / + change the minutes, ↑ / ↓ the order, „Jetzt machen“ swaps it in, „Hinzufügen“ searches the
  lists or plans a new To-do. Planned minutes are shown against the work time left. A new session gets its plan from
  the suggestion engine; „Fertig“ follows the plan and asks the engine only when it is empty.
- **Rausnehmen with a reason** (always skippable, undoable): Blockiert durch … (an open task or a new To-do; the task is
  not suggested until that is done, the blocker comes first and carries its deadline), Wartet auf … (note, back in
  1 / 3 / 7 days), Heute nicht (back tomorrow), Zu gross (an optional first piece the task then waits on), Nicht mehr
  nötig (deleted, undoable). A new blocker or piece takes the freed place in the plan. Rows on the board say
  „wartet auf …“ / „ruht bis …“; their ⋯ menu offers „Wieder vorschlagen“ (undoable).
- **Demnächst fällig**: the deadlines of the next 7 days (hard „muss“, soft „wäre schön“), overdue first; „In diese
  Sitzung“ during a session, „Starten“ on the board. One tap from the focus screen and from the week links.
- **API / MCP**: `GET /api/session` (mode, clock, plan), `/api/session/plan…`, `PUT /api/session/length`,
  `GET /api/due-soon`, `POST|DELETE /api/tasks/{id}/set-aside`, `/api/me` `focus_pomodoro` / `focus_timer_up`;
  MCP `edit_session_plan`, `set_aside_task`, `get_due_soon`.
