# TODO

Open tasks between sessions. The full build order is in [docs/REFACTOR_PLAN.md § 6](docs/REFACTOR_PLAN.md#6-phases).

## Refactor: next up (phase 0)
- [x] 0.5 Tooling check (merged, #2): the unused `@tailwindcss/vite` v4 removed, build runs on Tailwind 3.4 via PostCSS; npm and composer audits clean. (Superseded by the move to Tailwind 4 in 2.1.)
- [ ] 0.1 Spike (merged): server side done (`POST /api/arrival`, narrow token via `php artisan app:arrival-token`). Niels' first test (2026-11-17): the Wi-Fi automation failed, the **location** automation fired every time, so location is the arrival trigger now. **Waiting for Niels:** the push on the iPhone (C2, five evenings), guide in `docs/spikes/0.1-arrival.md`.
- [x] 0.2 Spike: engine in `app/Planning`, merged. Decisions E1–E10 approved on 2026-11-08.
- [ ] 0.3 Spike: migration dry run on a copy of production (needs a production DB dump from Niels).

## Refactor: phase 1 (started 2026-11-07)
- [x] 1.1 Task model, part one: `size`, `hard_deadline`, `soft_deadline`, `area_id`. Old `deadline`/`due_date` stay and are mirrored by `Task::booted()`. Notes in `docs/steps/1.1-1.6.md`.
- [x] 1.6 Categories and areas, data layer: `areas`, `category_area`, `EventCategory::syncAreas()` / `toPlanningCategory()`. No UI (P1 is "no pixel").
- [ ] 1.1 follow-up (later release): switch the remaining raw-SQL reads (`scopeBoardOrdered`, `DayPlanner`, API/MCP resources) to the new columns, then drop `deadline`/`due_date`.
- [x] 1.7 Session engine wired to storage: `pomodoro_sessions` (one row per user), `App\Services\FocusSession`, `SessionEngine::stop()`. Notes in `docs/steps/1.7.md`.
- [x] 1.3 Pick engine: `PickEngine`, `DeadlineFeasibility::startBy()`, `Suggestions` service, `evenings` (battery + Another log), `tasks.first_step`, first `lang/` files. Also the read side of the week plan (`WeekPlanReader`). Notes in `docs/steps/1.3.md`.
- [x] 1.4 Capacity and crunch: `LoadPlanner`/`Forecast`, `EarlyWarning` (hysteresis, one warning a day, hard only), `SoftSlip` (G2), drop → Later, shrink, hourly `app:run-planning-checks`. Notes in `docs/steps/1.4.md`.
- [x] 1.4 follow-up (4.2): push the warning, crunch screen. Built in `feature/crunch-decisions`, notes in `docs/steps/4.2.md`.
- [ ] 4.2 open for Niels: TESTBERICHT C23 (two weeks of real deadlines) and C25 (push on the dev server); C24 and C27 passed and C26 is for later (Niels, 2026-11-17). Pick a chart variant from the mockup https://claude.ai/artifact/5BMmX14sitY3VRGNhCBNQL (C24 finding 2), then the chart is rebuilt. Check the decisions in `docs/steps/4.2.md` (push window 08–21, "seen on the board" means no push, soft +7 days, Mehr Zeit suggestion rule, fitting date).
- [ ] 4.2 found (engine, look at it in 4.5): with two hard tasks on the same date, `DeadlineFeasibility` pass 2 falls back to pass 1, so soft work stays planned before a late hard task and is not listed as slipped. The crunch screen suggests soft work first anyway; the missing minutes are honest.
- [ ] 4.2 found: the "Mehr Zeit" label counts the new block's sessions alone (e.g. +4); right before an existing block the merged run can give one session less (browser check: 200 → 125 min missing, not 100). Count with the neighbours in 4.5.
- [x] 4.2 later: "move" and "Mehr Zeit" have REST and MCP endpoints now (`feature/api-parity`: `POST /tasks/{id}/move`, `POST /forecast/more-time`, `move_task`, `add_more_time`).
- [x] 4.2 found (engine, look at it in 4.5): with two hard tasks on the same date, `DeadlineFeasibility` pass 2 falls back to pass 1, so soft work stays planned before a late hard task and is not listed as slipped. The crunch screen suggests soft work first anyway; the missing minutes are honest. Decided in 4.5: kept, see `docs/steps/4.5-review.md`.
- [x] 4.2 found: the "Mehr Zeit" label counts the new block's sessions alone (e.g. +4); right before an existing block the merged run can give one session less (browser check: 200 → 125 min missing, not 100). Count with the neighbours in 4.5. Fixed in 4.5.
- [ ] 4.2 later: "move" and "Mehr Zeit" have no REST/MCP endpoint yet (drop and shrink do, since 1.5).
- [ ] 4.2 later: the fitting date runs the engine once per late hard task and candidate day (5 ms for 3 tasks in a 14-day window, 77 ms in 60 days, about 0.6 s for 10 tasks that fit nowhere in 60 days). Only the crunch screen pays. If it ever feels slow, look at stopping the scan early.
- [x] 1.2 Week plan: `WeekPlanEditor` (explicit `ChangeScope`, moves, tombstones, pauses), reader from 1.3, property test against the old screens. Notes in `docs/steps/1.2.md`.
- [x] Hotfix for `main`: `ScheduleEvent::scopeVisible()` compares pause dates as strings, so a paused day still shows an occurrence edited in the form (fixed on the refactor in 1.2, see ERRORS.md). `main` has the same fix as PR #14; it is merged into the refactor with `feature/merge-main-hotfix-14` (2026-11-24), nothing pushed to `main`.
- [x] 1.5 Capture and API parity: `POST /api/capture` with a narrow token (`app:capture-token`), REST + MCP for suggestion, battery, session, forecast, drop/shrink, areas and the new task fields. Default locale `de`. Notes in `docs/steps/1.5.md`.
- [x] 1.8 Review of phase 1: code review (6 fixes), `EveningFlowTest` (found and fixed a hard-deadline bug in `DeadlineFeasibility`), requirement check, rehearsal on a dev-DB copy: nothing lost. Notes in `docs/steps/1.8-review.md`.
- [ ] Phase 1 gate, open part: the dry run on a **production** copy (0.3) still needs the dump.
- [x] Prod `.env`: `APP_LOCALE=de` is not needed: `config/app.php` forces `de` and ignores the variable (`GermanLocaleTest`, checked 2026-11-25).
- [x] 5.2 Accessibility, reduced motion, performance: built in `feature/a11y-perf`, audit table and measurements in `docs/steps/5.2.md`. Open for Niels: TESTBERICHT C90 (screen reader), C91 (small targets on the iPhone), C92 (oldest phone, reduced motion), C93 (dark themes), C94 (decision: layout cookie for the 1 MB board).
- [ ] 5.2 later: `/board` is about 1 MB with 700 tasks (both layouts and the Stapel list sheet are in the page); render only the layout in use (cookie), about −45 %. `/board/ideas` shows all of Later as cards (454 KB for 120). Needs a decision (C94).
- [ ] 5.2 later: the old screens (`/app/*`) were not audited; they go away with the switch (5.4).
- [ ] 1.7 follow-up: no HTTP/Livewire entry points yet (that's the session view, 3.1) and no API/MCP endpoints (1.5).

## Refactor: phase 2 (started 2026-11-09)
- [x] 2.1 Token layer and seven themes (`feature/theme-tokens`): Tailwind 4, `config/themes.php`, per-user theme + light/dark, contrast test, theme card in Settings. Notes in `docs/steps/2.1.md`.
- [x] 2.2 App shell (`feature/app-shell`): `/board` with Werkbank and Stapel, board and session mode, action registry, A11. Notes in `docs/steps/2.2.md`.
- [ ] Service worker: the stale page on navigation seen in 1.8 is not reproduced or fixed yet (navigations are network-first in `public/sw.js`); look again when it shows up on the dev server.
- [x] 2.3 Capture, Inbox and the daily sort (`feature/capture-sort`): capture line (C / +), sort card, capture token card, A9. Notes in `docs/steps/2.3.md`.
- [ ] 2.4 Beta 1: Niels uses only capture and sort on `/board` for a week (gate: at least 20 things captured). Day-3 and day-7 check-ins only if Niels asks.
- [x] Phase 2 preview picks confirmed by Niels on 2026-11-09: theme cards, System/Hell/Dunkel, capture line stays open, sort one card at a time, Later asks less, "Woche" opens the old week plan, settings behind the gear.
- [x] Mobile sort as real cards (Niels, 2026-11-09, option A): size on the top card, drag it onto the To-dos / Tasks / Später pile or tap the pile. In `feature/capture-sort` (PR #17).

## Refactor: phase 3 (started 2026-11-11, gate waived by Niels, stacked on PR #17)
- [x] Phase 3 preview picks (2026-11-11): fold A "Falten" at 520 ms (above the plan's 400 ms, on purpose), reset as a calm screen, battery at the end of the reset, nudge at a **fixed time** per weekday, Ideen view as cards. Preview: https://claude.ai/artifact/Y5ieY4W47HaZwjzGFGR48W
- [x] 3.1 "The board folds away" (`feature/board-folds`). Notes in `docs/steps/3.1.md`.
- [x] 3.1 known issue (narrow Stapel jump): fixed with `scrollbar-gutter: stable` on `html` (`feature/ui-fixes`, decision d-scroll-jump); Niels checks C122.
- [x] 3.2 Battery check-in and reset (`feature/battery-reset`). Notes in `docs/steps/3.2.md`. Offered from 17:00 or via `/board?reset=1` until 3.3 brings the nudge time per weekday.
- [ ] 3.2 open for Niels: should a reset started by hand during a work session pause the pomodoro? (now it keeps running)
- [x] 3.3 Nudge at a fixed time per weekday (`feature/nudge-time`). Notes in `docs/steps/3.3.md`. Time-based only; the reset is offered from the nudge time (17:00 for users who never set one).
- [ ] 3.3 open for Niels: TESTBERICHT C13 (a real push on the iPhone from the dev server; needs VAPID keys and cron `schedule:run`), C12 updated. Check the decisions in `docs/steps/3.3.md`.
- [x] 3.3 later: arrival by location instead of Wi-Fi (`feature/arrival-location`). `POST /api/arrival` now follows the nudge rules: one nudge per evening (`evenings.nudge_sent_at`, shared with the time-based nudge), none on paused days, on weekdays without a nudge time, after the reset, during a session or more than 2 h before the nudge time. Notes at the end of `docs/steps/3.3.md`, guide in `docs/spikes/0.1-arrival.md` (Wi-Fi stays as a documented fallback).
- [ ] 3.3 later, open for Niels: C2, does the push arrive on the iPhone after a location arrival (needs VAPID keys on the dev server, like C13)? Check the decisions at the end of `docs/steps/3.3.md`.
- [x] The older push commands (`app:send-progress-reminders`, event notifications) inject `PushNotifier` and crash every tick on a server without VAPID keys (see ERRORS.md, 2026-11-16). Fixed 2026-11-25 (`feature/push-commands-no-vapid`): they skip with one line, nothing is stamped.
- [x] 3.4 Free-time ideas, "Meins behalten", Ideen view (`feature/free-time-ideas`). Notes in `docs/steps/3.4.md`.
- [ ] 3.4 open for Niels: TESTBERICHT C14–C16; check the decisions in `docs/steps/3.4.md` (Jetzt machen = session, soft deadlines also stop ideas, 06:00–24:00 and 30 min, Stapel tab "Später" → Ideen page).
- [ ] 5.4: run `php artisan app:copy-craft-ideas --dry-run`, then without, at the switch, **after** `migrate` (runbook step 12; copies the old Bastelideen into Later; idempotent, craft_ideas untouched). Not on prod before that. Redirect `/app/crafts` to `/board/ideas` together with it, not earlier (the Ideen view is empty until the copy ran).
- [x] Shell: editing, moving and deleting single items (also on the Ideen cards): step 4.9, `docs/steps/4.9.md`. Open: the rows inside the To-do session card have no ⋯ menu yet; deleted tasks are kept for 30 days and then purged (`app:purge-deleted`, `feature/api-parity`); still no trash view.
- [x] Stapel board at 390 px: the four piles are only ~56 px wide, titles break mid-word ("Math e-…"); already in the 3.2 screenshots, not from 3.4. Look at `shell/pile.blade.php` / the pile grid. Fixed in `feature/stapel-piles`: the pile `<button>` shrank to its content, now `w-full` (167 px at 390 px); the flag moved to the meta line.
- [ ] Outside blocks, the plain card says "Der Rest des Abends gehört dir." also in the morning and next to the 3.4 deadline line ("Keine Idee aus Später, solange …"); the copy could say less there.
- [ ] 3.5 Beta 2 (two weeks of tired evenings, Niels).
- [x] 3.6 review rounds 0 to 4 of phase 3 (2026-12-01, `feature/review-3-6`): 12 findings fixed with tests (`Review36Test`), 20 left open with severity in `docs/steps/3.6-review.md` (O1–O20, none loses data). Niels to decide O4, O5, O6, O15 (C172) and check C170, C171, C173.
- [x] 3.6 open, worth a pass soon: O2, O8/O9 and O11 fixed on `feature/review-findings`; O17 fixed on `feature/focus-and-family` (all in `docs/steps/3.6-review.md`).

## Refactor: phase 4, step 4.1 (2026-11-17)
- [x] 4.1 Week plan editor (`feature/week-editor`): Zeitplan `/board/week`, Wochenplan `/board/week/plan`, drawing, pause calendar, undo, categories in the settings. Notes in `docs/steps/4.1.md`.
- [ ] 4.1 open for Niels: C18 (iPhone long press). C6, C8, C17, C19–C22 were checked on 2026-11-17 and their findings fixed on 2026-11-23 (`docs/steps/4.1.md`, "After the C-tests"); re-check the popover with day chips (C17), the pause marker on the header only (C6/C17) and "Zurück zum Wochenplan" on a moved block (C21).
- [x] 4.1 B6 ghosts of paused days: Niels decided on 2026-11-24 to build them, very pale (`feature/pause-ghosts`, `docs/steps/4.1.md` "Ghosts of paused days"). Waiting for Niels: C60–C62.
- [x] 4.1 colour choice for Termine (Niels, 2026-11-24, `feature/termin-colors`, `docs/steps/4.1.md` "Colours for Termine"). Waiting for Niels: C65–C67.
- [ ] 4.1 C8 (tasks could not be created at first): not reproduced, see ERRORS.md; if it comes back, note the message, the screen and the HTTP status.
- [ ] 4.1 later: resize a block by dragging its edge; move a block to another day by dragging on the phone; rename / delete areas.
- [x] 5.4: `/app/weekplan` and `/app/schedule` redirect to `/board/week/plan` and `/board/week` (`feature/switch-prep`, `docs/steps/5.4-prep.md`). The old components stay until after the switch.

## Refactor: phase 4, step 4.3 (started 2026-11-17)
- [x] 4.3a Projects and groups with their next two steps (`feature/projects-next-step`): stages, "wartet auf", board cards, Projekte page, mixed old groups become projects. Notes in `docs/steps/4.3.md`.
- [ ] 4.3a open for Niels: TESTBERICHT C29–C32; the decisions in `docs/steps/4.3.md`.
- [x] 4.3b Notes as cards with shared `#tags` (`feature/project-notes`, stacked on #25): own column, stage chip sheet, groups too, note → step, Markdown. Notes in `docs/steps/4.3b.md`.
- [ ] 4.3b open for Niels: TESTBERICHT C41–C43; the decisions in `docs/steps/4.3b.md`.
- [ ] Niels' C-test findings for 4.3a (2026-11-17, `docs/c-tests/2026-11-17-c-tests.md` in the main checkout): roadmap labels, menu contrast on waiting steps, drag and drop of steps (also between stages), one shared order of tasks, projects and groups on the board, calmer board with 3+ projects. Only noted, plan with Niels. Update 2026-11-24: drag and drop of steps is built (4.3c, PR #34) and checked by Niels (C46, C47).
- [x] Projects/groups: delete, reorder stages, move an existing board task into a project or group (step 4.3d, `docs/steps/4.3d.md`; same gap as "editing, moving and deleting single items").
- [ ] Projects: should a stage's target date become the soft deadline of its steps (early warning)? Ask Niels.
- [x] Projects in the API/MCP of the new model (the old project tools on `main` speak the old model). Built 2026-11-25 (`feature/api-mcp-new-model`, notes in `docs/steps/4.3e.md`).
- [x] API/MCP after the open PRs merged: `delete_project` / `dissolve_task_group`, moving a board task into or out of a project or group, stage order and `set_task_order` on the shared board order. Built 2026-11-27 (`feature/api-parity`, `docs/steps/api-parity.md`).

## Refactor: phase 4, step 4.4 (2026-11-17)
- [x] 4.4 Quiet Sunday review (`feature/sunday-review`): `/board/review`, variant A "two halves", a quiet line on the board on Sunday and Monday. Notes in `docs/steps/4.4.md`.
- [ ] 4.4 open for Niels: TESTBERICHT C34–C36; check the decisions in `docs/steps/4.4.md` (Sunday judged like a finished week, "noch in der Inbox" instead of "sortiert", no session count, the line stays after a visit).
- [ ] 4.4 after 4.1 and 4.2 are merged: "Woche anpassen" switches to `/board/week` and "Ansehen" opens the crunch screen by themselves; check both once, and add a link to the review from the week editor if Niels wants one there.
- [x] 5.4: the old `/app/review` redirects to `/board/review` (Niels, 2026-11-17); `get_week_review` (MCP) keeps answering from `WeekReview` (`feature/switch-prep`).

## Refactor: phase 4, step 4.6 („Wichtig")
- [x] 4.6 „Wichtig" marker (`feature/important-marker`, based on #21 and #27). Notes in `docs/steps/4.6.md`. No migration: `tasks.is_important` from the old app is the marker.
- [ ] 4.6 open for Niels: TESTBERICHT C44 and C45 (C45 needs a production copy: count the marked tasks per user, users of the old Eisenhower board may have many). Check the decisions in `docs/steps/4.6.md`.
- [x] 4.6 question „Bis wann?" answered yes by Niels and built in `feature/deadline-flow` (see the deadline flow section below).
- [ ] 4.6 later: the crunch decisions (4.2) do not know „Wichtig": a marked task can still be offered for shrink or drop. Look at it in the 4.5 review.
- [ ] 4.5 review (`feature/review-4-5`): rounds 0 to 3 done, round 4 (simulated user) still to run with `fs-nutzer-simulant` (TESTBERICHT C180). Open findings with a severity are listed in `docs/steps/4.5-review.md`; decisions for Niels in C181.
- [ ] 4.6 question: should marking a task without a date offer an optional „Bis wann?" Not built. Recommendation: yes, as a quiet inline offer (Heute · Morgen · Diese Woche) that writes the soft deadline and is easy to ignore.
- [x] 4.6 later: the crunch decisions (4.2) do not know „Wichtig": a marked task can still be offered for shrink or drop. Look at it in the 4.5 review. Fixed in 4.5 (flag, sorted last, not highlighted).
- [ ] 4.6 later: the mockup "Reihenfolge und Drag and Drop" is undecided (where „Wichtig" ranks, one shared order, drag and drop). 4.6 builds only deadline tiers → „Wichtig" → board order, as R5 says.
- [x] 4.6 known: the Stapel piles are about 56 px wide at 390 px (same issue as in the 3.4 line above), so a marked top card shows the flag and "Wich…" only. Same fix, flag and "Wichtig · Short" now sit on one line under the title.

## Refactor: phase 4, step 4.7 (To-do session, 2026-11-24)

- [x] Daily To-do session, unsized To-do = Quick, Okay tie rule: `feature/todo-session` (PR waits for Niels, see `docs/steps/4.7.md`).
- [ ] Niels: C48, C49, C50 in `docs/TESTBERICHT.md`.
- [ ] Niels: C120, C121, C122 in `docs/TESTBERICHT.md` (`feature/ui-fixes`: ⋯ menus flip upward, delete moved into the header menu, confirm width, scrollbar gutter). Not done on purpose: the `#tag` suggestion list under the note field still opens downward (short, at most a few entries).
- [x] Shared board order (C31) built in step 4.8 (see below); the To-do session card stays first in the To-dos column.

## Refactor: phase 4, step 4.8 (shared board order and calm board, 2026-11-24)

- [x] One shared order of loose tasks, projects and groups, drag and drop, the „Wichtig" band, at most two cards on the board: `feature/board-order` (stacked on #37, notes in `docs/steps/4.8.md`). Migration `2026_11_24_000001_add_board_position` (additive, backfilled).
- [ ] Niels: C51, C52, C53, C54 in `docs/TESTBERICHT.md`; check the decisions in `docs/steps/4.8.md` (band placement, marked To-dos in the session card, new work at the bottom, no visible grip on the phone).
- [x] 4.8 later: `set_task_order` (MCP), REST `tasks/reorder` and the old board now also move the shared board order (`BoardOrder::placeTasks`, `feature/api-parity`); they still write `sort_order` for the old screens. Retire them with the old screens at the switch (5.4).
- [ ] 4.8 later: the "Nach oben holen" chip shows no idle time ("seit 12 Tagen" of the mockup); an order across the To-dos and Tasks columns was left out.

## Refactor: phase 5, step 5.1 (2026-11-26)
- [x] 5.1 Onboarding, empty states, German and English (`feature/onboarding-i18n`). Notes in `docs/steps/5.1.md`: language per user, three-tap tour, lang parity test, error pages localized, empty states and long titles checked (B1, B2).
- [ ] 5.1 open for Niels: TESTBERICHT C70-C74; check the decisions in `docs/steps/5.1.md` (existing users are stamped as having seen the tour; at the switch `php artisan app:reset-tour` shows it once, built in `feature/release-prep`).
- [ ] 5.4: the old tutorial (`/app/onboarding`, `OnboardingQuiz`, the redirect in `RegisteredUserController`) and the old-app strings that are not in `lang/` are retired with `/app`. Registration should then land on `/board`, where the tour opens by itself.
- [ ] 5.1 later: the API answers (`/api/capture`, `/api/arrival`) and the old `Services/*` copy stay German; make the API follow `users.locale` if wanted.

## Refactor: phase 5, step 5.4 preparation (2026-11-25, `feature/switch-prep`)
- [x] 5.4 prep: redirects of the three old week screens, `php artisan app:switch-preflight` (read-only), `docs/RELEASE_RUNBOOK.md`, `docs/announcement-draft.md`. Notes in `docs/steps/5.4-prep.md`.
- [ ] Board follow-ups (`feature/board-followups`, PR waiting for Niels): list of the day's work block under the To-do session card, stages by drag, category links. Open there: C150–C154 in `docs/TESTBERICHT.md`; API/MCP for the project/group link; pinned tasks in the engine.
- [ ] 5.4 waiting for Niels: the decisions D1–D8 at the top of the runbook (category links, many „Wichtig“ marks, Datenschutz text, version number, landing page, the remaining old screens, hotfixes only on `main`, heads-up timing); the production-copy tests C3, C11, C15, C32, C43, C45 and C100–C106.
- [x] 5.4 release prep (`feature/release-prep`): version `2.0.0_1` (D4), landing page behind `APP_SWITCHED` (D5), `php artisan app:reset-tour` (tour once at the switch), runbook proposals for D1-D8, Datenschutz draft (D3). Needs Niels: TESTBERICHT C160-C165.
- [ ] 5.4 build, small PRs before the switch: merge `main` into `refactor/refactor` (conflicts today in `ERRORS.md` and `ScheduleEvent.php`, runbook D7); the first-run cards as a screen (text in `docs/announcement-draft.md`); redirect `/app/crafts` together with the craft idea copy.
- [ ] 5.4 the night sets `APP_SWITCHED=true` (runbook step 15) and runs `app:reset-tour` (step 13b). Registration still goes through the old tutorial (`RegisteredUserController`): decide if new accounts should skip it once the app is switched.
- [ ] Datenschutz: after Niels' review remove the `ENTWURF` marker and its test. The 30-day retention sentence is in (PR #52 merged); confirm the scheduler runs on production.
- [ ] 5.4 after the switch: delete `Schedule`, `WeekPlan`, `WeekReviewPage`, their views and `Tests\Support\LegacyScreens` with the old-screen tests (list in `docs/steps/5.4-prep.md`).
- [ ] 5.4 not tested: the migrations on MariaDB/MySQL and with a mixed group, a category link and a „Wichtig“ flood on real data; the runbook's `--ignore=tasks.project_id` in `app:rehearsal-compare`. Needs the production copy.

## Refactor: deadline flow (2026-11-26, `feature/deadline-flow`)
- [x] d-bis-wann: marking an undated task „Wichtig" offers „Bis wann?" (Heute · Morgen · Diese Woche, soft deadline, undo, once per task). Migration `add_deadline_asked_at_to_tasks_table` (additive). Notes in `docs/steps/deadline-flow.md`.
- [x] d-stage-soft: a stage's target date counts as the soft deadline of its open steps in the engine (derived, nothing written). No migration.
- [x] d-reset-pause: „Abschalten" by hand pauses a running work phase and gives the time back. No migration (JSON state).
- [ ] Open for Niels: TESTBERICHT C130 to C133 and the decisions at the end of `docs/steps/deadline-flow.md` (Sunday as „Diese Woche", the 14 s fade, a past stage date makes steps late).
- [ ] Later: a soft-slip rule for stage dates (a missed stage date keeps its steps late until the stage date is moved), and the Sunday review does not list stage dates.
- [ ] Later: the MCP `create_task` / `update_task` and the REST API do not offer „Bis wann?" when `is_important` is set (no screen to ask on); `deadline_asked_at` is not exposed.

## Api parity (2026-11-27, `feature/api-parity`)
- [x] Shared board order for the old entry points; audit of the new app against REST and MCP; closed gaps: crunch move and „Mehr Zeit“, project and group delete, task in or out of a bundle, stage position, board order and „Nach oben holen“, areas over MCP, `locale` and `nudge_times`. Notes: `docs/steps/api-parity.md`.
- [x] Purge: `app:purge-deleted` removes tasks deleted more than 30 days ago (daily 03:30).
- [ ] Api parity open for Niels: TESTBERICHT C140–C142, and the decisions in `docs/steps/api-parity.md` section 5 (tasks only in the purge, the Datenschutz sentence).
- [ ] Api gap, evening reset: no endpoint to open or close the reset or read its stage (`EveningReset`, `ResetStage`).
- [ ] Api gap, idea offer on the board („Anderer Vorschlag“ for free time, „Meins behalten“, undo): `FreeTimeIdeas` has no endpoint and the suggestion payload carries no idea.
- [ ] Api gap, week plan at occurrence level: this one / this and following / all, move one occurrence, bring a cancelled one back. REST and MCP edit whole blocks only; REST has no pauses and no week-plan blocks.
- [ ] Api gap, colour of a Termin: `color` is mirrored to `termin_color`, so a Termin cannot be set back to „Standard“ through the API, and `termin_color` is not in the payload. Needs a decision (a nullable `termin_color` field).
- [ ] Api gap, restore: `DELETE /tasks/{id}` and `delete_task` delete for good while the app keeps a deleted task 30 days. Decide together with a trash view (none yet).
- [ ] Api gap, small ones: the To-do session card, the Sunday review over REST, capture tokens (UI only).
- [ ] Purge, question: soft-deleted categories (`event_categories.deleted_at`) are not purged; forcing one sets `category_id` to null on its past events. Decide whether they go after 30 days too and what happens to the events.
- [ ] Purge: progress statistics that count finished tasks lose a deleted finished task after 30 days (it is gone for good). Fine as decided; mention it if numbers look lower after a month.
## Focus sessions without pomodoro, session plan, reasons, due soon (2026-12-16, `feature/focus-and-family`)
- [x] Built: settings switch, free timer, session plan with quick edits, reasons (blocked by / waiting / not today / too big / not needed), „Demnächst fällig“, REST + MCP. Notes: `docs/steps/focus-flex.md`.
- [ ] Niels: TESTBERICHT C210 to C215 (free mode on the phone, the plan in a real evening, the reasons, the open decisions 1–14 in the step notes).
- [ ] Decide: rename the category switch „Pomodoro-Sessions“ to „Arbeitszeit“ now that pomodoro is optional (decision 2).
- [ ] Below 1200 px the session card glides a few pixels after the card flight, because the plan below it moves the card up (decision 12). A fix needs the plan's height before the server answers.
- [ ] Status board artifact (`docs/STATUS.html`) not updated from this side session; the orchestrator updates it with the PR.
- [ ] Side finding of the flow review (not this step): after 1 + 180 captures the Inbox count on the board said 180 instead of 181. Check the count of a long Inbox.
- [ ] Side findings of the UI review (older steps, not this one): an overdue hard deadline reads „Bis heute wird es knapp“ / „muss heute“ in the suggestion and the crunch panel (should say overdue); the shell's error toast shows a check icon and always says „Prüf deine Verbindung“ also for a server error; the block preview „Heute im Block …“ lists start times that are already past; „Kleiner machen“ has a „shrink the view“ icon.
- [ ] Later, if wanted: drag and drop inside the session plan (today ↑ / ↓), and a history entry per sheet so the phone's back button closes „Demnächst fällig“ (shell-wide).
- [x] Bring a set-aside task back: row menu „Wieder vorschlagen“, `DELETE /api/tasks/{id}/set-aside`, MCP `set_aside_task clear`. No API or MCP gap known.

## Family: nothing-to-do and the nothing-to-do hub (2026-12-17, `feature/focus-and-family`)
- [x] Built: hub login next to Passport, accounts only via `hub_sub`, Konto card (Abmelden, connect / disconnect, Passwort festlegen), switcher in both layouts, logout via the hub, widgets deadlines / today / capture, emitters deadline / block with snapshots and loop protection, sink inbox with the thread, K4 „Erneut senden“. Notes: `docs/steps/family.md`.
- [ ] Orchestrator: commit `composer.json` / `composer.lock` with the published SDK (`nothing-to-do/hub-client:^0.2` from GitHub, not the local path).
- [ ] End-to-end run with the hub and the three other apps (hub `docs/family.md` §9, persona passes a–f).
- [x] Second step: sink `appointments` built 2026-12-17 (`docs/steps/family.md` › Termine aus dem Kalender); in the manifest. Was: (calendar events as read-only appointments in the week plan, counting against capacity); into the manifest only once built.
- [ ] `composer audit`: advisories in 20 existing packages (laravel/framework, symfony/*, guzzle, livewire, phpseclib, …), none from the SDK. Update them in their own change.
- [ ] Niels: decisions F1–F7 in `docs/steps/family.md`.

## Part 3 of the overnight run (paused 2026-12-17 ~00:42 at 84 % of the 5-hour limit)
- [x] Audits: `5fb1cf6` (npm + composer within ranges, audits clean; composer.lock uncommitted with the SDK).
- [x] End-to-end with the hub: `e832676`, `docs/steps/family.md` (passes b, c, d, widgets, reports). Hub left running as 4 processes behind the proxy on 8190 (+ hub queue worker); this app on 8101 with its queue worker.
- [x] Refactor leftovers (2.3.0_1): O17 top bar, 4.5 #11 „Wicht…“ tab and phone head, „Alle zeigen“ (4.5 #7), visible row Start (C192, Niels' call, own commit), first evening of an empty account (4.5 #14, Niels' call, own commit). O2, O8/O9 and O11 were already fixed on `feature/review-findings`. No API gap was cheap without a decision (lines 25, 142, 150, 151 above), so none was built.
- [ ] Niels: keep or revert the two commits that pre-empt his calls (row Start = C192, first evening = 4.5 #14); the hover icons over the title and the „Woche geht auf“ line (C192) stay open.
- [x] E2E pass (a) (register here, then connect) in the browser: passed 2026-12-17 (`docs/steps/family.md`).

## Part 4: persona review (2026-12-17, 2.4.0_1)
- [x] Ten review agents (R0 2×, R1 2×, R3 2×, R4 4×) and a fix verifier (R2); every finding with severity and state in `docs/steps/persona-review.md`. Fixed with tests in `PersonaReviewTest`.
- [x] Niels' decisions 1–8 (2026-12-17) built on `feature/persona-decisions` (2.6.0_1), see `docs/steps/persona-decisions.md`; 9 (prod `APP_NAME`) is Niels'.
- [ ] Open low points of the review for the next pass: back button closes sheets, × keeps drafts, the free line „Frei ab 06:00“ at night, counters (pile vs sheet vs search), the move menu of project steps, the „Wichtig“ strip after a session, week grid hint under the „+“, tab bar without „Projekte“ on the week pages, `day is not defined` in the console after leaving the week page, the 24:59 timer after „Zurück“ (to check).
- Local review setup (not in the repo): `APP_SWITCHED=true` and `APP_NAME=nothing-to-do` in this worktree's `.env`; review logins in the session's shared notes.

## Part 6: persona decisions (2026-12-17, 2.6.0_1, `feature/persona-decisions`, stacked on #61)
- [x] Sink `appointments`: colour, place, note, date-only end, offset-less times.
- [x] 6 Glossar, 8 Wartet auf, 4 Datum beim Erfassen, 1 Engpass ohne Fokuszeit, 2 Rückgängig nach Session beenden, 3 frei/15/20, 5 Nur Liste, 7 Erstlauf und Rundgänge.
- [ ] Niels: C227–C233; help-centre articles in the database still use the old words (admin).
- [x] Hub review items for the app sessions: honest „Verbunden“, widget links to the entry, widget deadlines in the app's words.

## Round 2: Niels' decisions (2026-12-18, 2.8.0_1, `feature/timezones`, stacked on #62)
- [x] 1 Zeitzonen-Hinweis für alte UTC-Konten, 2 IANA-Zone + Einstellung, 3 14 Tage, 4 Wochentag oder Datum, 5 Hilfe-Center-Wörter, 6 `done` im Hub (ab SDK 0.3), 44-px-Tap-Ziele.
- [x] 7 SDK 0.3 + Back-Channel-Logout (`hub.session` vor `auth`, API-/MCP-Tokens bleiben).
- [ ] Nach dem Deploy: im Hub bei nothing-to-do „Aktualisieren“ (Manifest mit `backchannel_logout_uri`).
- [ ] Niels: C238–C244; Hilfe-Center-Artikel beschreiben noch die alte App (Inhalt neu schreiben vor dem Release); Tagesleiste der Woche bei 390 px (9 Ziele, 396 px).
- [ ] Lokal unter Windows: `PushDoctorTest` (4 Tests) scheitert seit d7cf990 („Unable to create the key“, `VAPID::createVapidKeys()` braucht eine OpenSSL-Config); CI unter Linux grün.

## Open questions for Niels
- `main` merged into `refactor/refactor` on 2026-11-16 (`feature/merge-main`): all 21 newer migrations are in; main's features for Projekte, Gruppen, Agenda, Notfallmodus and Vorbereiten were dropped, their tables stay and the data export still reads them. Open from it:
  - The Datenschutz page (`legal/datenschutz.blade.php`) still describes the class Agenda and Projekte. Legal text, so Niels decides what it says after the switch.
  - Prod categories linked to a project, group or Agenda entry: **decided 2026-11-27 (D1, "suggest")**. A project/group link makes the block suggest that project's or group's next steps (built in `feature/board-followups`, `docs/steps/5.4-category-links.md`); Agenda links become a text link at migrate (migration `2026_11_27_000001`, nothing deleted). Still open there: the REST API/MCP cannot set the new links (`api-parity`), and pinned tasks (`task_source = tasks`) are not used by the new engine.
  - The Datenschutz page (`legal/datenschutz.blade.php`): a draft for the new app is in `feature/release-prep`, waiting for Niels' review (C160, C161).
  - Prod categories linked to a project, group or Agenda entry (`task_source` project / group / agenda_entry / agenda_generic) now show no link and fall back to the normal suggestion. Decide in 5.4 whether to clear them or turn them into a text link (runbook decision D1). Since 4.3 projects and groups are back, so a project/group link could become "suggest this project's next steps in this block".
  - `main` (prod) also has `phpseclib/phpseclib` 4.0.1 (CPU-exhaustion advisory, pulled in by Passport). Fixed here (4.0.3); prod needs the same patch update as a hotfix.
- Version number: done in `feature/release-prep` (`2.0.0_1`, `docs/VERSIONING.md`).
- The security hotfix for the live app (#7, Laravel TokenGuard advisory, Livewire XSS) is merged into `main`; deploy it to prod if not done yet.
- Answered 2026-11-09: move to **Tailwind 4** at the start of 2.1 (Niels: "Yes laravel 4 is fine", meaning Tailwind 4). Done in 2.1 (`feature/theme-tokens`); every old view was migrated by the upgrade tool and still builds and renders.
- Answered 2026-11-08: "status" in step 1.1 is dropped (nobody knew what it meant; `list` + `is_completed` cover it). Instead, step 1.4 adds a soft-deadline slip counter (G2), and the crunch decision "drop" moves a task to Later instead of deleting it.
- Answered 2026-11-06: no work suggestions outside pomodoro blocks; long break after every fourth session, counted per day.

## Review findings pass (feature/review-findings, 2026-12-01)
- [x] Open lists O1 to O20 (3.6) and 1 to 28 (4.5) worked off; every item is fixed, decided or listed in `docs/steps/3.6-review.md` and `docs/steps/4.5-review.md`. Round 4 of 4.5 ran (B141, B142).
- [ ] Niels: TESTBERICHT C190 to C192 (calm after Fertig at battery Leer, areas page, the three round 4 points that are his call).
- [ ] Still open: ~~O17 (layout at about 1037 px)~~ fixed on `feature/focus-and-family`, ~~4.5 #14 (first run of an empty account)~~ recommendation built (Niels decides), ~~„Alle zeigen“ for lists over 40 items~~ built, ~~the dock label „Wicht…“~~ fixed, a „Woche geht auf“ line, ~~a visible Play on every desktop row~~ built (own commit, C192 decides).

## Known issues carried over
- ~~`lang/` ... validation messages are still English~~ Done in the shell since phase 2 (locale `de`, `lang/de/validation.php`); in 5.1 the locale is per user and `LangParityTest` keeps `de` and `en` in step.
