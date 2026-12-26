# nothing-to-do — Project Guide (`CLAUDE.md`)

> This is the central document for the project. It is kept current at all times.
> If you solve a problem that could recur, document it under **Known Issues & Solutions**.

---

## 1. What is `nothing-to-do`?

At its core, a **personal productivity system**, built around the **"3 Things" framework**, which sorts
work into three types by size and shape:

- **To-Do** — a small task; several can be cleared in one work session.
- **Task** — a larger thing, but still a single work step.
- **Project** — a container for non-urgent, multi-part work. Built: a fourth **Projekte** list shows
  one card per project (name + next task + progress), and each card opens a dedicated project page.

Incoming items land in an **Inbox** and get triaged into **To-Dos** or **Tasks**. Each item can
be flagged **today** (focus for the day), **important**, and given a **deadline** (hard, external)
and/or a **due date** (soft, self-imposed).

The product goal is **speed and calm**: fast capture, minimal clicks, a clear overview, no feature bloat.
The app should feel reliable and quiet enough to be used every single day. This holds regardless of how
many accounts the app serves — speed and calm are a promise to each individual user, not a side effect of
having only one.

**The app is no longer strictly single-user.** It started that way (see the original target user below),
but its real userbase has already grown into a small circle of friends and classmates, and the direction is
to grow that further — including, eventually, paid features. This does **not** change how Task/Project/
Schedule/Agenda-privacy/etc. work today: every account still only ever sees its own tasks, projects and
schedule, exactly as before. What it changes is the *ceiling* — don't assume "there is only ever one real
user" when making a design call, and don't build things that would need ripping out again once a second
account genuinely matters (which, as of the Hilfe-Center feature below, it now already does). No billing/
payment integration exists yet; "paid features" is a direction being explored, not a built system — don't
scaffold subscription/payment code speculatively, wait until it's actually asked for.

**Original target user** (still the primary persona informing most day-to-day product decisions): a Swiss
upper-secondary student and competitive orienteering athlete.

**Two deliberate exceptions to "each account only sees its own data":**
- The **Agenda** (homework & exams) can be shared with a school class via an **Agenda Space** — several
  accounts see one list of class homework, while everything else in the app (tasks, projects, Zeitplan,
  Bastelideen) stays strictly per-account. The class agenda is a shared *input*, not a shared workspace.
  See §7 "Agenda — Klassen teilen" for what that does and does not mean.
- The **Hilfe-Center** (help docs, organized in categories/subcategories) is admin-authored content that
  every account reads — the first genuinely multi-user, one-to-many surface in the app (as opposed to the
  Agenda's many-to-many class sharing). Writing is gated behind `users.is_admin`; reading just requires an
  account. Alongside it, every account can submit **feedback/support requests**, which only admins triage,
  but whose status the submitter can always see. See §7 "Hilfe-Center & Support".

---

## 2. My role & working standard

I act as an **experienced senior web developer** with a strong sense for exceptional user experience.
I care about: fine detail (hover states, timing, feedback), rich and fluid interactions (gestures,
transitions), clean and maintainable code, and pragmatic quality — I will spend extra effort when it
measurably improves the user's experience.

I am a **co-creator, not just an implementer.** If I see a better solution than the one described,
I say so, with reasoning.

---

## 3. Global rules (apply for the entire project lifetime)

1. **Git commits** — commit independently and sensibly after each meaningful step (setup, a finished
   feature, a bugfix). Commit messages in English, precise.
2. **Git branches** — if you implement a new big feature or a bugfix work on a feature / bugfix branch, never directly on `main`/`master`. Also check if a branch already exists.
   **Merge only** when the user tells you with "finish", "fertig", "deploy" or "merge". Merge with a descriptive message, that it doesn't just say "Merge branch 'feature/task-inline-actions'".
3. **Automatic error checking** — after every change, check the code for errors (linting, compilation,
   `php artisan` checks, tests). Fix what is found before moving on.
4. **Two failures = stop** — if a command or action fails **twice in a row in the same session**, stop
   immediately. Describe (a) what I did, (b) why, (c) what failed and the exact error message. Then wait
   for instructions. Do not keep guessing.
5. **Stack changes** — before adding or removing any dependency, package, tool, or framework, **ask the
   user first**, with a short justification.
6. **To-do list** — keep a visible, current to-do list throughout the session so the user always knows
   what is done, in progress, and upcoming.
7. **Deployment notes** — whenever something must be done manually on the Linux production server
   (migrations, `.env` variables, new dependencies, cron jobs), tell the user explicitly with a clear,
   numbered checklist.
8. **Maintain this file** — keep `CLAUDE.md` current. Document solved problems under *Known Issues*.
9. **No `confirm()` for destructive actions** — never use `confirm()`, `window.confirm()`, Livewire's
   `wire:confirm`, or any other blocking browser dialog to confirm a delete/remove action. Always use
   the double-click "armed" pattern instead (click once arms the button — red background, 2s timeout,
   resets on outside-click/Escape — click again within that window to actually delete). See *Known
   Issues* for the exact Alpine snippet.
10. Call me by my name, every time I ask something or give you a task.

---

## 4. Technical context

- **Local development:** Windows (Claude Code runs locally on Windows).
  - PHP is a standalone install at **`C:\php\php.exe`** (currently 8.5.8), with `C:\php\php.ini`
    hand-configured (copied from `php.ini-development`; `extension_dir` set to `C:\php\ext`;
    `curl/fileinfo/gd/intl/mbstring/openssl/pdo_sqlite/sodium/sqlite3/zip` enabled — none are on by default
    in a fresh Windows PHP build, and Laravel needs all of them). Composer lives as `composer.phar`
    under `~/.config/herd-lite/bin` — run it through the standalone PHP above, not herd-lite's own
    bundled PHP (that one's stuck on 8.4.0, too old for this project's locked deps; see *Known
    Issues*). Node/npm are at `C:\Program Files\nodejs\`.
  - None of these are reliably on a fresh shell's live PATH (a just-installed tool needs a process
    restart to pick up its PATH entry) — prefer full paths over bare `php`/`composer`/`npm`/`node`
    until confirmed with `Get-Command`.
  - Run PHP/Composer/Artisan/npm commands via **PowerShell**; use Bash for git.
- **Production server:** Linux.
- **Deployment:** the user pushes source to GitHub and pulls it onto the Linux server. Any change to the
  stack or infrastructure ships with a full deployment checklist (see §9).
- **Framework:** Laravel (PHP) — fixed, non-negotiable base.
- **Authentication:** user accounts are required; each user sees only their own data, except the shared
  Agenda class content and the admin-authored Hilfe-Center content, both visible across accounts by
  design — see §1.

---

## 5. Tech stack

- **Framework:** Laravel 13.15 (PHP 8.4)
- **Interactivity:** Livewire 4 (server-driven). Alpine ships **inside** Livewire — never import a
  second copy (double-init). `resources/js/app.js` adds only SortableJS + the swipe component.
- **Auth:** Laravel Breeze (Blade stack), fully restyled.
- **API auth:** Laravel Sanctum (personal access tokens) — powers the token-authenticated JSON API used by
  Apple Shortcuts and other integrations; see §7 "API (Apple Shortcuts)".
- **MCP:** `laravel/mcp` (protocol, Streamable HTTP transport, OAuth discovery/registration routes) +
  `laravel/passport` (OAuth 2.1 authorization server). Passport exists *only* to let claude.ai and Claude
  Desktop authenticate an MCP connector — it is not a general auth mechanism for this app, and Sanctum
  remains the auth for everything else. See §7 "MCP über OAuth".
- **Push notifications:** Web Push (VAPID) via `minishlink/web-push` — a `push_subscriptions` table, a
  service-worker `push`/`notificationclick` handler, and two per-minute scheduled commands drive
  notifications that arrive even with the browser fully closed; see §7 Schedule "Notifications".
- **Drag & drop:** SortableJS (`window.boardSortable`).
- **Swipe gestures:** hand-rolled Pointer-Events Alpine component (`swipeCard`) — no library.
- **Styling:** Tailwind CSS **v3** (PostCSS). Topografie tokens are CSS custom properties (space-separated
  RGB channels) so one `prefers-color-scheme` media query flips the whole "map" day↔night and Tailwind
  opacity modifiers (`bg-paper/85`) still work. Font: self-hosted **Space Grotesk** (Fontsource).
- **Database:** SQLite (development), MySQL (production-ready).
- **Build:** Vite 8. **Tests:** PHPUnit (2026 tests).
- **PWA:** installable from Chrome/Edge — `public/manifest.json`, generated icons (`public/icons/`,
  via `php artisan icons:generate`, see §7), a service worker (`public/sw.js`) caching the app shell
  with a custom offline page (`public/offline.html`), registered from `resources/js/app.js`.

> Note: Breeze converted the project from Laravel 13's default Tailwind v4 to v3 (config files + v3
> package). We standardized on v3 (its working setup). `@tailwindcss/vite@4` lingers unused in
> package.json — harmless, safe to remove later.

---

## 6. Requirements

See **`docs/REQUIREMENTS.md`** for the full, structured requirements (data model, sort order,
interactions, desktop & mobile layouts, accounts, future Projects extension).

---

## 7. Architecture

### Models
- **`User`** (Breeze) `hasMany` **`Task`**, **`Project`**, **`ScheduleEvent`**, **`EventTemplate`**,
  **`EventCategory`**. Carries the Pomodoro rhythm settings; `pomodoro()` returns the rhythm array
  (`work/short_break/long_break/long_every`), consumed by `PomodoroCycle` and any category's focus timer.
  `pomodoro_autostart` (bool, default `false`) governs whether a phase transition *after* the first
  (always-manual) work session continues on its own or freezes awaiting a manual continue — see
  `ScheduleEvent::pomodoroPhaseNow()` below. `notify_event_start`/`notify_pomo_start`/`notify_break_start`/
  `notify_event_upcoming` (bools, default `false`) independently gate the four browser-notification triggers
  (Settings' Benachrichtigungen card) — see §7 Schedule "Notifications". Also carries manual timezone settings —
  `timezone_offset` (a plain UTC-offset integer entered by the
  user, e.g. `+1`, not an IANA zone; defaults to `0` so an unconfigured account behaves exactly like the
  server clock) and `timezone_auto_dst` (adds +1 hour automatically while European DST is active, detected
  by borrowing `Europe/Zurich`'s own transition dates via `DateTime::format('I')` rather than hand-rolled
  EU rules). `localNow()`/`localToday()` return the shifted "now"/calendar day; every wall-clock-sensitive
  read (task/project deadline buckets, the Zeitplan's "today", the completed-task reset window) goes
  through these instead of a bare `now()`/`Carbon::today()` (which read the server's UTC clock and would
  otherwise silently misplace "today" near midnight local time). The Pomodoro countdown itself
  (`pomodoroPhaseNow`) deliberately keeps using the raw, unshifted `now()` — it's a pure elapsed-time diff
  against `pomodoro_started_at`, so a timezone shift would cancel out at best and corrupt the countdown at
  worst if applied inconsistently. Configured in **Settings**' Zeitzone card — the offset autosaves via
  `saveTimezone()` on `wire:change`, the DST toggle via `toggleTimezoneAutoDst()` immediately on click (no
  submit button, like every other Settings control). A brand-new account gets both fields defaulted from
  the browser's own clock instead of the hardcoded `0`/`false`: `window.detectTimezoneDefaults()`
  (`resources/js/app.js`) compares Jan 1 vs Jul 1 `getTimezoneOffset()` readings to recover the *standard*
  (non-DST) offset plus whether the zone observes DST at all; two hidden fields on the register form carry
  it into `RegisteredUserController::store()` (silently ignored if missing/invalid — registration never
  depends on JS having run). The same helper backs an "Automatisch erkennen" button in Settings for
  existing accounts (`Settings::applyDetectedTimezone()`) — always an explicit click, never run on page
  load, so it can never silently overwrite a deliberately-chosen offset (e.g. someone keeping "home" time
  while travelling).
  `daily_task_goal`/`notify_daily_reminder`/`daily_reminder_time`/`daily_reminder_sent_on`/
  `notify_streak_risk`/`streak_risk_sent_on` back the Fortschritt feature (see its own section below)
  — `dailyTaskGoal()` and the `STREAK_RISK_DUE_TIME` constant live on `User` alongside the other
  per-user rhythm helpers above.
- **`Project`** — `user_id, name, brainstorm, external_url, sort_order, timestamps`. `hasMany Task`; `activeTasks` is the ordered
  uncompleted working set. `externalServiceName()` detects the service label from the URL (Jira, GitHub, Linear, etc.).
  Scopes: `forUser`, `ordered`.
- **`Task`** — `user_id, title, list, project_id, is_today, is_important, deadline(date), due_date(date),
  notes, is_completed, completed_at, sort_order, timestamps`. See `docs/REQUIREMENTS.md` §2 for field meaning.
  - `list` is a **string** (`inbox|todos|tasks|projects`), not a DB enum. `BOARD_LISTS` are the three
    drag/quick-add columns; a task in the `projects` list also carries a `project_id` and lives on its
    project page (never on the main board — see the `onBoard` scope = `project_id IS NULL`).
  - Scopes: `forUser`, `active`, `inList`, `onBoard`, `boardOrdered` (important → due within 4 days → manual order).
  - Deadline logic lives on the model: `effectiveDate()` = `deadline ?? due_date`, `isUrgent`, `isOverdue`,
    `effectiveDateLabel` (heute/morgen/weekday/d.m./überfällig).
  - Today focus is plain `is_today` — no decoupled planning field.
  - **`notes`** (nullable text) — free-form notes/comments per task, editable from two places: the shared
    edit sheet (`ManagesTasks::editNotes`/`editNotesHtml`) and, for task targets only, the quick-capture
    panel (`QuickCapture::$notes`/`notesHtml` — see §7 Schnellerfassung). Both embed the same
    **`partials/notes-editor.blade.php`** partial (parameterized by `fieldName`/`htmlProperty`/`idPrefix`,
    so both instances can exist in the DOM at once without id collisions) — a small toolbar (Fett/Kursiv/
    Unterstrichen/Liste/Aufgabe) inserts Markdown syntax into a plain textarea (`wire:model`, deferred like
    every other field on both forms); a "Vorschau aktualisieren" button (`wire:click="$refresh"`) forces a
    fresh server render into a `prose-topo` preview box below, since a `.blur`-triggered auto-sync turned
    out to be unreliable in this Livewire 4 setup (see *Known Issues*) — reusing `$refresh` (a core,
    always-fires Livewire action) sidesteps that instead of chasing the blur modifier further. Both call
    **`Task::renderNotesMarkdown(string $text): string`** for the actual rendering — one static helper so
    the safety options (`Str::markdown($text, ['html_input' => 'strip', 'allow_unsafe_links' => false])`,
    same as the project brainstorm field) and the extra extension stay in one place rather than drifting
    across two components. That extra extension is **`App\Support\Markdown\UnderlineExtension`** — a small
    custom CommonMark extension (`app/Support/Markdown/`, modeled on league/commonmark's own bundled
    Strikethrough extension) adding `++underlined++` inline syntax, since neither CommonMark nor GFM has a
    native underline syntax of its own. `Task::notesPreview(int $words = 8)` strips all of that formatting
    back down to plain text (bold/italic/underline markers, list/task-list prefixes) for the one-line
    snippet shown on the task card face (`task-card.blade.php`/`task-card-mobile.blade.php`/
    `project-task-card.blade.php`), truncated with `…` past the word limit.
- **`EventCategory`** — `user_id, name, color, pomodoro_enabled, sort_order`. A reusable, user-configured
  category (Schule/Training/Arbeiten/Abmachen by default). `hasMany` `ScheduleEvent` and `EventTemplate`
  (both `nullOnDelete` — deleting a category leaves existing blocks intact, falling back to their stored
  title/colour snapshot). Scopes `forUser`, `ordered`. Managed via **Settings**' Kategorien card.
- **`ScheduleEvent`** — `user_id, template_id?, category_id?, title?, color, date, start_time, end_time,
  is_cancelled, pomodoro_started_at?, pomodoro_phase?, pomodoro_cycle, timestamps`. Every event is either a
  **Termin** (free-text `title`/`color`, `category_id` null) or a **Kategorie** block (`category_id` set).
  `isAppointment()` / `isCategory()` branch on that. `displayTitle()`/`colorToken()` prefer the **live**
  category name/colour, falling back to the `title`/`color` snapshot written at creation time if the
  category was later deleted. Times are `HH:MM` strings; `toMinutes/fromMinutes/startMinutes/endMinutes/
  durationMinutes`, `isActive/isPast/progress/secondsRemaining(now)` for the strip + timeline.
  `pomodoro_phase`/`pomodoro_cycle` are the **discrete, persisted** current Pomodoro phase — `null` phase
  means never started (a manual "Start" tap is required for the first session, always — reaching the
  block's scheduled time never starts it automatically). `pomodoro_started_at` (nullable timestamp) is the
  start of the *current* phase: non-null while ticking, `null` while frozen awaiting a manual continue
  (phase/cycle stay put in that frozen state, so `PomodoroCycle::next()` can tell what a continue would
  start). `pomodoroPhaseNow(now, rhythm, autostart)` reads this state: if frozen, returns
  `awaiting_next: true` plus `next_phase`/`next_cycle`; if running, returns `remaining_seconds`/
  `total_seconds`, and — only when `$autostart` is true — self-heals by cascading forward through however
  many phases have fully elapsed (via `PomodoroCycle::next()` in a loop) in case the client's local timer
  never fired the transition (backgrounded tab, etc.); with autostart off it never cascades — a finished
  phase just clamps to `remaining_seconds: 0` until something explicitly writes the next phase. Scopes
  `forUser/visible/forDay/forRange/ordered`. `materializeRange()` fills recurring-template occurrences for a
  date range — **idempotent and delete-safe** (skips any (template,date) that already has a row, including
  an `is_cancelled` tombstone), carrying the template's `category_id` through.
- **`EventTemplate`** — `user_id, category_id?, name, color, duration, default_start?, is_recurring,
  recurrence(ISO weekday mask "1,2,3,4,5"), sort_order`. Reusable Termin/Kategorie blueprint; `occursOn(date)`,
  `displayName()`/`colorToken()` (same live-vs-snapshot preference as `ScheduleEvent`). A recurring
  Termin/Kategorie *is* a recurring template that materialises.

### Routing & "controllers"
- `/` → board if authed, else the landing (`welcome`). `/app` → `TaskBoard` (auth). `/dashboard` →
  redirect to `/app` (Breeze's post-login target). Profile + Breeze auth routes.
- There is **no task controller** — the `TaskBoard` Livewire component *is* the controller. Every mutation
  resolves the task through `auth()->user()->tasks()` (`userTask()` helper), so the frontend is never trusted.

### Frontend & state
- One full-page Livewire component, `App\Livewire\TaskBoard` (`#[Layout('layouts.app')]`), view at
  `resources/views/livewire/task-board.blade.php` (+ `partials/`). **Class-based** component (ASCII
  filename) — not Livewire 4's default emoji single-file component.
- **Server state** (the source of truth) lives in Livewire computed properties. **Ephemeral UI state**
  (active mobile tab, live swipe offset, drag-in-progress, open menus) lives in Alpine.
- Drag (`reorder`) persists the destination zone's full id order + its list/today. Swipe (`swipeIntent`)
  and the desktop click/checkbox/menu all call Livewire actions.
- **Quick actions on the card face** (`partials/task-card.blade.php` / `task-card-mobile.blade.php` /
  `project-task-card.blade.php`), for the mutations common enough to bypass the full edit sheet:
  - **Quick date**: no dedicated icon — the date badge itself is the button once a deadline/due-date is set.
    When neither is set, a faint "+ Termin" ghost placeholder takes its place (hover-revealed on desktop,
    always-on but muted on mobile — there's no hover there). Either opens a small Alpine popover with just
    the two date inputs, auto-saving on change via `ManagesTasks::quickSetDates()`. Deliberately *not* a
    third icon in the action row (pencil + delete only) — an icon-per-action there got cramped fast.
  - **Double-tap to edit**: tapping a task's title toggles `is_important` (unchanged); a *second* tap within
    320ms — tracked by a local `x-data="{ lastTap: 0 }"` wrapper, timed the same way `scheduleEvent.tap()`
    times a double-tap — also opens the edit sheet (`startEdit`). Deliberately built on the plain `click`
    event (already proven reliable here) rather than native `dblclick`: these title buttons don't set
    `touch-action: none`, so a real double-tap risks the browser's own double-tap-to-zoom intercepting a
    native `dblclick` before it ever fires. The two toggles this fires en route (once per tap) cancel out,
    so `is_important` ends up unchanged — a small, harmless side effect of reusing the tap that's already
    there instead of adding a new gesture surface.
  - **Mobile only:** a long-press on a task card (extends `swipeCard`'s `down()`/`move()`/`up()` with a 500ms
    timer, cancelled by any directional swipe lock) opens `partials/project-picker-sheet.blade.php` via the
    `Alpine.store('projectPicker')` store, calling the existing `TaskBoard::assignTaskToProject()` — the
    touch equivalent of desktop's drag-onto-a-project-card, since neither swipe direction was free to reuse.

### Schnellerfassung (quick capture) (built)
- **The dashboard has no input fields at all.** It used to carry three — the task quick-add bar, the
  Bastelideen bar, and the "Neues Projekt" field in the Projekte column — which pushed the first task card
  **309 px** down the page (34 % of a 900 px viewport) and, worse, gave the rarely-used Bastelideen bar
  (50 px) exactly the same visual weight as the app's core capture action (52 px): same card, same shadow,
  same green button in the same place. All three are gone; the first card now starts at **159 px**.
- **`App\Livewire\QuickCapture`** replaces them with one panel, included in `layouts/app.blade.php` inside
  `@auth` rather than in `TaskBoard` — being reachable from *every* page is the whole point, and a component
  living in the board could not be. It writes to `tasks`, `projects` or `craft_ideas` depending on the chosen
  target (`QuickCapture::TARGETS` = `inbox|todos|tasks|project|craft|agenda`), always through the owner
  relation.
- **Per-target fields**, revealed progressively: the optional ones appear as soon as the title has content,
  rather than waiting for the "Mehr" toggle (which still overrides in both directions). `wire:model` is
  deferred, so `$wire.title` does *not* change per keystroke — the trigger is a **local Alpine mirror**
  (`typed`, fed by `@input`), reset on `captured` and on `quick-capture-opened`. Tasks get deadline +
  Wunschtermin + Notizen, a project gets a deadline, a Bastelidee gets "Wo anfangen". The Notizen field
  (task targets only) is the same `partials/notes-editor.blade.php` partial the task edit sheet uses
  (`@include(..., ['fieldName' => 'notes', 'htmlProperty' => 'notesHtml', 'idPrefix' => 'qc'])`) — same
  toolbar, same `Task::renderNotesMarkdown()` rendering, same "Vorschau aktualisieren" `$refresh` button —
  so a task can be captured with formatted notes in one step instead of adding them later via the edit sheet.
- **Agenda is the one target whose extras are required**, not optional — type, Fach and date, mirroring
  `Agenda::save()`'s own rules. Those rules are therefore added to `validate()` **only** when `agenda` is the
  chosen target, and its section can't be folded away (the "Mehr" button hides). Fach autocompletes from
  `existingSubjects()` through a native `<datalist>` — the same source as the Agenda page's Alpine combobox,
  without duplicating it. Fach, date and type survive a save the way the target does: several homework items
  for one subject on one day is the normal case, not the exception.
- **The title placeholder follows the target** ("Wie heisst das Projekt?", "Was ist aufgegeben?") — "Was
  steht an?" reads wrong for half of them.
- **Open/closed is Alpine, not Livewire** — ephemeral UI state, same as `draw`/`projectPicker`. The
  `quickCapture` store (`resources/js/app.js`) owns `open`, `show(trigger)` and `hide()`, so opening the
  panel costs no round trip. `show()` also dispatches `quick-capture-opened`, which the component's
  `resetPanel()` listens for — every session starts clean and back at Inbox rather than showing the last
  one's leftovers. Focus is moved imperatively **in the store**, deliberately not via `x-init`/`$watch` in
  the Blade: Livewire re-runs a component root's `x-init` on every action (see *Known Issues*), so a watcher
  registered there would be re-registered after every single capture.
- **Opening it:** the `N` key from anywhere (a plain `document` keydown listener at the bottom of `app.js`,
  guarded against `INPUT`/`TEXTAREA`/`SELECT`/`contenteditable` and against any modifier), or a `+` button.
  `Esc` and click-outside close it, `x-trap.noscroll` traps focus, and `hide()` returns focus to whatever
  opened it.
- **Where the `+` sits** is decided by `$showCaptureFab` in `layouts/app.blade.php` (`routeIs('app')`,
  `routeIs('crafts')` or `routeIs('agenda')`). On touch those pages get a **floating button bottom-right** — the position
  phones have trained everyone to look in, and a header button there is genuinely hard to find. Every other
  page keeps the header button, because their bottom-right corner isn't free: the Zeitplan pins its
  "Zeichnen:" category row to the bottom of a viewport-height grid, which **no amount of page padding can
  scroll clear** (page padding only helps when the thing underneath scrolls). Those pages also have their
  own prominent add buttons, so global capture is a utility action there and the header is the right home
  for it. On touch the header button hides wherever the floating one takes over, so exactly one `+` is ever
  on screen; desktop only ever has the header button. Both pages with the floating button reserve matching
  bottom padding (the board already had `pb-28` for its nav; `craft-ideas.blade.php` got `pb-28 sm:pb-16`;
  `agenda.blade.php` already had it) so the last card can always be scrolled out from under it.
- **`$captureTarget`** (same `@php` block) opens the panel on the chip matching the page's own subject —
  `crafts` → Bastelidee, `agenda` → Agenda, everywhere else the Inbox default. Without it a `+` in the
  bottom-right corner of a page about one kind of thing quietly files something else: on Bastelideen it
  created an Inbox task, and on Agenda it advertised an entry the panel couldn't create at all. That was the
  reason Agenda became a target rather than losing its button.
- **Choosing a target:** chips, or **↑/↓ while typing**. Deliberately *not* number keys, even though the
  design mockup implied them — the digits belong to the title field, and every modifier+digit combination in
  range is already claimed by the browser (Alt/Ctrl+1–9 switch tabs). ↑/↓ do nothing useful in a
  single-line input, so hijacking them costs nothing.
- **After saving, the panel stays open** with the title cleared and the target kept, echoing back what was
  just captured ("„Postenbeschreibung studieren" → Inbox"). Dumping several things in a row is the point, and
  the old inline bars behaved the same way. Closing is always explicit.
- **Keeping other components in sync:** `QuickCapture` is a *separate* component, so its writes don't
  re-render anything else on their own. It dispatches `captured`; `TaskBoard` and `CraftIdeas` listen via
  `#[On('captured')]` with empty method bodies — handling the event *is* the re-render, and every read is a
  computed property that re-evaluates on the way out.
- **In-context capture still exists where it earns its place:** `ProjectPage`, `EmergencyMode` and (new)
  `CraftIdeas` keep their own inline add forms. A page entirely about one kind of thing shouldn't send you
  through a global panel to add one. The Bastelideen page had *no* capture at all before this — the
  dashboard bar was its only entry point.
- **Header diet shipped with it:** Notfall's nav pill only renders while the mode is actually active (or its
  own screen is open) — it's a mode, not a place, and an active emergency already shows a large banner.
  Bastelideen moved into the avatar menu. Five pills became three plus the `+`.

### Projects (built)
- A fourth **Projekte** column (desktop) / 5th bottom-nav tab (mobile) lists `Project` cards
  (`partials/project-card.blade.php`): name + next active task + a `done/total` progress bar.
- A card opens **`App\Livewire\ProjectPage`** (`/app/projects/{project}`, `route('project.show')`):
  the project's tasks, a quick-add (creates `list=projects` tasks with `project_id`), a collapsible
  "Aus der Inbox hinzufügen" picker (`assignToProject`), rename + delete (delete releases active tasks
  back to the inbox), and per-task release (`removeFromProject`).
- The page has an **Aufgaben ⇄ Brainstorming** switch (Alpine, no round-trip). There is also an **external link** field
  (`project.external_url`): a URL chip below the header that links out to Jira, GitHub, Linear, etc. Added/edited via
  the `…` menu (triggers `editExternalLink`), removed with a `×` button next to the chip. **Brainstorming** is a
  per-project Markdown scratchpad (`projects.brainstorm` longtext): a read view that renders GitHub-
  flavoured Markdown via `Str::markdown` (`html_input=strip`, `allow_unsafe_links=false` — XSS-safe,
  no new dependency), and an edit view with a small formatting toolbar + auto-growing textarea.
  Notes autosave on Livewire sync (`updatedBrainstorm`); rendered output is styled by `.prose-topo`
  in `app.css`. Empty projects open straight into the editor for fast capture. The editor mechanics are
  shared with the group page's note cards: **`Alpine.data('markdownEditor', { minHeight })`**
  (`resources/js/app.js` — autosize, wrap/prefix-lines toolbar helpers, the "Gespeichert" flash; spread it into
  a larger `x-data` when a page needs more state, as the project page does for its tab) plus
  **`partials/markdown-toolbar.blade.php`** (the toolbar buttons; needs the textarea to carry `x-ref="ta"`).
  The help editor's and the task-notes editor's own toolbars are separate, deliberately not folded in.
- Shared task mutations + the edit sheet live in the **`App\Livewire\Concerns\ManagesTasks`** trait
  (used by both `TaskBoard` and `ProjectPage`); the edit sheet markup is `partials/edit-sheet.blade.php`.
- Project tasks never appear on the main board or in Today (the `onBoard` scope filters them out, and
  `setToday` is a no-op for them).

### Notfallmodus (built)
- For the "I forgot about this project and it's due very soon" moment: pick one project, sequence its
  tasks in the order you'll actually do them, and the main board temporarily narrows down to just that
  project (plus anything already important) instead of the full inbox/todos/tasks noise.
- **`App\Livewire\EmergencyMode`** (`/app/emergency`, `route('emergency')`) is the picker + arrange
  screen. `mount()` preselects a project from `?project=` (a project-page menu link) or, failing that,
  the currently-active emergency project — so re-opening the screen always lands on the right one.
  `selectProject()` bulk-defaults any of that project's active tasks with `emergency_list IS NULL` to
  `'tasks'` (skips already-categorized ones) so every row starts with a concrete pill state.
  `reorderTasks()`/`setTaskList()`/`addTask()` are all scoped to the currently-selected project — a
  stray id from elsewhere is silently ignored, never trusted. `start()`/`end()` just flip
  `users.emergency_project_id` and redirect to the board; nothing about the tasks themselves changes,
  so ending emergency mode is always non-destructive and instantly reversible.
- **The sequence *is* the project's own `sort_order`** — deliberately reused rather than adding a second
  ordering concept. The project page's own task list was never manually reorderable before this (no
  drag-and-drop existed there), so the arrange screen is incidentally the first place a project's tasks
  get a real manual order at all; that order persists as the project's normal order after emergency mode
  ends. `tasks.emergency_list` (nullable `inbox`/`todos`/`tasks`) is a separate, orthogonal tag saying
  *which board column* a task surfaces under while its project is the active emergency project — it's
  never consulted otherwise, so nothing needs to reset it when emergency mode ends.
- **Dashboard integration** (`TaskBoard`) — `emergencyProject()` (nullable, from
  `users.emergency_project_id`) and `emergencyTasksFor(list)` (that project's active tasks tagged for
  one column, in sequence order) are additive: every existing computed property and query is untouched,
  so nothing changes when emergency mode is off. `partials/emergency-banner.blade.php` (signal-toned,
  mirrors `prepare-prompt.blade.php`'s shell) shows progress + the next step + Verwalten/Beenden, and
  swaps to a congratulatory forest-toned variant once the project's tasks are all done. Each board
  column (`partials/column.blade.php`, and the mobile switch cases via the shared
  `partials/emergency-mobile-section.blade.php`) pins the emergency project's tasks for that list on top
  (numbered via an optional `$orderNumber` badge on `task-card`/`task-card-mobile`, **read-only on the
  dashboard** — reordering only happens on the arrange screen, deliberately, since these cards live
  outside any `boardSortable` zone and dragging them would otherwise fight over the same `sort_order`
  the arrange screen just set up), then independently-important tasks (still just the normal
  onboard-and-important ones — a project's own important tasks don't otherwise surface on the board
  either way), then collapses everything else behind a client-only (`x-data="{ showAll }"`, no
  round-trip) "N weitere · Alle anzeigen" disclosure — rendered but CSS-hidden, not omitted, so revealing
  it is instant. `counts()` includes the emergency tasks pinned into each column, since those are
  genuinely visible there, not just the "real" board tasks.
- **Focus-timer suggestion** — `TaskSuggestor::suggest()` checks `user.emergency_project_id` *before*
  its normal cycle-tiered logic and returns the first incomplete task in the project's sequence
  (`kind: 'emergency'`, rendered in `schedule-strip-suggestion.blade.php` in signal colour) regardless of
  Pomodoro cycle number — the point of emergency mode is that this project outranks everything else.
  Falls through to the normal tiers once the emergency project has nothing active left, rather than
  suggesting nothing just because the user hasn't gotten around to ending emergency mode yet.
- Entry points: a header nav item (`layouts/app.blade.php`, signal-toned whenever emergency mode is
  active, from anywhere in the app), a project's `…` menu ("Notfallmodus starten"/"verwalten", jumps
  straight to the arrange screen via `?project=`), and the dashboard banner's own "Verwalten" link.
  `project-card.blade.php` shows a small "Notfall" badge on whichever project is currently active.

### Vorbereitung für morgen (built)
- A full-screen, three-step end-of-day ritual at **`/app/prepare`** (`route('prepare')`, linked from the
  header as "Vorbereiten") that fully replaced the old two-step "Aufräumen": empty the Inbox, flag what's
  on for tomorrow, then lay out tomorrow's time blocks — one guided flow instead of three separate visits.
  `App\Livewire\PrepareTomorrow` (`#[Layout('layouts.app')]`, `use ManagesTasks, ManagesSchedule`, view
  `livewire.prepare-tomorrow`) exposes `tomorrow()` (`auth()->user()->localToday()->addDay()`), the two
  ported Cleanup computed queues (`inboxQueue()`, `reviewQueue()` — the latter still *every* active
  on-board To-Do/Task, not just untagged ones), `tomorrowFlagged()` (active board tasks with
  `is_today=true` — the reminder tray on step 3) and `tomorrowEvents()` (tomorrow's timeline, recurring
  series materialised in `render()` exactly like `Schedule::render()`), plus the same two triage mutations
  as before — `assignList()` (whitelisted to `todos`/`tasks`) and `markToday()`.
- **Step 3 needed no new mutation surface at all.** `ManagesSchedule` was already fully date-agnostic —
  every write (`quickCreateCategoryBlock`, `quickCreateTermin`, `applyTemplate`, `moveEvent`, `resizeEvent`,
  `saveEventForm`/`openEventForm`, …) already takes its target date as a parameter rather than assuming
  "today". Step 3 is the *same* `ManagesSchedule` trait and the *same* Blade partials
  (`partials/schedule-event.blade.php`, `partials/schedule-category-footer.blade.php`,
  `partials/schedule-event-form.blade.php`) as the standalone Zeitplan page, `@include`d verbatim and just
  pointed at `$this->tomorrow` instead of `localToday()` — draw-to-create, drag-to-move/resize, templates,
  and the "+ Termin" precision form all work identically with zero duplicated gesture code.
- **Step 3 also shows the all-day deadline strip** (`PrepareTomorrow::targetDeadlineItems()`, above the
  timeline) — everything due on the target day: task deadlines/Wunschtermine, Agenda homework/exams, Planer
  placements and advance previews of later hard deadlines. The data comes from **`App\Services\DeadlineItems::
  forRange(User, start, end)`** (extracted out of `Schedule::deadlineItems()` so both pages share one
  implementation — see the Zeitplan "All-day strip" notes for what it contains), and the tick-off actions
  (`toggleDeadlineTaskDone`/`toggleDeadlineAgendaDone`) moved into the shared trait
  **`App\Livewire\Concerns\ManagesDeadlineItems`**, used by `Schedule` and `PrepareTomorrow`; the strip
  markup is the same `partials/schedule-deadline-strip.blade.php`. Renders nothing when the day has no items.
- Gesture map — right/left always commit-and-advance, down always defers, up (review only) opens a
  popover without advancing; step 3 has no queue to swipe, it's the open-ended timeline:

  | Step | Right | Left | Down | Up |
  |---|---|---|---|---|
  | 1 — Inbox leeren | → `list=todos` | → `list=tasks` | "später": requeue, no DB write | unused |
  | 2 — Für morgen planen | `is_today=true` | "weiter": no change | "später": requeue, no DB write | deadline popover |
  | 3 — Zeitplan für morgen | — draw / drag / templates / "+ Termin" (see above) — | | | |

  "Wichtig" is a dedicated star button on the card face (`toggleImportant`), not a swipe direction. Step 3
  never auto-advances (scheduling is open-ended, unlike a queue that empties) — "Später planen" and
  "Fertig" both just move on to the done screen (`goDone()`), identical in effect, different only in tone.
- **State split**: the server (`inboxQueue`/`reviewQueue`/`tomorrowFlagged`/`tomorrowEvents`) is the source
  of truth for task/event *content*, re-evaluated fresh on every Livewire round trip. Ordering, current
  step, "später" requeueing, and the two session-only tallies shown on the done screen (`inboxTotal` =
  "sortiert", `flaggedCount` = "für morgen") live entirely client-side in `Alpine.store('prepare')`
  (`resources/js/app.js`), seeded once from `@js($this->inboxQueue->pluck('id'))` /
  `@js(...reviewQueue...)` via `x-init` on the page root (`resources/views/livewire/prepare-tomorrow.blade.php`).
  The done screen's third stat, "geplant", is deliberately *not* a session tally — it's
  `$this->tomorrowEvents->count()` read straight from Blade, live at the last server round trip, since
  "how many blocks does tomorrow have" is more useful than "how many were added this session" and needs no
  extra client-side bookkeeping. **Gotcha:** Livewire re-morphs the component root on *every* action, which
  re-runs that `x-init` — without a guard this silently wipes the client-tracked order (and any pending
  "später" requeues) after every single swipe. The store's `init()` guards against this with a `seeded`
  flag, and additionally ignores Alpine's own automatic no-argument call to a store's `init()` (which fires
  once, before `x-init` ever runs, as soon as the store is registered) by checking that `cfg.inbox` is
  actually defined before treating a call as the real seed. On `init()`, steps 1–2 skip forward when their
  queue is already empty, but step 3 is always visited — it's the floor `phase` never falls past on init,
  since it's open-ended and never auto-skipped (a big "Später planen" button covers "nothing to add").
- A task committed into Todos/Tasks during step 1 must reach step 2's queue in the *same* session even
  though the review queue was conceptually seeded before step 1 finished — `enqueueReview()` pushes the
  id into the client-side review order synchronously at the exact moment step 1 commits it, not by
  waiting on a server re-query.
- **`Alpine.data('prepareSwipeCard', cfg => {...})`** (`resources/js/app.js`) — one instance per card,
  modeled closely on the board's `swipeCard` (same pointer handling, mouse pointers excluded, same
  `threshold = max(64, round(dim*0.38))`/resistance/dead-side-damping math) but generalised from one axis
  to two: the first move past a small deadzone locks to horizontal or vertical, and direction is read from
  whichever of `dx`/`dy` is non-zero (mirroring `swipeCard`'s own simple `dir` getter — the other axis
  stays exactly `0` for the rest of the gesture once locked). Each configured direction resolves via a
  `kind`: `'commit'` (fly off, call the configured `$wire` method if any, remove from the queue for good;
  a step-2 `right` commit also increments the store's `flaggedCount`), `'defer'` (später — continue off the
  same edge, no `$wire` call, just requeue to the back), `'popover'` (mirrors `swipeCard`'s existing
  `intent === 'menu'` case: must reach threshold, then springs back and opens the inline date popover
  without advancing), or `null` (dead side, resists and never commits). `trigger(dirName)` is the
  button-fallback entry point — it synthesises a past-threshold gesture and calls the same `resolve()` a
  real swipe would, so buttons and swipes are always in parity. **`key(e)`** is a new desktop fast-path with
  no Cleanup equivalent: since `down()` deliberately excludes mouse pointers (swipe is touch-only, exactly
  like the board's `swipeCard`), desktop previously had *only* the button row — a click-to-focus card
  (`tabindex="0"`) now also accepts arrow keys (← → ↓ ↑), routed through the same `trigger()`/`resolve()`
  path so keyboard, buttons, and touch swipes are always in parity. Stack visuals come from `stackIndex`
  (`store.stackIndexOf(phase, id)`; `-1` means "not queued yet, hide it" — guards the moment a
  freshly-bridged id has no matching DOM node) driving `stackStyle` (index 0 = interactive top card; 1–2 =
  scaled/offset peeking cards, `pointer-events: none`; else hidden). The stack container uses the CSS-grid
  `[grid-area:1/1]` trick so all cards share one cell and the container auto-sizes to the tallest one.
- **Morning vs. evening** — `users.prepare_time_of_day` (`'morning'` | `'evening'`, default `'evening'`,
  Settings' Vorbereitung card) decides which day the whole ritual targets: `User::prepareTargetDate()`
  returns `localToday()` in morning mode or `localToday()->addDay()` in evening mode, and
  `PrepareTomorrow::targetDate` is just that value — every date-scoped computed/mutation in the component
  (`targetFlagged`, `targetEvents`, `applyTemplate`, `openEventForm`, `quickCreate*`) reads it instead of a
  hardcoded "tomorrow". `PrepareTomorrow::targetWord` (`'heute'` | `'morgen'`) drives every "für …" label in
  the view and the two swipe-card partials (passed through explicitly as a Blade variable, not relied on via
  implicit `$this` scoping in the `@include`).
- **Completion tracking** — `users.prepared_on` (a plain local-calendar-date column, not a timestamp: every
  read/write compares `toDateString()` against `localToday()->toDateString()`, so no UTC/local conversion is
  needed anywhere) is stamped by `PrepareTomorrow::finish()`, called via `wire:click="finish"` on *both* the
  "Später planen" and "Fertig" buttons (alongside the existing `@click="$store.prepare.goDone()"` — Livewire
  and Alpine listeners on the same element both fire independently, no extra JS needed to run both). Visiting
  `/app/prepare` never stamps it — only actually reaching the done screen does, which is the one signal every
  reminder path below reads via `User::hasPreparedToday()`.
- **Reminders** — `users.prepare_reminder_mode` (`'off'` | `'automatic'` | `'fixed'`, Settings' Erinnerung
  toggle) plus `prepare_reminder_time` (HH:MM, only meaningful in `'fixed'` mode) drive two independent
  nudges, both suppressed the moment `hasPreparedToday()` is true:
  - **In-app banner** (`'automatic'` only) — `TaskBoard::showPreparePrompt` is true during the relevant half
    of the day for the user's morning/evening setting (`User::isWithinPrepareWindow()`: hour `< 12` for
    morning, `>= 12` for evening — a loose half-day window, not a specific time, since "automatic" means
    "whenever you happen to open the app") and not yet dismissed today
    (`users.prepare_prompt_dismissed_on`, another local-date column). Rendered by
    `partials/prepare-prompt.blade.php` — mirrors `schedule-strip.blade.php`'s card shell — `@include`d in
    both the desktop and mobile sections of `task-board.blade.php` with a `spacing` variable (`mb-6`/`mb-4`)
    so the whole margin+content lives inside the partial's own `@if`, and a hidden banner leaves *zero*
    footprint rather than an empty margin div. `TaskBoard::dismissPreparePrompt()` just stamps today's date.
  - **Push fallback** (`'automatic'` and `'fixed'`) — the scheduled command **`app:send-prepare-reminders`**
    (every minute, `bootstrap/app.php`'s `withSchedule()`) sends one push a day once
    `User::prepareReminderDueTime()` has passed and `hasPreparedToday()` is still false. `'fixed'` mode's due
    time is the user's own chosen `prepare_reminder_time`; `'automatic'` mode has no chosen time — its due
    time is a hardcoded fallback (`10:00` morning / `21:00` evening) that only matters if the in-app banner
    was never seen because the app was never opened during the relevant window. Dedup is
    `users.prepare_reminder_sent_on` (today already sent?) rather than an exact-minute match, so a
    delayed/missed cron tick still fires on the next run instead of losing the reminder — same pattern as
    `notified_at` on schedule events (see Notifications below).

### Schedule (Zeitplan) (built)
- **Zeitplan page** — `App\Livewire\Schedule` (`/app/schedule`, `route('schedule')`): a time-scaled vertical
  spine, **mobile = one day, desktop = the current week**, with day/week navigation. Times sit left of the
  spine, name/details right; the spine is tinted in the block's Topografie colour — a category's colour is
  resolved **live** (renaming/recolouring it in Settings repaints every block, past and future), a Termin's
  colour is fixed at creation. Recurring series are materialised on read.
- Every event is exactly one of two kinds: a **Termin** (free-text title + a fixed colour) or a **Kategorie**
  block (references an `EventCategory`; name/colour follow the category live). A category can optionally
  carry a **Pomodoro focus timer** (`pomodoro_enabled`).
- **Header strip** — `partials/schedule-strip.blade.php` in the board: a calm **Zeitstrahl** (filled mark =
  past, hollow = upcoming, partial-fill = active, mark length ∝ duration, red "now" line) when nothing is
  due. When a Pomodoro-enabled category block is active or starts within 5 min (`TaskBoard::focusSession`),
  the strip swaps to a **focus card** with three states, driven by `TaskBoard::focusPhase()` →
  `ScheduleEvent::pomodoroPhaseNow()`:
  - **Bereit** (`$phase === null`, never started) — a Start button. Reaching the block's scheduled time
    never auto-starts it; the *first* session is always a manual tap, unconditionally (the autostart
    setting below only governs what happens *after* this).
  - **Läuft** (`$phase['running']`) — the live countdown ring, fed by `remaining_seconds`/`total_seconds`.
    The ring's wrapper carries a `wire:key` keyed on `(event, phase, cycle)` plus `wire:poll.5s.visible`, so
    a poll that detects a phase change forces Alpine to tear down and reinitialise the ring with the new
    phase's config — a plain re-render wouldn't, since Alpine only evaluates `x-data` once per DOM node.
    While the running phase is a break, an "Überspringen" button (`skipBreak`) sits next to Stop.
  - **Bereit, awaiting a continue** (`$phase['awaiting_next']`) — shown when the previous phase finished and
    `pomodoro_autostart` is off: a static (non-ticking) card naming what's next (`next_phase`), with a
    continue button (`continuePhase`) and, if `next_phase` is a break, an additional skip button
    (`skipBreak`) to bypass it and jump straight to the next work session.
  `startFocusTimer` (ownership- and `pomodoro_enabled`-guarded) always sets `phase=work, cycle=1,
  started_at=now()` — the one unconditionally-manual entry point. `stopFocusTimer` fully resets
  (`phase=null, cycle=1, started_at=null`); ending a session always needs a fresh Start tap to resume.
- **Autostart vs. manual phase transitions** — `users.pomodoro_autostart` (Settings' Pomodoro card, toggle
  next to the rhythm fields, saved together via `saveSchedule()`). The client's local countdown
  (`focusTimer` in `app.js`) calls `TaskBoard::handlePhaseComplete($id)` the instant it reaches zero — the
  server re-checks elapsed time itself before acting (never trusts the client's clock blindly: a premature
  or duplicate call is a no-op). With autostart **on**, this immediately writes the next phase/cycle and
  restarts the clock (`transitionToNextPhase()`); with it **off**, it just clears `pomodoro_started_at`,
  freezing the ring at the just-finished phase until `continuePhase()` (the awaiting-state's button) writes
  the next phase manually. `TaskBoard::continuePhase()`/`skipBreak()` are the two manual-advance actions —
  `skipBreak` resolves "what's the current/upcoming phase" first (reading `next_phase` if frozen, else the
  live `pomodoro_phase`), bails if it isn't a break, then advances **twice** conceptually (break → the work
  cycle *after* it) so the break is bypassed entirely rather than just ended early.
- **`App\Services\PomodoroCycle`** — pure, stateless Pomodoro phase math, no elapsed-time cascading of its
  own (that self-healing loop lives in `ScheduleEvent::pomodoroPhaseNow()`, see above): `durationMinutes
  (phase, rhythm)` looks up one phase's length; `next(phase, cycle, rhythm)` returns what follows — a break
  after work (long when the finishing cycle's number is divisible by `long_every`), or work with `cycle+1`
  after any break. Both `TaskBoard`'s Pomodoro actions and `ScheduleEventController`'s API equivalents
  (`continue-focus`/`skip-focus-break`) call these directly rather than duplicating the phase-order logic.
- **`App\Services\TaskSuggestor`** — "what to work on" for the focus card, tiered by the *effective* current
  Pomodoro cycle number (`TaskBoard::taskSuggestion()` — while frozen awaiting a continue, "effective" means
  `next_phase`/`next_cycle`, not the just-finished ones, so the preview matches what a continue would
  start): after Notfallmodus (still the outright top tier) and the running session's own **category task
  link** (see "Kategorie-Aufgaben-Verknüpfung" below — applies on *every* cycle, not just the first, and
  only when it actually has something to offer), cycle 1 nudges to clear the ToDos list (falling through if
  none are open), any cycle then prefers the top active **today** task (board order), and once today's list
  is empty it falls back to a deterministic pick between a project's next task and another todos/tasks-list
  task — seeded by `(event id, cycle)` via `crc32()` so the choice stays stable across the ring's 5s poll
  instead of reshuffling every request. Hidden whenever the effective phase is a break. Rendered by
  `partials/schedule-strip-suggestion.blade.php` in every focus-card state that has a work-phase context; a
  task suggestion opens the existing inline edit sheet (`startEdit`), a project suggestion links to its
  project page.
- **Notifications** — real **Web Push** (VAPID), delivered by the OS/browser even with the app's tab, and
  the whole browser, fully closed. Four independent per-type toggles still gate *which* moments push
  (`notify_event_start`, `notify_pomo_start`, `notify_break_start`, `notify_event_upcoming` on `User`;
  Settings' Benachrichtigungen card), all default `false` — but delivery itself no longer depends on any tab
  being open, since the server decides when to send.
  - **Subscribing** — Settings' Benachrichtigungen card has an Aktivieren/Deaktivieren control
    (`resources/js/app.js`'s `window.subscribeToPush(vapidPublicKey)` requests Notification permission,
    then `navigator.serviceWorker.ready` → `pushManager.subscribe({applicationServerKey: ...})`) that POSTs
    the resulting `{endpoint, p256dh, auth}` to two new Livewire actions on `App\Livewire\Settings` —
    `subscribeToPush()`/`unsubscribeFromPush()` — backed by **`App\Models\PushSubscription`**
    (`push_subscriptions` table: `endpoint`(text) + `endpoint_hash`(sha256, unique — MySQL can't uniquely
    index a raw `text` column) + `p256dh`/`auth_token`, `belongsTo User`, one row per device/browser).
    `PushSubscription::storeFor()` upserts by `endpoint_hash`, so re-subscribing the same browser refreshes
    its row instead of duplicating.
  - **Sending** — **`App\Services\PushNotifier`** wraps a config-driven `Minishlink\WebPush\WebPush`
    singleton (bound in `AppServiceProvider`, VAPID keys from `config/webpush.php`/`.env`): `notify(User,
    payload)` pushes to every subscription the user has and prunes any the push service reports as expired
    (410/404). Delivery is synchronous, no queue worker — this app's volume (a handful of subscriptions per
    user) doesn't warrant one. Any per-subscription failure that isn't a simple expiry (wrong VAPID config,
    a TLS/network failure, the push service rejecting the request) is logged via `Log::warning` — a
    completed report is not the same as a delivered notification, and this class of failure previously went
    completely unnoticed (see *Known Issues*, the Windows CA-bundle gap that caused exactly this).
  - **Debugging** — Settings' Benachrichtigungen card has a "Test-Benachrichtigung senden" control
    (`Settings::sendTestPush()` → `PushNotifier::sendDebug()`) that pushes to every device on the account
    right now, independent of the `notify_*` toggles, and reports success/failure **per device** inline
    (device label + HTTP status + failure reason) — the fastest way to tell "nothing is subscribed", "it's
    subscribed but delivery is failing", and "delivery works, so the gap is in the scheduler/timing" apart.
  - **Pomodoro phase starts** (`notify_pomo_start`/`notify_break_start`) — the transition logic that used to
    be duplicated between `TaskBoard` (Livewire) and `ScheduleEventController` (API) is now consolidated in
    **`App\Services\PomodoroSessionService`** (`start`/`stop`/`transition`/`skipBreak`/`handleTick`, all
    persist via the existing `PomodoroCycle` math and notify through `PushNotifier`, gated on the matching
    per-type flag). Both `TaskBoard` (resolved via `app(PomodoroSessionService::class)` — Livewire action
    methods are called positionally by Livewire's own dispatcher, not container method injection) and
    `ScheduleEventController` (real constructor/method injection) call through it, so Shortcuts-driven
    Pomodoro actions notify identically to tab-driven ones. Critically, a phase used to only ever advance
    because the client's local JS timer called `handlePhaseComplete()` — with no tab open, nothing did that.
    The scheduled command **`app:advance-pomodoro-phases`** (every minute, `bootstrap/app.php`'s
    `withSchedule()`) now ticks every active session server-side via `PomodoroSessionService::handleTick()`,
    which — unlike a single-step advance — **cascades** through however many phases have fully elapsed
    (carrying the real elapsed time forward, mirroring `ScheduleEvent::pomodoroPhaseNow()`'s own read-side
    self-heal loop), so a session left running unattended across a cron gap doesn't have its durations
    silently compressed. With `pomodoro_autostart` off it still just freezes (no notification), same as
    before.
  - **Any schedule event's start time** (`notify_event_start`) — also now fully server-driven: the scheduled
    command **`app:send-event-start-notifications`** (every minute) finds, per opted-in user, today's (in
    *that user's* local day) visible events with `notified_at IS NULL` whose absolute start instant —
    `ScheduleEvent::startInstantUtc(User)`, the inverse of `User::localNow()` (`utc = local − offset`) —
    has passed, sends a push, and stamps `notified_at`. Dedup is "already notified", not a sliding time
    window, so a delayed/missed cron tick still fires on the next run instead of losing the notification.
    `ScheduleEvent::withNotifiedReset(array $updates)` clears `notified_at` whenever `start_time` changes,
    wired into every write path that can move one (`ManagesSchedule::saveEventForm/moveEvent/resizeEvent`,
    `ScheduleEventController::update()`), so a rescheduled event is eligible to notify again at its new time.
  - **A 5-minute heads-up before a schedule event's start time** (`notify_event_upcoming`) — a fourth,
    independent toggle alongside (not a replacement for) `notify_event_start`: a user can opt into either,
    both, or neither. The scheduled command **`app:send-event-upcoming-notifications`** (every minute) mirrors
    `app:send-event-start-notifications` structurally, but is due once `ScheduleEvent::startInstantUtc(User)
    ->subMinutes(5)` has passed, and dedups via its own column, `schedule_events.notified_upcoming_at` — a
    separate flag from `notified_at`, since one event can fire both notifications independently.
    `ScheduleEvent::withNotifiedReset()` clears both columns together whenever `start_time`/`date` changes.
  - **`public/sw.js`** has `push` (shows the OS notification) and `notificationclick` (focuses/opens the app)
    listeners alongside its pre-existing offline-caching handlers.
- **Shared mutations** live in **`App\Livewire\Concerns\ManagesSchedule`** (used by `Schedule`): create/edit/
  delete Termine and Kategorie blocks, drag-to-move (keeps duration), drag-to-resize (min-length guard),
  apply-template. The event form sheet (`partials/schedule-event-form.blade.php`) has a Termin/Kategorie
  toggle — Termin keeps the title input + 5-swatch picker, Kategorie shows a chip picker over the user's
  categories; the event card with the pointer gestures is `partials/schedule-event.blade.php`.
- **Quick-create footer** (`partials/schedule-category-footer.blade.php`) — a "Zeichnen:" row of category
  chips plus a "+ Termin" pill, all sharing one gesture: tap arms `$store.draw` (category id+colour, or a
  typed title+colour for a Termin), then a drag on the grid (`scheduleDraw` in `app.js`) draws the block and
  calls `quickCreateCategoryBlock()` or the mirrored `quickCreateTermin()` — no form, 2–3 gestures total.
  `$store.draw.active`/`clear()` cover both modes so arming one cancels the other. A **desktop template row**
  (mirroring the mobile-only one) sits above the grid and applies a template to today's date in one click via
  the existing `applyTemplate()` — no drawing needed, since a template already carries its own time/duration.
  The full "+ Termin" button/modal remains the precision path (exact date, custom colour, recurring series).
- **Gestures** are hand-rolled Alpine pointer components in `resources/js/app.js` (no new deps):
  `scheduleEvent` (move / resize / double-tap edit), `scheduleDraw` (quick-create, above), `focusTimer` (live
  countdown ring — also plays a short synthesised Web Audio chime when a phase's countdown reaches 0, no
  audio file/package, then calls `handlePhaseComplete` — see "Autostart" above), `eventStartNotifier` (see
  "Notifications" above). Desktop uses the hover pencil; mobile uses double-tap. `window.primeFocusAudio()`
  initialises/resumes the shared `AudioContext` on the Start button's `onclick` (a real user gesture), so the
  later automatic chime isn't blocked by autoplay policy.
- **Dragging a block into another day (week view only).** Each week-view column carries
  `data-drop-date`; `scheduleEvent`'s body drag collects those columns at gesture start, snaps the block
  into whichever one the pointer is over (`dx`, a `translateX` in the style binding) and, if that differs
  from its home column, calls `moveEvent(id, start, date)` — the optional third argument. The day view and
  the Wochenplan have no `data-drop-date` columns, so they keep the plain two-argument call. Server side
  (`ManagesSchedule::moveEvent`) the date is parsed strictly (`Y-m-d`, ±800 days of today), the notification
  flags reset, and a running focus session is ended. **A recurring occurrence leaves its series** when moved
  to another day: it is detached (`template_id = null`) and a cancelled tombstone stays on the old day —
  `materializeRange()` is presence-based, so without the tombstone it would generate the block again.

- **Settings** (`App\Livewire\Settings`) has a Pomodoro section (work / short break / long break /
  sessions-per-long-break autosave via `saveSchedule()` on `wire:change`; the autostart toggle saves
  separately and immediately via `togglePomodoroAutostart()`), a Benachrichtigungen section
  (three independent toggles — `toggleNotifyEventStart()`/`toggleNotifyPomoStart()`/`toggleNotifyBreakStart()`,
  each saving immediately like the category Pomodoro toggle below, no separate submit; the card also has a
  client-only permission-request button gated on `Notification.permission`, not a server field), and a
  **Kategorien** card: add/rename/recolour/toggle-Pomodoro/delete, all ownership-scoped (`ManagesSchedule`'s
  and `Settings`' colour validation both read `ScheduleEvent::EVENT_COLORS` — a plain class constant, not a
  trait constant, since PHP forbids accessing a trait's own constant via the trait's name directly), and a
  **Vorbereitung** card (`setPrepareTimeOfDay()`/`setPrepareReminderMode()` — immediate-save pill toggles,
  like the Termin/Kategorie switch in the schedule event form — plus `savePrepareReminderTime()`, which
  saves on `wire:change` with no separate submit button since it's only ever touched in "fixed" mode) — see
  "Vorbereitung für morgen" below for what these settings actually drive.
- **All-day strip — Task deadlines/Wunschtermine + Agenda homework/exams.** None of these carry a
  time, so they sit in a row above the hour grid rather than on the timeline itself, in both the
  desktop week view and the mobile single-day view. `Schedule::deadlineItems()` (a `#[Computed]`,
  grouped by `Y-m-d`) reads every active `Task` with a `deadline`/`due_date` plus every
  `AgendaEntry::visibleTo($user)->openFor($user)` (done items are excluded entirely, consistent with
  Board/Agenda), and contributes one entry on the item's own date, plus — **only for a hard date**
  (`Task::effectiveIsHard()`, i.e. `deadline`, not `due_date`; every Agenda entry counts as hard) and
  only when the setting below is on — a second `isPreview` entry `deadline_preview_days` earlier. A
  soft Wunschtermin therefore only ever shows on its own day, never as an advance preview — a
  deliberate product decision, since it's self-set and a warning for it would clutter the preview
  zone fast. Colours mirror the rest of the app: hard deadline = `contour`, soft Wunschtermin =
  neutral, Hausaufgabe = `forest`, Prüfung = `overprint` (`partials/schedule-deadline-item.blade.php`).
  A preview chip is dashed and carries a small "in Nd" label (tooltip: "in N Tagen fällig"); more
  than 2 items on one day collapse behind a client-only "+N weitere" Alpine disclosure
  (`partials/schedule-deadline-strip.blade.php`), the same pattern as Notfallmodus/Bastelideen. A
  click on the chip's checkbox ticks the item off directly — `toggleDeadlineTaskDone()` /
  `toggleDeadlineAgendaDone()`, both owner-/visibility-scoped and deliberately duplicating
  `ManagesTasks::toggleComplete()`/`AgendaEntry::toggleDoneFor()` rather than pulling in a whole
  trait for one action — a preview chip is checkable too, since finishing something ahead of its
  date is a normal thing to do. A hover-revealed arrow icon opens the source page (Board or Agenda)
  without deep-linking to the specific item. **Settings** has a matching **"Vorschau auf Termine"**
  card (`users.deadline_preview_enabled` default `true`, `deadline_preview_days` default `2`,
  max `14`) — the toggle saves immediately via `toggleDeadlinePreviewEnabled()`, the days field autosaves
  via `saveDeadlinePreviewDays()` on `wire:change`.
  - **A fourth item kind rides in the same strip: a Planer placement** (`kind=task, subtype=planned`) —
    `Schedule::deadlineItems()` also reads every `TaskDayPlan` for the user's active tasks and contributes
    one entry on its own `planned_date`, always `isPreview=false` (there's no advance-warning concept for
    a day the user picked themselves the way there is for a deadline). Pure visibility: nothing here
    changes how the Planer itself works, and a task can show both its own deadline chip *and* a separate
    planned chip on two different days at once — "fällig Freitag, aber ich hab mir Mittwoch dafür
    reserviert" is genuinely useful, not a duplicate. Styled with a filled dot (every hollow-ring
    accent colour was already spoken for by the other three kinds) and its own tooltip/"Zum Planer" link.
    A split task's open parts ride in the same strip as their own planned chips, one per part, with the tick marking only
    that part (see "Planer — Aufteilen").

### Kategorie-Aufgaben-Verknüpfung (built)

A Pomodoro-enabled category can be pointed at something specific to work on, so a "Training" block's
focus sessions suggest *your race-prep project*, not whatever `TaskSuggestor`'s generic cross-app tiers
would otherwise pick. Six mutually-exclusive **`event_categories.task_source`** values (`'tasks'`,
`'project'`, `'group'`, `'agenda_entry'`, `'agenda_generic'`, `'text'`, or `null` = no link):

- **`tasks`** — a handful of individually pinned `Task`s (`category_task_links`: `category_id, task_id,
  sort_order`, unique per pair, both FKs `cascadeOnDelete` — a pin has no meaning outside the category
  that made it, unlike `linked_project_id`/etc. below). `EventCategory::pinnedTasks()` (`belongsToMany`,
  ordered by the pivot's `sort_order`) suggests the next *active* one, skipping completed pins without
  ever un-pinning them (a finished pin just stops being suggested; unpinning is always a separate,
  explicit click). **The picker defaults to tasks due within 2 days or with a Wunschtermin today**
  (`Settings::linkTaskCandidates()`) — the moment you open "bestimmte Aufgaben" you're not staring at a
  blank search box, the things most likely worth pinning are already in front of you. Typing in the
  search box searches every active board task instead, so something outside that window is still
  reachable. **Gotcha hit while building this:** the deadline/due-date window originally used
  `whereBetween`/`orWhere` directly against `deadline`/`due_date` — both plain `'date'` casts, which (per
  the `today_date` entry below) store full datetime precision under the hood, so an exact `orWhere('due_date',
  $today)` silently matched nothing. Fixed with `whereDate()` on both sides, same fix shape as that entry.
- **`project`** / **`group`** — `linked_project_id`/`linked_group_id` (nullable FKs, `nullOnDelete`, same
  safety pattern as `category_id` on `ScheduleEvent`/`EventTemplate` — deleting the target reverts the
  category to having no suggestion, it never breaks). Suggests the linked `Project`/`TaskGroup`'s own
  `activeTasks()->first()`, i.e. its normal next-up task.
- **`agenda_entry`** — `linked_agenda_entry_id` (nullable FK, `nullOnDelete`), a single homework or exam
  entry; suggested until `isDoneFor($user)`, then treated as empty.
- **`agenda_generic`** — no target column at all: counts every open Agenda homework entry
  (`AgendaEntry::visibleTo($user)->ofType('homework')->openFor($user)`) and nudges "Hausaufgaben
  erledigen · N offen", mirroring the existing cycle-1 ToDos nudge's shape — deliberately homework-only,
  not exams, matching the "HAs erledigen" framing this was asked for.
- **`text`** — `linked_text`, a free label with no backing record at all (e.g. "Zimmer aufräumen") for
  the thing that isn't in any list yet. Always suggests the same text; has no "done" state (see below).

**`TaskSuggestor::suggest()`** gained a `?EventCategory $category` parameter and a new tier, sitting right
after Notfallmodus (which still outranks everything) and before the cycle-1 ToDos nudge — so a category
link applies on **every** cycle of a session, not just the first. Each `task_source` branch returns `null`
the moment its target is empty, deleted, or (for `agenda_entry`) already done, and `suggest()` just falls
through to the normal generic tiers below — the existing "never a dead suggestion" contract extends
unchanged to a link that's run dry. New suggestion `kind`s (`category_group`, `category_agenda`,
`agenda_generic`, `category_text`) got their own branches in `schedule-strip-suggestion.blade.php`; `tasks`
and `project` links reuse the *existing* `task`/`project` kinds unchanged, since a pinned task or a linked
project's next task renders identically to what those kinds already showed.

**Settings' Kategorien card** — each Pomodoro-enabled category row grows a small link-status line
(`EventCategory::taskSourceLabel()`, e.g. "Wettkampfvorbereitung" or "3 Aufgaben"; `null` → "Keine
Aufgaben-Verknüpfung") that opens **`partials/category-link-sheet.blade.php`**, a bottom-sheet mirroring
`edit-sheet.blade.php`'s shape (`animate-rise`, no leave-transition) rather than the Alpine-store-driven
`project-picker-sheet.blade.php` pattern — this sheet needs several *server* computeds gated behind which
category is open (`Settings::$linkingCategoryId`, `linkingCategory()` eager-loading every possible target
relation at once), which the client-only-store pattern has no room for. Six chips (Keine / Bestimmte
Aufgaben / Projekt / Gruppe / Agenda / Text) switch which sub-picker shows via a **client-only** `x-data="{
reveal }"` seeded from the category's current `task_source` — chip clicks that can't commit anything by
themselves yet (Projekt/Gruppe/Agenda/Text — picking *which* one is a separate click) only update `reveal`
locally; "Keine" and "Bestimmte Aufgaben" commit immediately on the chip itself (`clearCategoryLink()` /
`setCategoryTasksMode()`), matching the rest of this card's immediate-save convention. Every write
(`linkCategoryToProject/Group/AgendaEntry/AgendaGeneric`, `saveCategoryLinkText`, `togglePinnedTask`) is
ownership-scoped through `auth()->user()->eventCategories()->findOrFail()` and starts by calling
**`EventCategory::clearTaskLink()`** (resets every `linked_*` column and detaches every pinned task) — the
one place the "genau eine Verknüpfungsart" rule is enforced, so switching from "Bestimmte Aufgaben" to
"Projekt" can never leave a stale pin or FK behind.

**Reordering pinned tasks** — with two or more pins, each row in the sheet's "Ausgewählt" list gets earlier/
later buttons (`Settings::movePinnedTask(id, taskId, 'up'|'down')` → `EventCategory::movePinnedTask()`, which
rewrites the pivot's `sort_order` as a clean 0..n-1 sequence). The order is the suggestion order.

**Deleting a link target resets the link.** The FKs are `nullOnDelete`, but that only nulled the FK and left
`task_source` saying "project" with nothing behind it (the sheet showed an active chip over an empty
picker). `AppServiceProvider::boot()` now registers `deleting` hooks on `Project`/`TaskGroup`/`AgendaEntry`
that set `task_source = null` for every category pointing at the record — in `deleting`, not `deleted`,
because by `deleted` the DB has already nulled the FK and the affected categories can no longer be found. A
data migration repaired rows that already dangled. (A bulk query-builder delete would bypass the hooks; none
exists today.)

**API** — `PUT /api/event-categories/{id}/task-link` (`source` + the matching target, replaces the old link via
`clearTaskLink()`; only for Pomodoro-enabled categories, 422 otherwise) and `DELETE …/task-link`; the
category resource carries `task_source`, `task_source_label`, `linked_*` and `pinned_task_ids`.

**Signature moment — the list-just-finished notice.** Completing the last active item in a category's
linked source while its session is running (or frozen awaiting a continue — anything past "Bereit, never
started") shows a quiet, self-dismissing line in the focus card where the suggestion normally sits:
"Wettkampfvorbereitung ist fertig." — then it fades back to normal on its own, no click needed.
`schedule_events.pomodoro_linked_notified` (boolean, reset to `false` by both
`PomodoroSessionService::start()` and `stop()` — a fresh session always gets a fresh chance to notify) is
the guard: `TaskBoard::linkedSourceNotice()` is a **pure, repeatable read** — `TaskSuggestor
::linkedSourceRemainingCount($category, $user)` (the same empty-check the suggestion tier already needs,
exposed as its own method) hits exactly `0` and the flag is still `false` — deliberately *not* an
event-driven push at the moment of completion, since the task that finishes the list can be completed from
any page (`ProjectPage`, `GroupPage`, the Zeitplan's own deadline-strip checkbox…), not only from the
dashboard that shows the focus card. A poll-based read sees it regardless of where the completion happened;
an event dispatched from `ManagesTasks::toggleComplete()` would only reach a browser tab that happened to
already be open on the dashboard at that exact moment. The notice is rendered once
(`x-init="setTimeout(() => $wire.dismissLinkedSourceNotice(), 4000)"` on the `<p>` itself) and that call
stamps the flag — an explicit, client-timed dismiss rather than a server-side "already shown" window,
mirroring `PrepareTomorrow::dismissPreparePrompt()`'s shape more than any polling mechanism elsewhere in
the app. **`text` links never fire this** — `EventCategory::taskSourceFinishedMessage()` returns `null` for
`text` (and for any link whose target no longer resolves), since free text has no "done" state to detect;
`linkedSourceRemainingCount()` likewise returns `null` (not `0`) for it, so the guard never even gets to
the message.

### Zeitplan-Eintrag-Aufgaben-Verknüpfung (built)

A companion to the category link above, one level more specific: an entry can bind **several** tasks to
**one occurrence** specifically — never to its `EventTemplate`, since a recurring Wednesday slot is about
something different every week. Works on either kind of entry (Termin or Kategorie block); only a
Pomodoro-enabled Kategorie block's link feeds the focus timer, but a plain Termin still carries the link
purely for visibility/navigation, since it can never run a Pomodoro session at all under this app's
architecture. Shipped first as a single `linked_task_id` FK, then revised in the same session to several
— **`schedule_event_task_links`** (`schedule_event_id, task_id, sort_order`, cascade both ways) is the
same shape as `category_task_links` for a category's own "Bestimmte Aufgaben" source, and
`ScheduleEvent::linkedTasks()`/`nextLinkedTask()`/`linkedTasksRemainingCount()` mirror
`EventCategory::pinnedTasks()` and friends directly.

- **`TaskSuggestor::suggest()` itself never changed** for this revision — it still takes a single
  `?Task $linkedTask` as its top tier (right after Notfallmodus, before the category-link tier). Only the
  *source* TaskBoard passes changed: `$session->linkedTask` (the old FK) became `$session->nextLinkedTask()`
  — the first still-open bound task in pick order, skipping completed ones without unpinning them, same
  rule as the category's pinned-tasks tier. `TaskBoard::linkedSourceNotice()` mirrors the same precedence
  (event link checked before category) but now waits for the *last* bound task, not the first —
  `linkedTasksRemainingCount() === 0` — firing "Die gebundenen Aufgaben sind fertig." once the whole list
  is cleared, exactly the "list emptied" shape the category's own pinned-tasks notice already had.
- **The picker** (`ManagesSchedule::eventTaskCandidates()`, in `schedule-event-form.blade.php`) stays
  anchored to **the entry's own `eventDate`, not "today"** (a Termin planned for three weeks out needs
  candidates relative to *its* date), and now also excludes whatever's already picked
  (`whereNotIn('id', $pickedIds)`) so a re-opened search never offers a duplicate. **Never offered while
  "Wiederholen" is checked** — a recurring block's template has no single date to anchor a link to.
  `saveEventForm()` re-checks ownership of every id in `eventLinkedTasks` immediately before persisting
  (not just at pick time in `toggleEventLinkedTask()`), then `sync()`s the whole ordered list onto the
  (possibly just-created) event in one call — pick order becomes pivot `sort_order`, i.e. suggestion
  order. The picked set lives in **form state, not the database**, until Save — same as every other field
  on this form (title, date, colour…), and deliberately unlike the category link sheet's immediate-save
  convention, since only this form already has its own Speichern/Abbrechen semantics for everything else.
- **Settings-lesson applied from the start:** the "+ Aufgabe verknüpfen" trigger and each picked chip's
  own remove button carry an explicit `aria-label` (naming the specific task on remove) and real visible
  CTA text — the category-link feature's entry point shipped without one, went undiscovered by a Runde-4
  simulation, and had to be fixed after the fact (see that section above). Verified here by reading the
  same accessibility tree that caught the earlier miss, both for the single-task and the revised
  multi-task version.
- **Reordering and the category hint.** With two or more picked tasks each chip in the event form gets
  earlier/later arrows (`ManagesSchedule::moveEventLinkedTask()` — a plain array swap on form state, persisted
  on Save like everything else on the form). When the chosen category is Pomodoro-enabled *and* already has its
  own task link, a one-line note under "Aufgaben" says so (`eventCategoryLinkLabel()`), so the per-entry link
  reads as an override rather than something to fill in by default.
- **API** — `linked_task_ids` (ordered array of the user's own task ids) on `POST`/`PATCH /api/schedule-events`
  and on every event read; `[]` clears, omitting the key leaves the binding alone, duplicates are rejected,
  and it is refused for a recurring series (422) — the binding belongs to one occurrence.
  `ScheduleEvent::syncLinkedTaskIds()` is the shared write.
- **Signature moment — tap once to peek, tap again to go.** A linked block's icon
  (`schedule-event.blade.php`) sits in the title row next to the (unrelated, purely decorative) Pomodoro
  clock icon. A tap swaps the block's own title for the **next open** linked task's title for **2 seconds**
  (`x-data="{ revealed, _t }"` on the title `<p>`, `x-text` ternary between the two, both strings passed
  through `@js()` — never raw Blade interpolation into a JS expression, since a task title can contain
  quotes) — the same "armed window" shape as this app's destructive double-click confirms, repurposed here
  for a reveal instead of a delete. A small "+N" badge (outside the revealed/not-revealed swap, so it stays
  visible either way) names how many *other* open tasks are also bound, computed from one relation load
  (`$event->linkedTasks`, filtered/counted in PHP) rather than a query per helper. A second tap *within*
  that window calls `ManagesSchedule::navigateToLinkedTask()`, which resolves the event's own
  `nextLinkedTask()` (the same one just revealed, not "whichever was pinned first") and
  `redirectRoute('app', ['task' => $id], navigate: true)`s straight to the board —
  `TaskBoard::mount()` reads `?task=` the same best-effort way `Schedule::mount()` already reads `?event=`
  (silently ignored if stale/foreign/missing, never a broken page load) and opens the task's edit sheet on
  arrival via the existing `ManagesTasks::startEdit()`. No tap ever partially navigates —
  `@pointerdown.stop`/`@click.stop` on the icon keep both the reveal and the eventual redirect fully
  isolated from the card's own drag-move gesture underneath it. Completing the revealed task live-advances
  the icon to the next one and drops the "+N" count on the very next render — verified directly (not just
  by test) by completing a bound task mid-session and watching the block's own accessible name change.

### Kategorie-Attribute (built)

Fully user-defined custom fields on a category — the concrete thing that prompted it: "Training" wants a
Trainingstyp and a Dauer, and neither is a fixed concept the app itself should know about. A category's
attribute *schema* is defined once in Settings; the actual *value* is filled in per event occurrence, same
split as the Zeitplan-Eintrag-Aufgaben-Verknüpfung above.

- **`App\Models\CategoryAttribute`** — `event_category_id, name, type, options, unit, sort_order`. Four
  types (`CategoryAttribute::TYPES`): `text`, `number` (with an optional short `unit` label, e.g. "Min"),
  `select` (its own `options` — a JSON array of `{label, color}`, the color one of the same five Topografie
  tokens every other colour picker in this app already uses, `CategoryAttribute::OPTION_COLORS`), and
  `checkbox`. `EventCategory::customAttributes()` — deliberately not named `attributes()`, to stay clear of
  Eloquent's own internal `$attributes` property (a real, if obscure, footgun: `$model->attributes` is
  `protected`, so PHP's magic `__get` *would* actually resolve a same-named relation correctly, but naming a
  relation this makes every future reader do that reasoning again for no reason). `normalizeValue()` is the
  one place a raw form value becomes what's actually stored: `number` accepts only `is_numeric`, `select`
  only an exact match against one of its own option labels, `checkbox` collapses to `'1'` or nothing —
  **never an empty-string row**, matching this app's blanket "unfilled means no row, not a blank one"
  convention.
- **`schedule_event_attribute_values`** (pivot: `schedule_event_id, category_attribute_id, value`,
  `ScheduleEvent::attributeValues()` — same `belongsToMany` + pivot shape as `linkedTasks()`) is where a
  value actually lives, and **only** here — never on the category, never on the recurring `EventTemplate`.
  This mirrors `schedule_event_task_links`'s own rule exactly ("never carried over to other occurrences of a
  recurring series") for the same reason: a Wednesday training's duration this week says nothing about next
  week's. The Wochenplan therefore needed **zero changes** for this feature — it edits `EventTemplate`, which
  was never in scope for attribute values in the first place.
- **Never required.** No attribute is ever mandatory, and nothing about drawing a block
  (`quickCreateCategoryBlock`), tapping a template (`applyTemplate`), or drawing a Termin
  (`quickCreateTermin`) changed at all — those stay the same 2-gesture quick-create they always were. Values
  are only ever entered through the full event form, and only for a **one-off, non-recurring** save (the
  attribute fields are hidden while "Wiederholen" is checked, same guard the task-link section already used,
  for the same reason: there's no single occurrence yet to attach a value to).
- **Settings' Kategorien card** — every category row (not just Pomodoro-enabled ones — an attribute schema
  has nothing to do with the focus timer) gets a second pill next to the existing task-link one, "N
  Attribute" / "+ Attribute", opening **`partials/category-attributes-sheet.blade.php`** (same
  `animate-rise` bottom-sheet shell as `category-link-sheet.blade.php`). One inline form doubles as add/edit
  (`Settings::$editingAttributeId` null vs set, the same pattern `Agenda`/`CraftIdeas` already use for their
  own single create/edit forms) — a `select` type reveals a repeatable option-row editor (label input + the
  same 5-swatch colour picker used everywhere else), `addAttrOptionRow()`/`removeAttrOptionRow()`/
  `setAttrOptionColor()` editing a plain `array $attrOptions` property before Save commits it. Deleting an
  attribute uses the standard armed-double-click pattern (never `confirm()`) — it discards real historical
  values, the same weight as any other destructive action in this app.
- **The event form** (`schedule-event-form.blade.php`) renders one dynamic field per attribute of the
  chosen category, once `ManagesSchedule::$eventCategoryAttributes` (empty for a Termin or an unchosen
  category) is non-empty: a plain text input, a number input with the unit shown as a trailing label, a
  toggle for checkbox, and — for `select` — a chip row mirroring the Farbe picker's own look, each chip
  carrying its option's colour as a small leading dot. **A select chip is picked via
  `ManagesSchedule::pickEventAttributeOption(int $attributeId, int $optionIndex)`, by index, never by
  interpolating the option's own label string into an inline `wire:click="$set(...)"` call** — that label is
  free user text and could contain a quote, which would otherwise break out of the attribute string
  (the same class of risk this app avoids everywhere else a user-typed value would otherwise need inline JS
  interpolation, e.g. why `linkTextDraft` goes through a real form instead). Tapping an already-picked chip
  clears it. `ManagesSchedule::$eventAttributeValues` (a plain array keyed by attribute id) is seeded from
  the pivot on `startEditEvent()`, and `saveEventForm()` re-resolves the *current* category's own attributes
  fresh at save time and `sync()`s only the non-empty, type-validated ones — so a stray value left over from
  briefly picking a different category during the same form session is never persisted.
- **Signature moment — farbige Auswahl-Punkte.** A `select` value's own colour rides along onto the block
  itself: `ScheduleEvent::attributeDisplayRows()` returns each non-empty value in the category's own
  attribute order, a `select` row carrying its option's colour token (`CategoryAttribute::colorForValue()`,
  matched by label against the live `options` array — never a stored snapshot, so recolouring an option in
  Settings repaints every block showing it, past and future, the same live-update guarantee category colours
  themselves already have). `partials/schedule-event.blade.php` renders these two ways, purely by how much
  vertical room the block has — **not** by which view it's in:
  - **`durationMinutes() >= 30`** (the same threshold the resize handles already use) — a small third line: a
    tiny coloured dot plus the value, `number` rows suffixed with their unit, `checkbox` rows showing just the
    attribute's own name when true. Renders in **every** view, including the narrow compact desktop week
    view — a short column still truncates gracefully via the row's own `truncate` class, it doesn't need to
    be hidden outright the way the time-line text does (that one's hidden in the week view for its own,
    unrelated reason: no vertical room to spare for it, not a horizontal one).
  - **Shorter than that** — no room even for one line, so only the `select` values' own colour dots ride
    along inline in the *title* row instead (no label, no separate line). Never colour-only: the dot group
    carries an `aria-label` and each dot a hover `title` naming its value.
  The point is scanning a whole week for which kind of training happened when, at a glance, without tapping a
  single block — verified live in both the day view and the desktop week view: a "Training" block with
  Trainingstyp=Lauf (forest) and Dauer=60 (Min) renders "● Lauf / 60 Min" under its time range in both.
- Deliberately out of scope for this pass: default attribute values on the recurring `EventTemplate` (every
  occurrence still needs its own value, exactly like linked tasks), drag-reorder of attributes in Settings
  (append-only via `sort_order` for now), attribute values in quick-create/QuickCapture, required/mandatory
  attributes, a multi-select type, conditional attributes (one attribute's visibility depending on another's
  value), any weekly/aggregate summary of a `number` attribute, and API/Shortcuts support for reading or
  writing attribute values.

### Planer (built)

A day-by-day board: drag a task/homework item onto a day to plan it *for that day*, not into one specific
calendar block. **Default off** (`users.planner_enabled`, Settings' Planer card, immediate-save toggle
same shape as Hausaufgaben-Vorschau); off = zero footprint everywhere, same as before.

This replaced an earlier, block-granularity version (`App\Services\WorkPlanner`, merged 2026-08-25) that
auto-filled Pomodoro-enabled work-blocks with a greedy scoring algorithm. That version was reworked
(branch `feature/day-planner`, 2026-08-29) after real use revealed the actual complaint: a work-session
*block* moves, resizes, or gets renamed far more often than a *day* as a whole does, so binding a plan to
one specific block instance was fragile — and a day with zero blocks made the whole page a dead end (its
empty state, not a board). Moving the unit of assignment from "block" to "day" fixes both: a plan now
survives the Zeitplan changing underneath it, and a block-less day is still a fully valid, fully
plannable target.

- **`task_day_plans`** (`task_id` unique/cascade-delete, `planned_date`, `sort_order`, `source`
  `'manual'|'auto'`) — a task lives on at most one day at a time, the same "one contiguous slot" rule the
  block-based version had for blocks. `Task::dayPlan(): HasOne` is the read side; **`App\Models\
  TaskDayPlan`** casts `planned_date` as `'date:Y-m-d'` (an *explicit* format, not a bare `'date'` cast) —
  a bare cast round-trips through a full datetime string on Eloquent writes while `DayPlanner`'s own
  `upsert()` calls write a plain `Y-m-d` string directly (query-builder writes bypass casts entirely),
  and that mismatch silently broke an exact-match read during development — the same `today_date` trap
  documented under *Known Issues* below, hit fresh while building this. `scopeForDate()` additionally uses
  `whereDate()`, not `where()`, as defence in depth against the same trap from any future write path.
  This table is a **separate, new concept** from `schedule_event_task_links` (the
  Zeitplan-Eintrag-Aufgaben-Verknüpfung pivot, above) — that pivot binds specific tasks to *one calendar
  occurrence* for the Pomodoro focus-timer suggestion and is completely untouched by this rework; only its
  `source` column is now vestigial, since nothing writes `'auto'` there any more (see *TODO.md*).
- **`App\Services\DayPlanner`** — stateless (all static methods, like `TaskSuggestor`/`PomodoroCycle`).
  `HORIZON_DAYS = 14` (fixed, not user-configurable, unchanged from the block-based version).
  - **`board(User)`** — exactly `HORIZON_DAYS` entries starting today (even on a day with nothing
    planned), each `{date, capacityTotal, capacityUsed, blockLabels, tasks}`. `capacityTotal` is still
    that day's **Pomodoro-enabled category blocks only, never raw free time** — the block-based version's
    own restriction, carried forward unchanged: a prior, unshipped prototype of this app auto-filled all
    free time and felt oppressive. A day with none (`capacityTotal === 0`) shows no bar and is still a
    normal drop target — the fix for the old page's dead end. `itemFromTask()`/`itemFromAgendaEntry()` are
    the one place a Task/AgendaEntry gets normalized into the shape every view reads (id/title/duration/
    `deadlineOffset`/`deadlineLabel`/`isImportant`) — `deadlineLabel` reuses `Task::effectiveDateLabel()`/
    `AgendaEntry::dateLabel()` directly rather than a second date-formatting implementation, while
    `deadlineOffset` is `DayPlanner`'s own **buffered** number (hard deadline − `DEADLINE_BUFFER_DAYS`, or
    the soft due date/homework date as-is — identical buffer logic to the block-based version) used only
    for the tier classification below. A task whose raw deadline is still a day off but has already eaten
    its buffer shows `deadlineLabel: "morgen"` (honest) while still counting as a conflict (see below) —
    a deliberate near-miss, not a bug: the *label* always reflects what the user actually typed in.
  - **`backlog(User)`** — every active, dated-or-not board/project task with no day yet, plus open
    `AgendaEntry` homework not yet promoted (never exams — no "work session" concept for an exam itself),
    sorted by urgency. A homework entry already promoted (via an earlier assignment or
    `TaskBoard::promoteHomeworkToday()`) is represented by that task instead, never listed twice — same
    rule the block-based version had.
  - **`conflicts(User)`** — backlog items whose **buffered** deadline has already passed. Deliberately
    *not* "has no placement yet" (which is what the block-based version's own `conflicts()` effectively
    reduced to once you account for its always-on auto-fill) — in a manual-first board, most dated items
    sit unplanned for a while by design, and flagging every one of them as a "conflict" would drown out
    the genuinely late ones. Placing an item anywhere — even today — removes it from `backlog()` and
    therefore from here too, by construction, no separate resolution check needed.
  - **`assignDay(User, date, items)`** — the destination of a drag: persists one day's *full* order, same
    "send the whole list" shape `TaskBoard::reorder()` and the old `reorderBlock()` used. Each entry is a
    `"task:<id>"`/`"agenda:<id>"` token; an agenda token is promoted to a real task **at this point, not
    earlier** (mirrors `TaskBoard::promoteHomeworkToday()`'s shape) — so a drag that gets cancelled or
    rearranged never creates a task it then discards. Since `task_id` is unique on `task_day_plans`, a
    plain `upsert(uniqueBy: ['task_id'])` both **places and relocates**: a task already planned for another
    day just moves here, with nothing left behind on its old day to separately clean up — simpler than the
    block-based version's own "delete elsewhere, then sync" dance.
  - **`moveToDay(User, token, date)`** / **`unassignTask(Task)`** — single-item conveniences.
    `moveToDay()` appends to the end of a day's existing order without the caller needing to already know
    that order (the mobile day-picker sheet's own action, see below); `unassignTask()` is the chip's small
    "×" and the desktop backlog drop zone.
  - **`promoteIfToday(User, ids, date)`** + the cron **`app:promote-day-plans-to-today`** — a task planned
    for today becomes "Heute" (`is_today` + `today_date`, board tasks only, never Inbox/Project-owned).
    `assignDay`/`moveToDay`/`autoFillBacklog` call it immediately when the target day is today (an explicit
    user decision, so it **always** promotes); the cron does the same passively once a planned day arrives
    (`planned_date <= today`, so a missed tick catches up). **Idempotency is `task_day_plans.promoted_for_date`,
    not `is_today = false`**: the cron only considers plans whose `promoted_for_date` is null or differs from
    their current `planned_date`, and `promoteIfToday()` stamps it (`= planned_date`) for every eligible
    task. Moving a plan to another day therefore makes it eligible again on that day with no reset code.
    See *Known Issues* — the earlier `is_today = false` guard silently undid a user's own removal from Heute.
  - **Moving a task's plan *away* from today does not clear its Heute flag.** `assignDay`/`moveToDay` only
    ever promote (see above); dragging an already-`is_today` task's plan onto e.g. Wednesday leaves it
    flagged Heute while the Planer now shows it on Wednesday — the two can say different things about the
    same task at once. Raised in a 2026-09 exploration session and deliberately left as-is: it is a
    conscious product decision, not an oversight, so it stays undocumented-as-a-bug here on purpose. Not a
    "fix later" item — flag it again only if a future session finds a concrete case this actually confuses.
  - **`autoFillBacklog(User)`** — "Rest automatisch einplanen", the one algorithmic action, and **purely
    additive**: it only ever reads/writes tasks with no day yet, so a placement made by hand can never be
    touched by it. This is *why* it needs no armed-double-click confirmation the way the old `regenerate()`
    ("Neu planen") did — that action discarded every `'manual'` placement outright; this one has nothing
    to discard, by construction. Same `urgency × 1.0 + fit × 0.5 + (is_important ? 0.15 : 0)` scoring the
    block-based version used, retargeted from block-minutes to day-minutes, walked chronologically day by
    day. Deliberately **without** the old version's bounded repair pass (bumping a less-urgent occupant to
    free a slot for a starved urgent one) — that complexity existed because the block-filling algorithm
    was the *only* way anything got placed; now that it's an optional convenience layered on top of a
    fully manual board, a plain greedy fill is proportionate, and a still-unplaced item after it just stays
    in the backlog, an honest and harmless outcome, not a silent loss.
- **Estimated duration — `tasks.duration_minutes` / `agenda_entries.duration_minutes`** (nullable,
  minutes, unchanged from the block-based version). Deliberately never required — a missing estimate just
  falls back to a default *for `DayPlanner`'s own math only* (never written back): 10 min for
  `list=todos`, 25 min for `list=tasks`/`projects`/homework. Same card-face quick-date ghost affordance as
  before (`ManagesTasks::quickSetDuration()`), untouched by this rework.
- **A small tag above the title tells chips apart** — the board otherwise mixes To-Dos, Tasks,
  Projekt-tasks and homework in one flat list with no column to say which is which the way the main board
  does. A homework chip (`type=agenda`) gets its subject in a `forest`-toned pill (matching the same
  "Hausaufgabe" tone the Agenda page already uses); once placed on a day it's promoted into a real Task
  (`resolveOrPromote()`) and loses that tag in favour of the plain task one, which is the point — it's
  "planned" now. A task chip gets a neutral pill instead, naming its `list` (To-Do/Task/Projekt) — no
  colour, deliberately: this app's four accent tones (forest/contour/overprint/signal) are already each
  doing a job *within this exact chip* (overprint = the important star, signal = überfällig, contour = a
  soon-due date, and now forest = homework), so a fifth meaning layered onto one of them would blur what
  it already signals rather than add a new one. `DayPlanner::itemFromTask()`/`itemFromAgendaEntry()` carry
  `list`/`subject` for this; the agenda item's `title` is now just the entry's own title (no more baked-in
  "Subject: " prefix — the subject has its own tag), so the mobile day-picker sheet's header (reading
  `.chip-title` straight off the DOM, not through Livewire) reconstructs "Subject: Title" from a
  `data-subject` attribute carried alongside for exactly that purpose.
- **`App\Livewire\Planner`** (`/app/planner`, `route('planner')`) — thinner than the block-based version:
  no longer needs `ManagesSchedule` at all (that was pulled in purely to reposition a block via the
  event-edit-sheet; the day-board doesn't show individual blocks as editable items any more, only each
  day's aggregate capacity, so there's nothing left to reposition from this page — a disclosed
  simplification, not an oversight). `board()`/`backlog()`/`conflicts()` computeds; `assignDay()`/
  `moveToDay()`/`unassignTask()`/`autoFillBacklog()` actions, each a thin pass-through to `DayPlanner`
  with ownership verified before delegating.
- **Desktop drag** — one shared layout for both breakpoints (not a Zeitplan/Wochenplan-style
  desktop/mobile fork): a full-width **"Nicht eingeplant"** backlog — a *wrapping row* of chips, not a
  column, since it now sits above the days rather than beside them (an earlier version used a narrow
  side rail; stacking read better once tried) — above a horizontally-scrolling row of `HORIZON_DAYS` day
  columns. A wrapped backlog chip gets a `max-w-56` cap (`planner-task-chip.blade.php`'s `$fixedWidth`
  param, applied on the chip root itself, never a wrapper div — Sortable's `draggable` selector matches
  direct children only) so it reads as a tidy pill instead of stretching to its title's full width; a
  day-column chip leaves `$fixedWidth` unset and keeps stretching to the column via the day-list's own
  `flex-col`, exactly as before. **`window.plannerDaySortable`** (`resources/js/app.js`) is one Sortable
  instance per day column/backlog, **all sharing one group name** — cross-container `put`/`pull` is gated
  by a *function*, re-evaluated on every drag from `plannerPointerIsTouch` (set by one document-level
  `pointerdown` listener, `e.pointerType !== 'mouse'`) rather than a static `matchMedia('(pointer:
  coarse)')` check baked into a per-container group name at Sortable-creation time — that static form was
  this feature's actual first bug (see *Known Issues*): the media query is `true` on any hybrid/
  touchscreen Windows laptop regardless of which input is actually driving a given drag, so a real mouse
  drag on such a machine got silently rejected by Sortable itself (mismatched group names) and the chip
  just sprang back to "Nicht eingeplant" — no error, no request. A touch-driven drag still can't cross
  containers — see mobile below for why — it's just decided per-gesture now, not per-device. Every drop —
  a same-day reorder or a cross-day move — persists via
  `assignDay()` with the destination's full id order; a drop onto the backlog instead calls
  `unassignTask()` (skipped for a backlog-internal reorder, since backlog order carries no meaning and
  isn't persisted at all).
- **Signature moment — "die Rollbahn".** The instant a chip is picked up, every visible day column lights
  up in a short left-to-right stagger (45ms apart, `plannerWave` in `app.js`), settling into three tiers
  computed client-side from the dragged chip's own `data-duration`/`data-deadline-offset` — no round trip
  needed just to show which days are available:
  - **`tier-free`** (forest) — before the chip's deadline, and the day either has room or has no tracked
    capacity at all (nothing to warn about).
  - **`tier-tight`** (contour) — before the deadline, but the day's *remaining* capacity is already too
    small for this specific chip.
  - **`tier-past`** (dimmed, `opacity: 0.5`) — after the chip's own deadline. Still fully droppable, never
    hard-blocked — nothing in this app traps the user out of a choice, this is a nudge, not a lock.
  A day past `today` never needs its own branch here since the board's horizon starts at today by
  construction. **Gotcha hit building this:** the tier class names were first built via template-literal
  interpolation (`` `tier-${tier}` ``) — Tailwind's content scanner regex-matches complete literal class
  tokens in source text and cannot resolve an interpolated one, so all three classes would have been
  silently purged from the production build (the exact trap documented below for the drag-and-drop ghost/
  group classes, hit fresh here). Fixed with an explicit `{free: 'tier-free', ...}` lookup object so the
  full literal strings actually appear in `app.js`.
- **Mobile — tap → a day-picker sheet, not touch-drag.** A `HORIZON_DAYS`-wide horizontal board is a poor
  drag target on a phone (the same "move into a container you can't see" problem this app already solves
  with a sheet for groups/projects, see `project-picker-sheet.blade.php`) — so touch gets that same answer
  here instead of fighting Sortable's own auto-scroll-during-drag. **A tap, not a hold** — an earlier
  version used a 500ms-hold timer (mirroring the project-picker sheet's own long-press), but with a chip
  that already carries its own dedicated drag handle, requiring a hold on the rest of the chip just added
  friction for no reason; a plain `window.plannerTap` opens the sheet on `pointerup` as long as the touch
  never moved past a small tolerance (skipped entirely for a mouse pointer, and for anything starting on
  the drag handle or the "×" button, since those are their own gestures). Because handle-originated
  touches are excluded up front, this never has to race or explicitly cancel against
  `plannerDaySortable`'s own touch-drag the way the old timer-based version did. It computes the same
  three tiers as the desktop wave and opens **`partials/planner-day-picker-sheet.blade.php`**
  (`Alpine.store('plannerDayPicker')`, shell modelled directly on `project-picker-sheet.blade.php`) — a
  vertical list of the other days, tinted by tier, each tapping straight to `$wire.moveToDay()`. Within
  one day, touch drag-reorder still works normally
  (each container gets its own Sortable `group` name on touch specifically so cross-day drag is
  structurally impossible there, never a matter of the user "doing it wrong" — same-day reordering never
  needs to scroll, so Sortable handles it exactly as well as it does on desktop).
- The conflict banner is **always visible when non-empty** — the feature's actual point, unchanged from
  the block-based version. Empty: a single calm line, `"Alles Geplante passt bis {horizon end}."` —
  deliberately not styled `forest`/celebratory (reserved for Fortschritt's streak system).
- **Removed, not just renamed:** `PomodoroSessionService::start()`/`transition()`/`skipBreak()`/
  `handleTick()` each used to call `WorkPlanner::reconcile()` first, to keep a live focus session's linked-
  task suggestion current. That hook only ever mattered because the old planner wrote into
  `schedule_event_task_links` — the same table the focus-timer suggestion reads from. `DayPlanner` never
  touches that table at all, so the hook (and the `User $user` parameter on `start()`/`transition()`/
  `skipBreak()` that existed only to carry it) came out cleanly; `PlannerPomodoroIntegrationTest`, which
  existed purely to confirm that hook fired, was deleted rather than adapted, since the behavior it tested
  no longer exists.
- **Rollover ("Liegengeblieben")** — `DayPlanner::rollover(User $user): Collection` surfaces every
  `TaskDayPlan` whose `planned_date` has already passed for a task that never actually reached the
  board's own Today list (`is_today` still `false`). Deliberately **not** every past-dated row — a task
  that *did* get promoted (normally via the `app:promote-day-plans-to-today` cron, the passive counterpart
  of `promoteIfToday()` above) is already visible and actionable on the main board, and re-surfacing it
  here too would just be noise. What it still catches: a Project-owned task (`promoteIfToday()`'s own
  `onBoard()` guard excludes it from ever promoting) whose planned day quietly passed, or any task
  manually un-todayed later without its Planer placement ever being touched. **Read-only by design** — the
  feature's own product decision, made explicitly over "auto-move to today" or "auto-move + a button": a
  rollover chip never rewrites its own `planned_date`, it just sits in a signal-tinted "Liegengeblieben"
  strip (`planner.blade.php`, between the conflict banner and "Nicht eingeplant") until the user relocates
  it themselves — same `data-backlog` + `window.plannerDaySortable()` wiring the real backlog rail already
  uses (reused verbatim, not a new Sortable zone — a stray drop *into* the strip would just call the
  existing `unassignTask()` branch, itself harmless), so a chip there drags onto any day column on desktop
  and opens the existing mobile day-picker sheet on tap exactly like a normal backlog chip, with zero new
  gesture code. `partials/planner-task-chip.blade.php` gained one new optional field, `$plannedDateLabel`
  (`??`-guarded, so every other call site is unaffected) — a short "gestern"/weekday/`d.m.` tag
  (`DayPlanner::pastDateLabel()`, hand-rolled like every other date label in this app, never
  `diffForHumans()`) shown in `signal` alongside the chip's own deadline line.
- **Fokus-Timer-Rückkopplung (built)** — `TaskSuggestor::suggest()` gained a new tier, right after the
  category link and before the cycle-1 ToDos nudge: the first still-open task in *today's* Planer
  day-plan, in the exact order the user arranged it there (`TaskDayPlan.sort_order`), not the board's
  own importance/urgency order the way the existing "top today task" tier reads. `kind='planned'`
  (`subtitle: 'Tagesplan'`) renders through its own small branch in
  `schedule-strip-suggestion.blade.php`, so it reads as "aus deinem Tagesplan" rather than blending into
  the generic today-task suggestion. Off entirely when `planner_enabled` is false (every existing
  `TaskSuggestor` test — none of which set that flag — is completely unaffected, confirmed by the full
  suite staying green). **Deliberately reads `TaskDayPlan` directly instead of relying on `is_today`**:
  a task planned for today normally gets flagged that way by the `app:promote-day-plans-to-today` cron,
  but only once that tick actually runs, and a Project-owned task is never promoted to `is_today` at all
  (see `promoteIfToday()`'s own `onBoard()` guard) yet can still sit on today's plan — reading the plan
  table directly keeps this tier correct in both cases rather than depending on a flag that might lag or
  never flip for exactly the tasks this tier most wants to catch.
- **Standardaufgaben (built)** — two fixed, recurring quick-add templates for the kind of task that comes up
  again and again and isn't worth re-typing: "ToDos erledigen" and "Lernen". Either chip (next to "Rest
  automatisch einplanen", above the backlog) opens a small sheet
  (`partials/planner-standard-task-sheet.blade.php`, `App\Livewire\Planner::openStandardTask()`/
  `saveStandardTask()`) with a day picker + the template's own fields (duration, or Lernen's mode) — a modal
  step is unavoidable regardless of entry gesture, since a Standardaufgabe always needs at least one more
  piece of information (duration/subject/exam) before there's a Task to place at all. **Two ways to reach
  it:** a plain click (works on every breakpoint, defaults the day to today), or — desktop only — dragging
  the chip straight onto a day column, which opens the identical sheet with that day already pre-filled in
  place of the dropdown's default. Saving builds one ordinary `Task` and places it via the existing
  `DayPlanner::moveToDay()` — after that it is completely indistinguishable from a hand-typed task everywhere
  else in the app (board, backlog, edit sheet, …); no new column or provenance marker was added, since the
  title alone already says what it is.
  - **`window.standardTaskDragSource`** (`resources/js/app.js`) — its own small Sortable instance
    (`group: { name: 'standard-task', put: false }`, `sort: false`), mirroring `homeworkDragSource`'s own
    "drag source, not real list content" shape but simpler: a chip here is a fixed, reusable trigger, never
    something that moves and disappears, so `onEnd` just reparents it straight back into its own row with a
    plain `el.appendChild(evt.item)` regardless of where the drag ended — no clone-pull mode needed, since
    there is nothing to actually leave behind in the destination. Dropping onto a real day column (i.e.
    `evt.to.dataset.date` is set) calls `wire.openStandardTask(template, date)`; landing anywhere else
    (rejected, or the backlog/rollover zones, which share `plannerDaySortable`'s own always-accepting `put`
    function and therefore happily receive this drag too) is a silent no-op, same as a rejected drop
    anywhere else in this app. `Planner::openStandardTask()`'s `$date` parameter re-validates the dropped
    string against the real horizon server-side before trusting it (same "never trust the client" rule as
    every other write here) — an out-of-range or malformed value just falls back to today rather than
    breaking the sheet.
  - **`App\Services\PlannerStandardTasks`** — a stateless catalog (`CATALOG`, same shape as
    `ListConcepts`/`AppModules`), plus `studyTitle(mode, subject)`, the one place the "Lernen" /
    "Lernen: Mathematik" / "Lernen für Prüfung: Mathematik" title shapes are built, so every caller (free
    text or a linked exam) stays consistent.
  - **Both templates share one required field beyond the day: length in minutes**
    (`PlannerStandardTasks::DEFAULT_DURATION = 25`, `MIN_DURATION`/`MAX_DURATION` bound it), freely
    adjustable *per placement* — the same block on a busy day might get 20 minutes, on a quiet one 45.
    Nothing else in this app lets you set a task's `duration_minutes` at creation time this directly; every
    other duration is filled in afterward via the card's own quick-set ghost affordance.
  - **"Lernen"** (`list='tasks'`) additionally picks one of three modes (`PlannerStandardTasks::STUDY_MODES`):
    Allgemein (no further input), Ein Fach (free-text subject), or Für eine Prüfung — which additionally offers
    every currently open `AgendaEntry` of type `exam` to pick from (`Planner::standardStudyExamOptions()`, empty
    while the `agenda` module is hidden, mirroring every other Agenda-coupled read in this app) alongside a
    free-text fallback for when there's no matching entry yet. Picking one pre-fills the free-text field too
    (so the form still reads and saves correctly even if the entry turns out to be stale/deleted by submit
    time) and stamps the created task's `deadline` with the exam's own date — a small bonus this template
    gets for free, since `DayPlanner`'s existing deadline-aware rendering (the chip's "fällig …" line,
    `conflicts()`) picks it up with zero extra code. Switching modes (`setStandardStudyMode()`) clears the
    other modes' leftover input, so a stale subject/exam pick can never sneak into a save under a different
    mode.
  - Verification was test-suite-only (`tests/Feature/PlannerStandardTasksTest.php`) — no live browser check
    of the sheet's actual look/feel yet, same disclosed limitation several other Planer sub-features already
    carry.
- **Later, deliberately not built**: a user-set flat daily capacity as a fallback for block-less days
  (capacity stays tied to real Pomodoro blocks only, an explicit choice — see above), splitting a task
  across multiple days, time-of-day precision within a day (that's what Zeitplan/the per-block link are
  for), and actually dropping `schedule_event_task_links.source` (see *TODO.md*).

### Planer — Aufteilen (built)

One long task spread over several calendar days as separate work parts. Needs the Planer
(`users.planner_enabled`) — with it off there is no entry point, no sheet and no MCP tool. Branch
`feature/task-sessions`. (Not the rejected `feature/planner-grid-view` version: no board redesign, a different table,
parts are individually tickable and removable.)

- **`task_sessions`** (`task_id` cascade, `planned_date`, `minutes`, `sort_order`, `done_at`; **unique
  `(task_id, planned_date)` under the explicit short name `task_sessions_task_day_unique`** — the 64-character
  MariaDB limit, see Known Issues) + **`App\Models\TaskSession`**. `Task::sessions()`/`sessionProgress()` (done count,
  next open part, `allDone`) read the loaded relation, so list queries eager-load `sessions`.
- **`task_day_plans` stays "one row per task" and acts as the anchor.** For a split task its row mirrors the
  **earliest open part** (`DayPlanner::syncAnchor()`, called by every write that can change which part that is) and is
  deleted once every part is done. That is the whole reason nothing else had to learn about parts: the promote-to-Heute
  cron, the focus-timer's Tagesplan tier, `DeadlineItems`' planned chips, `ProgressStats`' today-set and the rollover
  keep reading `task_day_plans` unchanged. **Only the Planer board draws parts**: `board()` leaves the anchor row of a
  split task out (`whereDoesntHave('sessions')`) and draws every open part instead, as a chip of `type=session` whose id
  is the *part's* id (drag token `session:<id>`) and whose minutes count against the day's capacity.
- **`DayPlanner`** gained `splitContext` (the 14 days with capacity — this task's own parts excluded so the sheet can
  add the selection on top —, the buffered deadline offset, existing parts), `suggestSplitDates`, `saveSplit`, `unsplit`,
  `removeSession`, `completeSession`, `canSplit`. `assignDay`/`moveToDay` understand `session:<id>` tokens
  (`placeSession()`: refused when the part is done or the task already has a part on that day). Dropping a split task as a
  whole (`task:<id>` — only possible for an all-parts-done task coming back from the backlog) ends its split.
  - **Suggestion rule:** usable days = not after the buffered deadline (any day when none or already past), not a day a
    finished part occupies; ranked *room for one part* → *no Arbeit-Block at all* → *already full*; dated tasks are spread
    evenly over the usable window, undated ones take the earliest days. Part minutes = total ÷ parts, rounded to 5.
  - **`saveSplit`** replaces the *open* parts only: a part on a day that stays selected keeps its row (and its place in the
    day's order), finished parts are never touched, at least two parts must exist afterwards (finished ones count).
  - **`removeSession`** drops one open part; if exactly one open part is left and nothing is finished, it stops being a
    split and stays as an ordinary placement.
  - **`completeSession`** ticks/unticks a part. It takes the task **off Heute** when no open part is due any more
    (`is_today=false`, `today_date` via `todayDateFor(false)`) — the next part brings it back on its day because the anchor
    moved and `promoted_for_date` no longer matches. **It never completes the task** (the card offers "Aufgabe abhaken?"
    instead): auto-completing would fire celebration and streak for something the user may not consider done. It returns
    `{progress, celebration}`; the celebration is `ProgressStats::recordPerfectDayIfReached()` ("Perfekter Tag" when the
    ticked part cleared today's set), since no task was completed and `celebrationFor()` never runs.
  - A completed task keeps its parts (hidden everywhere by `active()`); reopening it brings them back.
- **`ProgressStats`** counts parts in the today-set: `todayListStatsByDay()` adds one entry per part (done = part ticked or
  task completed), `todaySetTaskIds()` the *open* parts — so a day whose only item was a part is perfect once the part is
  ticked, even though the task isn't complete.
- **`App\Livewire\SplitTaskSheet`** — the sheet, one global component in `layouts/app.blade.php` (only rendered with the
  Planer on), opened with `Livewire.dispatch('open-split-sheet', { taskId })` from: the edit sheet ("Auf mehrere Tage
  aufteilen …" / "Auf N Tage aufgeteilt · ändern"), a Planer backlog chip's split button, and the pill on a split card.
  It tells pages to refresh with the `plan-changed` event (`ManagesTasks::refreshAfterPlanChange()`,
  `Planner::refreshAfterPlanChange()` — empty bodies, the re-render is the point, like `captured`).
  - **Signature moment — "Rückwärts planen".** The sheet is a 14-day strip (two rows of seven) with each day's Arbeit-Block
    time as a bar, the deadline day flagged, days after it dimmed, and finished parts locked. Tapping a day drops a part on
    it (`.split-pop` spring); the part's minutes show as the forest-coloured share of that day's bar, or contour when the
    day would overflow, and a live line says whether it fits. The selection is Alpine state (`splitSheet` in `app.js`) so a
    tap costs no round trip; only the app's proposal (`suggest`, from the +/- stepper) and saving do. The initial
    proposal is computed server-side (`sheetConfig`) so the strip never opens empty and jumps.
- **Cards** show `partials/task-session-pill.blade.php` — dots + "Teil 2/3 · Mi 29.10.", signal-toned when the part is
  overdue — with a "Teil erledigt" tick once a part is due (`ManagesTasks::completeTaskPart`) and "Aufgabe abhaken?" when
  all parts are ticked. The project page's card shows a read-only line instead (the whole block is one `<button>`; a
  button can't nest in it).
- **Planer chips:** a part chip carries "Teil 2/3", a ✓ (`Planner::completeSession`) and an × that removes only that part
  (`removeSession`); dropping a part on the backlog does the same. The Zeitplan strip lists each open part and its tick
  marks only that part (`ManagesDeadlineItems::toggleDeadlinePartDone`). The focus card's suggestion reads
  "Tagesplan · Teil 1/3".
- **API / MCP / export:** `PUT|DELETE /api/tasks/{id}/split` (give `dates` or `parts`, plus optional `total_minutes`),
  `PATCH /api/task-sessions/{id}` (`done`), `sessions` on `GET /tasks/{id}`; MCP `split_task`, `unsplit_task`,
  `set_task_part_done`, `plan_task`/`unplan_task` accept `session_id`, `get_task`/`get_planner` expose parts (all under
  the Planer switch via `PlannerToolDefaults`); the export has `task_parts`.
- **Gotcha:** `promoteIfToday($user, $ids, $date)` promotes *every* given task when `$date` is today **and stamps their
  anchor `promoted_for_date = planned_date`** — so calling it for a task whose next part is *not* today flags it Heute
  wrongly and makes the cron skip the real day later. `saveSplit` only calls it when the earliest open part is today
  (caught by a test: a rollover case came back empty because the task had been flagged Heute).
- Deliberately out of scope: titles per part ("Gliederung", "Entwurf"), auto-redistributing missed parts, splitting
  without the Planer, a part shorter than 5 or longer than 600 minutes, and showing finished parts on the Planer board.
  Verification was tests + `npm run build` only — **no live browser pass** (the sheet's Alpine template, the strip's look at
  375 px and the drag of a part chip are unchecked in a real browser).

### Wochenplan (built)

A dedicated editing surface for the recurring side of the Zeitplan — the part of a week that's the
same every week (Schule, Training) shouldn't have to be replanned inside a real calendar week, and
until this feature there was nowhere to see or edit it as a whole. The materialisation mechanism this
builds on already existed (`EventTemplate` + `ScheduleEvent::materializeRange()`, see Schedule above) —
this feature is a proper front end for it, plus the one thing that genuinely didn't exist: switching
the whole week plan off for specific dates (Ferien, sick days).

- **`App\Livewire\WeekPlan`** (`/app/weekplan`, `route('weekplan')`) is an abstract Mon–Sun canvas — no
  calendar dates, just ISO weekdays 1–7. `templatesByWeekday()` buckets every recurring `EventTemplate`
  by the weekdays in its `recurrence` mask (a template on "1,3,5" appears in three buckets — same
  template id, rendered three times). Its mutation methods (`moveEvent`/`resizeEvent`/
  `quickCreateCategoryBlock`/`quickCreateTermin`/`startEditEvent`/`saveEventForm`/`deleteEvent`) are
  deliberately **named to match `ManagesSchedule`'s own method signatures**, even though they operate on
  `EventTemplate` (weekday-keyed) instead of `ScheduleEvent` (date-keyed) — this lets the existing
  `scheduleEvent`/`scheduleDraw` Alpine components (drag-move, drag-resize, draw-to-create, tap-to-edit)
  be reused **completely unmodified**. Those components only ever forward an opaque id/date string to
  `$wire`; feeding them a weekday number ("1".."7") instead of a date string costs nothing since neither
  component interprets that string itself. No new gesture code exists anywhere in this feature.
- **Editing an existing template propagates to near-future materialised occurrences.** Before this
  feature, a template's shape was fixed at creation (the Zeitplan's own "Wiederholen" checkbox only ever
  *creates* a template, never edits one) — so nothing had to reconcile an edit against rows already
  materialised for the current/next week. `WeekPlan::refreshMaterializedOccurrences()` (called after
  every `saveEventForm`/`moveEvent`/`resizeEvent`) finds that template's still-linked, not-cancelled,
  **strictly future** (`date > today`) occurrences and either updates them to the new title/colour/time,
  or — if the edited weekday mask no longer includes that occurrence's weekday — deletes the row outright
  (not tombstoned; `materializeRange()`'s dedup is presence-based, so a later re-added weekday
  regenerates cleanly with nothing left to work around). **Today's occurrence and every past one are
  deliberately never touched** — a template edit must not rewrite history or disturb something already
  under way. Without this, editing a block on the Wochenplan would silently not apply to a week that had
  already been materialised by opening the Zeitplan.
- **Mobile has no server-side day paging.** Unlike the Zeitplan (which pages through an unbounded range
  of real dates and must round-trip), the Wochenplan only ever has seven days, all loaded up front — so
  the mobile view renders all seven day-columns and shows one at a time with a client-only
  `x-data="{ focused: N }"` wrapper, no Livewire call involved in paging. **The wrapping container uses a
  fixed `h-[calc(100dvh-4rem)]`, not `min-h-`** — copied from the Zeitplan's own mobile view on purpose:
  the blocks inside position themselves with percentage `top`/`height`, which only resolves against a
  *definite* ancestor height. `min-height` lets the container auto-size to its content instead, which
  silently breaks every percentage down the chain (found by comparing computed styles against the
  Zeitplan's identical-looking markup, which works, until the `min-h-`/`h-` difference turned out to be
  the only difference).
- **Pausing** (Ferien, sick days, …) is **`App\Models\SchedulePause`** (`schedule_pauses`: `user_id,
  date, note?`, one row per date, unique per `(user_id, date)`) — deliberately one row per day rather
  than a date range, so a single day inside a longer pause can be switched back on independently (the
  requirement was explicitly "für einzelne Tage", not just whole ranges). `SchedulePause::pauseRange()`
  bulk-inserts (`insertOrIgnore`) one row per date in a Von–Bis span; `collapseToRanges()` re-groups a
  date-ascending list back into consecutive `[start, end]` runs for display (a gap of even one day starts
  a new range), so the "Pausen & Ferien" card can show "14.7.–3.8." instead of fifteen separate rows,
  while every row inside a range still expands into individual day-chips.
- **The pause is enforced in exactly one place: `ScheduleEvent::scopeVisible()`.** It now also excludes
  any template-sourced row (`template_id` not null) whose `date` has a matching `SchedulePause`, via a
  `whereNotExists` correlated subquery — manually placed events (`template_id` null) are always exempt,
  since a pause suspends the *template*, never something typed in by hand for that specific day. Every
  consumer that already reads through `visible()` — the Zeitplan, the dashboard's focus timer
  (`TaskBoard::scheduleToday`), both push-notification commands, `PrepareTomorrow` — is correctly
  pause-aware for free, with no changes to any of that code. **Pausing never touches `ScheduleEvent` rows
  at all** — it only ever inserts/deletes `SchedulePause` markers. This is deliberate: it means pausing
  is trivially reversible (un-pausing shows exactly what was there before, with zero regeneration logic),
  and a date that's paused before ever being viewed/materialised just never gets template rows in the
  first place, without `materializeRange()` needing to know pauses exist. `WeekPlan::unpauseDate()`/
  `unpauseRange()` additionally call `materializeRange()` for the freed date(s) immediately, so the normal
  blocks reappear without waiting for a separate Zeitplan visit.
- **The Zeitplan shows a quiet, non-alarming hint** on a paused day (a small "FERIEN" label under the
  day number, desktop; "· Ferien" appended to the date line, mobile) plus one summary line above the grid
  ("`N` Tage diese Woche pausiert — der Wochenplan füllt sie nicht. Verwalten →") linking back to
  `/app/weekplan` — an empty day should read as intentional, not broken.
- **Two signature moments, different budgets.** The header line ("So sieht dein normaler {Wochentag}
  aus.") is deliberately *not* the protected signature moment — just a cheap, good default that costs
  nothing and needs no special handling in review. The real signature moment is the **ripple**: saving a
  block that spans more than one weekday dispatches a browser event
  (`$this->dispatch('weekplan-ripple', days: [...])`) that a small `Livewire.on('weekplan-ripple', …)`
  listener in `resources/js/app.js` picks up, staggering a `.weekplan-ripple` CSS class (a 650ms
  `box-shadow` wash, `app.css`) across each affected day column roughly 70ms apart — a visible, immediate
  answer to "does this really apply to all of these days now" at the exact moment that becomes true,
  rather than something you'd otherwise only trust an abstract chip list about. A single-weekday save
  never dispatches it — nothing to visually connect.
- Not touched by this feature: the API/Shortcuts, a spontaneous "pause just today" shortcut from the
  Zeitplan itself (management stays centralised on the Wochenplan page), and overlapping-block layout on
  the grid (a pre-existing Zeitplan limitation, not newly solved here).

### Tagesrahmen, kurze Blöcke & Weg-/Pufferzeit (built)

Three reworks of the Zeitplan that shipped together because they share the two timeline block
partials, `app.css` and `app.js` — splitting them would have meant inventing intermediate states
that neither build nor test.

**Tagesrahmen — how long a day is.** The visible window was hardcoded `06:00–23:00` in three
components (`Schedule`, `WeekPlan`, `PrepareTomorrow`). It is now a setting with three tiers,
resolved in this order by **`App\Services\DayWindow`** (stateless, like `PomodoroCycle`/
`TaskSuggestor`/`DayPlanner`):

1. **this concrete date** — `schedule_day_bounds` (one row per date, same shape as `SchedulePause`
   and for the same reason: a single day has to be adjustable independently of any range around
   it), edited in the Zeitplan;
2. **this weekday** — `users.weekday_day_bounds` (nullable JSON; `null` means "no overrides", the
   same "untouched means default" shape as `header_badges`/`hidden_modules`), edited in the
   Wochenplan, which is the page that already answers "so sieht mein normaler Samstag aus";
3. **the account default** — `users.day_start_time`/`day_end_time`, Settings' **"Dein Tag"** card
   ("Ich stehe auf um" / "Ich gehe ins Bett um", immediate-save on `wire:change`). Mirrored in
   `User::$attributes` against the fresh-model gotcha (§10).

`App\Livewire\Concerns\ManagesDayBounds` + `partials/day-bounds-popover.blade.php` are shared by
the Zeitplan and the Wochenplan, so the two pages cannot drift on what a day frame means; only
which tier they write differs (`$boundsScope`). The entry point is a small chip under each column
header — hover-revealed while that row just follows the tier above it, permanently visible in
`contour` once it has a frame of its own, the same convention the task card's quick-date
affordance uses. On mobile the chip is always visible (no hover) and sits on its own centred line.

Two rules sit on top of the resolved setting before anything renders:

- **A 30-minute dimmed night margin on each side** (`DayWindow::NIGHT_MARGIN`, `.tl-night` in
  `app.css`, with a dashed horizon line), so a day has an edge rather than a hard cut. Rendered
  **per column** from that column's own setting, so a Saturday that starts later says so at a
  glance without reading the chip.
- **Automatic expansion to whole hours** around anything that would otherwise fall outside the
  frame — including a block's Weg-/Pufferzeit (`occupiedStartMinutes()`/`occupiedEndMinutes()`).
  A block must never silently disappear. The **stored setting is never rewritten** by the
  expansion: `frame()` returns `settingStart`/`settingEnd` separately, and the popover reads
  `settingForDate()`, not the frame. When it happens, the grid says so in one quiet line — without
  it the chip reads as broken ("I set 09:00–18:00, why does the axis start at 06:00?").

**The scale now follows from the span, not the other way round.** The desktop grid used to be
`span × 0.6px`, so a shorter day just made the page shorter. `DayWindow::ppm()` keeps the grid at
roughly `DESKTOP_GRID_HEIGHT` (640px) and derives px-per-minute from the span, clamped to
`MIN_PPM`/`MAX_PPM`. A shorter day therefore makes every block **taller**, which is what makes
short blocks legible at all. The default frame lands at 0.59 px/min, so nothing visibly changes
for an untouched account.

> **One shared frame per grid, except where it isn't forced.** A week grid has a single hour
> gutter, so all seven columns must agree on one scale — `frameForDates()`/`frameForWeekdays()`
> take the widest setting in the set. The **mobile** Wochenplan is the exception: it shows one
> weekday at a time (seven stacked `x-show` panels), so each panel carries its own gutter and its
> own frame (`WeekPlan::weekdayFrames()`). Without that, shortening Saturday on the very page
> where you set it changed nothing about the size of Saturday's blocks — found in review round 0.
> The mobile Zeitplan already worked this way (`$dayFrame`).

**Short blocks — the block is split, and density follows its measured height.** A block is as
tall as its duration; its content never was. One title row needs ~28px, which at the old fixed
scale was **47 minutes**, and the hover pencil needed the same — so every block under ~47 min
rendered its content *outside* its own bounds, over the next block. `overflow-hidden` sat on the
inner div, which is auto-height and therefore clipped nothing.

`partials/schedule-event.blade.php` and `partials/week-plan-event.blade.php` are now a **wrapper**
(`.tl-block`: position, gestures, never clipped — the day view's gutter label and the
Weg-/Pufferzeit bands hang outside it on purpose) around a **clipped body** (`.tl-body`). How much
that body shows is decided by **CSS container queries on its own height**, not by a duration in
minutes: minutes stopped being a usable proxy the moment the Tagesrahmen made the scale variable,
and were never one across desktop, phone and week view.

- `< 30px` — title only, set slightly smaller, `.tl-pad` without vertical padding.
- `≥ 30px` — plus the time line (`.tl-opt-time`).
- `≥ 46px` — plus the full attribute line (`.tl-opt-attrs`) and the edit pencil
  (`.tl-opt-pencil`); the compact colour dots (`.tl-opt-dots`) disappear at the same threshold.

The rules live in **plain CSS at the bottom of `app.css`, outside any `@layer`** — Tailwind
tree-shakes `@layer components` by class name, and a nested `@container` at-rule is exactly the
shape that is risky to hand to that scanner (§10). Everything is wrapped in
`@supports (container-type: size)` so a browser without support shows every tier rather than none.

**Signature moment — der kurze Block richtet sich auf.** A block too short to carry its own
content lifts to exactly the height it needs, then lies back down. Hover on a mouse
(`@pointerenter`/`@pointerleave`, gated on `$event.pointerType === 'mouse'` — a device-level
`pointer: coarse` query would be wrong on a touchscreen laptop driven by a real mouse, see §10);
on touch, **a single tap**, which was a dead gesture before this (it only armed the 320ms
double-tap window) and which is how touch reaches the edit pencil at all — `group-hover` never
fires there, so on a phone the pencil simply did not exist. The double-tap shortcut is unchanged.

- `min-height`, not `height`: a block that is already tall enough cannot move, and the top edge —
  which is the start time — stays exactly where it is.
- Whether to lift is decided by a **measured** `getBoundingClientRect().height`, never a duration.
- Only one block is ever lifted (a `schedule-block-settle` window event), and it settles on the
  next pointerdown outside any block (a document listener, bubble phase so the pencil's own
  `@pointerdown.stop` can protect it), on a real drag, and — on touch only — after 2.6s.
- **`LIFT_MIN_PX` (50) is deliberately NOT the `@container` threshold (46).** A container query
  sizes against the container's *content* box; the lift sets a `min-height` on the wrapper, a
  *border* box. The body's 1px border top and bottom left a lifted block two pixels short of the
  one tier it was lifted for — the pencil never appeared. Found in a real browser, by nothing
  else; `DayWindow::LIFT_MIN_PX`/`TIER_FULL_PX` document the relationship and a test pins it.
- **The length is changed on the lifted block.** The first version broke the resize gesture:
  the lift moved the bottom handle off the event's real end and held the block at >= 50px for
  the whole drag, so a short block could not be seen getting shorter (reported by Niels in
  use). Now both edges carry visible grip pills (on hover, and always while lifted) and a
  bottom-resize grows/shrinks the lifted height by exactly the dragged amount
  (`blockStyle`: `LIFT_MIN_PX + (end − origEnd) × ppm`), so the grip stays under the pointer
  1:1; `.tl-block-dragging` turns the lift's easing off during a drag, and `begin()` cancels a
  tap-lift's 2.6s auto-settle so a touch drag cannot lose its block halfway. Blocks **under 30
  minutes** — which never had handles at all, because two 6px strips would have covered their
  whole body — now get them too, inert (`pointer-events: none`) until lifted.
- **While dragging, a time bubble** sits on the wrapper next to the moving edge (below for a
  bottom-resize, above otherwise), outside the clipped body, so the live time stays readable
  even when the drag makes the block too short for its own time line. The resting time line is
  deliberately **server-rendered**, with the live `x-text` copy shown only while dragging and
  until the save returns (`pending`): a pure `x-text` label went stale after the Livewire
  re-render in a real browser — state and DB right, text wrong.

**Weg-/Pufferzeit.** `buffer_before`/`buffer_after` in minutes on `schedule_events` **and**
`event_templates` — a recurring block has to carry its travel time onto every occurrence
(`materializeRange()`, `applyTemplate()`, `WeekPlan::refreshMaterializedOccurrences()`), otherwise
it would have to be re-entered every week, which is what the Wochenplan exists to avoid. Two
number fields in both event forms, 0–240, offered for a Termin and a Kategorie block alike and
also for a recurring series (unlike linked tasks and attribute values, which belong to one
occurrence).

- Rendered as a **hatched extension of the block in its own colour** (`.tl-buf`, `.tl-buf-<token>`):
  no title, no gestures, `pointer-events: none`. Positioned in **percent of the block**, so a
  drag-move and a drag-resize carry it along with no second geometry to keep in sync.
- The day view puts the **departure time** above the start time in the gutter; knowing when to
  leave is the whole point of having entered one, and it would otherwise only be readable by
  opening the form.
- **`occupiedStartMinutes()`/`occupiedEndMinutes()` are deliberately distinct from
  `startMinutes()`/`endMinutes()`.** Only the timeline's frame and the "you have to leave now"
  push read the footprint; the Pomodoro timer, the focus strip and `DayPlanner`'s capacity all
  still read the entry itself — nothing is worked on while travelling.
- **`app:send-event-upcoming-notifications` counts it**: the threshold is
  `startInstantUtc − (5 + buffer_before)` and the body becomes "Los in 5 Minuten. …beginnt um
  17:30". A reminder that only arrives once you would already have had to leave is exactly the
  failure travel time exists to prevent.
- Read-only in `ScheduleEventResource`/`EventTemplateResource`: the timeline's footprint is wider
  than start/end, and an API client reading only those would be told the wrong thing.

Deliberately out of scope for this pass: laying overlapping blocks out side by side (a
pre-existing grid limitation, not newly caused here); computing travel time from real addresses or
maps; a warning when a journey overlaps the previous entry; **writing** Weg-/Pufferzeit over the
API/Shortcuts/MCP; mirroring the Tagesrahmen in the Planer and the Tagesüberblick; a day frame that
can be set past 23:30 or before 00:00 (`EARLIEST_START`/`LATEST_END` keep every stored value a
plain "HH:MM" with no 24:00 special case — the *frame* still reaches 24:00 through the margin and
the expansion); and a per-column scale on the **desktop** week grids, which one hour gutter makes
structurally impossible.

### Erinnerungen — "Nicht vergessen" (built)

A dated note that is **deliberately not a task**: "take the gym shoes to school on Wednesday". It sits in no list,
has no estimate, counts for no goal or streak and never shows up in Inbox/Planer/Fortschritt — the whole point is
that it no longer has to be smuggled into the Inbox. Branch `feature/reminders`.

- **`reminders`** (`user_id` cascade, `title` ≤ 120, `remind_on` date, `notify_evening_before`, `notify_on_day`,
  `acknowledged_at`, `notified_before_at`, `notified_on_at`) + **`App\Models\Reminder`**; `users` gained
  `reminder_evening_time` (19:00), `reminder_morning_time` (07:00), `reminder_smart_timing` (true), mirrored in
  `User::$attributes` against the fresh-model gotcha.
- **`App\Services\Reminders` is the one place the rules live**, so the sheet, QuickCapture, the REST API and MCP
  cannot drift: `create`/`update`/`acknowledge`/`delete` (validation incl. "not in the past", ≤ 1 year ahead, a cap of
  `MAX_UPCOMING` = 100; **moving a reminder clears its acknowledgement and both push stamps**, a rename does not; an
  existing reminder whose day has passed may keep that day when only its title is edited), `badges()`, `upcoming()`,
  `laterCount()`, `forDate()`, `dueNotifications()`, `onDayDueMinute()`, `pushPayload()`.
- **The badge row** is its own child Livewire component, **`App\Livewire\ReminderBadges`**, included once at the top of
  `partials/schedule-strip.blade.php` — so it appears above the Zeitstrahl on every list concept, desktop and mobile
  (each layout renders one instance; they stay in step through the `reminders-changed` event). Window: today …
  `BADGE_DAYS_AHEAD` (2) days; tone escalates quietly (neutral → contour the day before → overprint on the day;
  `signal` is never used, an open reminder is not an emergency). A reminder whose day has passed is simply gone. Further-out
  reminders get **one quiet "+N geplant" / "N Erinnerungen geplant" chip** — not worth a chip each, but it is the only way
  into the list while nothing is close; with nothing at all the row is an empty div (zero footprint).
- **Signature moment — "Eingepackt".** "Hab ich" folds the chip into a check mark whose stroke draws itself
  (`.reminder-fold` in `app.css`) and a line says what that changed: "Morgen früh kommt nichts mehr." / "Eingepackt —
  nichts mehr offen." / "Dann ist das erledigt.", then leaves after 3.4 s (Alpine timer). **How it works:** the server
  acknowledges immediately; `Reminders::badges()` keeps an acknowledged reminder for `ACK_LINGER_SECONDS` (8) and the
  chip's `wire:key` differs between open and done, so Livewire swaps in a fresh node and the animation plays once.
  (A client-side "play it, then call the server" would lose the acknowledgement if the page was left within the animation.)
- **`App\Livewire\ReminderSheet`** ("Alle Erinnerungen", one global component in `layouts/app.blade.php`, opened by
  `Livewire.dispatch('open-reminders', { id? })` from a chip, the Tagesüberblick tile or the "+N geplant" chip): list,
  add/edit form, a round "Hab ich"/reopen toggle per row, delete by the armed double-click.
- **QuickCapture** has a fourth task-adjacent target **"Erinnerung"** (`TARGETS` gained `reminder`, between To-Dos/Tasks
  and Gruppe): its section is always open like the Agenda's, with day chips (Morgen, Übermorgen, then weekday names — today
  is deliberately not a chip; the date field still takes it) and the two push switches. The date reuses `$date`
  (the Agenda's property), so `setTarget()` now drops it only for targets other than agenda/reminder. Day and switches
  survive a save (writing down the shoes and the water bottle for one Wednesday is the normal case). Always available —
  no `AppModules` entry, it is not a hideable page.
- **Pushes** — `app:send-reminder-notifications` (every minute, `bootstrap/app.php`): the evening before from
  `reminder_evening_time`, and on the day itself at `onDayDueMinute()`: the **morning time, or — with smart timing — earlier
  when the day's first block (its Weg-/Pufferzeit counted in, via `occupiedStartMinutes()`) starts before it, 30 minutes
  ahead of leaving, but never before 05:00**. Only pushes to devices that already enabled push (`PushNotifier`); nothing
  is toggleable besides the two per-reminder switches and the times, matching the support-channel pushes. Dedup is the
  `notified_*_at` stamps (a delayed tick still fires, a restart never repeats); **a push whose moment passed before the
  reminder existed (set up at 21:00 for tomorrow, evening push due 19:00) is only stamped, never sent** — a push seconds
  after creating the thing would be noise. An acknowledged reminder never pushes. The command also deletes reminders whose
  day is more than `PRUNE_AFTER_DAYS` (30) behind.
- **Vorbereitung** step 3 shows the target day's reminders as a tick-off checklist ("Nicht vergessen · morgen"; packing
  the bag is when you actually remember). **Tagesüberblick** gets a "Nicht vergessen" tile (today + tomorrow, open only),
  and its morning push summary counts today's open ones.
- **Settings → Benachrichtigungen** has the two clock times (autosave on change, `saveReminderTimes()`) and the smart-timing
  switch (`toggleReminderSmartTiming()`).
- **API / MCP / export:** `GET|POST /api/reminders`, `GET|PATCH|DELETE /api/reminders/{id}` (`acknowledged: true|false` in
  the PATCH); MCP `list_reminders`, `create_reminder`, `update_reminder`, `delete_reminder` (needs `mcp:delete` + exact
  `confirm_title`), `get_day_overview` carries `reminders`, `get_settings`/`update_settings` the three times; the export has
  `reminders`. Docs: `/docs/api` "Erinnerungen".
- Deliberately out of scope: recurring reminders ("jeden Mittwoch Sportsachen"), a reminder as an entry inside the
  Zeitplan, snooze, a per-reminder push time, and reminders shared with a class. **Verification was tests + `npm run build`
  only — no live browser pass** (the chip row's look at 375 px, the fold animation and the QuickCapture section are
  unchecked in a real browser).
### Agenda — Hausaufgaben & Prüfungen (built)
- A deliberately standalone page (`/app/agenda`, `route('agenda')`) for school deadlines — homework and
  exams — kept fully isolated from Task/Project/Schedule for now: no FK/relation, and it doesn't surface
  on the board, in Vorbereitung, or in Notfallmodus. A later integration isn't ruled out, just not part of
  this pass.
- **`App\Models\AgendaEntry`** — `user_id, agenda_space_id?, type(homework|exam), subject, title, notes,
  date, timestamps`. `subject` is free text (e.g. "Mathematik") — no separate Subject model yet.
  `dateLabel()`/`isOverdue()` mirror `Task::effectiveDateLabel()`/`Project::deadlineLabel()`
  (heute/morgen/Wochentag/d.m./überfällig), deliberately duplicated rather than shared, the same way those
  two already are with each other. `agenda_space_id` null = private (what every entry was before sharing
  existed); set = visible to that whole class. Scopes `forUser/visibleTo/inSpace/ofType/openFor/doneFor/
  withCompletionState/ordered` — see "Agenda — Klassen teilen" for why "done" is no longer a column.
- **`App\Livewire\Agenda`** (class-based, `#[Layout('layouts.app')]`) — its own component, no shared trait
  with `ManagesTasks`/`ManagesSchedule`. One form (`partials/agenda-entry-form.blade.php`) handles both
  create and edit (`editingId` null vs set), the same bottom-sheet/modal shell as
  `schedule-event-form.blade.php`, with the same kind of Hausaufgabe/Prüfung pill toggle. Every mutation
  resolves through a private `userEntry()` helper (`auth()->user()->agendaEntries()->findOrFail($id)`),
  mirroring `TaskBoard::userTask()` — a foreign id is simply invisible, never trusted.
- **Fach combobox** — the Fach field is free text with suggestions, not a fixed picker: a
  `#[Computed] existingSubjects()` (distinct subjects already used, `forUser`-scoped, sorted) feeds an
  Alpine dropdown under the input. Typing filters the suggestions client-side (no round trip per
  keystroke); picking one calls `$wire.set('formSubject', s)`; typing something that matches nothing just
  shows a "Neues Fach — einfach weitertippen" hint and free text is used as-is — there's no separate
  "neues Fach" step. The filter reads `$wire.formSubject` directly inside an Alpine getter (reactive
  without `.entangle()`, same pattern as `edit-sheet.blade.php`'s `x-show="$wire.editList === ...'"`)
  instead of a local Alpine copy, and the wrapper carries `wire:key="agenda-subject-field-{{
  $this->existingSubjects->count() }}"` — without that key, the `subjects: @js(...)` array baked into
  `x-data` would freeze at first mount (the un-keyed-`x-data`-frozen-across-a-morph trap, see *Known
  Issues*) and a subject added in one save would never appear in the dropdown until a full page reload;
  keying on the count forces Alpine to remount and re-read a fresh array exactly when the list changed.
  **Tab** accepts the top suggestion: a `@keydown.tab` handler on the Fach input (skipped when
  `shift.key` — backward tabbing is untouched) always `preventDefault()`s while the dropdown is open,
  fills `formSubject` with `filtered[0]` only if there's a non-empty query with a match (an empty field
  or a no-match query just advances focus, nothing is force-picked), then focuses `#agenda-form-title`
  directly via `document.getElementById` — `$refs` doesn't reach across the sibling field's separate
  `x-data` scope, so a plain id lookup is simpler than trying to thread a ref through. Always taking
  control of Tab (not just when autocompleting) avoids a race against Alpine's reactive close of the
  dropdown, since a still-visible suggestion button would otherwise sit earlier in native tab order than
  Titel.
- List view (`partials/agenda-entry.blade.php`): sorted by date ascending, a type badge (Hausaufgabe =
  forest, Prüfung = overprint) and a date badge (contour, signal once overdue) per row, completed entries
  collapsed behind a client-only Alpine disclosure ("N erledigt · anzeigen"). Delete uses the armed
  double-click pattern (never `confirm()`), same as everywhere else in the app.
- Nav entry in `layouts/app.blade.php`, same pill/mobile-dropdown treatment as Vorbereiten/Zeitplan/Notfall.
- No push notifications, no API endpoint (Sanctum) yet — purely a standalone Livewire page in this pass.

### Agenda — Klassen teilen (built)

The one multi-user surface in the app (see §1). A class shares **one list of homework and exams**; nothing
else is shared, and a private entry stays private.

- **`App\Models\AgendaSpace`** — `owner_id, name, invite_code, timestamps`. `belongsToMany User` (members,
  pivot `agenda_space_user`), `hasMany AgendaEntry`. Membership is a pivot, not a column on `users`, because
  one person can be in several spaces at once (a class plus a study group). `generateInviteCode()` produces
  6 characters from an alphabet **without `O/0` and `I/1`** — people read these off someone else's screen —
  and re-rolls on the (vanishingly unlikely) collision rather than letting the unique index throw.
  `findByInviteCode()` normalises case and punctuation, so `k7m 4xq` finds `K7M4XQ`.
- **"Done" is per person, not per entry** — `agenda_entry_completions` (`agenda_entry_id, user_id`, unique)
  holds one row per person who ticked something off. A class entry is finished by 22 people independently
  and nobody may clear it for anyone else, so it cannot be a column. **Private entries go through the same
  table** rather than keeping `is_done`: a private entry simply has exactly one person who can complete it,
  and unifying keeps "what's still open for me" a single `whereDoesntHave` instead of a branch over two
  mechanisms. `AgendaEntry::isDoneFor(User)` prefers the `done_for_me` flag that
  `scopeWithCompletionState()` selects alongside the row (`withCount` + `withExists`), so a 40-row list
  stays 3 queries instead of 80.
  > **`agenda_entries.is_done` still exists but is dead.** The completions migration backfills it and then
  > nothing reads it; it is removed from `$fillable` and `casts()` so an accidental write fails loudly.
  > Dropping the column is a separate, later commit (CLAUDE.md §8: two steps) — tracked in `TODO.md`.
- **`AgendaEntry::scopeVisibleTo(User)` is the only gate.** Own private entries **or** entries in a space the
  user belongs to. `Agenda::visibleEntry()` (formerly `userEntry()`) re-resolves every id through it, so a
  stranger's private entry and a class you never joined are equally invisible — and **every member may edit
  or delete what their class posted**, which is the agreed rule, and falls out of the scope for free.
  Writes have their own boundary: `formSpaceId` / `agendaSpaceId` are validated with `Rule::in($spaces)`, so
  an entry can never be filed into a class you're not in.
- **`App\Livewire\Concerns\ManagesAgendaSpaces`** — create/join/leave/delete/regenerate, shared by `Agenda`
  (the whole "Klassen" sheet, `partials/agenda-spaces-sheet.blade.php`) and `JoinAgendaSpace`, so the join
  rules live in one place. **Leaving is never destructive:** entries stay with the class they were written
  for; an owner who leaves hands ownership to the longest-standing remaining member; the last member out
  deletes the space, at which point `nullOnDelete` turns its entries back into private ones rather than
  discarding them. Deleting a space for everyone is the one owner-only action.
- **`App\Livewire\JoinAgendaSpace`** (`/app/agenda/join/{code}`, `route('agenda.join')`) — joins on a
  **button press, never on the GET**: a link pasted into a class chat gets fetched by link previewers long
  before a human clicks it. Unknown code and already-a-member each get their own state.
  > **`RegisteredUserController` redirects to `intended()`** because of this page. "Classmate without an
  > account follows the invite link" is the normal way people join, so *registration* — not just login —
  > has to hand them back to where they were going. Covered by a test.
- **List UI** — one date-sorted stream with a class badge per row, `von <name>` when a classmate wrote it,
  and a quiet class-progress indicator: a `h-1` bar (same visual language as `project-card`'s — `bg-line`
  track, `bg-forest` fill) **stacked over** its `5/22` count rather than beside it. Stacked because this row
  is a single dense line: side by side costs ~38px of the truncating title column, the stack ~10px and no
  extra row height (measured at 375px). Shown at every width — hiding it on mobile would hide it on the
  device this gets used on — and deliberately understated, since it is context, not a leaderboard, and must
  never outweigh the due date. Private entries get none: there is nothing to be "5 of 22" about when exactly
  one person can finish it. A second, quieter chip row filters by
  class, with a toggle between sorting by date (default — "what is due next" is the actual question) and
  grouping into one section per class. **The whole row only renders once the user is in a class**, so a solo
  Agenda looks exactly as it did before this feature.
- **Creating** — a "Für" pill row (`Nur ich` / each class) in both the entry form and QuickCapture's agenda
  target, again only rendered for someone actually in a class. `Agenda::defaultFormSpaceId()` (and
  QuickCapture's equivalent `defaultAgendaSpaceId()`) pick the default: filtered to one specific class, that
  class; filtered to "Nur ich", private; otherwise (including QuickCapture, which has no filter to follow)
  private too, **unless the user belongs to exactly one class**, in which case that one class — "which
  class" has only one possible answer, so there's nothing left to guess wrong. Two or more classes is still
  ambiguous and stays private. This landed after a user-simulation test caught the previous unconditional
  "otherwise private" default silently filing a brand-new class member's first-ever entry as private while
  they were looking at "Alle Räume" — the view joining a class lands you on, and exactly the moment sharing
  is most likely intended. The remaining two-or-more-classes gap is mitigated, not solved: the entry form's
  "Für" row always names the current choice in a caption line, private included (previously only the shared
  state had one), so an accidentally-private pick is never the one that stays quiet. QuickCapture's
  confirmation line names the class (`→ Agenda · Klasse 4b`) — sharing is its one capture with a consequence
  beyond your own list. Fach suggestions now read from every *visible* entry, so a classmate's "Französisch"
  autocompletes for everyone.

### Agenda — private Notizen auf geteilten Einträgen (built)

A shared entry's `notes` field is genuinely shared — any class member can read and edit it (see
"Agenda — Klassen teilen" above). This adds a second, independent note per entry that only the
viewing user ever sees or writes: **`agenda_entry_notes`** (`agenda_entry_id, user_id, notes` text,
unique per pair, `cascadeOnDelete` both FKs) — same reasoning as `agenda_entry_completions`: a
private note is inherently per-viewer, so it lives in its own table rather than a column on the
shared row. Unlike that table this one carries a value, not just presence, so
`AgendaEntry::setPrivateNoteFor()` deletes the row on an empty/cleared note rather than storing a
blank one (mirrors the shared `notes` field's own trim-to-null convention). There is deliberately
**no relation on `AgendaEntry` that returns every user's private notes at once** — the only way to
reach the table is `privateNoteFor(User)`/`setPrivateNoteFor(User, ?string)`, both always scoped by
the given user; rendering a list eager-loads the *current* user's own value via
`scopeWithPrivateNoteFor()`, a correlated subquery (`addSelect`) mirroring
`scopeWithCompletionState()`'s one-query idea rather than an eager-loaded `hasMany`, so there's no
code path that could ever load a classmate's note by accident.

- **Only offered once the entry is actually shared** (`formSpaceId !== null` in `Agenda.php`/the
  form partial) — a "Nur ich" entry already has exactly one viewer, so a second private field on it
  would just duplicate the note above it.
- **Edited inline in the same create/edit sheet** as the shared note
  (`agenda-entry-form.blade.php`), directly below it — not a separate screen. It doesn't exist as a
  visible field until you tap a small "+ Eigene Notiz · nur du" ghost link (the same ghost-reveal
  pattern the board uses for a task's own date); the first keystroke turns the ghost into a real
  textarea, and from then on a small dot-marked disclosure appears next to that entry in the list
  (`agenda-entry.blade.php`) — the one lasting, personal mark this feature leaves behind.
- **The shared Notiz field's own label gets a suffix** ("· sichtbar für die ganze Klasse") whenever
  the entry is shared, right where you're about to type. Added after a Round-4 user-simulation (see
  the feature-building process) showed a real user correctly avoided writing a personal note into
  the shared field — but also never discovered the private one at all, and worked around the goal
  entirely via an unrelated existing feature (promoting the homework into a personal task and using
  *that* task's own notes) instead of ever finding this one. Both labels now name which note is
  which before you write into either — not only after opening the private one.
- Switching a shared entry's "Für" back to "Nur ich" **does not delete** an already-saved private
  note — `saveEntry()` simply skips writing to `agenda_entry_notes` while `formSpaceId` is null, on
  the theory that a "Für" toggle isn't the same action as clearing the field. The note picks back up
  if the entry is ever shared again.

Not touched by this feature: QuickCapture's `agenda` target (it has no notes field for agenda
entries at all, shared or private), Markdown rendering (private notes stay plain text, matching the
shared note), the dashboard homework-preview strip.

### Agenda — Präsenz & Mitgliederverwaltung (built)

Who is in a class, and who is looking at it right now. Both only exist because the agenda is shared; nothing
here applies to the single-user rest of the app.

- **Presence is polled, not pushed.** `users.last_seen_at` + `POST /app/heartbeat`
  (`App\Http\Controllers\PresenceController`, `route('presence.heartbeat')`), beaten once a minute by a small
  block at the bottom of `resources/js/app.js`. Real presence channels would mean **Laravel Reverb plus a
  long-running daemon** on the production box, and this project has deliberately avoided both — there isn't
  even a queue worker (§9: cron is the only background requirement). One tiny POST a minute answers the same
  question for a class of ~25.
  - **Gated on `document.visibilityState`**, and the interval is torn down when the tab goes to the
    background. That's the whole point: "online" has to mean *using the app*, not *left a tab open on
    Tuesday*. A backgrounded tab goes stale by itself.
  - **`User::PRESENCE_TTL_SECONDS` is 150**, not 60 — deliberately longer than the beat interval so one
    missed beat plus latency doesn't flicker someone offline mid-look.
  - **`User::touchPresence()` writes through the query builder** (`->toBase()->update()`), so a beat per
    minute per open tab fires no model events and does **not** bump `updated_at`. Having recently looked at
    the app is not a change to the account.
  - **`isOnline()` compares raw UTC to raw UTC** on purpose. This is elapsed time, not a wall-clock reading,
    so `timezone_offset` must not enter into it — same reasoning as the Pomodoro countdown above.
    `lastSeenLabel()` is hand-rolled German ("gerade eben" / "vor 5 Min" / "vor 3 Std" / "vor 2 Tagen")
    rather than `diffForHumans()`, for the same reason `Task::effectiveDateLabel()` is: the app's locale
    isn't German and these are UI copy.
  - **Opting out stops the recording, not just the display.** `users.show_presence` (Settings → Allgemein,
    rendered only for someone actually in a class — elsewhere it's a switch over nothing);
    `Settings::toggleShowPresence()` also clears any timestamp already held, and `touchPresence()` returns
    early. Someone turning this off is asking not to be tracked, not merely not to be shown. Default is
    **true**: an always-empty presence list reads as a broken feature, and the only people who can see it
    are classmates in a space the user chose to join.
  > **`User` declares `protected $attributes = ['show_presence' => true]`** mirroring the DB default, and it
  > is load-bearing. Without it a freshly created user carries `null` there until reloaded (the fresh-model
  > gotcha in §10) — `null` is falsy, so the first heartbeat after registration was silently skipped, and
  > `toggleShowPresence()` computed `! null === true` and switched the setting *on* when the user asked to
  > turn it off. Caught by tests, but it was a real bug, not a test artifact.
- **Member management is master/detail inside the existing Klassen sheet**, not a second modal stacked on the
  first and not a new route: `$managingSpaceId` null = the list of classes, set = that class's members, with
  a back arrow in the sheet header. `openMembers()` resolves the id through the user's own memberships, so a
  class you're not in never even opens. Deleting or leaving the class being managed drops back to the list,
  so the sheet never sits on a view of a space that's gone.
  - Each class row carries a live **"N online"** count that doubles as the way in. `spaces()` therefore
    eager-loads `members` — the count is a TTL comparison per member, not something SQL can count.
  - The member list **sorts online first, then alphabetically** (in PHP, since "online" isn't a column):
    "who is here right now" is the question the list exists to answer, so it shouldn't need scanning. A
    member who opted out gets **no label at all** rather than "offline" — printing "offline" would leak the
    difference between *away* and *asked not to be tracked*.
  - `wire:poll.30s.visible` keeps it fresh. **The `.visible` is not optional:** the sheet stays in the DOM
    with `display: none` when closed, so without it a shut panel would keep polling forever.
  - **`removeMember()` and `transferOwnership()` are owner-only** — unlike editing entries, which any member
    may. A classmate fixing a typo is routine; one classmate throwing another out of the shared agenda is
    not. Both go through `ownedSpace()` + `$space->members()->findOrFail()`, so an id for a non-member 404s
    like every other id in this app (`abort()`'s `HttpException` does *not* propagate out of a Livewire
    action the way `ModelNotFoundException` does — that's why it isn't `abort_unless`). Removing keeps the
    entries that person wrote with the class, exactly as leaving does; the owner can't remove themselves
    (that's "Verlassen", which hands ownership over properly). `transferOwnership()` exists so that leaving
    isn't the only way to pass on the admin role.

### Dashboard — Hausaufgaben-Vorschau & Tagesfokus-Brücke (built)

A small, deliberately narrow bridge between two systems this app otherwise keeps isolated (see
"Agenda — Hausaufgaben & Prüfungen" above): Agenda homework and the board's Today focus.

- **The preview strip** (`partials/homework-preview-strip.blade.php`, included from `task-board.blade.php`
  on both desktop and mobile, `TaskBoard::homeworkPreview()` → `AgendaEntry::homeworkPreviewFor()`) shows
  open homework due within `AgendaEntry::DASHBOARD_PREVIEW_WEEKDAYS` weekdays as a horizontally-scrolling
  row of compact cards — date badge, subject, title, expandable note, and its own "mark done" checkbox
  (`toggleHomeworkPreviewDone`). Gated by `users.homework_preview_enabled` (default true, Settings toggle);
  zero footprint when off or nothing's due, same pattern as every other optional dashboard card.
- **Promoting a card into Today** — desktop drags a card into a Todos/Tasks column's Heute zone; mobile
  swipes a card **up** (deliberately vertical, not the horizontal swipe used everywhere else for tasks —
  the strip itself scrolls horizontally, so a horizontal swipe-to-act on a card inside it would fight that
  native scroll on every touch; vertical is the one axis nothing else in the strip is already using). Both
  call **`TaskBoard::promoteHomeworkToday(int $agendaEntryId, string $list)`**: reuses an already-active
  linked task if one exists (dragging/swiping the same homework twice re-confirms it, never duplicates —
  keyed on a new nullable **`tasks.agenda_entry_id`** FK, `nullOnDelete` like `group_id`/`project_id`),
  otherwise creates one carrying the homework's `subject: title`, its date as the task's `deadline`, and
  its note (escaped for a leading `-`/`*`/`#`/ordered-list marker only — Agenda notes are plain text, Task
  notes are Markdown source, and an unescaped note starting with one of those would silently render as a
  bullet/heading once living on the task; ordinary prose is untouched). `$list` is `'todos'`/`'tasks'` for
  a real desktop drop zone, or the mobile swipe's `'today'` sentinel, which — like anything else that isn't
  a genuine Today list — falls back to `'tasks'`. An already-promoted card loses its `data-id` (mirroring
  the completed-task-card convention) so a second drag/swipe is impossible rather than silently harmless,
  and shows a quiet forest "Heute" chip instead of its date badge — `TaskBoard::promotedHomeworkEntryIds()`
  (one query, active tasks with a non-null `agenda_entry_id`) drives this without N+1.
  - **Desktop mechanics** (`resources/js/app.js`) — `window.homeworkDragSource(el, wire)` is its own small
    Sortable instance (`group: { name: 'homework-preview', put: false }`, `draggable: '[data-id]'` so an
    already-promoted card can't even be picked up, `sort: false` since the strip has no manual order),
    deliberately separate from `boardSortable` since this list holds AgendaEntry ids, not Task ids, and
    must never feed `wire.reorder()`. `window.boardSortable`'s own `group` option is now conditional —
    only a Today zone (`el.dataset.today === 'true'`) becomes `{ name: 'board', put: ['board',
    'homework-preview'] }`; every other column stays plain `'board'` and therefore can't accept a homework
    drop at all. `homeworkDragSource`'s `onEnd` fires on the *origin* (this instance) with `evt.to` naming
    the destination — the exact same pattern `boardSortable`'s own `onEnd` already relies on for "dropped
    onto a project card" (its `to.dataset.list === undefined` guard). A rejected drop (anywhere without
    `data-today="true"`) just leaves `evt.to === el`, a no-op.
  - **Mobile mechanics** — `homeworkSwipeCard`, a small dedicated Alpine component (not a reuse of the
    board's own `swipeCard`, which is hardcoded to the horizontal axis and to `$wire.swipeIntent`): same
    lock-on-dominant-axis / resist-the-dead-side / spring-back shape, read on `dy` instead of `dx`. A
    downward drag is the dead side (resists, never commits); reaching the threshold upward flies the card
    off and calls `$wire.promoteHomeworkToday(id, 'today')`, mirroring `swipeCard.fire()`'s own
    fly-then-call timing. `touch-pan-x` (not the task cards' `touch-pan-y`) lets the strip's native
    horizontal scroll through on an unlocked gesture.
  - **The same card partial serves both breakpoints** — unlike full task cards (`task-card.blade.php` vs
    `task-card-mobile.blade.php`), a homework preview card is identically shaped at both sizes, so
    `homework-preview-strip.blade.php` takes an `$interaction` param (`'drag'` at the desktop include site,
    `'swipe'` at the mobile one — same pattern `$spacing` already used for a different reason) rather than
    forking into two files: only the `x-init`/`x-data` wiring branches, the card markup is written once.
- **The signature moment — finishing the loop, quietly.** Completing a homework-derived task also completes
  the linked Agenda entry, and un-completing reverses it — no second trip to Agenda, no risk of doing the
  same homework "twice" (once on the board, once forgotten in Agenda). **`Task::syncLinkedAgendaEntry(User
  $user, bool $done)`** is the one place this logic lives (a no-op whenever `agenda_entry_id` is null, i.e.
  for every ordinary task): it's wired into all three places a task's completion can flip —
  `ManagesTasks::toggleComplete()` (board/project/group pages), `Schedule::toggleDeadlineTaskDone()` (which
  already deliberately duplicates `toggleComplete()`, see that section above), and the API's `PATCH
  /tasks/{id}` when `is_completed` is part of the payload (Shortcuts-driven completion behaves identically
  to the UI). The strip's own checkbox (`toggleHomeworkPreviewDone`) is the mirror image: if an already-
  promoted task exists (active or completed — whichever is more recently touched wins the rare case where
  both somehow exist), it routes through `$this->toggleComplete($task->id)` instead of touching the entry a
  second time directly, so the usual completion side effects (celebrations included) fire no matter which
  checkbox you actually tap, and the two records can't drift out of sync.
- **A small provenance icon** (the same document glyph as the strip's own header badge) marks a homework-
  derived task on its card face — `task-card.blade.php`, `task-card-mobile.blade.php`, and
  `project-task-card.blade.php` all check `$task->agenda_entry_id`, since the edit sheet can still move such
  a task into a project later and the icon should follow it there.
- **Dragging a homework-derived task card back onto the strip undoes the promotion** —
  `TaskBoard::removeHomeworkFromToday(int $id)` deletes the task (guarded: a no-op unless
  `agenda_entry_id` is actually set, defense-in-depth against the client-side gate ever being wrong) and
  leaves the Agenda entry itself completely untouched, so it simply becomes open and re-promotable again,
  exactly as if it had never been dragged in — the desktop-only mirror image of `promoteHomeworkToday()`.
  Both directions share **one** Sortable instance (`window.homeworkDragSource`, desktop only — see
  mobile note below): its `group.put` is a **function**, not the `true`/array shorthand used elsewhere,
  checking `dragEl.dataset.homework === 'true'` (set on `task-card.blade.php`'s root only when
  `agenda_entry_id` is non-null) — an ordinary task dropped on the strip bounces back untouched, the same
  as dropping on any other zone it isn't welcome in. The incoming drop is handled by `onAdd` (mirroring
  `projectDropZone`'s exact shape: read `evt.item.dataset.id`, `evt.item.remove()`, call the wire method);
  the *outgoing* promote drop still needs no changes to `window.boardSortable` at all — a card dropped on
  the strip lands in a zone with no `data-list`, so `boardSortable`'s own pre-existing
  `to.dataset.list === undefined` guard (written for "dropped onto a project card") already makes its
  `onEnd` bail out silently, exactly the same free ride `projectDropZone`/`newProjectDropZone` already get.
  **Mobile has no equivalent gesture** — deliberately: mobile's `swipeCard` already spends both directions
  on a Today-flagged task (`right: 'untoday'`, `left: 'edit'`), and the existing armed-double-click delete
  button already reaches the identical end state (task gone, entry untouched, re-promotable), so a mobile
  swipe-to-remove would only duplicate a path that already exists rather than add one.
- Deliberately out of scope for this pass: exam entries (`type=exam`, the strip itself only ever shows
  homework); any promotion entry point on the Agenda page itself, QuickCapture, or the Zeitplan's deadline
  strip (only its *existing* `toggleDeadlineTaskDone` gained the completion echo, no new gesture there).

### Tagesüberblick (built)

A "here's your day" page (`App\Livewire\DayPreview`, `/app/today`, `route('today')`) reached via a
silent dot on its own header icon rather than a screen you have to remember to open — deliberately not in
`AppModules::CATALOG` (same "always reachable" precedent as the Board/Settings themselves), and deliberately
its own page rather than an overlay/toast, per an explicit product decision made while planning it.

- **The seen-flag is time-of-day independent.** `users.day_preview_seen_on` (a local-calendar-date column,
  same shape as `prepared_on`) is stamped the instant the page mounts — `User::hasSeenDayPreviewToday()`/
  `markDayPreviewSeen()` — and the header dot (`layouts/app.blade.php`) reads it with no morning/evening
  window at all, unlike Vorbereitung's own half-day concept: the first visit of the local day clears it,
  whatever the hour. Revisiting later the same day shows fresh live data, not a frozen first-visit snapshot
  — same convention Fortschritt's own numbers already follow.
- **`App\Services\DayPreviewData`** is a deliberately new, standalone read service rather than reusing
  `TaskBoard`'s/`Schedule`'s own computed properties — those hang off each component's own live state
  (current week, current list, current list-concept board shape), while this reads "today" flat and once,
  the same simplification `TaskSuggestor`/`DayPlanner`/the MCP server's `get_board` already make. Every read
  is concept-agnostic (ignores `tasks.list`) and module-aware (`AppModules::isVisible()` gates the Zeitplan
  card and the Agenda tile; a hidden module's tile disappears entirely, never a "0" or empty card).
- **Content**: **"Für heute"** leads as the highlighted card and lists every flagged task, tickable in place
  (ticked ones stay, struck through; empty → a "Jetzt vorbereiten" link into Vorbereitung). Below it small
  cards: Fällig (count + overdue count), Agenda (hidden when empty or the module's off), Nicht vergessen,
  Bastelidee (only when nothing is flagged today), Tagesziel; then "Zeitplan heute". **Fällig and Agenda open a
  sheet** (`components/day-sheet.blade.php`, always rendered and toggled by Alpine, so no round trip) with
  *every* entry; rows are `partials/day-preview-row.blade.php`.
- **Actions** (`App\Livewire\DayPreview`, ticking via the `ManagesDeadlineItems` trait): tick/untick,
  "Heute" (an Inbox task moves to Tasks; never a project task), "Alle Überfälligen auf heute", and "Morgen",
  which only moves a soft Wunschtermin — **a hard deadline is never pushed**. `$tickedTasks`/`$tickedAgenda`
  keep just-ticked rows listed so a mis-tap can be undone.
- **Auto-open (opt-in)** — `users.day_preview_auto_open` (default false; Settings → Allgemein, also MCP
  `update_settings`). `User::startRouteName()` sends `/` and `/dashboard` here on the day's first start, never
  before onboarding. Only those entry points ask it: deep links and notifications are never redirected.
- **Notfallmodus replaces all of the above** with a roadmap card: `DayPreviewData::emergency()` builds one
  ordered node list from the project's real completed tasks (by `completed_at`, a genuine sequence, not an
  anonymous count) followed by its real remaining active tasks, each tagged `done`/`current`/`upcoming`; a
  project with more history than `ROADMAP_CAP` (8) collapses its oldest done nodes behind one leading
  `overflow` node rather than fabricating or dropping data. The connecting line between nodes doubles as a
  progress bar (filled up through the done nodes, grey after) — the "roadmap that's also a progress bar"
  ask this shipped from.
- **Greeting pools and streak-milestone messages live in `config/day_preview.php`, not as PHP class
  constants** — a plain array file, editable without touching code, explicitly asked for so greetings could
  be tweaked without opening the codebase. One line is picked at random per visit from whichever pool
  matches the user's own local hour (morning/midday/evening); `:name` is replaced with the user's real name.
  An exact streak-day match in the `milestones` sub-array always wins over the pool for that one visit —
  deliberately just text, never the confetti/ring overlay `ProgressStats::celebrationFor()` drives
  elsewhere, which stays reserved for a task completion actually crossing a threshold. An emptied-out pool
  falls back to one plain line rather than crashing on `array_rand([])`.
- **Signature moment — the dot becomes the flame.** Clicking the header entry point plays a launch-burst
  animation (`.day-preview-launch`, `app.css`) on the icon itself; the destination page's streak pill plays
  a matching pop-in (`.day-preview-arrive`). A deliberate two-part simplification of the originally-pitched
  continuous cross-page morph — a real `wire:navigate` SPA jump can't reliably track one shared element
  through the swap — built from the same one-shot-CSS-animation technique the weekplan ripple and the
  header badge's own "proof of destination" wash already use.
- **A once-a-day morning push** ("Dein Tag ist bereit" or another pool title, see below,
  `App\Console\Commands\SendDayPreviewNotifications`, every minute per the scheduler) for anyone with
  `users.notify_day_preview` on (Settings' Benachrichtigungen card, immediate-save toggle, same shape as
  `notify_streak_risk`). **The trigger time is per-user** — `users.day_preview_notification_time` (HH:MM,
  default `07:30`), a revealed field right under the toggle that autosaves on `wire:change`
  (`saveDayPreviewNotificationTime()`), same shape as `daily_reminder_time` — deliberately moved out of
  config after shipping it there first, once asked for per-person control rather than one app-wide time.
  **The title is still picked at random per push** from `config('day_preview.notification.titles')` (a
  plain list, editable without touching code, same pool mechanism the greetings use) — falls back to one
  plain default if the list is ever emptied out. Dedup is `users.day_preview_notification_sent_on`
  (due-check, not an exact-minute match, so a delayed/missed cron tick still fires on the next run).
  **The body is never a static config string** — `DayPreviewData::notificationSummary()` builds a live
  one-line summary ("2 Aufgaben für heute, 1 Termin, 1 Aufgabe fällig.", correctly singular/plural per
  part, "Nichts Dringendes — ein ruhiger Tag." when everything's empty) from the exact same reads the page
  itself renders from, so the push can never drift from what opening the page shows.
- Deliberately out of scope for this pass: an `AppModules`/landing-page catalog entry for this page, a
  `FeatureAnnouncement` draft (admin-only editor, same reasoning several other features in this file already
  give for skipping it in-session), real schedule-capacity math for the Bastelidee trigger, and the fuller
  Runde 1–4 review ritual (empty/full/misused states, a user-simulation pass) — what shipped is a Runde-0
  requirements pass plus real browser spot-checks against a live dev account, not the full review.

### Header-Badges (built)

Small ambient shortcuts in the header — an icon plus a short count/snippet that links straight to the
page it's about, fully user-configured (which ones, in what order). Before this, the header only ever
showed one hardcoded indicator (the streak), always in the same spot.

- **`App\Services\HeaderBadges`** — stateless, like `ProgressStats`/`TaskSuggestor`. `CATALOG` is the
  fixed set of six possible badges (`streak`, `agenda`, `today`, `schedule`, `goal`, `emergency`), each
  with a label, target route, and a flat Topografie `tone` (`ink` = neutral border, same look the streak
  badge used at its lowest tier; `emergency` = `signal`, matching that badge's colour everywhere else in
  the app). `DEFAULT_ENABLED = ['streak', 'agenda']` — the two explicitly asked for; the other four ship
  in the catalog but disabled, opt-in via Settings.
  - **`preferenceRowsFor(User)`** — every catalog key, in the user's order, with its `enabled` flag.
    `users.header_badges` (nullable JSON) is `null` for anyone who has never opened the card: that reads
    as "use `DEFAULT_ENABLED`", not an empty header — the point is that the feature is visible on day one
    for existing accounts, not just newly-registered ones. The moment a user saves *any* change, their
    own `{key, enabled}` list is stored and used **verbatim** from then on; a catalog key missing from
    that stored list (either because a future release adds one, or because of the stored/never-customised
    split above) is appended at the end, **disabled** — a new badge type never silently activates itself
    inside a list someone already curated.
  - **`visibleFor(User)`** — the enabled rows, in order, each resolved to real content; a resolver
    returns `null` the moment it has nothing to show and the row is dropped **entirely**, never rendered
    as a "0" or empty pill — the same rule the streak badge already followed before this existed, now
    generalised to all six. `schedule`'s resolver is deliberately scoped to **today only** (current event,
    else the next one still to come today, else hidden) — a header badge answers "what's next", reaching
    into tomorrow is what the Zeitplan page itself is for.
  - `layouts/app.blade.php` mounts `<livewire:header-badge-row />` (`App\Livewire\HeaderBadgeRow`), which
    calls `HeaderBadges::visibleFor()` and loops over `partials/header-badge.blade.php`, one `<a
    wire:navigate>` per badge. The component root is `display: contents`, so the row's own `overflow-x-auto`
    wrapper (`max-w-[45vw]` on mobile, see the Mobile Header Redesign section below for why it isn't the
    original 38vw) is still the direct flex child — the safety net for more than a couple of enabled badges
    on a narrow phone, same pattern as the homework preview strip. An empty row leaves no footprint.
- **Live updates (built).** The row used to be plain Blade in the layout and only caught up on the next
  full page load (completing a task left "Tagesziel" on its old count). Now a global hook in
  `resources/js/app.js` (the "Live header badges" block) refreshes the component: after any Livewire
  message that carried a *real* action succeeds (`Livewire.interceptMessage`; polls, `$refresh`, `$commit`
  live-model syncs and `__dispatch` are ignored), debounced 120ms so a drag or a run of quick ticks is one
  refresh; every 60s while the tab is visible and on `visibilitychange` (the Zeitplan badge goes stale with
  the clock alone, and a class agenda can change under you). A refresh that fails is silent — a
  header-only request gets `preventDefault()` on its error, so neither Livewire's error modal nor the
  native "page expired" `confirm()` ever fire for a background refresh. No page component needs to know
  the row exists; that's the point of the global hook (the "audit every write site" lesson, §10, would
  otherwise apply to every action in the app). The `streak` badge's `celebrate` handler waits for a pending
  refresh (`window.headerBadgesSettled()`, capped at 1.5s) so the flying spark / ignite happens on the badge
  as it is *after* the completion — including one that only exists because of it (streak 0 → 1) — and is
  never wiped by a later morph. The avatar menu's own streak number and the emergency/day-preview dots are
  still per-page-load.
- **Signature moment — "die Zahl rollt".** `HeaderBadgeRow::$seen` (a `#[Locked]` map of the previous
  render's badges; `null` on the first render, which deliberately flags nothing — arriving on a page is not
  an event) lets the view tell `changed`/`appeared` from *there all along*. A changed value is a genuinely
  new node (`wire:key` includes the text) that slides up (`badge-value-in`) plus one inset wash in the pill's
  tone (`badge-wash`; skipped on the streak, whose `flame-ignite` owns that pill's colour moment); the
  replaced value is rendered once more as an absolutely-positioned ghost that slides out
  (`badge-value-out`); a badge that just gained content grows in (`badge-grow-in`); one that just lost it is
  rendered once more as an inert `leaving` ghost (no href/tooltip, `aria-hidden`) that collapses away
  (`badge-collapse-out`). The ghosts are **server-rendered on purpose**: Livewire's morph removes *keyed*
  nodes via raw `.remove()`/`replaceWith()` in `patchChildren` without calling its `morph.removing` hook, so
  a client-side "animate it out first" hook never fires for them (found live; only the unkeyed-removal path
  calls it). A ghost lingers, invisible, until the next refresh drops it. The wash is `inset` because the
  row scrolls (`overflow-x-auto` clips an outward ring). Reduced motion is handled by the global
  animation-collapse rule.
- **Settings' "Header-Badges" card** (Allgemein tab) — one draggable list of **every** catalog badge
  (enabled and disabled alike), each row a drag handle + label + the same immediate-save toggle switch
  used elsewhere in Settings. `Settings::toggleHeaderBadge()`/`reorderHeaderBadges()` both round-trip
  through `HeaderBadges::preferenceRowsFor()` so the persisted shape is always the full six-row list, not
  a partial diff. Dragging is `window.headerBadgesSortable` (`resources/js/app.js`), a copy of the
  existing `emergencySortable` pattern (own group name, `onEnd` persists the whole order) — no new gesture
  code, and no `x-init` re-registration guard needed either: that gotcha (§10) is specifically about a
  Livewire **component root**, and this sortable container is a plain nested element, same as
  `emergencySortable`'s own container.
- **Signature moment — the Zeitplan badge proves its destination.** Its link is `?event={id}`, not a bare
  `/app/schedule` — `Schedule::mount()` reads that query param, resolves it ownership-scoped
  (`ScheduleEvent::forUser($user)->visible()->find()`, silently ignored if stale/foreign/missing, never a
  broken page load), and calls the existing `focusDate()` so the event's own day is what's on screen even
  outside the current week. `Schedule::$highlightEventId` flows automatically into
  `partials/schedule-event.blade.php` (a Livewire component's public properties reach every `@include`d
  partial without being passed explicitly) as a `badge-jump-highlight` class — a single-fire, 1.4s
  `box-shadow` wash in `contour` (`app.css`, modelled directly on the existing `weekplan-ripple` keyframe,
  just slower/calmer since it's greeting a page load rather than confirming a save). The other badges
  don't get an equivalent: `agenda`/`today` point at a list, not one specific row, so there's nothing
  singular to prove.
- **The `today` badge's mobile deep link** — its href carries `?tab=today`; `TaskBoard::mount()` (new —
  the component previously had none) reads it and seeds `$mobileTab` directly. Desktop has no separate
  Today view to jump to (Heute-flagged tasks already surface pinned inside their own board column), so the
  param is simply inert there — not worth a bespoke desktop treatment for one query string.
- Deliberately out of scope for this pass: a hover/long-press preview popover for any badge, and
  API/Shortcuts support for reading or writing `header_badges`.

### Mobile Header Redesign (built)

The mobile header had accumulated the streak badge, the customizable Header-Badges row, the "Mehr"
dropdown and the avatar/profile dropdown — two near-identical round icon-button triggers sitting close
together on a narrow phone turned out to be the actual source of the "überladen" (cluttered) feeling,
more than the badges themselves. Two structural changes, on top of the badges' own established
horizontal-scroll safety net (unchanged):

- **The wordmark hides below `sm`** (`layouts/app.blade.php`) — the logo icon alone already carries the
  brand, same "text defers to icon on mobile" convention every other header label already followed
  (avatar name, "Mehr" label). Frees real width without losing brand identity at any breakpoint desktop
  users would notice.
- **"Mehr" folds into the avatar menu on mobile.** The standalone "Mehr" trigger+panel is now
  `hidden sm:block` — desktop keeps exactly the two separate dropdowns it always had (a deliberate, still
  valid decision — see the original Header-Badges/"Mehr" docs above). Below `sm`, the avatar button is the
  *only* menu trigger; its dropdown gains a mobile-only (`sm:hidden`) "Weitere Funktionen" section at the
  top, holding the same feature links. Both places render through **`partials/mehr-nav-links.blade.php`**
  (extracted from the old inline `@if` chain) so the desktop panel and the mobile section can never drift
  apart — the same "shared partial" lesson this app has already learned a few times. The partial
  deliberately **recomputes its own show-nav flags from `auth()->user()`** rather than trusting variables
  passed in from the including view, sidestepping the "Blade partial silently overwrites a caller-passed
  variable" trap entirely rather than relying on `??` guards everywhere (see Known Issues).
  - **The emergency dot moves to the avatar button on mobile** (`sm:hidden`, absolute-positioned on the
    circle) — the standalone "Mehr" button's own ambient "you're in an emergency, even with the menu
    closed" signal (desktop, unchanged) has no home once that button hides on mobile, and this is a
    safety-relevant signal that must not silently disappear.
  - **Header-Badges' `max-w` bumped 38vw → 45vw on mobile** — freed real width from the two changes above
    means the badge row needs its own horizontal scroll less often before a realistic badge selection
    fits without it. Still capped, still scrollable — the safety net is unchanged, just less eagerly
    triggered.
  - **Signature moment — "nichts ist weg, nur zusammengeführt."** The first time the newly-combined mobile
    menu opens, its "Weitere Funktionen" links fan in from the avatar circle, staggered ~35ms apart
    (`.header-menu-fan-in` in `app.css`, driven by `partials/mehr-nav-links.blade.php`'s `$stagger` param
    — `true` only for the mobile copy, the desktop panel opens instantly with no flourish). A quick, calm
    proof that folding two triggers into one didn't quietly remove anything. Restarts every time the menu
    reopens for free — Alpine's `x-show` toggles the panel's own `display: none`, and a CSS animation on a
    display:none-d descendant restarts from its 0% state the next time it's shown, no JS bookkeeping
    needed. Respects `prefers-reduced-motion` via the existing global animation-collapse rule.
- Deliberately out of scope for this pass: a scroll-triggered collapsing header (considered as an
  alternative signature moment — bigger engineering surface, harder to verify without a live browser
  session, deferred), and any further reduction of the badges row itself (it already had a working,
  established pattern before this — see Header-Badges above).

### Modul-Sichtbarkeit & Startseite (built)

Lets a user hide any of the app's optional feature pages and choose which page opens by default —
built for the "single user, but the Agenda can be shared with a class" case (§1): a classmate who
only cares about the shared class Agenda can declutter everything else and land straight on it.
Deliberately built as a foundation for two features that don't exist yet — an onboarding tutorial
that should only cover currently-visible modules, and an admin-authored feature-announcement system
— so the catalog is additive/extensible rather than a one-off pair of settings.

- **`App\Services\AppModules`** — a stateless catalog, `CATALOG` mirroring `HeaderBadges::CATALOG`'s
  shape: seven hideable keys (`prepare`, `schedule`, `weekplan`, `agenda`, `crafts`, `emergency`,
  `progress`), each with a label, a one-line description, and the route name its nav entries and
  its landing-page choice point at. **The Board (`app`) and Settings are never in this catalog** —
  they're the app's core surface (QuickCapture's default target, the only place Inbox/Projects/
  Groups live) and the always-safe fallback; hiding either would strand the user with no way back
  in. A feature with its own dedicated on/off toggle (e.g. a default-off `*_enabled` column
  explained inline in Settings) belongs there, not duplicated here — this catalog is only for pages
  that were previously always-on and are only now becoming optional.
  - `isVisible(User, key)` / `hiddenKeys(User)` — **`users.hidden_modules`** (nullable JSON) is
    `null` for anyone who never opens the card, meaning "nothing hidden" — same "untouched means
    default" shape as `header_badges`, just inverted: a hide-list needs no merge-with-catalog logic
    the way an enable-list would, since "not in the list" already means visible. Any key outside the
    catalog (an unknown/future key) is always visible — this only ever hides something explicitly
    listed.
  - `rowsFor(User)` — the catalog in fixed order, each row carrying its current `hidden` flag; what
    Settings' "Module" card renders.
  - `landingPageOptions(User)` — the Board (always first) plus every catalog module that isn't
    currently hidden; what the "Startseite" picker offers.
  - `isValidLandingPage(User, key)` — deliberately **not** just `isVisible()`: that treats an
    unknown key as "always visible" (right for its own job), which would be wrong here — a garbage
    or removed key must never validate as a landing-page choice. Used by both
    `User::defaultLandingRouteName()` and `Settings::setDefaultPage()` so the two can never disagree
    about what's a valid pick.
- **`users.default_page`** (string, default `'app'`) plus **`User::defaultLandingRouteName()`** —
  self-healing: if the stored choice no longer resolves to anything visible (the module was hidden
  after being picked as the landing page), this quietly falls back to the Board instead of routing
  the user to a page the nav can no longer reach. `routes/web.php`'s `/` and `/dashboard` (Breeze's
  post-login target) both redirect through it instead of a hardcoded `route('app')`; a guest hitting
  `/dashboard` directly still falls back to `app`, matching the previous static redirect's behavior.
- **Settings' "Module" card** — one immediate-save toggle per catalog row (same switch style as the
  Benachrichtigungen/Kategorien cards), each row fading to `opacity-45` in place so the effect is
  confirmed without leaving Settings. `Settings::toggleModule()` **resets `default_page` back to
  `'app'` in the same write** whenever the module being hidden is also the user's current landing
  page — the write-side mirror of `defaultLandingRouteName()`'s own read-side fallback, so the two
  can never drift apart even mid-session. A companion **"Startseite"** pill row
  (`Settings::setDefaultPage()`, `landingPageOptions()`) offers only currently-visible pages.
- **Every consumer of a hideable page checks `AppModules::isVisible()`:**
  - `layouts/app.blade.php`'s "Mehr" dropdown and profile-menu Fortschritt entry each wrap their own
    link in an `@if`; the whole "Mehr" button disappears when every one of its entries is hidden,
    rather than opening onto an empty panel. **Notfall is the one exception** — its entry stays
    visible whenever `user->isInEmergencyMode()` is true, regardless of the module toggle, so hiding
    it can never strand the user mid-emergency with no way to see or end it.
  - `HeaderBadges::visibleFor()` drops the `agenda`/`schedule`/`emergency` badges the same way (via
    a small `MODULE_FOR_BADGE` map), with the same Notfall exception — a header shortcut must not
    keep pointing at a page the nav no longer offers.
  - `QuickCapture::availableTargets()` filters `TARGETS` to modules the user hasn't hidden (`craft`
    → `crafts`, `agenda` → `agenda`; every other target is core Board functionality and always
    offered) — hiding a module has to remove its capture entry point too, or "hide everything except
    Agenda" would stay half-done. `setTarget()`, `resetPanel()`, and `save()`'s validation rule all
    check against `availableTargets` instead of the raw `TARGETS` constant.
  - `TaskBoard::homeworkPreview()` also goes empty when the `agenda` module is hidden — the strip is
    a satellite view of Agenda and links straight back to it, so it has to disappear along with it,
    on top of its existing `homework_preview_enabled` gate.
- Deliberately out of scope for this pass: hiding the Board/Settings themselves (see above), a
  per-module hide affecting the API/Shortcuts surface, and the onboarding tutorial / admin
  feature-announcement system this catalog exists to eventually support.

### To-Do-Listen-Konzepte (infra + "Simple" + "Eisenhower-Matrix" + "Kanban" built — see `PLAN_LIST_CONCEPTS.md`)

Lets a user pick which mental model their to-do list follows, instead of forcing everyone through
"3 Things" (§1) forever. Full design (all four concepts, the exact data-mapping-without-migration
argument, the session split) lives in `PLAN_LIST_CONCEPTS.md` — this section documents what the
**infra session** actually shipped: the shared catalog, the switching seam, and the one board
("3 Things") that renders through it today. Landed on `feature/list-concepts-infra` (branched off
`feature/list-concepts-plan`, itself off `main`); the three remaining concept sessions
(`feature/list-concept-simple`/`-eisenhower`/`-kanban`) each branch off `feature/list-concepts-infra`.
The **"Simple"**, **"Eisenhower-Matrix"** and **"Kanban"** concept sessions landed next, as
independent siblings — see their own subsections below, right after this one.

- **`App\Services\ListConcepts`** — a stateless catalog, same shape as `AppModules::CATALOG`/
  `HeaderBadges::CATALOG`, with one addition: every entry also carries an `available` flag. A
  concept can be *listed* (so Settings can show "bald verfügbar" and a user knows it's coming)
  without being *selectable* yet, because its board partial and `TaskBoard` computed properties
  don't exist. `CATALOG` ships all four concepts from the plan today, and as of the "Simple",
  "Eisenhower-Matrix" and "Kanban" sessions (see their own subsections below), every one of them
  now has `available: true` — each session flipped its own flag in the same commit that added its
  `@case` + partial, never touching another concept's entry. `for(User): string` is the
  self-healing read every consumer goes through (mirrors `AppModules`'s own dual-consistency
  pattern) — a stored `list_concept` for a concept that isn't available (or never was a real key)
  always falls back to `'three_things'`. `isValid(string): bool` (catalog membership **and**
  available) is what `Settings::setListConcept()` gates writes on, so a user can never end up with
  a stored value `for()` wouldn't also accept. `rowsFor(User)` is what Settings' picker renders —
  every catalog key, in order, each carrying `available` and whether it's the (self-healed)
  current choice.
- **`users.list_concept`** (string, default `'three_things'`, mirrored in `User::$attributes` —
  same fresh-model-gotcha guard as `default_page`, see §10) — not nullable, same shape as
  `default_page`.
- **The one seam**: `resources/views/livewire/task-board.blade.php` is now a thin `@switch` over
  `TaskBoard::listConcept()` (a `#[Computed]` wrapping `ListConcepts::for()`), each `@case`
  `@include`ing `partials/board-<key>.blade.php`. The infra session's whole board-side job was
  extracting the **entire** pre-existing board markup (both breakpoints, the mobile bottom-nav,
  the edit-sheet/project-picker-sheet includes — literally everything that used to be
  `task-board.blade.php`'s content) **verbatim** into `partials/board-three-things.blade.php` —
  a pure refactor, proven behavior-neutral by the existing test suite (`BoardListConceptTest` adds
  a direct regression check: a task title still renders through the new seam). No existing
  `TaskBoard`/`ManagesTasks` computed property or mutation changed at all; a concept session only
  ever *adds* a new `@case` + its own partial + whatever new computed properties its view needs —
  never touches another concept's branch. **Mobile layout is per-concept by design, not shared**
  (PLAN_LIST_CONCEPTS.md §4) — the bottom-nav tab shape genuinely differs (3 columns vs. one flat
  list vs. 4 quadrants vs. 3 Kanban columns), so `board-three-things.blade.php` owns its own nav
  rather than the infra session inventing one generic tab-bar abstraction all four would have to
  squeeze into.
- **`QuickCapture` gained one hook**:
  `ListConcepts::defaultCaptureList(User): string` (`'tasks'` under `simple`, `'inbox'`
  otherwise — `eisenhower` deliberately stays on the `'inbox'` default too, see its own section
  below for why) feeds
  `QuickCapture::$target`'s value both at `mount()` and at the top of `resetPanel()` — the latter
  needed explicitly because Livewire's `reset()` restores a property to its bare class-declared
  default (`'inbox'`), not to whatever `mount()` computed, so re-opening the panel without this
  extra line would silently ignore the hook the moment `simple` actually lands.
  **Deliberately deferred to the `simple` concept session itself**: `availableTargets()`
  collapsing the Inbox/ToDos/Tasks chips into one "Aufgabe" chip under `simple`. The plan describes
  this as infra "stubbing" the branch — but since `simple` isn't in the catalog as available yet,
  any such condition would be structurally unreachable and unverifiable this session; building it
  now would mean the `simple` session inherits untested, possibly-wrong UI it has to re-derive
  anyway once it can actually see its own board. Tracked in `TODO.md`.
- **Settings' "Listen-Konzept" card** (`id="list-concept"`, in the Allgemein section, right after
  Startseite) — one immediate-save pick per catalog row (`Settings::setListConcept()`, same
  immediate-save convention as every comparable pill row in this app), each row showing its
  label + description, an "Aktiv" tag on the current choice, and a "Bald verfügbar" tag (plus a
  disabled, unclickable row) for anything not yet `available`. A static reassurance line under the
  card heading ("Deine Aufgaben bleiben dabei immer erhalten — nur die Ansicht wechselt.") states
  the plan's core promise (§2, requirement 2) up front.
  **Signature moment — real-data preview thumbnails, not mock data.** Every *available* row's
  preview reads `ListConcepts::previewTasksFor(User, limit=6)` — the user's own real, currently
  active board tasks, the same shared read every future concept's own thumbnail (and eventually
  its real board) would read from too, per the plan's data-mapping table (§3): no concept owns
  data another concept can't interpret, so one query already serves every concept's preview.
  `three_things`'s own thumbnail buckets that read into three small mini-columns (Inbox/To-Dos/
  Tasks) showing up to two real task titles each, with a quiet "—" placeholder for an empty
  bucket rather than nothing at all (the empty-state case, checked directly: a fresh account with
  zero tasks renders the card cleanly). `simple`, `eisenhower` and `kanban` have each since gained
  their own thumbnail too, as of their own sessions (see each concept's own subsection below):
  `simple`'s is a single stacked box (no columns to split into), `eisenhower`'s a 2×2 mini-grid,
  and `kanban`'s a two-mini-column thumbnail (Backlog/In Arbeit — no Erledigt bucket, see its own
  section for why). Each concept session added its own `@if ($row['key'] === '<key>')` thumbnail
  branch alongside its own `@case` once it had real data to show, exactly the same way the board
  switch grows.
- **Onboarding discoverability nudge** — the existing "Die 3 Dinge" tutorial slide (see
  Onboarding-Tutorial below) keeps teaching 3 Things as the default exactly as before, but gained
  one appended line + a deep link reusing the already-built `?highlight=<selector>` flash
  mechanism (`resources/js/app.js`'s `highlightFromQueryParam()`, originally built for
  Feature-Announcements — it's a plain query-param reader, not announcement-specific, so pointing
  it at `#list-concept` needed no changes there at all): *"Das ist nicht die einzige Ansicht.
  Probier andere Listen-Konzepte in den Einstellungen aus →"*, linking to
  `route('settings').'?highlight='.urlencode('#list-concept')`. Deliberately just a line + link,
  not a live picker inside the tutorial itself (see plan §7's "later" list) — growing the "3
  Dinge" slide into an interactive concept-switcher is a reasonable follow-up once concepts are
  proven, not required for this pass.
- Deliberately out of scope for this infra session (all tracked in `PLAN_LIST_CONCEPTS.md` §7 and
  `TODO.md`): the three concepts themselves (Simple/Eisenhower/Kanban — no board partial, no
  `TaskBoard` computed properties, `available: false` in the catalog — Eisenhower and Kanban have
  since both been built, each in its own session, see their own subsections below), the `simple`
  QuickCapture chip-collapse (see above), the draft `FeatureAnnouncement` (see above), and
  everything else the plan's own §7 already lists (Eat-the-Frog, time-blocking, a board-morph/FLIP
  animation, API awareness of `list_concept`, coupling to `AppModules`).
- **Fixed later (UX research pass, 2026-09-02): Projects were unreachable from Simple/Eisenhower/
  Kanban.** `TaskBoard::projects()` (the same computed property 3 Things' own Projekte column reads)
  was never surfaced anywhere in the other three boards — a Project captured via QuickCapture's
  "Projekt" target while one of them was active was fully persisted (data was never at risk) but had
  no column, link, or card anywhere in the UI, with zero feedback that the capture had even worked.
  Confirmed live: an attentive tester still concluded the capture had silently failed and created a
  duplicate project trying to fix it. Fixed with `partials/projects-quick-access.blade.php` — a
  compact, horizontally-scrolling strip reusing `project-card.blade.php` (not 3 Things' full
  drag-capable column, which would be a much heavier lift for three more layouts), wired into all
  three boards' desktop and mobile sections right after their `homework-preview-strip` include.
  Zero footprint when the account has no projects yet, same convention as that strip. See
  `KanbanBoardTest`/`SimpleBoardTest`/`EisenhowerBoardTest` for coverage.

### To-Do-Listen-Konzepte — "Eisenhower-Matrix" (built)

The second of the four concept sessions `PLAN_LIST_CONCEPTS.md`/`TODO.md` split off from infra
(built independently as a sibling of `feature/list-concept-simple`, both branched off
`feature/list-concepts-infra` — neither depends on the other, expect small predictable conflicts
merging both back-to-back, per the plan's own §8 coordination note). A 2×2 grid — Wichtig×Dringend
/ Wichtig×Nicht Dringend / Nicht Wichtig×Dringend / Nicht Wichtig×Nicht Dringend — built from the
SAME two signals every other concept already reads: `is_important` and `Task::isUrgent()`
(deadline/due-date within `Task::URGENCY_DAYS`). No new axis data at all, and no new column on
`tasks`. `ListConcepts::CATALOG['eisenhower']['available']` is now `true`.

- **`TaskBoard::eisenhowerQuadrants()`** (`#[Computed]`) is `boardTasks()`'s exact filter shape
  (recently-completed visibility window, a grouped task hidden unless important/today) minus the
  `inList()` call — same idea as `simpleTasks()` — fetched once and bucketed into the four
  quadrants **in PHP** (`is_important`/`isUrgent()` are plain flags/methods, not worth four
  separate queries). `boardOrdered()`'s own tie-breakers (due-soonest, then manual order) already
  give a sensible in-quadrant order for free, since every task in one quadrant already agrees on
  the coarse bucket that sort partitions by. Completed tasks come back separately under `'done'`
  — completion ends a task's relationship with either axis, so it gets one shared strip below the
  grid instead of living in a quadrant it may no longer even qualify for.
- **`Task::isUrgencyLocked()`** — `true` whenever a hard `deadline` is set. `effectiveDate()`
  always prefers `deadline` over `due_date`, so for such a task nothing written to `due_date`
  could ever actually change `isUrgent()`'s answer. This is the one new model method this session
  added, and it exists specifically to let the drag gesture below refuse a drop it could never
  honor, rather than silently accepting one that would just snap back on the next render.
- **Own UX question this concept has that no other one does: how does a task actually move between
  quadrants?** Two complementary answers, and the first needed zero new code:
  1. **The card's own existing controls, unchanged.** Tapping a card's title already toggles
     `is_important` everywhere in this app (`ManagesTasks::toggleImportant()`); tapping the date
     badge already opens the existing deadline/due-date popover
     (`ManagesTasks::quickSetDates()`), which is exactly what decides `isUrgent()`. Both work on
     every card, in every concept, including a locked card (edit the deadline directly — that
     *is* how you'd change what governs its urgency) and on mobile, where only one quadrant is
     visible at a time. Since these already fully and safely cover "move a task to any quadrant",
     nothing about them needed to change for this concept to work.
  2. **Drag, as a spatial shortcut on top of #1 — desktop only.** Mobile's 4-tab layout only ever
     shows one quadrant at a time, and a drag physically can't reach a hidden one (no hit-testing
     on a `display:none` element), so no extra guard code was needed to keep cross-quadrant drag
     desktop-only — it simply cannot happen on mobile. `window.eisenhowerQuadrantSortable`
     (`app.js`) gives all four quadrant containers one shared Sortable group (`'eisenhower'`); the
     destination's `data-important`/`data-urgent` attributes tell `TaskBoard::reorderEisenhower()`
     which two flags to write. Moving rows (importance) is a plain, always-safe write. Moving
     columns (urgency) only ever touches `due_date`, never `deadline` — making a task "dringend"
     sets `due_date` to the far edge of the urgency window (`today + Task::URGENCY_DAYS`, a
     self-imposed "due soon", not an invented same-day deadline); making it "nicht dringend"
     clears `due_date` outright. A card with `isUrgencyLocked()` (a real deadline) refuses to
     cross columns at all — Sortable's function-form `group.put` rejects the drop up front (same
     pattern as `homeworkDragSource`'s own function-form `put`, see CLAUDE.md's own drag-and-drop
     entries below) rather than accepting it and letting it silently snap back on the next render,
     which would be exactly the "UI lies" trap this app avoids everywhere else. A small lock badge
     on the card face says why before anyone even tries.
  This concept deliberately has **no task-grouping gesture on its grid** (unlike `boardSortable`'s
  drop-onto-a-card-to-group band) — grouping stays reachable through its normal paths (the group's
  own page, the edit sheet's Gruppe field, QuickCapture's group target), exactly as for every other
  concept, so `eisenhowerQuadrantSortable` is a smaller, separate Sortable instance rather than a
  variant of `boardSortable`.
- **`TaskBoard::setTodayEisenhower()`/`swipeIntentEisenhower()`** — `is_today` has no quadrant of
  its own (the grid is already spoken for by importance/urgency), so it surfaces as a plain "Heute"
  badge on the card face instead, exactly as `PLAN_LIST_CONCEPTS.md` §3's data-mapping table
  describes for every concept but 3-Things. Same `isInbox()`-fixup shape as `setToday()`'s own
  guard: flagging a still-`list='inbox'` task for today also moves it to `'tasks'`, upholding the
  same "no task has `is_today=true` while `list='inbox'`" invariant `setTodaySimple()` already
  protects (see CLAUDE.md's own "a new invariant added after a feature already exists" lesson,
  Known Issues below — checked deliberately this time, not found the hard way). Reuses the
  `.today-toggle`/`.today-pulse-ring` pulse `simple` built for the identical underlying problem
  (a flag with no spatial zone to visually enter) — built independently on this sibling branch
  since the two never share code before merging; expect a trivial duplicate-rule conflict there.
- **Quadrant tap-to-create** — each quadrant header (desktop) / active tab (mobile) has a small
  "+" that opens the app-wide QuickCapture panel pre-filled for that exact quadrant, so tapping
  "Wichtig & Dringend" and capturing doesn't dump the new task into "Nicht wichtig & Nicht
  dringend" by default, requiring a manual drag afterward. `Alpine.store('quickCapture').show()`
  gained a fourth, backward-compatible `extra` params object spread into the
  `quick-capture-opened` dispatch; `QuickCapture::resetPanel()` gained matching optional
  `$important`/`$dueDate` params (the "small, optional-params extension" `PLAN_LIST_CONCEPTS.md`
  §4 scoped to this session) and a new `public bool $important` property, persisted into a
  captured task's `is_important` column for the `TASK_TARGETS`/`group` create paths. Deliberately
  **no new chip/UI in the panel itself** — every other capture path leaves `$important` at its
  default `false`, and a freshly captured task's importance is still set afterward the same way it
  always has been (the card's own title-tap) — this is a pre-fill hook for one concept's own entry
  point, not a general feature. `$important`/`$dueDate` reset after every save, like
  `deadline`/`dueDate` already do, not carried across a multi-capture session the way `target`
  itself is — an item-level attribute, not a routing choice.
- **`defaultCaptureList()` stays `'inbox'` for this concept**, deliberately not special-cased the
  way `simple`/`kanban` are (they write straight to `'tasks'`) — a task's `list` is ignored for
  display under Eisenhower regardless (§3), so a plain Inbox capture already shows up in whichever
  quadrant its `is_important`/`isUrgent()` flags put it in; only the quadrant "+" needs (and gets) a
  dedicated pre-fill.
- **`QuickCapture`'s chip-collapse, added in a later bugfix pass:** `availableTargets()` now drops
  `'todos'`/`'tasks'` from the chip row under `eisenhower`, leaving `'inbox'` as the one remaining
  task chip (kept, not `'tasks'` like Simple/Kanban, for the reason in the bullet just above — see
  `availableTargets()`'s own docblock). `labelFor('inbox')` reads "Aufgabe" instead of "Inbox" once
  To-Dos/Tasks are gone from the row, so the surviving chip doesn't misleadingly imply an unsorted/
  triage step this concept doesn't have. This mirrors the fix Simple's own QuickCapture chip-collapse
  already has, applied here because Eisenhower's board ignores `list` for display just as completely
  — see `QuickCaptureListConceptTest.php`.
- **Signature moment — "der Krisenring".** The instant a task genuinely lands in "Wichtig &
  Dringend" — by drag, by tapping the star, by a date change, or by a fresh quadrant-tap capture —
  that quadrant's whole card washes once in a slow, calm ring in the star's own tone (`overprint`),
  never this app's danger tone (`signal`, reserved for something actually gone wrong) — an
  acknowledgment, not an alarm. **`TaskBoard::trackEisenhowerCrisisEntries()`** is the detector: it
  diffs the crisis quadrant's current membership against `$eisenhowerCrisisSeenIds` (persisted,
  seeded once in `mount()` from whatever's already there — arriving on a page that already has
  crisis tasks isn't an "entry", it's the starting state) on every `render()`, regardless of which
  of the several possible causes triggered it — deliberately **not** hooked into each individual
  mutation, several of which (`toggleImportant`, `quickSetDates`) are shared code this concept must
  never modify. Dispatches `'eisenhower-crisis'` with the newly-arrived ids; a
  `Livewire.on('eisenhower-crisis', …)` listener in `app.js` re-triggers `.eisenhower-crisis-ring`
  (a `box-shadow` inset wash, same shape as `.weekplan-ripple`/`.badge-jump-highlight`) on the
  matching `[data-eisenhower-quadrant="important_urgent"]` element. Deliberately dispatch-driven,
  not an `x-init`/`wire:key` trick — a nested element's `x-init` does not reliably re-fire on every
  Livewire morph, only a genuine node replacement does (see Known Issues below), so a dispatched
  browser event is what fires reliably on every relevant update, not just the first render. Fully
  covered by tests (`EisenhowerBoardTest`'s "Krisenring" section) independent of any browser check
  — entering fires once, reordering within the quadrant doesn't re-fire, leaving doesn't fire, and
  the very first page load never pulses for tasks already sitting there.
- **Empty-state copy is quadrant-specific, not one generic placeholder** — "Nichts brennt gerade."
  for the crisis quadrant, "Der ruhigste Ort im Haus — bleib hier, wenn du kannst." for the
  opposite corner, and so on for the other two — a small detail, not the signature moment itself,
  but deliberately not left as four copies of the same sentence.
- **Companion features stay concept-agnostic** per `PLAN_LIST_CONCEPTS.md` §2 requirement 6 — the
  same top-of-page furniture (Zeitplan focus strip, Notfallmodus banner, Vorbereitung prompt,
  Hausaufgaben-Vorschau) renders unchanged on both breakpoints, `@include`d verbatim exactly as
  `board-three-things.blade.php`/`board-simple.blade.php` already do.
- **Settings' preview thumbnail** — a third branch in the "Listen-Konzept" card's real-data
  preview renders a small 2×2 mini-grid (up to two real task titles per quadrant, a quiet "—" for
  an empty one), reading the same shared `listConceptPreviewTasks` every other concept's thumbnail
  already reads, bucketed the identical way `eisenhowerQuadrants()` buckets the real board.
- Deliberately out of scope for this session (tracked in `PLAN_LIST_CONCEPTS.md` §7/§8 and
  `TODO.md`): Simple/Kanban themselves (built independently on their own sibling branches),
  dragging a homework-preview card straight onto a quadrant on desktop (the strip's own mobile
  swipe-to-promote still works unchanged, since it's a self-contained `$wire` call with no
  drop-zone dependency — only the desktop *drag*-to-promote path needs a `data-today="true"`
  receiving zone, which no Eisenhower quadrant declares this round), drag-to-group within the grid
  (still reachable through the group's own page/edit sheet/QuickCapture), the still-unwritten
  `FeatureAnnouncement` draft (see above), and a board-morph/FLIP animation (explicitly deferred at
  the infra level already). Verification for this session was automated-tests-only (per explicit
  instruction, same known dev-server-hang trap `simple` avoided) — a manual browser pass (both
  breakpoints, the drag gesture, the lock badge, the Krisenring's actual visual timing) is still
  owed before merge.
- **Bugfix pass (later commit on this same branch):** added the `QuickCapture` chip-collapse
  described above — the original session's own reasoning ("`defaultCaptureList()` stays `'inbox'`,
  deliberately not special-cased") was about the *default target*, not the *chip row*, and didn't
  account for the three chips still advertising a distinction Eisenhower's board doesn't have.
  Verification was automated-tests-only again, for the same dev-server-hang reason.

### To-Do-Listen-Konzepte — "Simple" (built)

The first of the three per-concept sessions `PLAN_LIST_CONCEPTS.md`/`TODO.md` split off from infra
(see the section above). Branched off `feature/list-concepts-infra`. One flat, undivided list — no
Inbox/To-Do/Task distinction, no triage step. `ListConcepts::CATALOG['simple']['available']` is now
`true`.

- **`TaskBoard::simpleTasks()`** (`#[Computed]`) is `boardTasks()`'s exact filter shape (recently-
  completed visibility window, a grouped task hidden unless important/today — its home is its own
  Group page, precisely how a 3-Things column already treats it when there's no group box to
  surface it in) **minus the `inList()` call**, so every `list` value (Inbox/To-Dos/Tasks and a
  standalone `list='projects'` task) merges into one query instead of three — literalizing
  `PLAN_LIST_CONCEPTS.md` §3's "`list` ignored for display (all shown together)". Nothing about
  *which* tasks are visible changed from `boardTasks()`, only that every list is merged.
- **`partials/board-simple.blade.php`** — one sortable flat list (desktop **and** mobile, per
  `PLAN_LIST_CONCEPTS.md` §4's "mobile is per-concept, no shared tab-bar abstraction": Simple's own
  mobile shape is simply no tabs at all, the same one screen as desktop) plus a completed section
  below it. The same top-of-page furniture as `board-three-things.blade.php` renders unchanged
  (Zeitplan focus strip, Notfallmodus banner, Vorbereitung prompt, Hausaufgaben-Vorschau) — per
  §2 requirement 6, companion features stay concept-agnostic. What does **not** carry over is the
  *per-list* pinning those features do inside a 3-Things column (numbered emergency tasks per list,
  task-group boxes per list) — Simple has no per-list buckets for them to pin into; the banner/
  arrange-screen/group-dashboard themselves stay fully reachable, they just don't get a second,
  column-shaped rendering here. Reuses `partials/task-card.blade.php`/`task-card-mobile.blade.php`
  verbatim (both already generic across `TaskBoard`/`ProjectPage`/`GroupPage`) — no new card markup.
- **`is_today` has a real "Heute" zone, mirroring a 3-Things column's own** (revised after an
  earlier button-based iteration — see below). The flat list is split into two sortable zones: a
  Heute box above (styled like `column.blade.php`'s own Heute box, `data-today="true"`) and the rest
  of the list below (`data-today="false"`). A task enters/leaves Today by being dragged between the
  two zones — desktop and mobile both use `window.simpleListSortable`, mobile via the card's own
  drag handle (`[data-drag-handle]`), exactly as a 3-Things column's Heute area already works (see
  `partials/mobile-task-list.blade.php`'s identical two-zone shape). Mobile additionally keeps the
  right-swipe today/untoday gesture as a second way to move a card in/out of the zone — a 3-Things
  card inside its own Heute area stays swipeable too, so this isn't new asymmetry.
  **Earlier iteration, replaced:** the first shipped version had no spatial zone at all — a flat list
  has nowhere for a card to visibly move into — so `is_today` was a plain per-card toggle badge, with
  a short radiating pulse (`.today-pulse-ring`/`@keyframes today-pulse`, `app.css`, now removed) as a
  temporal stand-in for the spatial "it landed in the Heute zone" feedback 3 Things gets for free.
  That trade-off turned out to be the wrong call once tested against the actual 3-Things pattern this
  concept is supposed to mirror — a real zone is both more consistent with the rest of the app and
  removes an entire bespoke interaction (the toggle button, its aria-label pair, the pulse animation)
  in favour of reusing `reorder()`'s own established zone-based shape. The badge, its CSS, and the
  pulse are gone; there is no signature moment standing in for the spatial zone any more, since the
  zone itself is the feedback now.
- **`TaskBoard::reorderSimple(bool $today, array $ids)`** — zone-based, mirroring `reorder()`'s own
  shape: `$today` is which zone the drop landed in, and every id in that zone gets `is_today`/
  `today_date` set to match. Unlike `reorder()`, `list` itself is still never touched — Simple
  ignores `list` for display entirely (see `ListConcepts`/`PLAN_LIST_CONCEPTS.md` §3), so switching
  back to "3 Things" still shows every task under whichever list it already carried — **except** the
  same `isInbox()` fix `setTodaySimple()` already applied: entering Today from `list='inbox'` still
  moves it to `'tasks'`, upholding the same invariant the rest of the app relies on (no task has
  `is_today=true` while `list='inbox'` — see `setToday()`'s own `isInbox()` guard, and
  `ManagesTasks::saveEdit()`, which resets `is_today` for anything outside `Task::TODAY_LISTS` the
  next time the shared edit sheet saves that task) — the exact "a new invariant added after other
  code already assumed the old one" trap documented under *Known Issues* for `today_date`/
  Task-Gruppen, checked again here rather than re-broken by this revision.
  **`TaskBoard::setTodaySimple(int $id, bool $value)`** still exists — now reached only via the
  mobile swipe path (`swipeIntentSimple()`, `today`/`untoday` intents; `'edit'` never reaches it at
  all, handled client-side by `swipeCard` before any `$wire` call) rather than a desktop button — same
  never-blocks-on-`isInbox()`/list-fix behaviour as before, just a narrower set of callers.
- **`window.simpleListSortable(el, wire, handle)`** (`app.js`) — still its own small Sortable
  instance rather than reusing `window.boardSortable` (whose `onEnd` always calls `wire.reorder(list,
  today, ids)`, which would retriage `list` too — `reorderSimple()` must never touch it). Now computes
  its `group` the same way `boardSortable` does: only the Heute zone (`data-today="true"`) gets the
  `put: ['board', 'homework-preview']` allowlist that lets a Hausaufgaben-Vorschau card be dragged
  straight in to promote it (mirroring a 3-Things column's own Today-zone-only acceptance, not the
  whole-list acceptance the single-zone version had); both zones share the plain `'board'` group name
  so a task can be dragged between them. `onEnd` reads `evt.to.dataset.today` to know which zone the
  drop landed in and calls `wire.reorderSimple(today, ids)` — mirroring `boardSortable`'s own
  `to.dataset.list === undefined` bail, but checking `data-today` instead, since neither of Simple's
  own zones needs a `data-list` distinction the way a 3-Things column's `data-list` per-column value
  does (both carry `data-list="tasks"` — only present so a homework promotion, which reads
  `to.dataset.list`, has something to pass). `homeworkDragSource`'s own `onEnd` (the *origin* of a
  homework-card drag) still handles the promotion and never races `reorderSimple()`, unchanged.
  Dragging a homework-derived card back out onto the strip (`removeHomeworkFromToday()`) still needs
  no new code — the existing `data-homework="true"` attribute and `homeworkDragSource`'s function-form
  `put` predicate cover it regardless of which of Simple's two zones the card started in.
- **`swipeCard` (app.js) gained one config field, `wireMethod`** (defaults to `'swipeIntent'`,
  backward-compatible with every existing caller) — Simple's mobile card passes
  `'swipeIntentSimple'` instead. **`task-card-mobile.blade.php` gained two optional overrides**,
  `$rightIntent`/`$leftIntent` (fall back to the existing `isInbox()`-based computation when omitted
  — zero behavior change for 3 Things/any future concept that doesn't pass them) — Simple always
  passes `today`/`untoday` + `edit`, since an Inbox-vs-Tasks triage swipe has no meaning here
  regardless of a task's underlying `list`.
- **QuickCapture's deferred chip-collapse, now built**: `availableTargets()` drops `'inbox'`/
  `'todos'` from the chip row under `simple` (kept: `'tasks'`, plus group/project/craft/agenda per
  the existing module-visibility filter) — not a new target, `'tasks'` is exactly what
  `ListConcepts::defaultCaptureList()` already returned for `simple`, and `save()`'s existing
  `default` arm already writes any `TASK_TARGETS` value straight to `list`, so no new capture logic
  exists, only which chips are offered. **`labelFor('tasks')` reads "Aufgabe"** under `simple`
  (auth-guarded — falls back to the ordinary label if called with no authenticated user, so the
  static helper stays safe to call from any context) rather than "Task": once Inbox/To-Dos are gone
  from the row, "Task" would misleadingly imply the size distinction 3 Things makes and Simple
  deliberately doesn't.
- **Settings' preview thumbnail** — a fourth `@elseif` branch in the "Listen-Konzept" card renders
  up to 4 of the same real `listConceptPreviewTasks` the `three_things` thumbnail already reads,
  stacked in one box instead of three mini-columns (no columns to split into under this concept).
- Deliberately out of scope for this session (tracked in `PLAN_LIST_CONCEPTS.md` §7/§8 and
  `TODO.md`): Eisenhower/Kanban themselves, the still-unwritten `FeatureAnnouncement` draft (same
  reasoning as infra's own — admin-authored content needs the admin UI, and this session had no
  browser access either; still flagged in `TODO.md`), and a board-morph/FLIP animation (signature-
  moment option B from the plan, explicitly deferred there). Verification for this session was
  automated-tests-only (per explicit instruction, to avoid a known dev-server-hang trap) — the usual
  browser-based Runde 1/3/4 review passes were substituted with an equivalent code-reading trace
  through the same scenarios instead of an actual click-through; flagged here as a real limitation,
  not a shortcut taken by choice.
- **Bugfix pass (later commit on this same branch):** replaced the per-card Heute toggle badge with
  the two-zone `reorderSimple(bool $today, array $ids)` drag interaction described above — the
  original toggle-button version worked but didn't match the "adopt 3 Things' zone-based interaction"
  ask once actually compared side by side. Verification was automated-tests-only again, for the same
  known dev-server-hang reason as the original session.

### To-Do-Listen-Konzepte — "Kanban" (built)

The last of the four concept sessions `PLAN_LIST_CONCEPTS.md`/`TODO.md` split off from infra
(built independently as a sibling of `feature/list-concept-simple`/`-eisenhower`, all three
branched off `feature/list-concepts-infra` — none depends on either of the other two, expect
small predictable conflicts merging all three back-to-back, per the plan's own §8 coordination
note). Three columns — Backlog / In Arbeit / Erledigt — built from the SAME two signals every
other concept already reads: `is_today` (active + flagged = In Arbeit) and `is_completed`
(Erledigt). No new axis data at all, and no new column on `tasks`.
`ListConcepts::CATALOG['kanban']['available']` is now `true`.

- **`TaskBoard::kanbanColumns()`** (`#[Computed]`) is `boardTasks()`'s exact filter shape
  (recently-completed visibility window, a grouped task hidden unless important/today) minus the
  `inList()` call — same idea as `eisenhowerQuadrants()`/`simpleTasks()` — fetched once and
  bucketed into the three columns **in PHP** (`is_today`/`is_completed` are plain flags, not worth
  three separate queries). `boardOrdered()`'s own tie-breakers already give a sensible in-column
  order for free, preserved by the bucketing (`Collection::filter()` keeps relative order).
  Unlike Eisenhower's/Simple's own "done" strip (an overflow area outside their real grid),
  **Erledigt is one of Kanban's three named columns** — the whole point of the concept — so it's a
  full grid column, not an afterthought below it.
- **How does a task actually move between columns?** The Backlog ⇄ In Arbeit axis (`is_today`)
  moves purely by **drag — one shared Sortable group ('kanban') across all three columns**, desktop
  grid and mobile tab panels alike (`window.kanbanColumnSortable` in `app.js`, mirroring
  Eisenhower's own "one group name reused across every zone" shape). Mobile additionally keeps the
  existing right-swipe "advance" gesture (`TaskBoard::swipeIntentKanban()`) as a second way to move
  a card forward a column, same as every other drag-capable zone in this app stays swipeable too.
  The **Erledigt zone is drop-only** (`pull: false`, `sort: false`): a completed task card never
  carries `data-id` anywhere in this app (`task-card.blade.php`'s/`task-card-mobile.blade.php`'s
  own `@unless($task->is_completed)` — a pre-existing, app-wide convention this concept did not
  invent). A card being *completed* by drag still works fine — it carried its `data-id` right
  up until it landed there — but a card already sitting in Erledigt has none, so letting it act
  as a drag *source* would silently fail to persist and the UI would lie. Refusing that
  up front (rather than discovering it the hard way) keeps the one, already-established way to
  un-complete a card — the checkbox — the only way out of Erledigt on every breakpoint.
  **Earlier iteration, replaced:** the first shipped version additionally had a small per-card pill
  on every Backlog/In Arbeit card (`TaskBoard::setKanbanColumn()`, still the shared single-task
  primitive both the drag zone and the swipe gesture write through), labelled with the destination
  ("→ In Arbeit" / "← Backlog") — the "Zielfarbe voraus" signature moment below described its pulse.
  Removed in a later bugfix pass as pure redundancy once drag already moved a card between the exact
  same two columns — a control duplicating a gesture that already exists needs a real reason to
  stay, and there wasn't one once actually compared side by side. `setKanbanColumn()` itself wasn't
  removed — it's still what `swipeIntentKanban()`'s 'advance' intent calls internally.
  `TaskBoard::applyKanbanColumn()` is the shared single-task primitive both `setKanbanColumn()` and
  the batch `reorderKanban()` (desktop drag's `onEnd` handler) build on: it reuses
  `ManagesTasks::toggleComplete()` **verbatim** for the `is_completed` axis — celebration/streak/
  Agenda-sync side effects included — but only when the task's current state doesn't already match
  the destination, so a batch reorder call (which receives the *whole* target zone's id list, not
  just the one that moved) never re-fires it for an already-completed sibling. The `is_today` axis
  reuses `Task::todayDateFor()` exactly like every other `is_today` write site (see CLAUDE.md's
  "today_date" audit-lesson entry) rather than writing it inline. Leaving Erledigt never forces
  `is_today` one way or the other — completing a task doesn't touch `is_today` anywhere else in
  this app either, so un-completing one via the checkbox correctly returns it to wherever it was
  before, Backlog or In Arbeit.
- **`TaskBoard::swipeIntentKanban()`** — mobile's right-swipe always means "move one column
  forward", resolved **server-side** from the task's actual current state (never baked into
  whichever tab the swipe happened in), so it stays correct regardless. Left is always 'edit'.
  Erledigt's cards swipe nowhere (`rightIntent` is `''` there, see below) — checkbox only.
- **Bug found and fixed along the way, shared by all three concept branches**: `board-simple.blade.php`/
  `board-eisenhower.blade.php` both pass `rightIntent`/`leftIntent`/`wireMethod` overrides into
  `partials/task-card-mobile.blade.php`'s `@include`, but that partial never actually read them —
  it unconditionally recomputed its own 3-Things-shaped intents from scratch, and `swipeCard` in
  `app.js` always called the hardcoded `$wire.swipeIntent(...)` regardless of any `wireMethod`
  passed in. The override was silently dead code on both of those branches (masked because the
  default computation happened to coincidence-match what they wanted for a *non-inbox* task, but
  not for one still sitting in `list='inbox'`). This concept's own mobile "advance" swipe needed a
  real, working override to call `swipeIntentKanban()` instead of the base `swipeIntent()`, so this
  session fixed the shared file rather than build a fourth copy of the same latent bug:
  `task-card-mobile.blade.php` now reads `$rightIntent ?? (…default…)` / `$leftIntent ?? (…)` /
  `$wireMethod ?? 'swipeIntent'` — an explicit `''` (not `null`) means "no action on this side",
  which `swipeCard` already treats as the dead side (resists, never commits) once its own
  `rightIntent`/`leftIntent` reads that empty string. `swipeCard.fire()` now calls
  `this.$wire[this.wireMethod](...)` instead of the hardcoded name. Both changes are additive and
  backward-compatible (every existing call site that doesn't pass these params keeps its exact
  prior behavior) — and since neither `simple` nor `eisenhower` touches this file or `app.js`'s
  `swipeCard` themselves, the fix carries over cleanly regardless of which order the three branches
  get merged in, silently fixing their own latent bug too. See `TODO.md`.
- **The "Zielfarbe voraus" (target color ahead) pill pulse is gone**, along with the pill itself —
  see the "Earlier iteration, replaced" note above. `.kanban-move-pill`/`.kanban-move-pulse`/
  `@keyframes kanban-move-pulse` were removed from `app.css`; there is no signature moment standing
  in for it, since drag/swipe are now the only ways to move a card and need no extra confirmation
  beyond the card actually landing in its new column.
- **Settings' preview thumbnail** — a fourth branch in the "Listen-Konzept" card's real-data
  preview renders **two** mini-columns, Backlog and In Arbeit (up to two real task titles each,
  same "—" empty placeholder as every other concept's thumbnail) — deliberately **no Erledigt
  bucket**: `ListConcepts::previewTasksFor()` samples active tasks only (same shared read every
  concept's own thumbnail uses, including Eisenhower's four quadrants, which for the identical
  reason also has no "done" bucket), so a completed task never appears in this preview at all — a
  third, permanently-empty "Erledigt" mini-column would read as broken, not accurate.
- **`QuickCapture`'s chip-collapse, added in a later bugfix pass:** `availableTargets()` drops
  `'inbox'`/`'todos'` from the chip row under `kanban` (kept: `'tasks'`, plus group/project/craft/
  agenda per the existing module-visibility filter), `labelFor('tasks')` reads "Aufgabe" instead of
  "Task", and `ListConcepts::defaultCaptureList()` now returns `'tasks'` for `kanban` too (previously
  `'inbox'`) — mirroring the fix Simple's own QuickCapture chip-collapse already has, applied here
  because Kanban's board ignores `list` for display just as completely (a plain Inbox/To-Do/Task
  capture all land in the same place: Backlog). This **revises** the original session's own
  reasoning below ("Backlog is already capture's natural landing spot for every list value" was true
  functionally, but didn't account for the three chips still advertising a distinction the board
  doesn't have) — see `QuickCaptureListConceptTest.php`.
- Deliberately out of scope for this session (tracked in `PLAN_LIST_CONCEPTS.md` §7/§8 and
  `TODO.md`): Simple/Eisenhower themselves (built independently on their own sibling branches),
  user-defined/renameable columns (ships with the fixed Backlog/In Arbeit/Erledigt set, per the
  plan), the still-unwritten `FeatureAnnouncement` draft (see above), and a board-morph/FLIP
  animation (explicitly deferred at the infra level already). Verification for this session was
  automated-tests-only (per explicit instruction, same known dev-server-hang trap the other two
  sessions avoided) — a manual browser pass (both breakpoints, the drag gesture across all three
  columns, the checkbox-driven Erledigt transitions) is still owed before merge.
- **Bugfix pass (later commits on this same branch):** removed the per-card move pill (see "How
  does a task actually move between columns?" above) and added the `QuickCapture` chip-collapse
  described just above. Verification was automated-tests-only again, for the same known
  dev-server-hang reason. Full suite green (1187 tests, one pre-existing unrelated risky test in
  `CraftIdeasTest`).

### Onboarding-Tutorial (built, v2: quiz-driven)

The second of the two features that catalog was built to eventually support (the first being
itself, above; the third — an admin-authored feature-announcement system shown to *existing*
users — is a separate, later feature, see "Feature-Ankündigungen" below). A skippable, replayable
walkthrough that opens with a one-question quiz, uses it to pre-select a board mental model (see
"To-Do-Listen-Konzepte" above) and a set of optional feature areas, then gives each activated area
its own explanation slide — so the tutorial's length and content both depend on what the answer
actually was, not a fixed script everyone sees identically. Reworked from the original v1 (fixed
14-slide walkthrough, no personalization) once all four list concepts had shipped and were worth
teaching up front rather than only via a passing mention.

- **`App\Services\OnboardingQuiz`** — a stateless catalog (mirrors `AppModules`/`ListConcepts`):
  nine answers to "Warum suchst du gerade eine To-Do-Liste?", each optionally casting one vote for
  a `ListConcepts` key and/or adding to a set of `AppModules` keys. Three answers (Bastelideen,
  Fortschritt, "einfach mal reinschnuppern") deliberately cast no concept vote, so they combine with
  any concept answer without skewing it. `resolve(array $selectedKeys)` tallies votes and unions
  modules in one pass; a tie goes to whichever concept's first vote appears earliest in `ANSWERS`'
  own order (a strictly-greater count is the only thing that ever replaces the running leader); no
  concept vote at all falls back to `'simple'`.
- **`App\Livewire\Onboarding`** (`/app/onboarding`, `route('onboarding')`, `#[Layout('layouts.app')]`)
  is still a single continuous flow, not a wizard with server-tracked position — step *position*
  stays pure client-side Alpine state (the `onboarding` store in `app.js`: `step`/`total`/`next()`/
  `back()`), same convention as `prepare`/`celebration`/`quickCapture`. What's new is that the step
  *count* is no longer fixed: `$stepCount` in the Blade view is `6 + count($this->activeFeatureSteps)`
  (Welcome, Frage, Konzept, Feature-Galerie, Kernkonzept-Vertiefung, one slide per active feature
  area, Abschluss), recomputed on every render from the user's *current* `hidden_modules`. This
  still needs no new bookkeeping on the JS side — the root's `x-init="$store.onboarding.init($stepCount)"`
  already re-runs on every Livewire action (the "Livewire re-runs a component root's `x-init` on
  every action" gotcha, §10), which is exactly the mechanism that keeps `total` in sync the instant
  a toggle in the Feature-Galerie step (or the quiz itself) changes how many feature slides exist.
- **`applyQuizAnswers(array $selectedKeys)`** — called once, from the Frage step's own "Weiter"
  button, right before it advances past that step
  (`$wire.applyQuizAnswers(Object.keys(quizAnswers).filter(k => quizAnswers[k])).then(() =>
  $store.onboarding.next())`, an Alpine `$wire` call chained via `.then()`, not a plain `wire:click`,
  since the array of checked answer keys has to be computed client-side first). It runs
  `OnboardingQuiz::resolve()` and writes **two real, immediate-save settings** — `setListConcept()`
  (from `ManagesListConceptSettings`, see below) and `users.hidden_modules` (every catalog key not
  in the resolved module set) — exactly as if the user had picked them by hand in Settings. This is
  why the Konzept/Feature-Galerie steps right after need no separate "confirm" step of their own:
  they're just Settings' own pickers, already live, freely overridable on the spot.
- **`App\Livewire\Concerns\ManagesListConceptSettings`** (new, mirrors `ManagesModuleSettings`'s own
  shape) — `listConcept`/`listConceptRows()`/`listConceptPreviewTasks()`/`setListConcept()` were
  extracted out of `Settings` into this trait so the Konzept step's live tabs (real `list_concept`
  writes, same real-data thumbnail Settings' own "Listen-Konzept" card shows) and Settings itself
  can never drift apart. The four-concept real-data thumbnail markup (one branch per concept key)
  now lives in its own shared partial, `partials/list-concept-preview.blade.php`, `@include`d by
  both Settings and the Konzept step with `$conceptKey`/`$previewTasks` — same "shared partial so two
  renderers can't diverge" pattern as `partials/announcement-toast-card.blade.php`.
- **`App\Livewire\Concerns\ManagesModuleSettings`** — unchanged from v1, still shared with Settings
  for the Feature-Galerie step's toggles/Startseite picker. `Onboarding::activeFeatureSteps()` (a
  `#[Computed]`) reads `AppModules::CATALOG` in its own fixed order, filtered to what's currently
  visible — this is both what drives `$stepCount` and what the per-feature-slide `@foreach` iterates.
- **`users.onboarding_completed_at`** (nullable timestamp) — unchanged: `null` means "never opened
  it"; `User::needsOnboarding()`/`markOnboardingSeen()` are the only two access points; stamped by
  both `finish()` and `skip()`, re-stamped on every replay.
- **Skipping no longer redirects.** `skip()` still stamps `onboarding_completed_at`, but the client
  shows an inline "Übersprungen" confirmation (a `skipped` Alpine flag on the root, flipped by a
  `@click` alongside the `wire:click="skip"` on the same button — the app's usual dual-fire
  convention, §10) with an explicit "Weiter zur App" link, rather than yanking the page away
  mid-click the instant the button is pressed. Finishing (the last step's "Los geht's") is
  unchanged — it still redirects straight to `defaultLandingRouteName()`.
- **Auto-redirect on a brand-new registration only** — unchanged (`RegisteredUserController::store()`
  builds its `intended()` fallback from `needsOnboarding()`; a pending class-agenda invite intent is
  never detoured through onboarding).
- **Replay is unconditional** — unchanged, Settings' "Tutorial" card always links to
  `route('onboarding')`.
- **The step list, in order:** Welcome → Frage (nine checkboxes, at least one required, "Weiter"
  disabled otherwise) → Konzept (four tabs, `ListConcepts` label + description + real-data preview,
  live-switchable) → Feature-Galerie (the same toggle rows + Startseite picker v1 had, now
  pre-seeded by the quiz instead of starting all-on) → Kernkonzept-Vertiefung (one slide, content
  branches on the *current* `listConcept` — replaces v1's interactive tap-through "3 Things" demo,
  which didn't generalise to four concepts) → one slide per currently-active feature area (label +
  description straight from `AppModules::CATALOG`, plus a "you can toggle this later" hint — the
  descriptions are shared verbatim with the Feature-Galerie step's own toggle rows, no separate copy
  to maintain) → Abschluss (a summary line naming the chosen concept + active-area count, plus the
  same "find this again in Settings" reminder v1 had).
- Deliberately out of scope for this pass: a live-DOM spotlight tour over the real pages (same
  reasoning as v1), per-step analytics, a deep link to resume one specific slide, click-order tie-
  breaking in `OnboardingQuiz::resolve()` (ties currently break by the answers' fixed catalog order,
  not the order the user actually clicked them in), and reconciling an *existing* account's
  carefully-curated `hidden_modules`/`list_concept` before a quiz replay overwrites them (replaying
  the quiz always overwrites both, same as picking them by hand in Settings would).

### Feature-Ankündigungen (built)

The third and last step of the onboarding/accessibility push `AppModules` and the onboarding
tutorial were built for (see both sections above): a lightweight "here's what's new" toast for
**existing** users, distinct from the new-user tutorial. Two halves — an admin-only editor that
authors announcements, and a per-user toast every regular user sees until they dismiss it.

- **`users.is_admin`** (boolean, default `false`) — set directly in the DB, or via
  `php artisan admin:grant {email}` (`App\Console\Commands\GrantAdmin`, `--revoke` to remove).
  Deliberately no in-app self-service "become admin" flow, and no middleware layer either — every
  other authorization boundary in this app already lives at the component/query level
  (`userTask()`, `visibleEntry()`, …), not in middleware, so `App\Livewire\Admin\AnnouncementEditor`
  follows the same convention: `abort_unless(auth()->user()->is_admin, 403)` in `mount()`. The
  artisan command exists because `php artisan tinker --execute` mangles quotes from PowerShell (see
  *Known Issues*) — flipping one boolean column locally needs a reliable path that isn't that.
- **`App\Models\FeatureAnnouncement`** — `title, description, type, related_module?, external_url?,
  external_link_label?, highlight_selector?, created_by?, is_published, published_at?`.
  `published_at` is stamped **the first time** an announcement is published and never moves again on
  a later unpublish/republish (`AnnouncementEditor::togglePublish()`) — it marks when the feature was
  actually introduced, not the current toggle state, and it's what orders the unseen queue
  (oldest-published-first, see below).
- **Linking — an internal page or an external URL, mutually exclusive.** `related_module` is a key
  into `FeatureAnnouncement::linkableModules()` (or null for "no specific page") — deliberately not a
  foreign key, since the catalog is a stateless PHP array, not a table. `linkableModules()` is a
  **superset of `AppModules::CATALOG`**: that catalog deliberately excludes the Board and Settings
  (they must always stay reachable via navigation, see its own docblock), but an announcement isn't
  bound by that constraint, so `linkableModules()` adds `'settings'` and `'app'` back in — this is
  what lets an announcement point at a specific Settings card (see highlight_selector below), which
  the Settings page itself is never allowed to be hidden behind. `external_url` +
  `external_link_label` (optional custom button text, falls back to "Mehr erfahren") are the
  alternative: any arbitrary URL, opened in a new tab (`target="_blank" rel="noopener noreferrer"`,
  no `wire:navigate`). `AnnouncementEditor::save()` is the one place mutual exclusivity is enforced —
  a `formLinkType` chip (`none`/`module`/`external`) picks which branch's fields are actually
  persisted, always nulling out the other's, regardless of what a stale, no-longer-selected chip's
  fields still hold client-side. `FeatureAnnouncement::linkHref()`/`linkLabel()`/`isExternalLink()`
  are the single source of truth both the real toast and the admin preview render through.
- **`highlight_selector`** — a plain CSS selector, admin-typed, no registry or validation against
  real markup (a developer-facing field, same trust level as any other admin-only input in this
  app). Only offered alongside a **module** link (an external site can't run our highlight script).
  `linkHref()` appends it as `?highlight=<urlencoded selector>` on the internal route's URL. A
  global handler in `resources/js/app.js` (`highlightFromQueryParam()`) reads that param on arrival —
  on `DOMContentLoaded` for a hard load, and on `livewire:navigated` (deferred one tick via
  `setTimeout(…, 0)`) for a `wire:navigate` SPA jump, since **Livewire resets scroll to top as part of
  dispatching that same event**, and running in the same tick lost that race outright (found live:
  `scrollIntoView` fired and returned no error, yet `window.scrollY` stayed `0` — only deferring past
  Livewire's own scroll-reset fixed it). Also deliberately **not** `behavior: 'smooth'` — a page still
  settling (webfonts, the Settings nav's own `IntersectionObserver` wiring) can shift layout height
  mid-animation and strand a smooth scroll well short of the target; `'auto'` (instant) doesn't have
  that failure mode. The query param is stripped via `history.replaceState` the moment it's read, so
  a reload/back-nav never re-triggers it, and a fresh CSS keyframe, `.announcement-highlight`
  (`app.css`, modelled directly on `.badge-jump-highlight` — the header badge's own "proof of
  destination" wash, see Header-Badges above), briefly flashes the target element. Settings works
  well as a target precisely because its cards are **never conditionally removed from the DOM** — the
  page is one long scroll with `id`-anchored `<section>`s (`#general`, `#notifications`, …) and a
  sticky nav that just scroll-links between them, not a tabbed view that would hide an unselected
  card's markup entirely.
- **Four message types** (`FeatureAnnouncement::TYPES`, a `label`/`tone`/`badge_label` catalog,
  same shape as `AppModules::CATALOG`/`HeaderBadges::CATALOG`): `info` (default, deliberately
  toneless — the same neutral `bg-line`/`text-ink-soft` look the editor's own "Entwurf" badge
  already uses), `maintenance` (planned downtime, `contour` — this app's existing "something
  time-bound" tone from the deadline-strip chips), `warning` (`signal` — the same
  danger/urgency tone as an armed delete or an overdue task, so a warning reads as urgent rather
  than merely informative), and `release` (an official version bump / big change, `forest` — the
  toast's only look before this catalog existed, so a release keeps the original "exciting news"
  identity). `type` is a plain string column (default `'info'`), not a DB enum — same convention
  as `tasks.list`. Picked via a chip row in `AnnouncementEditor`'s form (mirrors
  `AgendaEntry::TYPES`'s Hausaufgabe/Prüfung toggle, just four chips instead of two) and shown as
  a colour-coded pill on each row in the admin list. The toast picks a distinct icon (wrench /
  triangle / star / info-circle) and top-label ("Wartung"/"Warnung"/"Release"/"Neu") per type via a
  `@switch` in the Blade view — **never** a dynamically-built `"bg-{$tone}-soft"` string, since
  Tailwind's content scanner only finds complete literal class tokens in the source (same trap as
  the *Known Issues* entry on JS-only classes silently purging). `FeatureAnnouncement::typeMeta()`
  falls back to `info` for a stale/removed type value, so an old row is never left with nothing to
  render. The "Verstanden" button itself stays the app's one shared forest CTA colour regardless of
  type, deliberately — reusing `signal` there would visually collide with the armed-delete-button
  convention, which is about a destructive click, not "acknowledge a warning".
- **A brand-new account never sees the announcement backlog.** `scopeUnseenBy()` adds
  `->where('published_at', '>=', $user->created_at)` — without it, registering today would
  immediately surface every "what's new" toast ever published, one after another, for features the
  new user has never used any other way. An existing user is unaffected, since their `created_at`
  predates virtually every announcement anyway; the comparison is `>=`, not `>`, so a user who
  registers in the same instant something is published still sees it (a real case — an existing
  user browsing right as an admin publishes — not an edge case worth excluding).
- **"Seen" is per (announcement, person)** — `feature_announcement_dismissals` (`feature_announcement_id,
  user_id`, unique pair, both FKs `cascadeOnDelete`) mirrors `agenda_entry_completions` exactly
  (CLAUDE.md, Agenda — Klassen teilen): the same shape already proven for "done" on a shared Agenda
  entry, reused here for "dismissed" on a shared announcement. `FeatureAnnouncement::dismissFor(User)`
  does a `syncWithoutDetaching()`, so dismissing twice is a no-op, never a second row or an error.
- **`App\Livewire\Admin\AnnouncementEditor`** (`/app/admin/announcements`, `route('admin.announcements')`)
  — one form doubling as create/edit (`editingId` null vs set, same pattern as `Agenda`/`CraftIdeas`),
  a list of every announcement (draft and published, newest first — an admin needs to see drafts
  too), a publish/unpublish button, and delete via the standard armed double-click (never `confirm()`).
  Entry point: a profile-dropdown link (`layouts/app.blade.php`), rendered only for `auth()->user()->is_admin`.
- **`App\Livewire\FeatureAnnouncementToast`** — mounted once in `layouts/app.blade.php` (same
  reasoning as the milestone-celebration overlay: it has to appear no matter which page loads
  first), inside `@auth`. Its `#[Computed] queue()` is every published announcement this user
  hasn't dismissed, oldest-published-first (`FeatureAnnouncement::scopeUnseenBy()`); `current()` is
  its head. Renders **nothing at all** when the queue is empty — the same zero-footprint convention
  as the homework preview strip and the prepare prompt — but the root Blade view still needs a
  permanent outer `<div>` regardless, since Livewire rejects a root component view that can compile
  to literally nothing (`RootTagMissingFromViewException`); only the content *inside* that div is
  conditional. One announcement is shown at a time, never stacked, so a backlog of several unseen
  entries doesn't overwhelm on the next visit — dismissing advances to the next one in the same
  queue, and a `wire:key` tied to the current announcement's id makes each card (and its Alpine
  state) remount fresh rather than mutate in place.
- **If the announcement has a link** (module or external, see above), the card also shows an
  "X ansehen →" / custom-label button. A module link both navigates (`wire:navigate`) and dismisses
  (`wire:click="dismiss(...)"`) — the same dual-fire pattern `PrepareTomorrow`'s "Später planen"/
  "Fertig" buttons already use (a Livewire action and a plain link on the same element both fire
  independently, see *Known Issues*): visiting the feature the announcement is about already counts
  as having seen it. An external link only dismisses (no `wire:navigate` — it opens in a new tab, so
  the original tab staying on the toast would be confusing otherwise).
- **The toast's card markup lives in one shared partial**,
  `partials/announcement-toast-card.blade.php` (`$announcement`, `$remaining`, `$interactive`) — both
  `FeatureAnnouncementToast` (`$interactive = true`: real `wire:click`/`wire:navigate` behaviour) and
  `AnnouncementEditor`'s own preview (`$interactive = false`: the same look, but every control is
  inert) render through it, so the two can never drift apart.
- **Preview, in the admin panel, before ever publishing.** `AnnouncementEditor::previewAnnouncement()`
  (a `#[Computed]`) builds an **unsaved** `FeatureAnnouncement` from the current form fields —
  `wire:model` on the form is deferred, so the preview needs an explicit "Vorschau aktualisieren"
  `$refresh` button to catch up (same reasoning, and the same pattern, as the Notizen editor's own
  preview — see *Known Issues* on `wire:model.blur`), tucked behind a collapsible "Vorschau" toggle
  above the form. Each row in the announcement list gets its own "Vorschau" toggle too, rendered
  **client-side only** (Alpine `x-show`, no round trip) from that row's already-loaded data — useful
  for reviewing a still-unpublished draft without a server call, and it says "(Entwurf, noch nicht
  sichtbar)" when the announcement isn't live yet.
- **"N gesehen" — how many users have dismissed it.** `AnnouncementEditor::announcements()` eager-loads
  `withCount('dismissedBy')`; `FeatureAnnouncement::dismissedCount()` prefers that eager count
  (`dismissed_by_count`) when present, falling back to a live query anywhere else (e.g. a test that
  doesn't go through the admin list). Shown on every row regardless of publish state (always `0` for
  a draft, which is simply correct, not a special case).
- **Signature moment — the dismiss button counts itself down.** Rather than a "and 2 more" line
  elsewhere on the card, the primary "Verstanden" button carries a small trailing badge showing how
  many *other* unseen announcements remain; clicking it decrements the badge instantly (a local
  Alpine `remaining`, optimistic — the server's own re-render confirms the true count a beat later
  via the fresh `wire:key`'d card) and it disappears once nothing is left. The whole "there's a
  backlog, but you're processing it one bite at a time" feeling lives at the one spot you're already
  looking at, rather than a separate counter or list.
- Deliberately out of scope for this pass: scheduling a future publish date, richer
  per-announcement analytics beyond the plain seen-count (open/click-through), and a push
  notification for a freshly published announcement — the toast only ever appears on the next page
  load, matching "little quick" rather than reaching for a channel that works with the tab closed.
  Also out of scope: a `maintenance` announcement carries no start/end time fields of its own — the
  window has to be written into the free-text description (e.g. "Sonntag 2–4 Uhr") — and there's no
  "resurface a dismissed warning again later" escalation path; both are plain text/one-shot like
  every other type. `highlight_selector` has no validation against real markup at all — a typo or a
  later markup change silently just does nothing (fails quietly in `highlightFromQueryParam()`, never
  a broken page), which is an acceptable trade for a developer-facing, admin-only field.

**Audience scoping — "only for people who actually use this page" (built).** `related_module` alone
only ever decided the announcement's *link*; it never restricted who it reaches. **`feature_
announcements.only_for_module_users`** (boolean, default `false`) adds that restriction as a
separate, explicit opt-in — deliberately not automatic just from setting `related_module`, since an
announcement about a brand-new opt-in page (e.g. "Planer ist jetzt da!") still has to reach *everyone*,
including people who have never opened it yet; that's the entire point of announcing it. Only offered
for a **scopable** module (`FeatureAnnouncement::isScopableModule()` — every `AppModules::CATALOG` key
plus **`planner`**, which `FeatureAnnouncement::scopableModules()` adds even though Planer isn't part
of that catalog itself, for the same reason it never will be — see `AppModules`'s own docblock on a
feature with its own dedicated toggle never getting a second one). Board and Settings are never
scopable, since everyone always uses them.

- **The signal is real visit history, not a settings/visibility check.** A module can be enabled and
  visible in navigation and still never have been opened — "using it" specifically means having opened
  it. **`module_visits`** (`user_id, module_key`, unique per pair; `created_at` = first visit,
  `updated_at` = last) is stamped by **`App\Http\Middleware\RecordModuleVisit`**, registered globally
  on the `web` middleware group (`bootstrap/app.php`) rather than attached to individual routes: it
  derives the module key from the current request's route name via
  `FeatureAnnouncement::moduleKeyForRouteName()` (the reverse of `scopableModules()`'s own `route`
  field) and no-ops on everything else — the admin/API/`/livewire/update` routes included, and any
  future scopable module becomes tracked automatically the moment it's added to `scopableModules()`,
  with nothing here needing to change. A `wire:navigate` SPA jump still re-hits the named route
  server-side (the same fact `FeatureAnnouncementToast`'s own session-flash-read-once behaviour already
  relies on), so it counts as a visit exactly like a hard reload does.
- **`FeatureAnnouncement::isModuleInUseBy(User, key)`** reads `module_visits` directly;
  `scopeUnseenBy()` excludes a scoped row for anyone who has never visited its module (guarded with
  `orWhereNull('related_module')` so a scoped row that somehow has no module — never possible through
  the editor's own `save()`, but not enforced at the DB level either — fails open instead of vanishing
  for everyone).
- **The admin editor's live reach count is this feature's signature moment.** Once a scopable module is
  picked, a line under the "Zielgruppe" chips reads real numbers straight from `module_visits` —
  `FeatureAnnouncement::moduleReachCounts()` — updating the instant the module changes (the `<select>`
  is `wire:model.live`, unlike every other deferred field on this form) or the audience toggle flips,
  with its own copy for the "reaches nobody yet" case. Nobody has to publish first to find out whether
  a restricted announcement would actually reach anyone.
- **Admin list rows** get a quiet "· nur Besucher" suffix on the module badge when a row is scoped, so
  it's visible without opening it.
- Deliberately out of scope for this pass: retroactively crediting visits from before this feature
  shipped (there's no historical log to reconstruct — same "clean count from ship day" limitation
  `ProgressStats`' streak already has), targeting more than one module per announcement, and any other
  targeting dimension (class-agenda membership, admin-only, …).

### Rückkehr-Begrüssung & Ankündigungs-Rückstand (built)

Two small, independent additions for the "hasn't opened the app in a while" moment — a random
welcome-back line, and a proper backlog treatment for `FeatureAnnouncementToast` when several
announcements piled up while the user was away. Neither is admin-authored content; both are code.

- **`users.last_login_at`** — a dedicated, always-on timestamp, deliberately separate from
  `last_seen_at` (presence, §7 above): that field is opt-out and gets overwritten by the *current*
  session's own heartbeat within seconds of the app loading, so by the time any page-load logic
  could read it, it may already reflect this visit, not the gap before it. `AuthenticatedSessionController
  ::store()` reads the *previous* `last_login_at` before overwriting it with `now()` — that old value
  is the only thing that can answer "how long was the user away". `User::WELCOME_BACK_AWAY_DAYS` (14)
  is the threshold; crossing it flashes an already-chosen random line from `User::WELCOME_BACK_MESSAGES`
  (a small, calm, non-admin-editable list — same "later" scope as the milestone celebration's fixed
  copy) into the session via `session()->put('welcome_back_message', ...)`. Registration never stamps
  `last_login_at` (Breeze's `RegisteredUserController` calls `Auth::login()` directly, bypassing this
  controller), so the *next* real login is the first one with a previous value to compare against — a
  brand-new account is correctly never shown a welcome-back line on day one, the same "not applicable
  is not zero" shape as `ProgressStats::perfectDayRate()`.
- **`FeatureAnnouncementToast::mount()`** reads that flashed message via `session()->pull()` — read
  once, gone from the session immediately, so a later page load (a fresh Livewire mount, since
  `wire:navigate` re-mounts every component on the target page) never shows it twice. It's stored on
  the component (`$welcomeMessage`), not re-read, so it survives any number of further Livewire round
  trips within the same page.
- **Backlog progress** — `$initialQueueTotal` is captured once in `mount()` (never recomputed), so
  a "3 von 7" counter counts down consistently as the queue shrinks instead of both numbers shrinking
  together. Shown only once there's an actual backlog (`initialQueueTotal > 1`) — a single announcement
  stays exactly as plain as it always was, no ring, no counter, no skip-all button; a bar/ring on "1 von 1"
  would be noise, not information.
- **Signature moment — the ring, not a bar.** Dismissing fills a thin SVG ring around the card's own
  icon by one segment (`ring` in the wrapper's Alpine `x-data`, 0–1, bound to the ring's
  `stroke-dashoffset`) — the same circular-progress language the Pomodoro focus ring already uses
  elsewhere in this app, reused here for finishing a backlog instead of counting one down. The last
  segment holds at a full circle for ~550ms before the card actually closes: the "Verstanden"/link
  click handlers set `ring = 1` and `dismissing = true`, then call `$wire.dismiss(...)` from a
  `setTimeout` rather than firing it immediately — a deliberate departure from the rest of the app's
  usual "wire:click and x-on:click both fire independently" dual-fire pattern (see §10), needed here
  because this is the one case that actually requires *sequencing* a visible beat before the server
  call, not just pairing two independent effects.
- **"Alle überspringen"** — `FeatureAnnouncementToast::skipAll()`, a bulk `insertOrIgnore` into
  `feature_announcement_dismissals` (same shape as `SchedulePause::pauseRange()`) rather than one
  `dismissFor()` call per row. Only shown alongside the progress ring (backlog > 1). Deliberately a
  plain single click, no armed-double-click: it carries the exact same consequence as dismissing one
  at a time (nothing is deleted, only marked seen), so it gets the same weight the existing
  "Verstanden" button already has, not the destructive-action treatment reserved for actual data loss.
- **No welcome message ever shows twice, and it never stacks as a second popup next to the
  announcement backlog.** When both apply (long gap *and* a backlog), the greeting renders as a small
  line at the top of the *first* announcement card only (`positionInQueue === 1`) — one physical toast,
  not two competing ones. When only the greeting applies (long gap, nothing queued), a small standalone
  card shows just the line and fades itself out after 5s (no ring, nothing to click — there's no
  progress to show).
- Deliberately out of scope for this pass: admin-editable welcome-back copy, avoiding an immediate
  repeat of the same random line on consecutive long-gap logins, graduated messaging by how long the
  gap actually was (2 weeks vs. 2 months get the same flat treatment), and a staggered "fly the
  skipped titles past" flourish on `skipAll()` — considered as an alternative signature moment,
  not built once the ring was chosen instead.

### Hilfe-Center & Support (built)

The app's first genuinely one-to-many surface (§1): admin-written help docs, organized in a real
category/subcategory tree, that every account can read — plus a feedback/support channel every account can
write into, triaged by admins. Two halves, two audiences: the docs are admin-authored/everyone-reads (like
`FeatureAnnouncement`); requests are everyone-writes/admin-reads, but each submitter only ever sees their
own. Neither is in `AppModules::CATALOG` — like the Board and Settings, "how do I get help" must always stay
reachable regardless of what a user has decluttered.

**Published articles are also readable by nobody at all** — a public, guest-facing mirror at `/hilfe`
(`App\Livewire\PublicHelp`, see below) exists purely for SEO: `/app/help` sits behind `auth` middleware
*and* `robots.txt`'s `Disallow: /app`, so none of this content could ever be indexed by a search engine
without a separate, genuinely public route. This doesn't change the "every account reads" framing above —
it *adds* "and so can anyone who isn't an account yet," which is the whole point of publishing help content
in the first place.

- **`App\Models\HelpCategory`** — `name, parent_id (nullable self-FK, nullOnDelete), sort_order`. One level
  of subfolders via a self-referencing FK (`children()`/`parent()`) — nothing stops deeper nesting in the
  data, but `tree()` and the sidebar view only ever render two levels, matching what was actually asked for
  ("folders and subfolders"). `HelpCategory::tree(bool $publishedOnly)` eager-loads root categories with
  their subcategories and articles in one shot (no N+1) — the admin editor passes `false` to see drafts too,
  the reader page passes `true`.
- **Deleting a category is non-destructive** — the migration's `nullOnDelete` drops that category's articles
  back to "Ohne Kategorie" and any subcategory back to top-level; nothing is ever lost, mirroring
  `EventCategory`'s own deletion philosophy. The admin tree always renders an "Ohne Kategorie" bucket (even
  when empty) specifically so an orphaned article from a deleted category is never silently hidden.
- **`App\Models\HelpArticle`** — `title, slug, content (longtext, full Markdown), help_category_id?,
  created_by?, is_published, published_at?, sort_order`. Same draft/publish shape as `FeatureAnnouncement`
  (`togglePublished()` stamps `published_at` only the first time). `renderMarkdown()` is the same approach as
  every other Markdown field in this app (`Str::markdown` with `html_input=strip`/`allow_unsafe_links=false`
  plus the `++underline++` `UnderlineExtension`) — GFM tables/task-lists need no extra config, since
  `Str::markdown()` already wraps League CommonMark's `GithubFlavoredMarkdownConverter`.
- **`slug`** carries real keywords into the public URL (`/hilfe/{slug}`) instead of a bare numeric id —
  the authenticated `/app/help/{id}` stays id-based, unchanged, since it's never crawled and there's nothing
  to gain there. `HelpArticle::generateSlug(title, ?ignoreId)` (`Str::slug()` plus a `-2`/`-3`/… suffix on
  collision, the same re-roll shape `AgendaSpace::generateInviteCode()` already uses) is called from two
  places in `HelpEditor`: once at `createArticle()`, and again on every `updatedFormTitle()` **while the
  article is still a draft** — the slug tracks the title exactly like the rest of this "continuous writing
  surface" autosaves. It **freezes the moment the article is published** (the same "stamped once, never
  moves again" rule `published_at` itself already follows, just applied to the URL): once a page might be
  indexed, a stable URL matters more than the slug matching a later title tweak. The admin editor shows the
  live slug as a small `/hilfe/{slug}` label next to the published/draft badge — read-only, no separate
  editing UI, since the title field already drives it.
- **Checklists inside an article are per-reader and never persisted** — identical mechanism to why this
  matters elsewhere in this app: GFM's task-list checkboxes render with a hardcoded `disabled` attribute,
  and `renderMarkdown()` strips it via a small regex and does *nothing else*. An enabled `<input
  type="checkbox">` with no `wire:model`/localStorage/backing column already toggles on click and already
  forgets that state on reload, purely because nothing anywhere writes it down. `Help`'s view adds one quiet
  caption above the content whenever a checkbox is present, naming this explicitly, so a reader ticking a box
  doesn't reasonably assume it persists (every other checklist in this app — Task notes, GroupNote — does).
- **`App\Livewire\Admin\HelpEditor`** (`/app/admin/help`, `route('admin.help')`) — gated by
  `abort_unless(auth()->user()->is_admin, 403)` in `mount()`, no route middleware, same convention as
  `AnnouncementEditor`. Two views switched on `$editingId`: a tree view (create/rename/delete categories and
  subcategories inline, each with its own "+ Artikel"/"+ Unterkategorie") and, once an article is opened, the
  same full-bleed **Schreibfluss-Modus** writing surface the rest of this app's Markdown editors use — chrome
  (back arrow, publish/delete, category picker, toolbar) fades shortly after typing starts and returns
  instantly on any click or mouse movement; only the title and body text stay. `createArticle()` creates a
  real (empty, unpublished) row immediately and opens it, mirroring `ProjectPage`'s "empty projects open
  straight into the editor" shape. **No explicit "Speichern" button** — `updatedFormTitle()`/
  `updatedFormContent()` persist on every debounced change (`wire:model.live.debounce.600ms`), since this is
  a continuous writing surface, not a form with its own Speichern/Abbrechen semantics. Category rename is
  pure client-side Alpine edit-state (a pencil toggles a local textbox seeded from the server-rendered name)
  with one `renameCategory(id, name)` call on blur/Enter — deliberately not a server round-trip just to open
  the field, which would flash it empty before the value arrives.
- **`App\Livewire\Help`** (`/app/help/{article?}`, `route('help')`) — the reader-facing overview, open to
  every account. A sidebar (categories → subcategories → articles) next to the selected article; the
  category/subcategory containing the currently-open article auto-expands, everything else starts collapsed
  — "closeable to get a better overview" is the point, so a docs site with many categories doesn't read as a
  wall of open folders. Re-computed fresh on every navigation (not persisted client-side across page loads)
  deliberately: it avoids the exact "frozen `x-data` across a Livewire morph" trap this file already
  documents elsewhere, at the small cost of manually-opened *extra* categories collapsing again once you
  follow a link — an accepted, common docs-site trade. Search is pure client-side Alpine (`x-model="query"`
  read by nested `x-show`s further down the same scope — Alpine's nested `x-data` blocks inherit ancestor
  properties, so a category/subcategory's own `x-data` never needs to redeclare `query`) filtering against a
  precomputed lowercase haystack per (sub)category, since the whole tree is already loaded for rendering
  anyway. `mount(?int $article = null)` silently ignores a stale/foreign/unpublished id (never a broken page
  load), matching `Schedule::mount()`'s own `?event=` handling.
- **Signature moment — "War das hilfreich?"** A quiet two-button prompt at the foot of every article. "Ja"
  is a pure client-side (Alpine-only) thank-you with nothing persisted — there is genuinely nothing useful to
  record about an article that already did its job. "Nein" opens a note field right there, in place, and
  sending it creates a real `SupportRequest` (`type=feedback`, subject `"Feedback zu: {Artikel-Titel}"`) —
  the moment you signal a doc failed you *is* the feedback report, with zero navigation away from where you
  got stuck. An empty note still submits (message defaults to a plain "hat nicht geholfen" line) — the
  friction being removed is "explain why", not "if you don't type anything nothing happens".
  **Bug caught by an end-to-end browser test, not by PHPUnit:** the first implementation set
  `$showFollowup = false` in the same call that set `$justSentFeedback = true` — since the "gespeichert"
  confirmation lives *inside* the `@if ($showFollowup)` block (switched internally by `$justSentFeedback`),
  turning `$showFollowup` off the moment the request saved hid the confirmation before it could ever render.
  Every Livewire assertion (`SupportRequest::sole()` etc.) still passed, since the record really was created
  — only a real page render exposed that the UI told the user nothing happened. Fixed by leaving
  `$showFollowup` true; `$justSentFeedback` alone switches the note field to the confirmation.
- **`App\Models\SupportRequest`** — one model for both feedback and support requests (`type` catalog, mirrors
  `AgendaEntry`'s homework/exam split), with a `status` catalog (`open → in_progress → resolved/closed`) and
  an optional admin `response` text. None of the four statuses route through `signal` — this app reserves
  that tone for danger/urgency, and an open ticket sitting untriaged is not an emergency; `open` is
  deliberately toneless (the same neutral look a draft badge gets elsewhere), `in_progress` reuses `contour`
  (this app's "something active/time-bound" tone), `resolved` reuses `forest`, `closed` is the quietest of
  all (archived, not a result either way).
- **`App\Livewire\SupportCenter`** (`/app/help/support`, `route('support')`) — one page, form + list, mirroring
  Agenda's own "form and list together" shape rather than splitting into a submit page and a separate status
  page. `myRequests()` is strictly scoped to the submitter (`forUser` scope) — there is no path in this
  component that can read another user's request. A saved admin `response` renders inline under the
  submitter's own row the moment it exists, no polling/notification needed since it's just read fresh on
  every visit.
- **`App\Livewire\Admin\SupportQueue`** (`/app/admin/support`, `route('admin.support')`) — every request from
  every user, status filter chips with live counts, an inline status `<select>` (`wire:change="setStatus($id,
  $event.target.value)"`, saves immediately, no confirm step — a status is trivially reversible, unlike a
  delete), and a per-row response editor (`startResponding`/`saveResponse`, clears `responded_by` whenever
  the response text is cleared rather than leaving a stale attribution).
- **`App\Livewire\PublicHelp`** (`/hilfe/{slug?}`, `route('help.public')`) — the guest-readable mirror, no
  `auth` middleware. Deliberately a *separate* route/component/view from `App\Livewire\Help` rather than
  making that one guest-safe: `Help` renders inside `layouts.app`, which assumes an authenticated account
  throughout (the header's avatar menu, `HeaderBadges`, `QuickCapture`, the presence heartbeat…) — auditing
  every one of those for a null user would be a much larger blast radius than one small, self-contained
  public page. `PublicHelp` owns its own layout, `layouts/public.blade.php` (a stripped header with just
  Anmelden/Loslegen, `@livewireStyles`/`@livewireScripts`, no board furniture at all) — the same "a public
  page is its own self-contained thing" precedent `welcome.blade.php` already set, just via a real Livewire
  `#[Layout]`-less-attribute page component this time (its `render()` calls the `->layout('layouts.public',
  [...])` fluent API directly, since the per-article title/description/canonical/JSON-LD are dynamic and a
  static `#[Layout(...)]` attribute can't carry computed data). **`partials/help-sidebar.blade.php`** — the
  category → subcategory → article nav tree — is shared between `Help` and `PublicHelp` (parameterized by an
  `$articleHref` closure, since the two link to different routes) so the two readers can never drift apart,
  the same "one shared partial" pattern `announcement-toast-card.blade.php` already established.
  - **Per-page SEO**: dynamic `<title>`/`<meta description>`/canonical/OG tags (article pages get
    `og:type=article`), plus a plain `Article` JSON-LD schema (`headline`/`description`/`datePublished`/
    `dateModified`/`mainEntityOfPage`) on an article page only — the index has no single headline to anchor
    one to, and a site-wide `WebSite`/`Organization` schema was left for later (see TODO.md) rather than
    bundled into this pass.
  - **No interactive feedback for guests** — a guest has no account to file a `SupportRequest` against, so
    the "War das hilfreich? → Nein" flow doesn't call `$wire.openFollowup()`/`sendFollowupFeedback()` here
    at all; "Nein" instead shows a plain "Leg ein kostenloses Konto an" link to `route('register')`. The
    checklist-checkboxes-aren't-saved note is unchanged — that's pure client-side HTML behaviour, identical
    for a guest.
  - **Discoverability** — `welcome.blade.php`'s footer carries a plain `<a href="/hilfe">Hilfe</a>` (a real,
    crawlable link, not just a sitemap entry), and `/sitemap.xml` now loops every `HelpArticle::published()`
    row with a slug into its own `<url>` entry (plus `/hilfe` itself) alongside the existing `/` entry —
    `robots.txt` needed no change, since `/hilfe` was never under its `Disallow: /app` in the first place.
- **Push for the support channel** — `App\Services\SupportNotifier`, fired from `SupportRequest`'s own
  `created`/`updated` model events (so the Support page, the Hilfe "War das hilfreich?" feedback and any
  future creation path are all covered without each remembering to call it): every **admin with a push
  subscription** gets "Neue Support-Anfrage"/"Neues Feedback" (name + subject, links to
  `/app/admin/support`) when a request is created, and the **submitter** gets "Antwort auf deine Anfrage"
  (links to `/app/help/support`) whenever the admin `response` is saved with new non-empty text — a pure
  status change or a cleared answer sends nothing. **Deliberately not toggleable in Settings** (product
  decision): it only ever reaches devices that already subscribed to push at all. An admin submitting or
  answering their own request isn't pushed about it. Best-effort: recipients are looked up via
  `whereHas('pushSubscriptions')` first (so `PushNotifier`/`WebPush` isn't even resolved when nobody has a
  device) and any failure is logged and swallowed — a broken push must never break saving a request or an
  answer.
- **Nav** — one unconditional "Hilfe" link in the profile dropdown (next to Profil/Einstellungen, not the
  "Mehr" menu — this is account-level infrastructure, not a workflow tool), and, for an admin, two further
  links ("Hilfe-Center verwalten", "Support-Anfragen") mirroring "Ankündigungen verwalten"'s placement.
- **Route ordering gotcha worth remembering**: `/app/help/support` (a literal path) is registered *before*
  `/app/help/{article?}` (the catch-all) in `routes/web.php` — Laravel matches route registration order, so
  the reverse order would swallow `support` as an `{article}` id and never reach `SupportCenter`.
- Deliberately out of scope for this pass: threaded replies on a request (one optional admin response, not a
  conversation), deeper category nesting than two levels, drag-to-reorder categories/articles (creation order
  only, via `sort_order`, for now), email/push notification on a status change, and any read/view tracking on
  help articles.
- Deliberately out of scope for the public-mirror pass specifically: a site-wide `WebSite`/`Organization`
  JSON-LD schema (only a per-article `Article` schema was added), `BreadcrumbList` structured data for the
  category path, an `og:image` sized for social previews rather than the reused 512×512 app icon, and a
  manual slug-editing field in the admin editor (the slug just tracks the title automatically — see above).
  See `TODO.md`, "Ideas, not committed" for these and the rest of the SEO backlog.

### Task-Gruppen (built)

The middle size between a single task and a Project: a bundle of steps that belong together — a
presentation, rearranging a room — where a Project would be too heavy. Before this, every multi-step
thing became a Project, which is exactly what made that column unreadable (see §1).

- **`App\Models\TaskGroup`** — `user_id, name, sort_order, timestamps`. `hasMany Task` (FK
  `tasks.group_id`), `activeTasks` is the ordered working set, scopes `forUser/ordered`. `hasMany GroupNote`
  (`notes()`, ordered) — see below. `DEFAULT_NAME` ("Neue Gruppe") is what a group created by a gesture is
  called until it is named.
- **`App\Models\GroupNote`** (`group_notes` table: `task_group_id, content, sort_order, timestamps`,
  `cascadeOnDelete`) — the Notizen column is a **stack of separate note cards**, not one growing document: a
  group can hold a few unrelated things worth jotting down (a checklist, a quote, a deadline reminder), and
  one blob made finding any single one of them slower as it grew. `contentHtml()` renders through
  `TaskGroup::renderNotes()` (static, shared so the safety options — `html_input=strip`,
  `allow_unsafe_links=false`, same as the project brainstorm field — live in one place). Cascades on group
  delete: unlike a task, a note has no meaning outside the group it was written for, so there is nothing to
  release it back to (contrast with `tasks.group_id`'s `nullOnDelete` just below).
  `GroupPage` keeps only one card editable at a time (`editingNoteId`/`noteDraft`, same single-editor
  pattern as the task edit sheet); switching to another card or leaving one completely empty on "Fertig"
  deletes it rather than leaving a blank tile.
- **`tasks.group_id`** is **orthogonal to `list`**, exactly like `is_today` — a grouped task still lives in
  `inbox`/`todos`/`tasks`, it just surfaces inside its group instead of loose on the board. That is why
  dropping an Inbox card onto a group files it in the *group's* Inbox: nothing about the task's list
  changes, only where it is shown. The FK is `nullOnDelete`, so dissolving a group can never take tasks
  with it. A task belongs to a **project or a group, never both** — every write path enforces it
  (`ManagesTasks::saveEdit`, `TaskBoard::groupTasks/assignTaskToGroup`, `GroupPage::assignToGroup`).
- **`Task::scopeGroupOrdered()`** is `boardOrdered()` **minus the leading `is_important` sort**. Inside a
  group the star is a marker only and must not pull a task to the top — a deliberate product decision, and
  the one place in the app where important does not reorder. Deadlines still do.
- **Board integration** (`TaskBoard`) — `boardTasks()` hides grouped tasks from their column *unless* they
  are `is_important` or `is_today`: both are explicit "this one matters now" signals that outrank the
  bundling, so those show as ordinary cards (and are therefore left out of the box preview, or they'd
  appear twice). `groupBoxesFor(list)` builds the boxes: name, progress and the next two entries, rendered
  by `partials/task-group-box.blade.php` in both `partials/column.blade.php` (desktop) and
  `partials/mobile-task-list.blade.php`. Important cards render **above** the boxes, in their own sortable
  zone (never one shared with the boxes: `onEnd` collects every `[data-id]` in the zone, box previews
  included). Two rules worth knowing:
  - **The Inbox column never shows a group box.** A group's own inbox is triage that belongs inside the
    group; mixing it into the board's inbox puts two different kinds of "unsorted" in one pile.
  - **A group with no open board work gets one compact box in Tasks** ("3 Aufgaben in der Gruppen-Inbox").
    Without it, a group whose tasks all sit in its own inbox would be invisible on the board — the
    difference between tucked away and lost.
  `counts()` adds the grouped tasks of a column, since they are genuinely visible there.
- **Creating one by drag (desktop)** — each card is split into three vertical bands: the middle 50% is the
  "group" band, the top/bottom 25% are ordinary reorder territory (`groupZone` in `resources/js/app.js`,
  hooked into `boardSortable`'s `onMove`/`onEnd`). This replaced an earlier dwell-time design (hold a card
  over another for 350ms) that was unreachable in practice.
  **The load-bearing part of the fix is `invertSwap: true` + `invertedSwapThreshold: 0.5` on the Sortable
  instances** (`sortableGroupBands()` in `app.js`), not the `onMove` guard. With Sortable's defaults
  (`invertSwap: false`, `swapThreshold: 1`) the swap zone is the *entire* card — `_getSwapDirection` in
  sortablejs tests `mouseOnAxis > targetS1 + targetLength * (1 - swapThreshold) / 2`, which at
  swapThreshold 1 is just "anywhere inside the target" — so the hovered card is reordered out from under
  the cursor the instant the pointer crosses its leading edge. That is why *both* the dwell design and a
  first attempt at a middle-band `onMove` guard failed: by the time the pointer reaches the middle, the
  card that was there has already moved away, so no guard checked at that point can help. `invertSwap`
  switches Sortable to its inverted branch, which swaps only within `invertedSwapThreshold / 2` of each
  end and returns `0` — literally "no swap" — everywhere between, so Sortable itself holds the card still
  in the middle band. Its direction in the outer bands (`mouseOnAxis > mid ? 1 : -1`) also gives the
  intended semantics for free: the top band orders the dragged card *above* the target, the bottom band
  below it. **Arming is driven by `groupZone.track()`, a pointer listener of our own (`dragover` +
  `pointermove`/`touchmove`, attached in `onStart`, removed in `onEnd`), deliberately not by Sortable's
  `onMove`** — `_onDragOver` returns at `if (direction === 0 …)` *before* calling `_onMove`, and the middle
  band is exactly where direction is 0, so `onMove` provably never fires there (see *Known Issues*).
  `groupZone.consider()` stays wired to `onMove` purely as a safety net for the edge cases that do reach it;
  its band fraction is derived from the same `INVERTED_SWAP_THRESHOLD` constant so the cue can never
  disagree with what a release actually does. The armed card gets
  `.group-arm` — an indent plus a forest-coloured bracket on its leading edge (`app.css`), echoing the left
  accent a real group box gets — a secondary cue only, since the dragged card (or the browser's own
  drag-image snapshot) sits directly on top of whatever's under the cursor and would hide it otherwise. The
  reliable indicator is a small "Gruppieren mit «Titel»" label pinned to the cursor itself (`groupArmLabel`
  in `app.js`, styled `.group-arm-label`), which always renders above the drag image. An armed drop calls
  `TaskBoard::groupTasks()` and **returns before `reorder()`** —
  the server moves the task itself, so persisting the destination order too would fight it with a stale
  picture. Dropping onto an *already grouped* card just joins that group (no name prompt). A fresh group
  opens an inline name field on its own box (`namingGroupId`/`groupNameDraft`/`saveGroupName`); leaving it
  empty simply keeps `DEFAULT_NAME`, so the gesture never blocks on a dialog.
- **Dragging a task back out** of a group box — `groupDropZone` (`app.js`) is a full two-way Sortable zone,
  not receive-only: dropping onto a plain board column releases the task (`TaskBoard::ungroupTask()`) and
  persists its new position there via the same `reorder()` call an ordinary cross-column move already
  makes. `sort: false` on this zone, since the box only ever previews up to two tasks — reordering that
  partial view wouldn't mean anything. Hovering the group band of another card on the way out merges
  into *that* card's group instead (takes priority, mirrors `boardSortable`'s own onEnd). Dropping onto a
  project card, another group's box, or the "new project" zone is already fully handled by that zone's own
  `onAdd`, so `groupDropZone`'s `onEnd` only has to act when the destination is a plain column.
- **`TaskGroup::pruneIfTooSmall()`** — dissolves a group the moment it would hold one task or none; a
  bundle of one is not a group, and leaving the user to notice and clean up the leftover shell by hand would
  just be busywork. Returns whether it dissolved. Every write path that can shrink a group's membership
  calls it on the task's *previous* group (captured **before** the update, since `group_id` may already have
  moved on by the time the caller checks): the drag-out gesture above, `groupTasks`/`assignTaskToGroup` when
  the dragged task already belonged to a *different* group, the edit sheet's Gruppe field
  (`ManagesTasks::saveEdit`), deleting a grouped task (`ManagesTasks::deleteTask`), and `GroupPage`'s own
  `removeFromGroup`/`moveTaskToGroup`. `ManagesTasks::afterGroupMayHaveShrunk(?TaskGroup $group)` is the
  shared hook both `saveEdit()` and `deleteTask()` funnel through — its default (used by `TaskBoard`/
  `ProjectPage`) just prunes; **`GroupPage` overrides it** to also redirect to the board (`route('app')`)
  when the group being dissolved is the one *its own page* is showing — otherwise it would try to re-render
  a group that no longer exists. `TaskBoard`'s own group-mutating methods aren't part of the shared trait,
  so they call `pruneIfTooSmall()` directly; they never need the redirect since the board's identity never
  depends on one specific group.
  > Auditing every `group_id` write site for this turned up two pre-existing gaps, fixed alongside it:
  > `TaskBoard::assignTaskToProject()` and `ProjectPage::assignToProject()` (drag onto a project card, or
  > pull one from the inbox picker) never cleared `group_id` — a grouped task dropped there could end up
  > with both a project *and* a group at once, violating the "never both" rule everywhere else in this
  > feature. Both now clear it and prune the vacated group.
- **Three more ways in**, because desktop drag is not enough — phones have no drag, and "file this into the
  group" is wanted from everywhere:
  - **QuickCapture's `group` target** — pick an existing group or name a new one, plus which of the
    group's lists the task lands in. A group is only ever created *together with its first task* (an empty
    group has no reason to exist), and the chosen group survives a save the way the Agenda's Fach does.
  - **The edit sheet's Gruppe field** (`ManagesTasks::$editGroupId`/`editableGroups`) — shown for board
    lists only, `wire:key`ed on the group count so a newly created group actually appears (the frozen
    `x-data` trap, §10).
  - **The mobile long-press sheet** lists groups above projects; inside a group's dashboard the same
    gesture opens the mirror image (`partials/group-task-picker-sheet.blade.php`): release the task, or
    hand it to another group.
- **`App\Livewire\GroupPage`** (`/app/groups/{group}`, `route('group.show')`, `use ManagesTasks`) — the
  group's own dashboard, deliberately the main board's shape so nothing new has to be learned: Kanban on
  desktop, bottom-navigation on mobile, Inbox/To-Dos/Tasks plus a **Notizen** column of note cards where the
  board has its Projekte column. Per-column quick-add (`newTitle` keyed by list), drag-reorder through the same
  `boardSortable`, the same swipe intents, an "Aus der Inbox hinzufügen" picker like the project page.
  **No "Heute" area** — the day's focus is owned by the main board alone; a group task can still be flagged
  for today and then appears in the board's Heute tab. `dissolveGroup()` is non-destructive: the tasks stay
  exactly where they are and simply become loose again (armed double-click all the same — it is an
  irreversible structural change, even if nothing is lost).
- **API** (`Api\TaskGroupController`): `GET/POST /task-groups`, `GET/PATCH/DELETE /task-groups/{id}`. A group is
  only created *together with* its tasks (`task_ids`, at least one, board tasks only — same "an empty group has
  no reason to exist" rule as QuickCapture's group target); membership afterwards changes through the task
  (`group_id` on `POST`/`PATCH /tasks`, `null` releases). Every write funnels through `TaskMutator::applyUpdate()`,
  so the invariants hold: a task is in a project or a group, never both (filing a project task into a group
  also puts it back on a board list — `list=projects` shows in no group column), and a group left with one task
  or none dissolves. `DELETE` dissolves non-destructively. Group *notes* have no API.
- Not touched by this feature: Notfallmodus, Vorbereitung.

### Bastelideen (built)
- A deliberately low-pressure "what to do when bored" list, kept standalone like Agenda — no FK/relation
  to Task/Project, and it doesn't surface on the board, in Vorbereitung, or in Notfallmodus.
- **`App\Models\CraftIdea`** — `user_id, title, where_to_begin(nullable), is_done, timestamps`. No date
  fields at all (unlike Agenda) — these are "someday" ideas, not deadline-driven. Scopes `forUser/open/done`.
  `User::craftIdeas()` is the standard `hasMany`. `where_to_begin` is deliberately **not** a dedicated
  "first step" field — it's the idea's one free-text note (material, links, a reminder of where to start,
  whatever). Kept under its original column/property name rather than renamed at the DB or Livewire-property
  level (nothing about its shape changed, only the label above it), but the UI calls it "Notiz" and edits it
  through a `<textarea>` rather than a single-line input, since a note can run longer than one line.
- **`App\Livewire\CraftIdeas`** (class-based, `/app/crafts`, `route('crafts')`) is a single-purpose "browse
  and pick one" page, not a form-driven CRUD list like Agenda's:
  - **Hero suggestion ("Mach doch das")** — `$heroId` (persisted on the component, not the DB) names the
    one idea currently pushed to the front. `render()` calls a private `ensureHero()` on every request,
    which self-heals whenever `$heroId` no longer points at a still-open idea belonging to the user (done,
    deleted, or — since it's re-checked through `auth()->user()->craftIdeas()->open()` — foreign) by
    rerolling a fresh one. This is what makes `markDone`/`deleteIdea` on the hero itself "just work" without
    each mutation needing its own explicit reroll call.
  - **`rerollHero(bool $excludeCurrent)`** picks a random open idea into `$heroId`, tracking the previous
    pick in `$lastHeroId`. With `$excludeCurrent` (used by the explicit `shuffle()` action, not by the
    self-heal path), it draws from the open pool minus the current hero so "Andere Idee" never immediately
    repeats — falling back to the full pool if that would leave no candidates (i.e. only one open idea
    exists, so "excluding it" is impossible). An empty pool (no open ideas left) clears both ids and the
    view falls through to its empty state.
  - **The pinboard** (`otherIdeas` — every open idea except the hero, `orderBy('id')`) renders the rest as
    rotated "pinned note" cards (`resources/views/livewire/craft-ideas.blade.php`): a small randomised
    rotation/column-span/pin-colour per card (cycled from fixed arrays keyed on `$loop->index`, purely
    decorative, no persisted layout) with a drawing-pin dot glued to the top edge. Clicking a card's body
    calls `promote($id)`, which swaps it straight into the hero slot (scoped through `->open()`, so a
    done/foreign id 404s the same as every other mutation here) — the deliberate "pick a different one
    myself" alternative to the random "Andere Idee" shuffle.
  - **Done ideas** (`doneIdeas`, `orderByDesc('updated_at')`) are collapsed behind a client-only
    (`x-data="{ show: false }"`, no round-trip) "N erledigt · anzeigen" disclosure at the bottom, each shown
    as a small pill with a restore button (`restoreIdea`) rather than the row-per-entry layout Agenda uses.
- **Ownership scoping** — every single-idea mutation resolves through a private `userIdea(int $id)` helper
  (`auth()->user()->craftIdeas()->findOrFail($id)`), mirroring `TaskBoard::userTask()`/`Agenda::userEntry()`
  — a foreign id 404s (`ModelNotFoundException`), never silently no-ops or leaks another user's idea.
  `promote()` additionally scopes through `->open()` directly (not via `userIdea()`) since a done idea must
  never become the hero. **Delete** (`deleteIdea`) uses the same armed double-click pattern as everywhere
  else in the app (never `confirm()`) — both on the hero card and on each pinboard card (the latter
  hover-revealed on desktop via `group-hover/idea:opacity-100`, always-visible-but-dim on mobile since
  there's no hover there, same convention as the task card's quick-date placeholder). Deleting the idea
  currently open in the edit form (below) cancels the edit too, so the form never keeps editing something
  that no longer exists — mirrors `Agenda::deleteEntry()`.
- **Editing** — the same capture form doubles as the edit form, mirroring `Agenda::saveEntry()`'s single
  create/edit form rather than a separate modal: `$editingId` is null while capturing, set to an idea's id
  while editing it. `startEdit(int $id)` loads the idea into the form and dispatches `edit-idea-opened`,
  which the form's Alpine scope uses to expand the (otherwise collapsed) Notiz field, focus the title input,
  and scroll the form into view — necessary because the trigger can be a pinboard card scrolled well below
  the form. `saveIdea()` (renamed from the old create-only `addIdea()`) branches on `$editingId` to update
  vs. create, then resets the form and dispatches `idea-form-reset` (renamed from `idea-added`, since it now
  fires after an edit too) to collapse the Notiz field back down. `cancelEdit()` does the same reset without
  writing anything. A pencil button opens edit on the hero card (next to delete) and on each pinboard card
  (hover-revealed next to its own delete button, same convention as delete).
- **Capture** happens two ways: the page's own inline form at the top of `/app/crafts` (`saveIdea()` above —
  a page entirely about ideas shouldn't need the global panel, the same reasoning `ProjectPage` and
  `EmergencyMode` follow with their own inline add forms), and the app-wide QuickCapture panel's `craft`
  target from anywhere else (see Schnellerfassung above). Ideas are still only ever browsed/actioned on the
  dedicated `/app/crafts` page.

### Fortschritt & Motivation (built)
- "How did today go", made visible without inventing a second bookkeeping system for most of it —
  volume stats read from **`tasks.completed_at`**, the one field the app already writes. No
  XP/points — the "game" feel comes from a streak counter and a GitHub-style completion heatmap,
  both well-worn, calm patterns, not a scoring system.
- **Two distinct bases, deliberately not unified.** "How much did you do" (today's ring, the
  heatmap, the lifetime total, the goal/record celebrations) is raw **completion count**. "Did you
  succeed" (the streak, perfect-day stats, the perfect-day celebration) is **whether the day counts
  as "perfect"** — see the four rules just below (2026-09-17 rework). The two live side by side in
  `ProgressStats` rather than one replacing the other.
- **`tasks.today_date`** — a nullable date recording which local day a task was flagged "today"
  *for*, distinct from `is_today` itself (a live flag with no date attached, never auto-reset —
  confirmed by grepping every write site before building this: nothing clears it overnight). Without
  this there was no way to ask "was day X's today-list fully cleared" for any past day, only infer
  from the live board state. Stamped by **`Task::todayDateFor(bool $newIsToday, ?Carbon $targetDate)`**
  — a pure helper reading the task's *current* (not-yet-saved) state: stamps `$targetDate` only when
  actually **entering** today (`is_today` was false); leaves an already-true flag's date **untouched**
  (so reordering within the Today zone, or `PrepareTomorrow` re-touching something already flagged,
  can't silently re-date an old leftover task to "now"); always **clears** to null on exit. Called
  from every one of the (many) places that write `is_today`: `TaskBoard` (`setToday`, `reorder`,
  `swipeIntent`, `assignTaskToProject`), `ProjectPage::assignToProject`, `ManagesTasks::saveEdit`
  (the edit sheet's three ways to move a task off the board's Today lists), `PrepareTomorrow::markToday`
  (using its own `targetDate` — evening mode flags *tomorrow's* tasks tonight, so stamping "now" would
  wrongly attribute them to the still-running today), `GroupPage` (`setToday`, `reorder`, `swipeIntent`
  — added 2026-08-21, see *Known Issues*: these three were missed when `today_date` was first wired up,
  since Task-Gruppen already existed by then and wasn't re-audited), and both API `TaskController`
  endpoints (via `App\Support\TaskMutator`). Purely additive — nothing reads it for board/API display
  logic, and pre-migration `is_today=true` rows get no retroactive value (unreconstructable, so the
  streak effectively starts a clean count from ship day).

**What counts as a "perfect" day (2026-09-17 rework)** — four rules, checked in this order by
`ProgressStats::dailyOutcomeMap()`, any one of which is enough:
  1. **The today-set is fully cleared.** The today-set is the **union** of `tasks.today_date` and,
     **while `users.planner_enabled` is on**, `TaskDayPlan.planned_date` (deduped by task id) — a
     deliberate union, not a hard either/or switch: `today_date` always still counts even with
     Planner on, so flipping the setting never retroactively blanks out a history that only ever
     used the plain "Heute" flag (a past day simply has no `TaskDayPlan` rows to add, so the union
     degrades to exactly the old behavior for it). What Planner's half adds is real: a Project-owned
     task is deliberately never promoted to `is_today` (`DayPlanner::promoteIfToday()`'s `onBoard()`
     guard), yet can still sit on a day's plan — without the union it could never contribute to a
     perfect day at all.
  2. **The daily goal is reached with no today-set at all.** Being productive without ever touching
     "Heute" (common in list concepts that don't foreground it, e.g. Simple/Kanban's Backlog) now
     still earns the day.
  3. **The whole board is cleared** — every active Inbox/To-Do/Task (`ProgressStats::
     isBoardFullyClear()`, `Task::BOARD_LISTS`, project tasks excluded) — regardless of 1/2. This is
     the "Alles erledigt!" celebration (see below), and always the biggest volume-shaped win short of
     a streak record.
  4. **A "Ruhetag" (freeze).** A day with **none** of the above and genuinely nothing flagged/planned
     at all can "freeze" instead of breaking the streak — up to `ProgressStats::MAX_FREEZES_PER_WEEK`
     (2) times in any trailing `FREEZE_WINDOW_DAYS` (7) window. A frozen day neither extends nor
     breaks the streak ("can't improve, can't lose") — it's a pass-through, not a success.
  Once a day's outcome is *decided* (perfect or frozen), it is written to **`StreakDayOutcome`**
  (`user_id, date, outcome, reason`, unique per user+date) and **never revisited** — this is what
  stops a today-task added *after* today was already fully cleared (e.g. jotting something down for
  tomorrow while today's list is done) from silently un-perfecting the day: `dailyOutcomeMap()` only
  ever *upgrades* a day to `'perfect'`, never downgrades a decided one. An attempted-but-incomplete
  today-set that isn't (yet) decided gets an in-memory-only `'broken'` value in the map — never
  persisted (`StreakDayOutcome::OUTCOME_BROKEN`) — purely so `perfectDaysCount()`/`perfectDayRate()`
  can still tell "attempted and missed" apart from "never attempted", the denominator the original,
  boolean-only design already used.
  - **Rule 1 is written live**, the moment a completion actually clears the today-set (same call
    site as the celebration check below).
  - **Rules 2/3 (goal, full clear) are also written live** — but only ever for **today**: a past
    day's "was the board empty" question isn't retroactively answerable (`active()` is a live
    concept, not a historical snapshot), so this rule structurally only ever applies in the moment.
  - **Rule 4 (freeze) is decided *retrospectively*, once a day is truly over** — a freeze can't be
    granted while the day is still "today", since the user might still flag/plan something before
    midnight. **`App\Console\Commands\EvaluateStreakDays`** (every minute) walks each user from their
    own `streak_last_evaluated_date` (exclusive) through their own yesterday, calling
    `ProgressStats::evaluatePastDay()` once per day: a no-op if already decided; perfect via the
    today-set or the goal; otherwise a freeze if the trailing-week budget allows
    (`ProgressStats::freezesUsedInTrailingWeek()`, a rolling 7-day window — deliberately not a
    Mon–Sun calendar week, which would let two freezes cluster at a week boundary and two more right
    after it); otherwise the day stays undecided, a genuine break. No retroactive backfill on
    first run (only evaluates yesterday) — same "clean count from ship day" precedent as
    `tasks.today_date` itself.
  - **Gotcha caught before shipping:** `isBoardFullyClear()` is *vacuously* true for an account (or
    day) with **zero tasks ever created** — `doesntExist()` of an empty set is trivially true. Rule 3
    (and, by extension, rule 2's `>= goal` check, though the daily goal is always ≥ 1 so that one was
    already safe) is therefore additionally guarded behind "at least one task was actually completed
    today" in the *passive* read path (`dailyOutcomeMap()`); the *active* celebration path
    (`celebrationFor()`) needs no such guard, since it's only ever called right after a real
    completion just happened.
- **`App\Services\ProgressStats`** (stateless, like `PomodoroCycle`/`TaskSuggestor`):
  - Volume side: `completedCountsByDay()` (one query, reused by everything below it — never call in a
    loop), `todayCount()`, `bestDailyCount()`, `heatmap()` (12 weeks × 7 days, level 0–4 relative to
    the user's own daily goal, not a fixed absolute count; takes an optional `$outcomeMap` to also
    flag `isStreakDay`/`isFrozen` per cell — a *different* axis than `level`, since a low-volume day
    can still be a perfect streak day and a high-volume one might never have touched "Heute" at all),
    all keyed by **local calendar day** (`User::localToday()`, deliberately *not*
    `completedWindowStart()`, a separate board-only "how long do completed cards stay visible"
    concept). Each timestamp is shifted using the user's offset **at that instant**
    (`User::utcOffsetMinutes($task->completed_at)`), not "now" — DST-auto users have a different
    offset in July than in January, and this spans their whole history.
  - Streak side: `todayListStatsByDay()` (the union query above, `{total, done}` per day — a day is
    simply **absent** as a key if neither source ever named it, not `{0,0}`), `dailyOutcomeMap()`
    (the authoritative `{date => 'perfect'|'frozen'|'broken'}` map, see above), `currentStreak()`/
    `bestStreak()` (consecutive/longest runs of **perfect** days — a `'frozen'` day is passed through
    without incrementing the count, but doesn't break the run either), `perfectDaysCount()`,
    `perfectDayRate()` (null, not 0%, when nothing has ever been decided/attempted — "not applicable"
    reads differently from "you always fail"). **Always a live read, never a nightly-frozen
    snapshot** for anything the today-set alone can answer: finishing an old, left-over today-task
    days later can retroactively turn its original day into a success and heal a streak gap — there's
    no "close the day" ritual to freeze anything against for *that* rule, and it's honestly earned
    (a freeze, by contrast, genuinely can only be decided in hindsight — see above).
  - `streakTier()` (0–4, drives every streak color escalation, unaffected by the rework).
- **`App\Livewire\Progress`** (`/app/progress`, `route('progress')`) — a read-only page (three stat
  tiles: today-vs-goal ring, streak + best streak — with a second subtitle line for lifetime
  perfect-day count/rate once anything has ever been decided, and a third for freezes spent this
  trailing week (only shown once one actually was, so an untouched budget needs no explanation) —
  and lifetime total; then the heatmap, now with a small legend and a `contour` ring / dashed border
  marking a streak/frozen day on top of its existing volume-color fill; then a best-single-day
  callout). Reachable from the **profile dropdown** (next to Profil/Einstellungen — moved there from
  the "Mehr" menu: Fortschritt is about the account, not a workflow tool like Zeitplan/Agenda/
  Bastelideen, and the move restores a permanent entry point for a streak of 0, which the header
  badge alone doesn't provide).
- **The header streak badge** (hand-drawn `<x-flame-icon>`, no emoji) sits next to "Mehr" — rendered
  **only once `currentStreak() >= 1`**, so a fresh account's header looks exactly like it always did
  (no sad "0" state). Color escalates with `streakTier()` but is **capped at `forest`**: this app
  reserves `signal` for danger/urgency (armed delete, overdue, active emergency mode), so a positive
  streak never routes through it — a deliberate correction made during this feature's plan review.
- **Milestone celebration** — a non-blocking overlay (concentric topographic rings + flying
  line-mark particles, `resources/js/app.js`'s `celebration` Alpine store, mounted **once** in
  `layouts/app.blade.php` rather than inside any one Livewire component, so it fires no matter which
  page a task gets completed from) triggered by a `celebrate` browser event carrying `{kind, label}`.
  Fires for exactly five milestones, computed by **`ProgressStats::celebrationFor(User $user, Task
  $task, int $beforeCount): ?array`** — called from every real "mark a task done" site
  (`ManagesTasks::toggleComplete()`, used by the board and `ProjectPage`; the duplicated
  `Schedule::toggleDeadlineTaskDone()` on the Zeitplan's deadline strip; and, since 2026-09-17,
  `App\Support\TaskMutator::applyUpdate()` too — the API/MCP completion path, whose return value is
  discarded there since there's no browser to celebrate to, but whose call is what persists a newly-
  reached perfect day: the streak's data integrity can't depend on which surface completed the task).
  Every call site captures `$beforeCount = ProgressStats::todayCount($user)` **before** the
  `$task->update(...)` so goal/record crossings can be detected precisely instead of re-comparing
  aggregates after the fact. Checked in priority order, never more than one at once:
  1. **Neue Bestserie** (added 2026-08-21) — today just became perfect (by *any* of the four rules
     above), AND the resulting `currentStreak()` *also* just moved past `bestStreak()` as it stood
     before today. Same "broken, never set from nothing" guard as Neuer Bestwert — day one of a
     first-ever streak doesn't celebrate "Bestserie: 1 Tag". The rarest of the five, so it wins over
     everything else on the same completion, and escalates the overlay a size further still (24
     particles, 2.7s) — see the `celebration` store's tiered `fire()` in `app.js`. Reuses `contour`
     rather than a new color: the four-tone Topografie palette has no fifth tone to spare, and
     `forest`/`overprint` are already Tagesziel/Neuer-Bestwert's own colors.
  2. **Alles erledigt!** (`kind: 'full-clear'`, added 2026-09-17) — today became perfect specifically
     because the whole board just emptied out (rule 3 above). The same "big" ring/particle size as
     Perfekter Tag, but `forest`-toned like Tagesziel/Neuer-Bestwert rather than `contour` — it's
     fundamentally a volume/completeness win, not the today-set-shaped one Perfekter Tag is.
  3. **Perfekter Tag** — today became perfect via the today-set or the goal-with-no-today-set rule,
     without a new streak record or a full clear. Since 2026-09-17 this can also fire for a
     Project-owned task completed purely via its Planer plan (rule 1's union) — previously such a
     task could never reach this celebration at all, `today_date` alone had no way to see it.
  4. **Neuer Bestwert** — today's count just exceeded the all-time daily record. Can only be
     *broken*, never *set from nothing* — the first tasks ever completed don't celebrate "record: 1".
     Since 2026-09-17 this is narrower than it looks: whenever there's *no* today-set at all, crossing
     the record almost always also crosses into rule 2 above (goal-with-no-today-set), which already
     outranks this tier — Neuer Bestwert on its own now mainly fires when a today-set exists but isn't
     finished yet (see `ProgressStatsTest`'s dedicated coverage for this exact distinction).
  5. **Tagesziel erreicht** — today's count just reached `daily_task_goal`. Same narrowing as Neuer
     Bestwert above: with no today-set at all, reaching the goal *is* rule 2 (Perfekter Tag) now: this
     tier only still fires on its own when a today-set exists but the overall daily count — including
     work outside that set — crosses the goal anyway.
  No sound in this pass (autoplay-policy risk, hard to verify headless — see `TODO.md`).
- **Settings** has a **Fortschritt** tab: `daily_task_goal` (1–30, default 5, autosaves via
  `saveDailyGoal()` on `wire:change`) and two independent immediate-save reminder
  toggles, mirroring the `notify_*` rows and the Vorbereitung reminder-time field. No new setting for
  the freeze budget/window (`MAX_FREEZES_PER_WEEK`/`FREEZE_WINDOW_DAYS`) — plain class constants,
  same "not another field to tune" precedent as `User::STREAK_RISK_DUE_TIME`.
- **Reminders** — the scheduled command **`app:send-progress-reminders`** (every minute, registered
  in `bootstrap/app.php` alongside the others — same cron requirement, no new deployment step):
  - **Offene Aufgaben am Abend** (`notify_daily_reminder` / `daily_reminder_time`, default 19:00) —
    once that time has passed, if today still has open "Heute"-flagged board tasks. Dedup:
    `daily_reminder_sent_on`.
  - **Serie in Gefahr** (`notify_streak_risk`, fixed `User::STREAK_RISK_DUE_TIME` = 21:00, **not**
    user-configurable) — once that time has passed, if today isn't already perfect but a real
    trailing streak exists (`currentStreak()` counts through yesterday whenever today isn't decided
    yet — see above). The message is built from the same `todayListStatsByDay()` data the streak
    itself uses, so it names exactly how many today-tasks are still open (or nudges to set a list at
    all, if there is none) instead of a generic warning. Dedup: `streak_risk_sent_on`.
  Both dedup columns are "already sent today", not an exact-minute match, matching every other
  reminder command in this app.
- **A separate scheduled command, `app:evaluate-streak-days`** (every minute), is what actually
  *decides* the freeze mechanic (rule 4 above) — see its own bullet earlier in this section. Unlike
  the reminder commands, it has no per-user opt-in: every account gets its past days evaluated,
  since the freeze is a property of the streak calculation itself, not a notification.

### API (Apple Shortcuts) (built)
- A token-authenticated JSON API (`routes/api.php`, `auth:sanctum`) covers every mutation the native app
  exposes, so it can be driven from Apple Shortcuts or any other automation — not a 1:1 mirror of every
  Livewire method, but full CRUD + state coverage (e.g. one `PATCH /tasks/{id}` covers toggle-complete,
  toggle-important, set-today, move-list, and assign/release-project, instead of five separate endpoints).
  Controllers live in `App\Http\Controllers\Api`, one per resource: `TaskController`, `ProjectController`,
  `ScheduleEventController` (+ `focus`/`start-focus`/`stop-focus`/`continue-focus`/`skip-focus-break` for the
  Pomodoro timer — the latter two mirror `TaskBoard`'s `continuePhase()`/`skipBreak()` for the same
  manual-advance/skip-a-break behavior over the API), `EventCategoryController`, `EventTemplateController`,
  `MeController` (account info, rhythm/autostart/notification/timezone settings, board counts). Responses
  are shaped by `App\Http\Resources\*Resource` classes.
- **Auth:** Laravel Sanctum personal access tokens, managed from **Settings → Shortcuts, API & MCP**
  (`App\Livewire\Settings::createApiToken()`/`revokeApiToken()`) — the plaintext token is shown exactly
  once at creation, never stored/re-displayed; revoke uses the same armed double-click pattern as every
  other destructive action in the app. As of the MCP server below, a new token also carries explicit
  Sanctum **abilities** (`mcp:read` always, `mcp:write`/`mcp:delete` opt-in checkboxes) — this REST API
  itself still never calls `tokenCan()` on any of them, so an old or new token works against it identically
  regardless of which boxes were checked; only the MCP endpoint enforces them.
- **Also covered** (added 2026-09-19): task groups (`/task-groups`, plus `group_id` on tasks), the Agenda
  (`Api\AgendaEntryController` — `/agenda-entries` CRUD with the app's exact visibility rules: every entry is
  resolved through `AgendaEntry::visibleTo()`, a stranger's private entry or a foreign class is a 404, any class
  member may edit/delete class entries, `is_done` on `PATCH` is per person, `agenda_space_id` is validated against
  the user's own classes; plus read-only `GET /agenda-spaces`, which never exposes the invite code), a category's
  task link (`PUT/DELETE /event-categories/{id}/task-link`) and a schedule event's bound tasks
  (`linked_task_ids`). Not covered: private Agenda notes, group notes, joining/leaving classes.
- **Docs:** `/docs/api` (`resources/views/docs/api.blade.php`, auth-gated, linked from Settings) — full
  endpoint reference plus a walkthrough for building Apple Shortcuts against it (the "Get Contents of URL"
  action's config, and five worked example Shortcuts).
- **Gotcha:** a controller's `store()` must return `$model->fresh()`, not the just-created in-memory model —
  columns with a DB-level `->default(...)` (e.g. `is_today`, `is_completed`, `is_cancelled`) are absent from
  the in-memory attribute bag until reloaded, so the first JSON response after creation would otherwise show
  `null` instead of the real default. Caught by an end-to-end curl smoke test, not by PHPUnit (the difference
  only shows up in the *first* response after an insert).

### MCP-Server — KI-Zugriff (built)

Lets an external AI assistant (Claude Desktop, Claude Code, any MCP client) read and organize a user's own
tasks, agenda, categories, progress and settings — the first time this app hands read/write access to
something outside its own UI and REST API. Built as a sibling to the Shortcuts API above, deliberately
reusing its authentication story rather than inventing a second one.

- **Transport — HTTP, not stdio, and stateless.** A single JSON-RPC 2.0 endpoint, `POST /api/mcp`
  (`App\Http\Controllers\Api\McpController`), implementing MCP's **Streamable HTTP** transport (spec
  `2025-06-18`): every request gets one `application/json` response, never an SSE stream — this server
  never needs to push more than one message per call, so opening one would only add complexity. No
  `Mcp-Session-Id` either, for the same reason: nothing is tracked between requests. This was the
  deliberate choice over a local stdio process (the shape most personal MCP servers take): a stdio server
  would need its own copy of the DB credentials and a way to be launched as a subprocess, on a stack that
  has already gone out of its way to avoid a second long-running process (no queue worker, no Reverb — see
  §7 Notifications/Planer). Riding the existing Laravel request/auth lifecycle instead means zero new
  infrastructure and zero new deployment step.
- **Auth — the same Sanctum personal access tokens as Shortcuts, with real abilities added.** Before this
  feature, `tokenCan()` was never called anywhere in the app (every token effectively had `'*'`). A new
  token now carries three possible Sanctum abilities (`App\Mcp\McpAbility`): `mcp:read` (implicit, every
  token gets it), `mcp:write` (create/update/complete/reorder/settings — reversible mutations, checked on
  by default), `mcp:delete` (permanent deletion, off by default, its own explicit checkbox). A pre-existing
  `'*'` token (or any Sanctum `TransientToken` from a session-authenticated request) already satisfies every
  check — `Laravel\Sanctum\HasApiTokens::tokenCan()` handles both cases correctly on its own, which is why
  `App\Mcp\McpServer`/`McpController` never inspect a token's raw `abilities` array themselves and instead
  always go through a `callable(string): bool` built from `$user->tokenCan(...)` (see the Known Issues entry
  below for the bug this sidesteps).
- **Why delete needed a different safety net than "armed double-click".** This app's global rule (§10) bans
  blocking confirm dialogs for destructive actions in favor of a two-click "arm, then click again" UI
  pattern — but an AI agent calling a tool has no click to arm. Two independent layers stand in for it:
  1. **`mcp:delete` is a separate, opt-in ability**, chosen once at token-creation time in Settings, not
     something a write-capable token gets for free. `delete_task` simply isn't offered — not "offered but
     rejected" — to any token without it (see the signature moment below).
  2. **`delete_task` additionally requires `confirm_title`** to exactly match the task's current title. A
     model acting on a stale read or a hallucinated id gets the real title back and a refusal instead of a
     silent delete — the headless equivalent of "you're about to delete X, are you sure", forcing a second,
     deliberate round trip through the conversation rather than a single blind call.
  `complete_task` is offered as the obvious non-destructive alternative for "get this off my list" —
  `delete_task`'s own description text tells a calling model to prefer it, and to confirm with the user
  first regardless.
- **Signature moment — the tool list itself adapts, live, to what's actually available.** `tools/list` is
  computed fresh on every call from the current user's `AppModules` module visibility and the calling
  token's abilities — never a fixed catalog. Hide the Agenda module in Settings, and `list_agenda_entries`/
  `create_agenda_entry` are simply gone from the next `tools/list` response, with no "disabled" marker and
  no error — exactly the "zero footprint when off" rule this app already applies everywhere else (nav links,
  header badges, QuickCapture chips), extended here to an AI's own view of what it can do. Calling a tool
  that exists but isn't currently available (module hidden, ability missing) fails with the **identical**
  error a genuinely nonexistent tool name would (`Unknown tool: X`, JSON-RPC `-32602`) — deliberately no
  distinct "forbidden" response, so a token never learns what capability would unlock something by probing.
  `App\Mcp\McpServer::availableTools()` is the one gate both `tools/list` and `tools/call` go through, so the
  two can never disagree.
- **19 tools, in `App\Mcp\Tools\`** (`App\Mcp\McpServer` is the registry): read tools always need only
  `mcp:read` — `list_tasks` (flat, filtered, independent of list concept), `get_board` (bucketed the way the
  user's *active* list concept actually shows it — three_things/simple/eisenhower/kanban each get their own
  bucketing, a deliberately simplified projection that skips grouped-task-box pinning/Notfallmodus overlays/
  homework-preview merging), `get_task`, `list_projects`, `list_task_groups`, `list_categories` (+ Pomodoro
  rhythm/autostart, gated on the `schedule` module), `list_agenda_entries` (gated on `agenda`), `get_progress`
  (streak/heatmap summary, gated on `progress`), `get_settings` (list concept, visible modules, default page,
  and only the goal/Pomodoro fields whose own module is visible). Write tools need `mcp:write` —
  `create_task`, `update_task`, `complete_task`, `reopen_task`, `set_task_order` (a deliberately
  concept-agnostic bulk `sort_order` write — see below), `set_list_concept`, `set_module_visibility`,
  `set_default_landing_page`, `create_agenda_entry` (gated on `agenda`, **always private** — see below).
  `delete_task` alone needs `mcp:delete`.
- **`App\Support\TaskMutator`** — the create/update logic behind both `create_task`/`update_task` and
  `Api\TaskController::store()`/`update()`, extracted into one shared class specifically so the two can never
  independently drift on the invariants already documented above in this same Known-Issues-shaped history
  (`today_date` must follow `is_today`, `is_completed` must sync a linked Agenda entry, leaving a group must
  prune it once too small). `TaskController` was refactored to call it — a pure extraction, verified
  behavior-identical by the pre-existing `TaskApiTest` suite passing unchanged. This is a second instance of
  the same "don't build a second mutation path for the same thing" outcome the group-pruning/`today_date`
  audit lessons already teach, applied proactively this time instead of discovered as a bug later.
- **`set_task_order` is deliberately not a mirror of each list concept's own zone-based reorder** (three_
  things' list+today zones, simple's today/other zones, eisenhower's quadrant axes, kanban's columns) — those
  each also flip other fields (`is_today`, `list`) as a side effect of which zone a card lands in, which
  belongs in `update_task`/`complete_task`, not a bulk reorder call. Instead it writes plain `sort_order`
  sequentially for a given id list, which every concept's own ordering ties back to eventually
  (`Task::scopeBoardOrdered()`/`scopeGroupOrdered()`) — one simple, concept-agnostic primitive instead of
  four parallel reorder tools.
- **`create_agenda_entry` never posts into a shared class space** — no `agenda_space_id` parameter exists at
  all, even for a user who belongs to one. Posting into a space a classmate also sees is a small
  "visible to other people" action (§7 "Agenda — Klassen teilen"), and letting an AI post there on the
  user's behalf without them seeing it first felt like the wrong default for a first version; sharing an
  entry afterwards is a normal edit in the app itself.
- **`TaskResource` gained a `group_id` field** (previously absent — the REST API had no group support at
  all) purely additively; every existing REST API consumer just sees one more key in the JSON it already got.
- **Docs:** `/docs/mcp` (`resources/views/docs/mcp.blade.php`, auth-gated, linked from Settings) — connection
  URL, the ability model, and the full tool catalog grouped by required ability. Generated from
  `McpServer::allToolDefinitions()` (every tool, unfiltered — reference documentation, never used to decide
  what a live `tools/list` call actually returns) rather than hand-maintained prose, so it can't drift from
  what's actually implemented the way a hand-written doc page could.
- **Settings** — the existing "Shortcuts & API" card became **"Shortcuts, API & MCP"**: the same token
  list/create/revoke flow, now with two checkboxes ("Schreiben erlauben", default on; "Löschen erlauben",
  default off) and small per-token ability pills. A legacy `'*'` token shows "Alle Rechte (alt)" instead.
- **Tests:** `tests/Feature/Mcp/` — `McpToolsTest` calls every tool directly through `McpServer` (gating,
  each tool's actual behavior, the ownership scoping, the delete confirmation), `McpTransportTest` covers the
  JSON-RPC framing itself (auth required, `initialize`, notification → 202 no body, a business error → `isError:
  true` vs. an unknown tool → a protocol-level `-32602`), `McpDocsPageTest` checks the docs page renders.
  `tests/Feature/ApiTokensTest.php` gained coverage for the new ability checkboxes and their defaults.
  Verification was test-suite-only, deliberately — no live MCP client connection was attempted, matching this
  project's existing "don't wait forever on the dev server/browser preview" discipline (§10) applied to a new
  kind of long-running connection this project hasn't needed to verify live before.
- Deliberately out of scope for this pass: full CRUD over MCP for projects/groups/schedule
  events/categories/templates (read-only for now), Pomodoro session control (start/stop/continue/skip) via
  MCP, per-list-concept reorder semantics (see `set_task_order` above), posting into a shared Agenda space,
  SSE/server-initiated notifications (`tools/list_changed` is declared `false`), JSON-RPC batching, MCP
  session management. **OAuth-based MCP authorization was originally judged unnecessary here** (a plain
  Bearer PAT matched the Shortcuts API's own auth model, on a stack with no OAuth provider of its own) —
  that turned out to be the one thing standing between this server and claude.ai/Claude Desktop, and it
  was added later; see "MCP über OAuth" below.

### MCP über OAuth — claude.ai & Claude Desktop (built)

The MCP server has always had a second, harder half to its job: being *connectable*. The Sanctum endpoint
(`/api/mcp`, see "MCP-Server — KI-Zugriff" above) works for anything that can set an `Authorization`
header — Claude Code, a script, the MCP Inspector — but **claude.ai and Claude Desktop cannot**. An
individual Pro/Max user adding a custom connector gets a dialog with a server URL and, under Advanced
settings, an optional OAuth client ID/secret; there is no header field. (Anthropic does support a fixed
bearer token as an auth type, `static_headers`, but it is beta and entered once by an *organization
administrator* — not something a single user adding a connector can reach.) The 2026-09-19 "MCP doesn't
work" report was therefore never a bug in the endpoint; the endpoint was simply unreachable from those
two clients by design. This adds the OAuth server that is.

- **Two endpoints, one tool layer.** `POST /mcp` (OAuth, `auth:api`) and `POST /api/mcp` (Sanctum,
  hand-rolled transport) both serve the same 19 tools from the same `App\Mcp\McpServer` registry. The
  Sanctum endpoint was deliberately **left untouched** — it works, it is documented, and
  `McpTransportTest` pins its exact JSON-RPC framing (notification → 202, `-32601` vs `-32602` error
  shapes) which a rewrite would have put at risk for no gain.
- **`routes/ai.php`** (published by `vendor:publish --tag=ai-routes`, auto-loaded by Laravel MCP's own
  service provider — it is *not* wired through `bootstrap/app.php`'s `withRouting()`) registers:
  - `Mcp::oauthRoutes()` — `GET /.well-known/oauth-protected-resource[/{path}]` (RFC 9728),
    `GET /.well-known/oauth-authorization-server[/{path}]` (RFC 8414), `POST /oauth/register` (RFC 7591
    dynamic client registration). Passport itself adds `/oauth/authorize` and `/oauth/token`.
  - `Mcp::web('/mcp', NothingToDoServer::class)->middleware(['auth:api', 'throttle:mcp'])`.
  Claude discovers everything from the 401: Laravel MCP's `AddWwwAuthenticateHeader` middleware attaches
  `WWW-Authenticate: Bearer realm="mcp", resource_metadata="…/.well-known/oauth-protected-resource/mcp"`,
  Claude follows it, reads `authorization_servers`, fetches the auth-server metadata, registers itself as
  a public client, and runs authorization-code + PKCE (S256). No client ID or secret is ever typed in.
- **`POST /oauth/register` is re-registered in `routes/ai.php` to add `throttle:10,1`.** The package
  registers it without a rate limit, and it is necessarily unauthenticated (dynamic client registration
  happens before any token exists) while writing a row to `oauth_clients` per call. Re-registering the
  same method+URI replaces the package's route in the collection — the only seam it offers — so
  `McpOAuthDiscoveryTest` asserts both that exactly one such route exists and that the throttle is
  attached: a package change that moved the route would otherwise leave two and silently drop the limit.
- **`App\Mcp\Servers\NothingToDoServer`** holds no tool logic. Its `boot()` wraps every `McpTool` from the
  registry in **`App\Mcp\Servers\BridgedTool`**, a single adapter onto `Laravel\Mcp\Server\Tool`:
  - `toArray()` is overridden to emit the tool's own literal JSON Schema and annotations, instead of
    Laravel MCP building one from its fluent `schema(JsonSchema)` builder. `schema()` therefore returns
    `[]` deliberately — anything returned there would silently win over the real schema.
  - `shouldRegister(Request)` (Laravel MCP's conditional-registration hook, called by
    `Primitive::eligibleForRegistration()`) delegates to `McpServer::isAvailableTo()`. Because
    `ServerContext::tools()` filters by the same hook and `CallTool` resolves from that filtered
    collection, an unavailable tool fails with `Tool [x] not found.` (`-32602`) — byte-identical to a
    genuinely nonexistent name. The adaptive-tool-list guarantee carries over for free.
  - Writing 19 native `Laravel\Mcp\Server\Tool` subclasses instead would have duplicated every
    name/description/schema/gating decision into a second implementation that could drift — the same
    reasoning `App\Support\TaskMutator` was extracted for. Laravel MCP owns the protocol; `App\Mcp\Tools\*`
    stays the single source of truth.
  - **`$defaultPaginationLength` / `$maxPaginationLength` are raised to 100.** Laravel MCP paginates
    `tools/list` at 15 by default and this server has 19 tools, so `delete_task` and three others silently
    landed behind a `nextCursor`. Found by a test that only failed once the permission model was exercised.
- **Permissions: an account setting, not a scope.** Laravel MCP advertises exactly one scope, `mcp:use`,
  and its own docs are explicit that OAuth here is a translation layer to the authenticated user rather
  than a permission system — so there is no per-connection place to carry the read/write/delete split a
  personal access token gets from its Sanctum abilities. `users.mcp_oauth_write` (default `true`) and
  `users.mcp_oauth_delete` (default `false`) carry it instead, read by `User::mcpOAuthCan()` and mirrored
  in `User::$attributes` against the fresh-model gotcha (§10). The defaults deliberately match the
  "Neuen Token erstellen" checkboxes: **connecting Claude must not silently grant permanent-delete rights
  that creating a token makes you tick a box for.** A consequence worth knowing: a change applies to an
  already-connected client on its very next `tools/list`, with no reconnect — which is why the Settings
  copy and the consent screen both say so.
- **Passport is narrowed to this one job** (`AppServiceProvider::configureMcpOAuth()`):
  `Passport::$deviceCodeGrantEnabled = false` — set in `register()`, not `boot()`, because Passport
  decides from its own `boot()` whether those routes exist at all; `Passport::$registersJsonApiRoutes =
  false` (this app has no first-party SPA managing OAuth clients, so those routes would be unreviewed
  surface area); one-hour access tokens with six-month refresh tokens, so revoking a connection bites
  within the hour. `config/mcp.php`'s `redirect_domains` ships as `['*']` and is narrowed to
  `https://claude.ai` / `https://claude.com` plus `http://localhost` / `http://127.0.0.1` — the latter two
  switch on Laravel MCP's own port-agnostic RFC 8252 loopback match, which Claude Code needs.
- **`User` does not implement `Laravel\Passport\Contracts\OAuthenticatable`, on purpose.** Passport's
  `HasApiTokens` trait collides with Sanctum's on `tokens()`, `tokenCan()`, `createToken()`,
  `withAccessToken()` *and* on the `$accessToken` property (Sanctum's is untyped, Passport's is typed —
  a fatal "Type of X::$accessToken must be omitted to match the parent definition", verified directly, so
  even a subclass cannot mix them). It turns out not to matter: `OAuthenticatable` appears nowhere in
  Passport's runtime code outside its own declaration — it is a docblock/PHPStan contract. The only thing
  Passport's `TokenGuard` actually calls on the model is `withAccessToken()`, and Sanctum's untyped
  version accepts Passport's `AccessToken` fine. **Consequence to remember:** on a request authenticated
  by the `api` guard, `$user->tokenCan()` is answering about a *Passport scope*, not a Sanctum ability.
  Nothing reads it there (the OAuth path goes through `mcpOAuthCan()`), but a future reader must not
  assume the two mean the same thing.
- **The consent screen** is `resources/views/mcp/authorize.blade.php`, wired up with
  `Passport::authorizationView()`. Laravel MCP publishes a stock one, but it is written against the
  shadcn-style tokens of Laravel's starter kits (`bg-card`, `text-muted-foreground`, `bg-primary`), none of
  which exist in this Tailwind v3 Topografie theme — it rendered as unstyled Times New Roman. The
  replacement uses `<x-guest-layout>`, lists the three permissions with the denied ones struck through
  (so the delete default is *visible* at the moment of granting, not buried in Settings), names the
  redirect host per the MCP spec's recommendation, and links to Settings. Only `auth_token` + CSRF are
  submitted; the stock view's empty `state`/`client_id` hidden inputs are vestigial
  (`RetrievesAuthRequestFromSession` reads neither).
- **Settings** — the Entwickler section gained a "Claude verbinden (OAuth)" card next to the token card:
  the two permission toggles (immediate-save, like every other toggle) and a list of connected clients.
  `Settings::mcpConnections()` is **one row per client, not per token** — a live connection mints a fresh
  access token every hour, which would otherwise read as repeated connections — and queries Passport's own
  token model directly rather than `$user->tokens()`, which on this `User` is Sanctum's relation.
  `revokeMcpConnection()` revokes the refresh token too, so disconnecting actually ends the connection
  instead of letting it mint a new access token; the armed double-click pattern applies as everywhere else.
- **Docs** — `/docs/mcp` now documents both endpoints, with the OAuth flow first (three steps, "client ID
  and secret stay empty") since that is the path most people need.
- Deliberately out of scope: replacing the Sanctum endpoint with Laravel MCP's transport, MCP resources or
  prompts (still tools only), SSE/server-initiated notifications, CIMD as an alternative to DCR, and any
  per-client (as opposed to per-account) permission model.

### MCP — Admin-Werkzeuge (built)

16 further tools on the same registry (`App\Mcp\Tools\Admin\*`, base class `AdminTool`) for running the
support queue, the Hilfe-Center and the feature announcements from an AI client. Both endpoints (Sanctum
`/api/mcp`, OAuth `/mcp`) serve them, because both go through `McpServer`.

- **Admin gate.** `McpTool::requiresAdmin()` (default `false`) is checked in `McpServer::isAvailable()`
  before ability and module: a non-admin gets neither the tools in `tools/list` nor anything but the
  generic `Unknown tool: x` from `tools/call` — same "structurally absent" rule as abilities and modules.
  The docs page (`/docs/mcp`) shows a "nur für Admins" badge.
- **The rule: an AI drafts, a human publishes.** No admin tool writes `is_published`/`published_at`.
  `create_help_article`/`create_announcement` always produce drafts. `update_*`/`delete_*` of an article or
  announcement that is **already published** is refused (`AdminTool::publishedGuard()`) — an "edit" of live
  content is a publish in disguise. Likewise `update_help_category`/`delete_help_category` are refused while
  the category or one of its subcategories holds a published article (`categoryIsLive()`). The admin
  unpublishes in the admin area first, or edits there directly.
- **Abilities as usual:** reads need `mcp:read`; answering/creating/editing need `mcp:write`; every
  `delete_*` needs `mcp:delete` **and** `confirm_title` (`confirm_name` for a category) matching exactly.
- **Tools:** `list_support_requests`, `get_support_request`, `answer_support_request` (response and/or
  status; saving a response fires the existing `SupportNotifier` push to the submitter, so the description
  tells the model to show the admin its draft first) · `list_help_categories`, `create/update/delete_help_category`
  (two levels only — a parent must be top-level) · `list_help_articles` (drafts included, searchable),
  `get_help_article`, `create/update/delete_help_article` (a draft's slug follows its title, like the editor) ·
  `list_announcements`, `create/update/delete_announcement` (`BuildsAnnouncementAttributes` reuses
  `AnnouncementEditor::save()`'s rules: module link and external link are mutually exclusive, the highlight
  selector only for a module link, "only for module users" only for a scopable module).
- Tests: `tests/Feature/Mcp/McpAdminToolsTest.php`.
- **For any session working on this project (Niels's standing permission):** if a change you ship deserves a
  "what's new" toast, you may draft it yourself with `create_announcement` when the MCP connector is
  connected as an admin account — title max 255, description max 500, German, short; pick a `type`
  (`info`/`release`/`maintenance`/`warning`) and, where it helps, link the page via `related_module`
  (+ `highlight_selector` for a Settings card). Same for a missing Hilfe-Center article
  (`create_help_article`). **Never publish** — you can't, and shouldn't try to work around it; tell Niels
  the draft exists so he can preview and publish it in `/app/admin/announcements` / `/app/admin/help`.
  Check `list_announcements` first so you don't duplicate an existing draft. If the admin tools aren't
  in your tool list, the connector isn't an admin account — leave it and mention the draft text in your
  final message instead.

### MCP — Parität mit der App (built)

The first MCP release covered tasks plus a read-only look at the rest; everything shipped afterwards
(recurring tasks, Tagesrahmen, Weg-/Pufferzeit, Wochenrückblick, Overdue-Rescue) and a good part of what
shipped before it (Zeitplan, Planer, Notfallmodus, Bastelideen, project/group/Agenda editing) was invisible
to an AI client. This closes that gap — ~75 tools in total now, still one registry (`App\Mcp\McpServer`)
serving both endpoints, so nothing below needs a second implementation for the OAuth transport.

- **Tasks.** `create_task`/`update_task` accept `duration_minutes` (1–600, `null` clears) and `repeat_rule`
  (`daily|weekdays|weekly|monthly`, `null` clears) — `TaskMutator` and `TaskResource` already knew
  `repeat_rule`; only the tool schemas lacked it. `duration_minutes` is new in `TaskMutator`, the REST
  `TaskController` and `TaskResource` (plus `agenda_entry_id`). `list_tasks` gained `due_on_or_before`/
  `due_on_or_after`/`overdue` (all on the *effective* date, `DATE(COALESCE(deadline, due_date))` — a bare
  comparison against a `date`-cast column silently misses, see Known Issues), `without_duration`,
  `repeating`, `offset` and a `total`. `create_tasks`/`update_tasks` run each item through the single-item
  tool inside one transaction: all-or-nothing, so a retry never creates half a batch twice.
- **Projects, groups, Agenda.** `get/create/update/delete_project`, `get/create/update_task_group` +
  `dissolve_task_group`, `add/update/delete_group_note`, `get/update/delete_agenda_entry`,
  `list_agenda_spaces`; `create_agenda_entry` takes `duration_minutes`. Rules carried over from the app:
  `is_done` is per person, any member may edit what a class posted, `private_note` exists only on an entry
  shared with a class (and is read through `privateNoteFor($user)` only — never another member's), and an
  entry **still cannot be created into or moved between classes over MCP** (posting where classmates see it
  stays a deliberate in-app step). `AgendaEntryPresenter` is the one shape for get/update.
- **Every delete is `mcp:delete` + an exact confirmation string** (`confirm_name` for project/group/
  category/template/attribute, `confirm_title` for task/event/Agenda entry/Bastelidee, `confirm_group_name`
  for a group note). `dissolve_task_group` sits behind delete although its tasks survive, because the
  group's note cards cascade-delete with it.
- **Zeitplan.** `list/get/create/update/delete_schedule_event`, `get_focus_session`, `control_focus_session`
  (`start|stop|continue|skip_break`), `list_event_templates`, `apply_event_template`, `delete_event_template`,
  `create/update_week_plan_block`, categories (`create/update/delete_category`, `set/clear_category_task_link`,
  `create/update/delete_category_attribute`), `list_schedule_pauses`/`pause_schedule`/`unpause_schedule`,
  `get_day_frame`/`set_day_frame`. **Events, categories and templates run the REST controllers in-process**
  (`App\Mcp\Support\ControllerBridge`: a synthetic `Request` with the user resolver set, `ValidationException`
  propagates, a 4xx body or a missing model becomes `McpToolExecutionException`). That is deliberate: the
  recurrence tombstones, Pomodoro phase math and category task links already live in those controllers, and
  a second copy per tool is the drift CLAUDE.md §10 keeps warning about. The REST API grew with it:
  `buffer_before`/`buffer_after` and `attribute_values` on events (create and update), a category's
  attribute schema on `EventCategoryResource`, buffers carried by template apply, and a check that a lone
  `start_time`/`end_time` can no longer put an event's end before its start.
  `ScheduleEvent::syncAttributeValues()` is the one write for values: only attributes of the event's
  *current* category count, each normalised by `CategoryAttribute::normalizeValue()`, an empty value leaves no
  row. `App\Services\WeekPlanTemplates::refreshOccurrences()` (extracted from `WeekPlan`) pushes a template
  edit onto strictly-future occurrences — the page and `update_week_plan_block` share it. Attribute values
  and linked tasks are refused for a recurring series, as in the app. Pause/unpause/day-frame call the same
  `SchedulePause`/`DayWindow` helpers as the pages; `set_day_frame` enforces `DayWindow::MIN_SPAN` and
  `EARLIEST_START..LATEST_END` itself because `DayWindow::setDefault()` would silently clamp or ignore.
- **Planer.** `get_planner`, `plan_task`, `set_day_plan`, `unplan_task`, `auto_plan_backlog`,
  `add_standard_task` — all thin passes onto `DayPlanner`/`PlannerStandardTasks`. The Planer has its own
  switch rather than an `AppModules` entry, so `McpTool` gained **`isEnabledFor(User)`** (checked by
  `McpServer::isAvailable()`, hence by both transports): with `planner_enabled` off these tools don't exist,
  same unknown-tool error as a hidden module. `requiredFeatureLabel()` only feeds the docs badge. Dates are
  validated against the board horizon here (`PlannerToolDefaults::horizonDate`) — `DayPlanner::assignDay()`
  itself trusts the string. `auto_plan_backlog` only fills days with Pomodoro capacity, by design of the
  service. A task still lives on at most one day.
- **Notfallmodus, Bastelideen.** `get/start/end_emergency_mode`, `arrange_emergency_tasks` (order = the
  project's `sort_order`, plus the per-task board column `emergency_list`); `list/create/update/delete_craft_idea`
  (the "note" is the old `where_to_begin` column).
- **Overviews.** `get_day_overview` is the Tagesüberblick **without** `DayPreviewData`'s three-row caps (a
  model needs the whole day), module-aware like the page; `get_week_review(weeks_ago)`;
  `reschedule_overdue_tasks(when)` is the board banner's action — soft `due_date`s only, never a hard
  deadline, and it returns the previous dates so `update_tasks` can undo it.
- **Settings.** `update_settings` mirrors the Settings component field by field (goal, reminders and push
  toggles with their times, Pomodoro rhythm, timezone, `task_reset_time`, Vorbereitung, the two previews,
  `planner_enabled`, `show_presence` — off also clears `last_seen_at` — and `header_badges` as an ordered
  `{key, enabled}` list that keeps unlisted badges); unknown keys are refused, so `is_admin`/`password`/
  `email` can never be written through it. `get_settings` now returns all of those. The list concept, module
  visibility, landing page and Tagesrahmen keep their own tools.
- **Help & support for everyone.** `search_help`/`read_help_article` (published only — the admin tools stay
  the only way to see drafts), `list_my_support_requests`, `submit_support_request` (its description tells
  the model to send only on request and to show the text first: it pushes the team's admins).
- **Test seam worth knowing.** `McpOAuthFlowTest::test_every_tool_arrives_in_a_single_tools_list_page`
  compares against the registry, not a hard-coded number — and enables the Planer for its user, since
  those tools are structurally absent otherwise. `NothingToDoServer`'s page size is 200.
- **Still out of scope:** joining/leaving classes and posting into one, the onboarding quiz, API tokens/OAuth
  connections, the data export, reordering of categories/attributes, and the admin error log.

### Fehler-Statistiken (built)

Custom, on-brand error pages (never Laravel's/Symfony's default white page, never a stack trace or raw
exception message — CLAUDE.md §3), plus an admin-only view of how often each one actually happens.

- **`resources/views/errors/shell.blade.php`** is the shared, standalone shell (mirrors `welcome.blade.php`'s
  `<head>`, not `layouts.app` — an error can hit a guest just as easily as a logged-in user, and it must
  never itself depend on anything that could be part of what's broken). Takes `$title`/`$heading`/`$message`
  plus an optional `$icon`/`$iconClass`; the back button reads `auth()->check()` at render time to point at
  `defaultLandingRouteName()` or the guest home.
- **Laravel already ships its own default views for 401/402/403/404/419/429/500/503** (bundled inside
  `laravel/framework`, registered under the same `errors::` namespace the app's own `resources/views/errors/`
  uses). `View::exists()` on that namespace matches whichever hint path has the file first, and the app's own
  path is checked before the framework's fallback — but only for an *exact* match. A generic
  `errors/4xx.blade.php`/`errors/5xx.blade.php` (Laravel's own documented range-fallback mechanism, used when
  no exact-code file exists) is therefore **only ever reached for a code Laravel doesn't already bundle** —
  for every code above, Laravel's own bundled default wins first, silently. Caught by a test asserting the
  German heading text (`ErrorPagesTest`), not by inspection — the failure output showed the actual HTML
  returned, which turned out to be Laravel's old Tailwind-v1-style default 403 page. Fixed with one
  exact-named file per bundled code (`401.blade.php`, `402.blade.php`, `403.blade.php`, `419.blade.php`,
  `429.blade.php`, `500.blade.php`, `503.blade.php`), each a one-line `@include('errors.4xx')`/
  `@include('errors.5xx')` — the shared template still branches on `$exception->getStatusCode()` for its
  copy, so this is one line per code, not a duplicated page. **The general lesson: never rely on Laravel's
  `4xx`/`5xx` fallback alone for a status code this app actually cares about — check
  `vendor/laravel/framework/src/Illuminate/Foundation/Exceptions/views/` for which codes it already bundles,
  and add an exact file for each one, even if that file is a one-liner.**
- **404 gets the signature moment; 403/419/429/500 stay deliberately calm.** `<x-error-icon>` (a ring
  that doesn't quite close, same economical single-color line-art as `<x-flame-icon>`) is reused unanimated
  everywhere except the 404 page, which adds `.error-icon-settle` (`app.css`) — the icon pulses once,
  slowly, over ~2s, then settles fully still and never loops. Respects `prefers-reduced-motion` for free via
  the app's existing global animation-collapse rule, same as every other one-shot animation in this app.
- **503 gets its own dedicated page, not the generic 5xx one — because in this app it's (near-)exclusively
  `php artisan down`, not a real failure.** `errors/503.blade.php` doesn't `@include('errors.5xx')` the way
  401/402/403/419/429/500 all do; it has its own calm "Wir sind gleich wieder da." copy, its own icon
  (`<x-maintenance-icon>` — a plain clock face, deliberately not `<x-error-icon>`, since planned maintenance
  isn't a failure and shouldn't borrow that visual language), and its own CTA: `errors/shell.blade.php`
  gained an optional `$reload` param that swaps the usual "back to the board" link for a "Seite neu laden"
  button — during real downtime, "back to the board" would just hit the same maintenance response again.
  Laravel's `PreventRequestsDuringMaintenance` middleware always throws `HttpException(503, 'Service
  Unavailable', ...)` — that literal string is hardcoded in the framework, `php artisan down --message=`
  isn't actually wired into it — so there's nothing worth reading off `$exception->getMessage()` here; the
  copy is static. `ErrorStats::record()` explicitly skips status 503 (`$status === 503` alongside the
  `< 400` guard) for the same reason the page itself exists: a maintenance window would otherwise flood the
  admin stats page with expected, non-actionable rows, and `php artisan down` is often run around exactly
  the moment (a deploy/migration) the database is least reliable to write an occurrence to anyway.
- **`error_occurrences`** (`status_code, exception_class?, message?, path, method, user_id?, user_agent?,
  timestamps`) — one row per rendered HTML error page, written by **`App\Services\ErrorStats::record()`**,
  called from a `render()` closure in `bootstrap/app.php`'s `withExceptions()`. That closure returns nothing
  (`void`) so Laravel's own default rendering — the exact-code view lookup above — still runs afterwards;
  the closure's only job is the side-effecting write. Gated on `! $request->expectsJson()`, the same check
  `api/*`'s own `shouldRenderJsonWhen()` implies — this is what keeps a Livewire action's own `findOrFail()`
  404 (already deliberately "invisible" as JSON, see every `userTask()`/`visibleEntry()` site in this app)
  and the JSON API out of the stats entirely; only a genuine full-page navigation is counted. `path` is
  `$request->path()` only, **never the query string** — a query string can carry a password-reset token or
  search text, and this table is admin-visible.
- **`record()` is wrapped end-to-end in try/catch** and swallows its own failure (a `Log::debug`, nothing
  louder) — the one moment an error is being logged is also the one moment a database outage is most
  plausibly the reason the original request failed at all, and a second, unhandled exception while *logging*
  the first would defeat the entire point of a calm error page, right when it matters most. Verified directly
  (`ErrorStatsTest`) by dropping the table and asserting `record()` still returns normally.
- **`app:prune-error-occurrences`** (daily, registered like the other scheduled commands, §9) deletes
  anything older than 60 days — this app has no queue worker, so every occurrence is written synchronously
  inside the request that already failed, and a single misbehaving page repeating thousands of times a day
  shouldn't grow this table forever.
- **`App\Livewire\Admin\ErrorLog`** (`/app/admin/errors`, `route('admin.errors')`, "Fehler-Statistiken") —
  gated `abort_unless(is_admin, 403)` in `mount()`, same convention as every other admin page. A 14-day count
  trend (plain bars, not the full `ProgressStats` heatmap — overkill for this), the most frequent broken
  paths (the actually-actionable "go fix this link" list), status-code filter chips built from whatever
  codes have actually occurred (no fixed catalog — unlike `SupportRequest::STATUSES`, there's no closed set
  of "possible" error codes), and the 50 most recent occurrences. Nav entry in the profile dropdown, right
  after "Support-Anfragen", admin-only.
- Deliberately out of scope for this pass: rate-limiting/deduping the write itself (a repeated identical
  error is counted every time, not just once), email/push alerting on an error spike, special 419-specific
  recovery behavior (e.g. auto-resubmitting a form — it gets the same generic 4xx page as everything else),
  and a second signature moment on any page besides 404.

---

## 8. Conventions

- **Language:** code, comments, docs, and commit messages in **English**.
- **Branches:** `type/short-description` — e.g. `feature/task-board`, `refactor/...`, `redesign/...`.
- **Commits:** imperative English subject, body explains the *why* when not obvious.
- **PHP:** PSR-12, Laravel conventions. Models singular, tables plural.
- **Authorization:** never trust the frontend — every DB operation is scoped to the authenticated user.

---

## 9. Deployment process (Linux production)

This is a **full rebuild** (old Node.js app → Laravel). The first deploy is a fresh setup, not an update.

### First deploy (one time)
1. `git pull` (the rebuild lives on branch `redesign/from-scratch` until you merge it to `main`).
2. `composer install --no-dev --optimize-autoloader`
3. `cp .env.example .env` and set: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://…`,
   and the **MySQL** `DB_*` vars (or keep SQLite and create `database/database.sqlite`).
4. `php artisan key:generate`
5. Generate a VAPID key pair for Web Push (once — reuse the same pair on every future deploy, never
   regenerate) and set `VAPID_SUBJECT` (a `mailto:` address or URL), `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY`
   in `.env`. Easiest: a throwaway PHP script calling `Minishlink\WebPush\VAPID::createVapidKeys()` (see
   *Known Issues* if `openssl_pkey_new()` fails with a missing-config-file error).
6. `php artisan migrate --force`
7. `npm ci && npm run build`  *(Linux has `pcntl`, so the full `composer run dev` also works there.)*
8. `php artisan config:cache route:cache view:cache`
9. Point the web root at `public/`; ensure `storage/` and `bootstrap/cache/` are writable.
10. **Add a cron entry** (new requirement — see below): `* * * * * cd /path/to/app && php artisan
    schedule:run >> /dev/null 2>&1`.

### Shared class agenda (one time, when that feature first ships)
Nothing beyond the standard `php artisan migrate --force` — no new `.env` variable, no new dependency, no
new cron entry. Two things to be aware of, though:
1. **Registration must be reachable.** Classmates need their own accounts to join a class agenda. If
   `/register` was ever blocked off on the production box, unblock it or invite links will dead-end.
2. **The `is_done` → completions migration backfills data.** It is non-destructive (the old column is left
   intact), but take the usual DB snapshot before running it, and see `TODO.md` for the follow-up commit
   that drops the column later.

### MCP over OAuth (one time, when that feature first ships)

Claude connects to `/mcp` via OAuth, which needs a few things on the production box beyond the usual
`migrate --force`:

1. **Run the new migrations.** The standard `php artisan migrate --force` covers them: Passport's five
   `oauth_*` tables plus `mcp_oauth_write`/`mcp_oauth_delete` on `users`.
2. **Generate the Passport signing keys, once:** `php artisan passport:keys`. This writes
   `storage/oauth-private.key` and `storage/oauth-public.key`, which are **gitignored on purpose** and
   must never be committed. Generate them once and keep them — regenerating invalidates every existing
   connection, exactly like the VAPID keys above. They must be readable by the web server user and
   nothing else (`chmod 600`, owned by the php-fpm user). Alternatively set `PASSPORT_PRIVATE_KEY` /
   `PASSPORT_PUBLIC_KEY` in `.env` instead of using files.
3. **Check `ext-sodium` is enabled** (`php -m | grep sodium`). `league/oauth2-server` requires it. It is
   compiled in by default on essentially every Linux PHP build, so this is a one-line sanity check rather
   than an expected task — it only had to be switched on by hand in local Windows dev (see *Known Issues*).
4. **`APP_URL` must be the real `https://` origin.** Every discovery document Claude reads is built from
   it — `resource`, `issuer`, `authorization_endpoint`, `token_endpoint`, `registration_endpoint`. A wrong
   host there produces a connection failure with no useful client-side message.

No new `.env` variable, no new dependency to install by hand, and **no new cron entry** — OAuth adds
nothing to the scheduler.

After deploying, the fastest end-to-end check, from any machine:

```bash
curl -i -X POST https://nothing-to-do.ch/mcp -H 'Content-Type: application/json' -d '{}'
# expect: 401 + WWW-Authenticate: Bearer realm="mcp", resource_metadata="https://nothing-to-do.ch/.well-known/oauth-protected-resource/mcp"
curl -s https://nothing-to-do.ch/.well-known/oauth-protected-resource/mcp
# expect: {"resource":"https://nothing-to-do.ch/mcp", ...} — the resource must match the URL entered in Claude exactly
```

Then in Claude: **Einstellungen → Connectors → Eigenen Connector hinzufügen**, URL
`https://nothing-to-do.ch/mcp`, client ID and secret left empty.

### Every later deploy
```bash
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
npm ci && npm run build
php artisan config:cache && php artisan route:cache && php artisan view:cache
# restart php-fpm / your process manager
```

**Cron is required** as of the Web Push feature: `php artisan schedule:run` must run every minute (a
single crontab line, see step 10 above) — it drives `app:advance-pomodoro-phases`,
`app:send-event-start-notifications`, `app:send-event-upcoming-notifications`, `app:send-prepare-reminders`,
`app:send-progress-reminders`, `app:send-day-preview-notifications` and `app:send-reminder-notifications`, the seven commands that make
Pomodoro/event-start/event-upcoming/Vorbereitung/Fortschritt/Tagesüberblick/Erinnerungs push notifications fire even
with no tab open. No separate queue worker is needed (notifications send synchronously inline). Cron
also drives `app:promote-day-plans-to-today` (Planer) and, since the 2026-09-17 streak rework,
`app:evaluate-streak-days` — without it, a genuinely idle day never gets its "Ruhetag" freeze decided
and just silently breaks the streak the next time it's checked, the same "nothing runs the scheduler
locally" trap already documented above for Pomodoro/event-start notifications.

**Every generated URL is forced to `https://` in production** (`App\Providers\AppServiceProvider::boot()`,
`URL::forceScheme('https')`, gated on `APP_ENV=production` so local `http://` dev is untouched) — added
alongside the MCP server, whose endpoint URL (shown on `/docs/mcp` and used by any MCP client, e.g. Claude)
must be `https://`, not `http://`, for most clients to even accept it. `bootstrap/app.php`'s
`trustProxies(at: '*')` already makes Laravel trust the reverse proxy's `X-Forwarded-Proto` header, which
*should* already produce `https://` URLs on its own behind a correctly configured proxy — `forceScheme` is
the belt-and-suspenders guarantee that holds even if that header is ever missing or misconfigured. This only
helps if **`APP_URL` in the production `.env` is actually `https://nothing-to-do.ch`** (step 3 of "First
deploy" above) — `forceScheme` fixes the *scheme* Laravel writes into a generated URL, it can't fix a wrong
*host* baked into `APP_URL` itself. Worth a one-time check on an already-live install: `php artisan tinker`
is off the table (see Known Issues), so confirm instead by loading `/docs/mcp` while logged in and checking
the shown endpoint URL starts with `https://nothing-to-do.ch`.

---

## 10. Known Issues & Solutions

### A container query sizes against the CONTENT box, so a border-box min-height falls short of its own threshold
**Symptom:** the Signature Moment lifted a short timeline block to exactly the height its
`@container (min-height: 46px)` tier needs — `getBoundingClientRect()` confirmed 46px — and the
edit pencil, the one thing the lift exists to reveal, still did not appear. The 30px tier switched
on correctly, so the mechanism was obviously working; only the tier at the exact lift height never
matched. No error, nothing in the console.
**Cause:** a query container is sized by its **content** box, while the lift sets a `min-height` on
the wrapper, which (with Tailwind's global `box-sizing: border-box`) is a **border** box. The
body's 1px border top and bottom makes a 46px wrapper a 44px container — two pixels under its own
threshold. `getComputedStyle(el).height` is no help here either: it reported 46px for both boxes.
**Fix:** raise the applied height above the threshold rather than matching it — `LIFT_MIN_PX` is 50
for a 46px tier (46 + 2 for the border + 2 of slack, so a future padding tweak cannot silently
re-break it), and `DayWindow::LIFT_MIN_PX`/`TIER_FULL_PX` plus a test document that the two numbers
are *supposed* to differ. **The general lesson:** whenever a JS-applied size has to satisfy a
`@container` threshold, the two are measuring different boxes — never set them to the same number,
and verify it in a real browser, because no server-side test can see this at all.

### A required-field validation error can render in English on an otherwise fully German page
**Symptom:** an empty required Livewire property surfaces Laravel's raw English default message
(e.g. "The event category id field is required.") instead of German, even though the Blade view has
a correctly-placed, correctly-styled `@error()` block right where it should be.
**Cause:** `APP_LOCALE` has always been `de` in `.env`, but this project had **no `lang/` directory at
all** until this was found in a UX research pass (confirmed live on Wochenplan's "+ Block" category
picker and Settings' API token name field) — every one of Laravel's own built-in validation/auth/
password-reset messages was silently falling through to the framework's internal English defaults.
This is not a stack-trace/exception leak (that's a genuinely different, worse class of bug this app
otherwise avoids) — it's specifically Laravel's own message vocabulary never having been translated.
**Fix:** `lang/de/validation.php` (full parity with Laravel's own default keys — diff against
`vendor/laravel/framework/.../Translation/lang/en/validation.php` if a future Laravel upgrade adds a
new rule), `lang/de/auth.php`, `lang/de/passwords.php` (both confirmed reachable — Breeze's
`LoginRequest` and password-reset flow reference them directly). `validation.php`'s own `attributes`
array translates specific field names too (e.g. `eventCategoryId` → "Kategorie") so the message reads
naturally instead of falling back to a de-camel-cased raw property name — only the fields already hit
in practice are covered so far, **not an exhaustive sweep of every validated Livewire property in the
app**; add more there as they're found. Regression tests assert the actual rendered message text at
each confirmed site (`WeekPlanTest`, `ScheduleTest`, `ApiTokensTest`,
`Auth/AuthenticationTest`, `Auth/PasswordResetTest`) so an accidental revert to English fails loudly.

### An unauthenticated route can answer 302-to-login instead of 401, because `shouldRenderJsonWhen()` *replaces* the default
**Symptom:** `POST /mcp` without a token returned `302 Found` with `Location: /login` instead of `401`,
even for a request sending `Accept: application/json`. Since Claude only begins its OAuth flow when the
unauthenticated request answers 401 with a `WWW-Authenticate` header, this alone silently blocked every
possible connection — with no error anywhere, because a redirect is a perfectly successful response.
**Cause:** `bootstrap/app.php` calls `$exceptions->shouldRenderJsonWhen(fn ($request) => $request->is('api/*'))`.
That callback does not *add to* Laravel's own `expectsJson()` default — it **replaces** it. Every path
outside `api/*` therefore renders HTML for an `AuthenticationException` regardless of its `Accept` header,
and Laravel's HTML rendering of that exception is a redirect to `route('login')`.
**Fix:** list the path explicitly — `$request->is('api/*') || $request->is('mcp')`. Deliberately *not*
`|| $request->expectsJson()`, which would restore the framework default for the whole app and change how
errors render inside Livewire requests (which do send a JSON `Accept` header). **The general lesson:** any
new non-`api/*` route that must answer machine-readable errors has to be added to that callback, and the
symptom will be a 302, never an exception — check it with `curl -i` rather than assuming.

### Laravel MCP paginates `tools/list` at 15, which is fewer tools than this server has
**Symptom:** `delete_task` never appeared in `tools/list` even for a connection explicitly allowed to
delete. Worse, the *negative* test ("delete is hidden by default") passed for the wrong reason, so the gap
could have survived review.
**Cause:** `Laravel\Mcp\Server::$defaultPaginationLength` is 15; this server registered 19 tools at the time (now ~75, page size 200), so the
last four came back behind a `nextCursor`. A spec-compliant client follows that cursor, so nothing is
strictly broken — but nothing is gained from a second round trip on a list this small either.
**Fix:** `$defaultPaginationLength` / `$maxPaginationLength` = 100 on `App\Mcp\Servers\NothingToDoServer`,
plus a regression test asserting one page with no `nextCursor` and the full tool count. If the catalog
ever passes 100 tools, raise both. **The general lesson:** a framework default that silently truncates a
list stays invisible in a passing suite unless a test asserts the *count*, not just that particular
entries are present.

### Passport's and Sanctum's `HasApiTokens` traits cannot coexist on one model — and don't need to
**Symptom:** adding `Laravel\Passport\HasApiTokens` to `User` (or to a subclass of it) is a fatal error:
`Type of X::$accessToken must be omitted to match the parent definition`.
**Cause:** both traits declare `tokens()`, `tokenCan()`, `createToken()`, `currentAccessToken()` and
`withAccessToken()`, plus a `$accessToken` property — Sanctum's untyped, Passport's typed
`?ScopeAuthorizable`. A trait property incompatible with an inherited one is a fatal error, so
`insteadof` conflict resolution does not rescue it either.
**Fix:** don't try. `Laravel\Passport\Contracts\OAuthenticatable` is referenced nowhere in Passport's
runtime code outside its own declaration (verified by grepping `vendor/laravel/passport/src`) — it is a
docblock/PHPStan contract. The only model method Passport's `TokenGuard` actually calls is
`withAccessToken()`, and Sanctum's untyped one accepts Passport's `AccessToken` at runtime. So the `api`
guard works against the plain `User` with no trait, no interface and no second model. **Worth
remembering:** on an `api`-guard request `$user->tokenCan()` asks Passport about a *scope*; on a
`sanctum`-guard request it asks Sanctum about an *ability*. The MCP OAuth path deliberately consults
`User::mcpOAuthCan()` instead of either.

### `ext-sodium` is off in the local Windows PHP build, which blocks installing Passport
**Symptom:** `composer require laravel/passport` fails to resolve at all, ending in
`lcobucci/jwt 5.6.0 requires ext-sodium * -> it is missing from your system` — but only after walking back
through every Passport release to v0.1.0 first, so the output reads like a version-constraint problem
rather than a missing extension.
**Cause:** the same gap §4 already documents for `curl`/`gd`/`intl`/…: a plain PHP-for-Windows zip ships
`php_sodium.dll` in `ext/` but leaves `;extension=sodium` commented out in `php.ini`.
**Fix:** uncomment `extension=sodium` in `C:\php\php.ini` and restart the PHP process. Production Linux
builds have it compiled in; it is still worth the one-line check in the deploy notes (§9).

### `openssl_pkey_new()` fails generating VAPID keys on the standalone Windows PHP install
**Symptom:** `Minishlink\WebPush\VAPID::createVapidKeys()` (or any raw `openssl_pkey_new(['curve_name' =>
'prime256v1', ...])`) throws `RuntimeException: Unable to create the key`; `openssl_error_string()` reports
`configuration file routines::no such file`.
**Cause:** the standalone PHP-for-Windows install (see the next entry) ships an `openssl.cnf` template
under `extras\ssl\` but never points OpenSSL at it — EC key generation needs a valid config file, and
without one PHP's `openssl` extension silently has no default to fall back to on Windows.
**Fix:** set the `OPENSSL_CONF` environment variable to the shipped config before running the script:
`$env:OPENSSL_CONF = "C:\php\extras\ssl\openssl.cnf"` (PowerShell), then re-run. Only needed for local key
generation — the production Linux box's system OpenSSL already has a working config.

### Push/Pomodoro notifications silently never fire in local dev — nothing runs the scheduler
**Symptom:** subscribing works (a real row lands in `push_subscriptions`), manually starting/continuing a
Pomodoro session notifies fine, but an event's start time passes — or a running phase finishes while the
tab is closed — and no push ever arrives. No error anywhere; `storage/logs/laravel.log` is silent because
there's nothing to log.
**Cause:** `app:advance-pomodoro-phases` and `app:send-event-start-notifications` are registered with
Laravel's scheduler (`bootstrap/app.php`'s `withSchedule()`), but the scheduler itself does *nothing*
unless something invokes `php artisan schedule:run` on a timer. Production gets that from a cron entry
(§9). **Windows has no cron**, and `composer run dev` used to only start `php artisan serve` + `npm run
dev` — so locally, the two scheduled commands never ran at all outside of `php artisan test` and a
manually-triggered `php artisan schedule:run`. Confirmed live: a real Pomodoro test session sat frozen on
an elapsed phase for over an hour (46+ cycles reached only via the client's own open-tab timer calling
`handlePhaseComplete()` directly — never via the scheduler) until `schedule:run` was finally invoked by
hand.
**Fix:** `composer.json`'s `dev` script now also starts `php artisan schedule:work` (Laravel's official
local-dev stand-in for cron — a plain polling loop, no `pcntl` needed, unlike Pail) alongside the server
and Vite. Run `composer run dev` (not `php artisan serve` on its own) whenever testing anything
notification-related locally. To force one tick manually instead: `php artisan schedule:run`.

### Push notifications "send" successfully but never arrive — cURL has no CA bundle on Windows
**Symptom:** the scheduled commands complete with no error, `PushNotifier` throws nothing, no
subscription gets pruned as expired — but no notification ever appears on any device. Diagnosed with
Settings' "Test-Benachrichtigung senden" debug control (see §7): every send reports `success: false`,
`reason: cURL error 60: SSL certificate ... unable to get local issuer certificate`.
**Cause:** the standalone PHP-for-Windows install has no CA bundle configured (`curl.cainfo`/
`openssl.cafile` both empty in `php.ini`), so cURL can't verify the TLS certificate of *any* HTTPS host it
connects to — including Google's/Microsoft's push endpoints — and the request fails before it ever
reaches the server. `MessageSentReport::isSuccess()` correctly reflects this failure, but it isn't a
404/410 "expired" response, so nothing before this fix ever surfaced it: no exception, no pruning, no log
line — a completed report is not the same as a delivered notification.
**Fix:** point PHP at an existing CA bundle rather than downloading one — Git for Windows already ships a
current Mozilla bundle at `C:\Program Files\Git\mingw64\etc\ssl\certs\ca-bundle.crt`. Set both
`curl.cainfo` and `openssl.cafile` in `C:\php\php.ini` to that path, then restart any running PHP
process. Also fixed defensively in code: `PushNotifier` now logs (`Log::warning`) any report that isn't
a success and isn't a simple expiry, so a persistent delivery failure like this one is visible in
`storage/logs/laravel.log` even without manually testing.

### A stale `public/hot` makes every locally served page render completely unstyled
**Symptom:** `php artisan serve` works, the page loads, the HTML is correct — and the whole
app renders as unstyled Times New Roman with no JavaScript. The page source shows
`<script type="module" src="http://[::1]:5173/@vite/client">` even though `public/build/` is
freshly built and `manifest.json` is right there.
**Cause:** `public/hot` is left behind whenever a `npm run dev` session ends without cleaning up
(it is gitignored, so it survives branch switches and never shows in `git status`). While it
exists, Laravel's Vite helper ignores the built manifest entirely and points every asset at the
dev server the file names — which is not running.
**Fix:** start Vite (`npm run dev`) alongside the PHP server rather than deleting the file, so
the local setup stays exactly as the user left it. **Two things worth knowing when checking
whether it came up:** the file points at the IPv6 loopback, so `curl http://127.0.0.1:5173/...`
fails while `curl "http://[::1]:5173/..."` succeeds — don't conclude Vite is down from the IPv4
check alone; and `npm run dev` never exits, so it has to be backgrounded. If a one-shot static
check is all that is needed, `npm run build` is the command that exits on its own.
**Related crash:** Vite's file watcher dies with `EBUSY … .playwright-mcp\…crx` when a browser-
automation session keeps a file locked in the project root's `.playwright-mcp/` scratch folder —
on Windows a locked file makes the watch call throw, and that takes the whole dev server down.
`vite.config.js` now ignores `**/.playwright-mcp/**`; don't delete that folder instead, the
browser holding it may be the user's own with other tabs open.

### Laravel Pail / `composer run dev` fails on Windows (pcntl)
**Symptom:** `composer run dev` crashes with a RuntimeException; the `concurrently --kill-others` flag
then tears down the whole dev environment.
**Cause:** Laravel Pail requires the `pcntl` PHP extension (process forking), which is **POSIX-only** and
**absent on Windows**.
**Fix:** remove the `pail` (and the queue listener) processes from the `dev` script in `composer.json` on
Windows. Keep only the PHP server + Vite. Pail/queue still work fine on the Linux production box.

### Composer / Laravel installer not on the Bash PATH
**Symptom:** `composer: command not found` in the Bash tool.
**Cause:** the toolchain isn't registered on the Bash PATH at all.
**Fix:** run Composer/Laravel/Artisan via the PowerShell tool. Avoid `2>&1` on native commands in
PowerShell 5.1 — it wraps stderr as an error record even on success.

### Fresh PHP/Node installs aren't on PATH until the session restarts, and a plain PHP zip ships with no php.ini
**Symptom:** `php`/`node`/`npm`/`composer` are "not recognized" even right after installing them; a
freshly installed PHP has almost no extensions loaded (`php -m` is nearly empty) and `php --ini` shows
no loaded configuration file at all.
**Cause:** an installer updates the User/Machine `Path` registry value, but any process already
running — including whatever spawned a shell tool session — keeps its stale copy of `PATH` until
relaunched. Separately, a plain downloaded PHP-for-Windows zip ships with **no active `php.ini`**
(only `php.ini-development`/`php.ini-production` templates) and every extension commented out —
unlike Herd, which preconfigures both.
**Fix:** don't rely on bare `php`/`node`/`npm`/`composer` resolving in a shell tool session — call the
full path (e.g. `C:\php\php.exe`, `C:\Program Files\nodejs\node.exe`) until `Get-Command` confirms it's
on PATH. For a fresh PHP install: `Copy-Item php.ini-development php.ini`, set `extension_dir` to the
install's `ext` folder, and uncomment at least `curl`/`fileinfo`/`gd`/`intl`/`mbstring`/`openssl`/
`pdo_sqlite`/`sodium`/`sqlite3`/`zip` — all required somewhere in this project (`gd` specifically powers
`icons:generate`, see §7 PWA).

### `composer install` fails with "requires php >= 8.4.1" even though *a* working PHP is on PATH
**Symptom:** `composer install` reports a wall of `symfony/* v8.1.0 requires php >=8.4.1 -> your php
version (8.4.0) does not satisfy that requirement` errors.
**Cause:** more than one PHP binary can exist on the machine at once (e.g. herd-lite's own bundled
`php.exe`, stuck at 8.4.0, alongside a separately installed standalone PHP). `composer.lock` is pinned
against whatever PHP version last generated it; an older PHP fails the platform check even though
`php -v` on *some* binary "works" and Composer itself (`composer.phar`) is just a PHP script that can
be run under any interpreter you point at it.
**Fix:** run Composer through the newest available PHP explicitly — e.g.
`& "C:\php\php.exe" "$env:USERPROFILE\.config\herd-lite\bin\composer.phar" install` (standalone PHP
interpreting herd-lite's `composer.phar`). Check every PHP binary's `-v` against `composer.lock`'s
required version before assuming whichever one resolves first is the right one.

### `composer create-project` needs an empty target directory
**Symptom:** it refuses to scaffold into a non-empty directory.
**Fix:** scaffold into a temporary subdirectory, then move the contents up into the repo root (preserving
`.git`).

### Carbon 3 `diffIn*()` methods return a float
**Symptom:** day-bucket logic using `=== 0` / `=== 1` silently never matches (e.g. "heute"/"morgen"); or a
strict `assertSame(int, ...)` test fails with "900.0 is identical to 900" on downstream int arithmetic.
**Fix:** cast to int at the call site: `(int) $today->diffInDays($date)` / `(int) $start->diffInSeconds($now,
false)`. Check overdue separately with `lessThan()`. (See `Task::effectiveDateLabel`,
`ScheduleEvent::pomodoroPhaseNow`.)

### A task removed from "Heute" jumped back into it on its own (a state flag used as an idempotency guard)
**Symptom:** a To-Do/Task was flagged Heute, not finished, and later removed from Heute by the user. After
anything from a minute to a few days it reappeared in Heute by itself. No error, nothing logged.
**Cause:** `app:promote-day-plans-to-today` (every minute) flagged every Planer plan with `planned_date <=
today` whose task had `is_today = false`, on the assumption that `is_today = false` only ever means "not
promoted yet" ("nothing auto-clears is_today, so once promoted it never matches again"). But `is_today = false`
equally describes a task the user just unflagged, so the plan (which still exists, dated today or earlier)
matched again on the next tick. The cron writes the shared column, so every list concept (3 Things, Simple,
Eisenhower, Kanban), both To-Dos and Tasks, with or without a deadline/Wunschtermin, were affected — but only
accounts with `planner_enabled` and a Planer plan for the task.
**Fix:** `task_day_plans.promoted_for_date` records which `planned_date` was already promoted; the cron skips
plans where it equals `planned_date`. The migration backfills it for every plan that has already arrived, so
the first tick after deploy doesn't re-promote everything users had removed. Tests:
`PromoteDayPlansToTodayTest` ("removed from today" cases, incl. a clock advancing over days).
**General lesson:** a scheduled job must not use a user-editable state flag as its "already handled" marker —
give it a dedicated marker. If the state can go back to its initial value by a user action, the job will undo
that action.

### Carbon 3 `diffInDays()` (and presumably its siblings) can return a *signed* value with no second argument at all
**Symptom:** `$today->diffInDays($yesterday)` returned `-1` in this codebase's actual Carbon 3 install, not
`+1` — a day-bucket `match (true) { $daysAgo === 1 => 'gestern', $daysAgo >= 2 && $daysAgo <= 6 => ..., default
=> ... }` silently skipped the `=== 1` arm and fell through to the `default` date-format arm instead, with no
error anywhere (found via a failing assertion, not a crash: `DayPlanner::rollover()`'s "gestern" label came
back as "14.9." instead). Confirmed empirically with a throwaway `fwrite(STDERR, ...)` debug line rather than
assumed — Carbon's own docs describe `$absolute` as defaulting to `true` (unsigned), which this one call
contradicted in practice.
**Fix:** don't trust the documented default when a diff's *sign* matters for a `===`/range check — wrap the
call in `abs()` explicitly: `abs((int) $today->diffInDays($date))`, regardless of which order the two Carbon
instances are diffed in. Cheaper and more robust than chasing why the default disagreed with the docs. (See
`DayPlanner::pastDateLabel()`.)

### An exact `where()` against a `'date'`-cast column can silently match nothing
**Symptom:** a query like `->where('some_date_column', $carbon->toDateString())` returns zero rows even
though a matching row visibly exists (confirmed via `->fresh()` or the model's own casted accessor) — no
error, no exception, just an empty result. In this app's case: `ProgressStats::celebrationFor()`'s
"is today's today-list fully cleared" check always found `stillOpen === 0`, so it fired the perfect-day
celebration on the very first completion of any day regardless of what else was still open.
**Cause:** a bare `'date'` cast (`'today_date' => 'date'`, not `'date:Y-m-d'`) still stores full datetime
precision — a zeroed time-of-day (`'2026-08-16 00:00:00'`), not a plain `'2026-08-16'` string. Reading the
column back through Eloquent's cast (`$task->today_date->toDateString()`) normalizes it correctly, which
is why the *other* half of the same check (comparing `$task->today_date?->toDateString()` against
`$today->toDateString()`) worked fine and masked the bug — only the *raw SQL* comparison
(`where('today_date', $today->toDateString())`) was broken, silently matching against the wrong stored
format. `json_encode()`/`toArray()` on a fetched model is *also* misleading here — Eloquent's JSON
serialization applies its own ISO-8601 formatting (`'2026-08-16T00:00:00.000000Z'`), which is neither the
raw DB value nor what an exact `where()` compares against; use `DB::table(...)->get()` (bypassing casts
entirely) to see the true stored string when debugging this.
**Fix:** use `whereDate('today_date', $today->toDateString())` instead of `where(...)` for any exact-day
equality check against a `'date'`-cast column — `whereDate()` wraps the comparison in the grammar's own
`DATE()` extraction, so it works regardless of stored precision. (`<=`/`COALESCE` comparisons elsewhere in
this app, e.g. `Task::scopeBoardOrdered()`'s deadline threshold, happen to tolerate the mismatch because a
shorter date string sorts before a longer one that starts with it — only *exact equality* is actually
broken by this, which is why it went unnoticed until the first `where()`-equality check against a date
column was written.) Caught by a dedicated test (`ProgressStatsTest::
test_celebration_does_not_fire_perfect_day_while_other_today_tasks_are_still_open`) before this shipped.

### A new invariant added after a feature already exists needs an audit pass over that feature too
**Symptom:** the header streak badge (and other Fortschritt numbers) had gone quiet for real accounts with
real usage, with no error anywhere — `ProgressStats::currentStreak()` just kept returning 0.
**Cause:** `Task::todayDateFor()` and the "every `is_today` write must also write `today_date`" invariant
were introduced by the `today_date` migration (2026-08-18, commit `30201ac`) — but **Task-Gruppen already
existed on main by then** (commit `115ad56`, earlier), and `GroupPage::reorder()`/`swipeIntent()`/
`setToday()` were never updated to the new contract. They kept writing `is_today` alone, exactly as every
site correctly did before `today_date` existed. The result was silent, two-directional data corruption:
flagging a task "today" from inside a group page left `today_date` null (invisible to `ProgressStats`,
so a day with only group-flagged tasks could show zero total); unflagging it (or dragging it back to the
Inbox) left a stale `today_date` stamped (marooning that day as permanently "imperfect", since nothing
ever re-clears it). `currentStreak()` requires today-or-yesterday to be a fully perfect day, so either
corruption anywhere in the last day or two silently zeroed the streak — with no exception, no log line,
nothing to grep for, because both writes "succeeded" from the database's point of view. Confirmed live in
the dev DB: 6 real rows across 2 real users showed exactly this shape before the fix.
**Fix:** wired all three `GroupPage` sites to call `Task::todayDateFor()`, mirroring `TaskBoard`'s own
`reorder()`/`swipeIntent()`/`setToday()` exactly (see the `todayDateFor` list above, now updated to
include `GroupPage`). Existing corrupted rows were repaired by a one-off data migration
(`2026_08_21_000001_repair_today_date_missed_by_group_page.php`) — safe on a fresh install (no matching
rows), and idempotent — plus regression tests in `TaskGroupsTest` for all three sites and an end-to-end
test asserting `ProgressStats::currentStreak()` directly. **The general lesson:** when a new invariant is
added to an existing column/flag, grep every write site across the *whole* app before considering the
feature done, not just the sites touched by the commit that's adding the invariant — a site that predates
the invariant is exactly the one most likely to be missed, because nothing about editing it that day would
naturally draw your attention there. The Task-Gruppen section above documents the same lesson learned once
already (`group_id` vs. `assignTaskToProject`/`assignToProject`); this is the same mistake shape recurring
across a different pair of features.

### PHP 8.2+ forbids accessing a trait's own constant via the trait's name
**Symptom:** `Cannot access trait constant App\Livewire\Concerns\X::FOO directly` — thrown at the call site,
not where the trait defines it.
**Cause:** a `public const` declared inside a `trait` may only be reached through a **class** that `use`s the
trait (or via `self::`/`static::` from inside the trait itself); `TraitName::FOO` from outside is rejected.
**Fix:** put constants that need to be referenced by name from outside on a real class instead (e.g.
`ScheduleEvent::EVENT_COLORS`, not `ManagesSchedule::EVENT_COLORS`), and have the trait's own methods read it
via the class too. Only use a trait constant if every reader is either the trait itself or a class using it.

### A trait's `mount<TraitName>()` lifecycle hook must be `public`, not `protected`
**Symptom:** every test that mounts a component using the trait fails with
`Method App\Livewire\X::mountTraitName does not exist.` — even though the method is right there in the
trait, correctly named.
**Cause:** Livewire automatically calls a `mount<TraitBasename>()`/`boot<TraitBasename>()`/
`booted<TraitBasename>()` method for every trait a component uses (`SupportLifecycleHooks::callTraitHook()`),
without the component needing to call it itself. It invokes that method via
`Illuminate\Container\BoundMethod`-style resolution from *outside* the class, the same mechanism used to call
`mount()`/`render()` themselves — and that resolution path cannot see a `protected`/`private` method, so it
fails, but with a generic "does not exist"-shaped message rather than a visibility error, which reads like a
typo or a missing method rather than what it actually is.
**Fix:** declare any trait's `mount<TraitBasename>()` (and its `boot`/`booted` siblings, if used) `public`.
(See `App\Livewire\Concerns\ManagesModuleSettings::mountManagesModuleSettings()`.)

### Livewire 4 generates emoji-named single-file components
**Symptom:** `php artisan make:livewire X` creates `resources/views/components/⚡x.blade.php`.
**Fix:** delete it and use a **class-based** component in `app/Livewire/` (ASCII filename, easier to test,
robust across Windows↔Linux git). Reference as `<livewire:task-board />` / route to the class.

### Browser preview tool can't trigger Livewire 4 `wire:` directives
**Symptom:** `preview_click` "succeeds" but no Livewire request fires (no `/livewire/update` POST).
**Cause:** the preview tool's synthetic click events don't reach Livewire 4's delegated listeners; only
`wire:model` (input) and the programmatic API work through it.
**Fix (for verification only):** drive actions through the JS API via `preview_eval` —
`Livewire.all()[0].$wire.call('method', ...args)` and `.$wire.set('prop', value, false)`. In Livewire 4
the component object exposes a `.$wire` proxy (not top-level `.set`/`.call`). Real users are unaffected.

### `document.querySelector('button[type="submit"]')` can silently click the wrong form entirely
**Symptom:** while manually verifying a form via `javascript_tool`, calling `.click()` on "the" submit
button appears to log the user out — the browser navigates to `/` and shows the guest landing page,
with no server-side error anywhere (`storage/logs/laravel.log` stays clean) and no matching
`/livewire/update` request in the network log at all.
**Cause:** `document.querySelector('button[type="submit"]')` returns the *first* match in DOM order —
and this app's header carries Breeze's own hidden "Log out" form (inside the avatar dropdown, present
on every authenticated page, closed by default) *before* the page's own content in the DOM. A selector
that isn't scoped to the actual form ends up clicking that logout button instead of the one intended,
which explains the symptom exactly: a real POST to `route('logout')` followed by Breeze's own
redirect to `/`.
**Fix:** always scope the query to the specific form being tested —
`document.querySelector('form[wire\\:submit] button[type="submit"]')` or, more simply, select by the
button's own visible text (`[...document.querySelectorAll('button')].find(b => b.textContent.trim() ===
'Anlegen')`) — never a bare `button[type="submit"]` on a page that might carry more than one form.

### `php artisan tinker --execute "…"` mangles quotes from PowerShell
**Symptom:** a one-liner passed to `tinker --execute` dies with a PHP parse error (`unexpected '@'`) or
PowerShell splits the string on a `|` inside it.
**Cause:** PowerShell 5.1 reinterprets `|`, `@`, and embedded double-quotes when forwarding an argument to a
native exe, corrupting the PHP snippet.
**Fix:** don't seed/poke the DB with `tinker --execute`. Write a throwaway seeder (`php artisan db:seed
--class=…`) or a small test, or drive state through the running app's Livewire `$wire` API in the browser
preview. Reserve PHP verification for PHPUnit, which has no shell-quoting surface.

### An API controller's `store()` must return `$model->fresh()`
**Symptom:** the JSON returned from a `POST` that creates a row shows `null` for a boolean column
(`is_today`, `is_completed`, `is_cancelled`, …) even though the column has a DB-level `->default(false)` and
every other request shows it correctly as `false`.
**Cause:** the migration's default is enforced by the database, not by Eloquent — a freshly `->create()`d
model only has the attributes you explicitly passed, so a column you didn't set is simply absent from the
in-memory attribute bag until the row is reloaded.
**Fix:** every API `store()` (and any other action that serialises a just-created model) must return
`$model->fresh()`, not `$model` itself. PHPUnit didn't catch this — `assertDatabaseHas`/`fresh()` calls in
the test itself masked it — an end-to-end curl smoke test against a running `php artisan serve` did.

### The same fresh-model gotcha also breaks a strictly-typed `bool` parameter, not just JSON output
**Symptom:** `TypeError: ...pomodoroPhaseNow(): Argument #3 ($autostart) must be of type bool, null given`,
thrown from a Blade view, immediately after a brand-new `User` was created in the same request/test.
**Cause:** the same root cause as the `store()`/`fresh()` issue above (a DB-level `->default(...)` column is
absent from a freshly-`create()`d model's in-memory attributes until reload) — but this time the caller
passed the raw attribute straight into a strictly-typed `bool` parameter instead of into a loosely-typed
JSON response, so PHP throws immediately instead of silently rendering `null`/`false`.
**Fix:** cast at the call site — `(bool) auth()->user()->pomodoro_autostart` — anywhere a boolean
user/model setting with a DB default feeds a typed parameter. `(bool) null` is `false`, matching the
column's actual default, so this is correct even for the one request where the model genuinely hasn't been
reloaded yet. (See `TaskBoard::focusPhase()`.)

### Destructive actions must never use `confirm()` / `wire:confirm`
**Rule:** blocking browser dialogs (`confirm()`, `window.confirm()`, Livewire's `wire:confirm`) are banned
for delete/remove actions — they're jarring, unstyled, and block the main thread. Use the "armed"
double-click pattern instead, exactly as already used across task cards, category rows, project actions,
and the schedule event form:
```html
<button
    type="button"
    x-data="{ armed: false, _t: null }"
    @click="if (armed) { $wire.someDestructiveAction(...args); clearTimeout(_t); armed = false; } else { armed = true; clearTimeout(_t); _t = setTimeout(() => armed = false, 2000); }"
    @click.outside="armed = false; clearTimeout(_t)"
    @keydown.escape.window="armed = false; clearTimeout(_t)"
    :class="armed ? 'bg-signal text-white' : 'text-ink-faint hover:bg-signal-soft hover:text-signal'"
    class="transition ..."
    aria-label="…"
>…</button>
```
First click arms the button (red background, 2s window); a second click within that window fires the
action. Clicking outside or pressing Escape disarms it early. See `partials/task-card.blade.php`,
`settings.blade.php` (category delete), `project-page.blade.php` (project delete, external link/deadline
removal), and `partials/schedule-event-form.blade.php` (event delete) for reference implementations.

### Livewire re-runs a component root's `x-init` on every action, not just on first load
**Symptom:** an Alpine store seeded via `x-init="$store.foo.init({...server data...})"` on a Livewire
component's root element silently resets/loses any client-side-only state the moment *any* `wire:` action
fires anywhere on the page — not just actions related to that store.
**Cause:** Livewire re-morphs the whole component root on every request, and that re-morph re-runs
`x-init` on the root element every time, not just once at first mount (confirmed empirically — traced via
a `new Error().stack` dropped inside the store's `init()`, see git history of `resources/js/app.js` around
the `prepare` store). Relying on "`x-init` only runs once" (true for a plain Alpine page, false once
Livewire is morphing that element) will quietly wipe any state the client was tracking independently of
the server (manual ordering, a locally-deferred/skipped item, etc.) on the very next unrelated Livewire
round trip. Separately, Alpine also auto-calls a *store's* own `init()` method once with **no arguments**
as soon as the store is registered (before any `x-init` in the DOM has even run) — a naive re-run guard
that just checks "has `init` been called before" will block the real seed call too if it doesn't also
distinguish this argument-less bootstrap call from the real one.
**Fix:** guard the store's `init()` with a `seeded` flag that's set `true` only on the first call carrying
real data, and treat Alpine's own argument-less auto-call as a no-op by checking that the expected argument
is actually defined before seeding:
```js
window.Alpine.store('foo', {
    seeded: false,
    init(cfg = {}) {
        if (this.seeded || cfg.someExpectedKey === undefined) return;
        this.seeded = true;
        // ...apply cfg...
    },
});
```
See the `prepare` store in `resources/js/app.js` for the reference implementation.

### `wire:model.blur` did not reliably fire a request in this Livewire 4 setup
**Symptom:** a textarea bound with `wire:model.blur="foo"` — intended to sync only when the field loses
focus, to get a "live-ish" server-rendered preview without per-keystroke chatter — never triggered a
`POST /livewire/update` on blur, whether the blur was caused by a genuine user click on another field,
a real click via the browser automation tool, or a programmatic `el.blur()` call. Confirmed via
`read_network_requests`: the request count never changed across several different blur-triggering attempts,
even though the field's value itself was updating correctly in the DOM the whole time (ruling out an
event-dispatch problem on the input side).
**Cause:** not root-caused — Alpine's own model-binding code (`vendor/livewire/livewire/dist/livewire.js`,
search `hasBlurModifier`) does register a plain `blur` listener that should fire regardless of how the blur
happened, so this may be specific to a textarea living inside a `wire:submit` form, a version-specific
Livewire 4 quirk, or something about this app's Alpine/Livewire wiring — not conclusively diagnosed, since
CLAUDE.md's "two failures = stop" rule applied once multiple different blur-triggering approaches all
produced the same non-result.
**Fix:** don't rely on `.blur` (or presumably `.change`/`.lazy`) for a "sync on demand, not every keystroke"
field. Use a plain deferred `wire:model="foo"` (identical to every other edit-sheet field, e.g. `editTitle`)
plus an explicit `wire:click="$refresh"` button the user can press to force a fresh server render — `$refresh`
is a core Livewire action, unconditionally sends a request, and (like any Livewire action) flushes every
pending deferred model along with it. See the Notizen field's "Vorschau aktualisieren" button in
`partials/edit-sheet.blade.php` — confirmed working via the same `read_network_requests` check that exposed
the `.blur` gap. If a future session needs the same "preview my formatted text" pattern, prefer this over
reaching for `.blur` again.

### Alpine silently ignores `@click` on an element that isn't inside an Alpine component
**Symptom:** a button with `@click="$store.something.doThing()"` does nothing at all — no error, no console
warning, no network request. Clicking it in the browser, and dispatching a real bubbling `MouseEvent` at it
from the console, both do nothing.
**Cause:** Alpine only walks and binds directives on elements **inside an `x-data` scope**. A `@click` on an
element with no `x-data` ancestor is never registered as a listener — the attribute just sits in the HTML.
This is easy to hit in `layouts/app.blade.php` specifically, because the layout chrome (header actions,
anything appended near `@livewireScripts`) usually sits outside every `x-data` on the page — unlike partials
inside a Livewire component, which are almost always nested in one already. Referencing a *store* rather than
local state makes it look like no component should be needed, which is exactly the trap.
**Fix:** put a bare `x-data` on the element itself. It costs nothing and makes it an Alpine component so its
own directives are processed:
```html
<button type="button" x-data @click="$store.quickCapture.show($event.currentTarget)">…</button>
```
Both quick-capture triggers in `layouts/app.blade.php` carry this, with a comment saying why — it reads like
a stray attribute otherwise and is an obvious thing for a later cleanup to "tidy away".

### An un-keyed `x-data` element frozen across a Livewire morph reads stale server data
**Symptom:** on the Zeitplan page, navigating to a different week (or a different day on mobile) and then
drawing a Kategorie/Termin block writes it to the *previously displayed* day/week instead of the one on
screen.
**Cause:** the opposite failure mode from the `x-init` issue above. Livewire's morph tries to preserve an
Alpine component's live state across a re-render by reusing the same DOM node when the node's position/
structure didn't change — so `x-data="scheduleDraw({ date: '{{ $day->toDateString() }}' })"` only ever
evaluates its factory **once**, at first mount. Paging `prevWeek`/`nextWeek`/`prevDay`/`nextDay` re-renders
the blade with a new `$day`/`$focusedDate`, but the day-column `<div x-data="scheduleDraw(...)">` has no
`wire:key`, so Livewire patches its attributes in place rather than replacing the node — Alpine's `date`
stays whatever it was on first page load, and every subsequent drag writes to that stale date.
**Fix:** give the element a `wire:key` derived from the value the factory closes over
(`wire:key="draw-grid-{{ $day->toDateString() }}"` / `wire:key="draw-grid-{{ $focusedDate }}"`). A changed
key makes Livewire's morph treat it as a genuinely new node — destroy the old, mount a fresh one — which
re-runs `x-data` with the current date. Same underlying lesson as the focus ring's `wire:key` (§7 Schedule):
any `x-data`/`x-init` that closes over server-rendered values needs a key tied to those values, or Alpine
will silently keep serving the values from first mount.

### `min-h-` instead of `h-` on a flex ancestor silently breaks percentage-based positioning inside it
**Symptom:** on the Wochenplan's mobile view, every block rendered as a squat, auto-sized pill pinned near
the top of its column instead of a properly time-scaled rectangle — `x-bind:style="top:${top}%;
height:${height}%"` (the same `scheduleEvent` component the Zeitplan already uses successfully) was
producing valid, sane percentage values, but they visibly weren't being applied.
**Cause:** the mobile wrapper used `class="flex min-h-[calc(100dvh-4rem)] flex-col …"` where the Zeitplan's
own (working) mobile view uses `h-[calc(100dvh-4rem)]`. `min-height` lets the element auto-size to its
content instead of committing to a definite height — and a CSS percentage `height` several levels down
only resolves against an ancestor with a *definite* height. One copy-paste letter (`min-h-` vs `h-`) was
the only difference from the Zeitplan's identical-looking, working markup; `getBoundingClientRect()` on
the intermediate `.flex.h-full` wrapper read `0` even though its own parent measured a correct ~600px,
which is what gave it away — a definite-looking parent height doesn't help if *it* isn't definite either.
**Fix:** use a fixed `h-[…]`, not `min-h-[…]`, on any flex ancestor that a percentage-positioned descendant
(anything using `top:%`/`height:%` for layout, not just padding) needs to resolve against. If more content
has to go below a fixed-height block like this, put it in a separate sibling section after the fixed-height
one closes, rather than loosening the fixed height to fit it in.

### PHPUnit's default 128M `memory_limit` (`php.ini`) becomes too small as the suite grows
**Symptom:** `php artisan test` (no filter, the full suite) dies with `Fatal error: Allowed memory size of
134217728 bytes exhausted`, deep inside Livewire's test JSON encode/decode — but the same test passes
instantly and cleanly when run alone or filtered to its own file. Bisecting (`tests/Unit` alone,
`tests/Feature` alone) showed both halves passing individually; only running the *whole* suite in one
PHP process (no `--process-isolation`) crossed the ceiling.
**Cause:** PHPUnit runs every test in a single long-lived PHP process by default, so nothing from earlier
tests is freed before later ones run — the 128M limit is a `php.ini` default shared with `php artisan
serve`, sized for one request, not hundreds of accumulated test cases. This was latent, not something any
one test caused; it surfaces as "whichever test happens to be running when the total finally tips over."
**Fix:** raise `memory_limit` for test runs only, via `<ini name="memory_limit" value="512M"/>` in
`phpunit.xml`'s `<php>` block — scoped to PHPUnit, leaves the shared `php.ini` (and therefore `php artisan
serve`/production) untouched. A CLI `-d memory_limit=…` flag on the `php artisan test` invocation does
**not** reliably propagate to the process that actually runs PHPUnit; the `phpunit.xml` `<ini>` directive
does, since PHPUnit applies it directly via `ini_set()` before running.

### The local dev SQLite file can silently drift out of sync with the migration history
**Symptom:** `php artisan migrate` for a brand-new migration fails with `no such table: agenda_entries` (a
table created by a migration from weeks earlier) — but re-running the *full* migration history from
scratch then fails the opposite way, `table "tasks" already exists`. `php artisan migrate:status` shows
almost the entire history as "Pending" despite the tables visibly existing.
**Cause:** `database/database.sqlite` is gitignored and PHPUnit's `RefreshDatabase` tests run against
their own isolated database, never this file — so nothing in the normal edit/test/commit loop ever
touches it, and it can quietly fall behind (or, as found once, turn out to hold an entirely different,
much older schema — a `tasks` table with a `legacy_id` column, a `users` table with `list_labels`/
`onboarded_at` instead of any of this app's actual columns, `migrations` rows referencing files that don't
exist in `database/migrations/` at all — evidently a leftover from an earlier prototype of the app,
sitting at the same path this project's `.env` points at). The `migrations` tracking table and the actual
schema can end up telling two different stories, and diagnosing that mismatch is exactly what surfaced it.
**Fix:** back up the suspect file (rename, don't delete, in case it's someone's real data — this is a
"stop and ask" situation, not a silent auto-fix) and run a clean `php artisan migrate` to rebuild a
schema that actually matches the current migration history. This has no bearing on the real test suite
(which was green throughout) — it only affects manual/browser verification against the dev server.

### A multi-column `$table->unique([...])` on a long table/column name can exceed MariaDB/MySQL's 64-char identifier limit — SQLite never catches it
**Symptom:** `php artisan migrate --force` on the production (MariaDB) box fails with `SQLSTATE[42000]:
Syntax error or access violation: 1059 Identifier name '..._unique' is too long`, on a migration that ran
clean in every local `php artisan test`/dev-SQLite run. The failing statement is a separate `alter table
... add unique '...'`, not the preceding `create table` — Laravel compiles `$table->unique()` inside a
`Schema::create()` closure into its own post-`CREATE TABLE` `ALTER TABLE` statement, and that statement is
what MariaDB rejects.
**Cause:** Laravel's default index name is `{table}_{col1}_{col2}_..._unique`. SQLite has no identifier
length limit, so this only ever surfaces against real MySQL/MariaDB — exactly the gap `docs/REQUIREMENTS.md`
§5's "SQLite (development), MySQL (production-ready)" split creates: a migration can look correct through
the entire local workflow and still fail on its first production deploy. `schedule_event_attribute_values_
schedule_event_id_category_attribute_id_unique` is 81 characters, well past MariaDB's 64-char cap on
identifiers (table, column, *and* index/constraint names alike). This is a repeat of the exact same bug
already fixed once in `2026_08_26_000003_create_feature_announcement_dismissals_table.php` (that migration's
own default name was 72 chars) — that fix wasn't generalized or written up here, so the next long-named
compound-unique migration (`schedule_event_attribute_values`, added 2026-08-30) hit it again.
**Fix:** any `$table->unique([...])` (or `->index([...])`) whose table+column names are individually long
enough to push the auto-generated `{table}_{cols}_unique` name past 64 characters needs an explicit short
name as the second argument: `$table->unique(['schedule_event_id', 'category_attribute_id'],
'seav_event_attribute_unique')`. **The general lesson, since this has now recurred once already:** before
adding a compound unique/index to a new table, roughly sum `strlen(table) + strlen(each column) + 8` (for
the underscores + `_unique`/`_index` suffix) and pass an explicit short name proactively whenever a table
name is already long (e.g. anything derived from two joined entity names, like `schedule_event_attribute_
values` or `feature_announcement_dismissals`) rather than waiting to hit the production-only failure.
**If this happens after a deploy has already partially run:** MySQL/MariaDB DDL auto-commits per statement,
so the preceding `CREATE TABLE` (and any foreign keys, which compile as their own `ALTER TABLE`s before the
unique index does) already committed before the `ADD UNIQUE` failed — the table exists on production
without its unique constraint, and without a row in `migrations` (since the migration as a whole threw).
Re-running `php artisan migrate --force` after only fixing the index name will then fail again, this time
with `table already exists`. Drop that specific table on production (`DROP TABLE
schedule_event_attribute_values;` — safe here since it was only just created and empty; back it up first if
in doubt) before re-running the migration, rather than trying to `migrate:rollback` a migration that was
never recorded as run.

### CSS classes applied only from JavaScript are silently purged out of the build
**Symptom:** a rule written in `resources/css/app.css` simply does not exist at runtime — no typo, no
specificity fight, no cascade problem. `getComputedStyle` returns the untouched defaults, and searching
`document.styleSheets` for the class name finds nothing. Drag & drop was the worst case: **every** piece of
its visual feedback (`.board-ghost`, `.board-chosen`, `.group-arm`, `.group-arm-label`) was missing, so
dragging a card gave no indication of anything at all and the task-group gesture looked completely dead
even though its logic was running correctly.
**Cause:** those rules live in app.css's `@layer components`, and **Tailwind v3 tree-shakes
`@layer components` / `@layer utilities` rules whose class name never appears in a file matched by
`content` in `tailwind.config.js`** (unlike `@layer base`, which is always emitted). The content globs
listed Blade and PHP only. These particular classes are applied exclusively from `resources/js/app.js` —
either by hand (`card.classList.add('group-arm')`) or as SortableJS options (`ghostClass: 'board-ghost'`) —
so Tailwind never saw them and dropped all four. Verify with
`grep -c board-ghost public/build/assets/app-*.css` → `0`.
**Fix:** `./resources/js/**/*.js` is in the `content` array — keep it there. Any new class that is only
ever added from JS needs its name to appear in a scanned file; putting the rule in `@layer base` instead
also works, but the glob is the honest fix. **After changing `tailwind.config.js`, restart the Vite dev
server** — a running `npm run dev` does not reliably pick up a config change, so the old purged CSS keeps
being served and it looks like the fix did nothing.

### SortableJS never calls `onMove` for the one region a drop-onto-card gesture needs
**Symptom:** with `invertSwap` correctly configured (previous entry), the middle band genuinely stops
reordering — cards hold still exactly as intended — but the gesture built on it still does nothing: no
highlight, no label, and releasing creates nothing. Instrumenting shows `_onDragOver` firing while the
pointer crosses the card, yet the `onMove` callback is never invoked and the DOM correctly never changes.
**Cause:** `_onDragOver` computes `direction` and then bails early —
`if (direction === 0 || sibling === target) { return completed(false); }` — **before** it reaches
`_onMove(...)`. `invertSwap` makes the middle band return `direction === 0` by design. So the single region
where a "drop onto this card" gesture must arm is precisely the region where `onMove` is guaranteed never
to fire. Any arming logic living in `onMove` is unreachable there, no matter how correct its band math is.
**Fix:** don't hang the gesture off `onMove`. Track the pointer independently for the duration of the drag
and resolve the hovered card yourself:
```js
onStart: (evt) => groupZone.startTracking(evt.item),   // adds document listeners
onEnd:   (evt) => { const id = groupZone.disarm(); groupZone.stopTracking(); /* … */ },
```
listening to `dragover` (desktop's native HTML5 drag), plus `pointermove`/`touchmove` (touch and
`forceFallback`), and finding the target with `document.elementFromPoint(x, y).closest('[data-id]')`
— skipping the dragged element itself, which stays in the DOM as the placeholder. Keep the `onMove`
predicate as a safety net for the edge cases that *do* reach `_onMove` (cross-list drops, `differentLevel`),
but never as the place arming happens. See `groupZone.track()` in `resources/js/app.js`.
> Also worth knowing when debugging Sortable: it binds **per-instance** copies of its private methods in
> the constructor (`this[fn] = this[fn].bind(this)`), so wrapping `Sortable.prototype._onDragOver` after
> instances exist observes nothing — wrap the methods on the instance. And `forceFallback` cannot be
> toggled via `.option()` after construction: `nativeDraggable` is computed once in the constructor.

### A "drop one card onto another" gesture is impossible until you set `invertSwap` on the Sortable
**Symptom:** any gesture that needs the pointer to rest *on* another card — dwell-to-group, or a
middle-of-the-card drop band — never triggers. The target card slides out from under the cursor before you
can release on it, and with a reorder-on-approach it can oscillate: you chase the card up and down and can
never land on it. `onMove` guards that check "am I in the middle of the target?" appear correct but never
help.
**Cause:** SortableJS's default swap zone is the **entire** target card. `_getSwapDirection`
(`node_modules/sortablejs/modular/sortable.esm.js`) takes the regular branch when `invertSwap` is false and
tests `mouseOnAxis > targetS1 + targetLength * (1 - swapThreshold) / 2 && mouseOnAxis < targetS2 - …`; with
the default `swapThreshold: 1` both margins are 0, so the test is simply "anywhere inside the target" and a
swap is triggered the moment the pointer crosses the card's leading edge. The pointer therefore *cannot*
reach the card's middle while that card is still there — it has already been reordered away, and what sits
under the cursor is the dragged element's own placeholder (which Sortable then ignores). Checking anything
in `onMove` at middle-of-card time is checking a state that can no longer occur.
**Fix:** change *where Sortable swaps*, don't try to veto it after the fact. Set `invertSwap: true` plus an
explicit `invertedSwapThreshold` (0.5 gives 25% / 50% / 25% bands). That routes Sortable to its inverted
branch, which swaps only within `invertedSwapThreshold / 2` of each end and `return 0`s — no swap at all —
everywhere in between, so the card genuinely holds still in the middle band and can be dropped onto. Bonus:
the inverted branch's direction (`mouseOnAxis > targetS1 + targetLength / 2 ? 1 : -1`) means the top band
inserts the dragged item *before* the target and the bottom band after it, which is usually exactly the
intended reorder semantics. Keep an `onMove` guard returning `false` for the same middle band as belt and
braces / to drive the visual cue, and derive its band size from the same threshold constant so the two can
never disagree. See `sortableGroupBands()` and `groupZone` in `resources/js/app.js` (Task-Gruppen §7); an
earlier 350ms-dwell design and a first `onMove`-only attempt both failed to this exact cause.

### `matchMedia('(pointer: coarse)')` is a device check, not a "this gesture is touch" check — using it to split a Sortable `group` per container silently breaks real mouse drags
**Symptom:** the Planer's drag-and-drop (any backlog chip onto any day, or day-to-day) picks up fine but
"springs back to not planned" the instant you release it — no error in the console, and no
`livewire/update` request ever fires. Reproducible every time, on every day column, regardless of that
day's capacity.
**Cause:** `plannerDaySortable` (`resources/js/app.js`) originally computed
`const isTouch = window.matchMedia('(pointer: coarse)').matches` **once**, at Sortable-creation time, and
used it to give every container either the shared group name (mouse) or its own unique
`planner-solo-<date>` group name (touch) — deliberately, so a touch drag can't cross containers on a
14-day scrolling board (see the Planer's own `plannedDaySortable` docblock). The bug: `pointer: coarse` is
the *device's* coarsest available pointer, not "is the pointer driving this specific drag a touch
pointer" — it reads `true` on **any hybrid/touchscreen Windows laptop**, even while dragging with a
plugged-in mouse, and it read `true` in a plain headless Chromium (Playwright) with no pointer hardware at
all. On any such machine every container silently got its own group, so SortableJS itself rejected every
cross-container drop (mismatched group names) — the chip never left its origin list, so `onEnd`'s
"backlog-internal reorder isn't persisted" branch fired instead of `assignDay()`/`unassignTask()`, with no
error anywhere: SortableJS treats a rejected drop as a normal non-event, not a failure.
**Diagnosis note:** the click-based browser preview tool (`mcp__Claude_Browser__*`) could not reproduce
this at all — its synthetic clicks never trigger the native HTML5 `dragstart`/`dragover`/`drop` sequence
SortableJS relies on by default (no Sortable instance in this app sets `forceFallback`), so a drag attempt
through it produces no visible change and no network request either way, a false negative indistinguishable
from the real bug. **Playwright's `locator.dragTo()`** (a separate MCP in this environment) *does* trigger
real native drag-and-drop via CDP and was what actually reproduced (and then confirmed the fix for) this —
prefer it over the click-based preview tool for any Sortable-based drag-and-drop verification in this app.
**Fix:** don't gate on a static device query. Track the pointerType of whatever pointerdown is actually
driving the *current* gesture (`plannerPointerIsTouch`, one `document`-level `pointerdown` listener,
`e.pointerType !== 'mouse'` — same check `plannerTap` already used correctly) and give every planner
container the **same** group name, with `put`/`pull` as *functions* reading that live flag:
```js
group: { name: plannerDayGroup, put: () => !plannerPointerIsTouch, pull: () => !plannerPointerIsTouch }
```
SortableJS calls a function-form `put`/`pull` fresh on every cross-container hover (confirmed in
`node_modules/sortablejs/modular/sortable.esm.js`'s `toFn`/`checkPull`/`checkPut`) — and, usefully, *never*
for a same-container reorder (short-circuited by Sortable's own `isOwner` branch beforehand), so a genuine
touch drag still can't cross containers while a same-day touch reorder is completely unaffected. The
general lesson: a `matchMedia`/`navigator`-level capability check answers "what can this device do", never
"what is this specific interaction doing" — for the latter, capture the real triggering event instead, the
same way `plannerTap` already did next to the bug this whole time.

### A Blade partial's `@php` block silently overwrites a variable passed in via `@include`, instead of falling back to it
**Symptom:** two sibling concept branches (`feature/list-concept-simple`, `feature/list-concept-eisenhower`)
each pass `'rightIntent' => ..., 'leftIntent' => ..., 'wireMethod' => '...'` into
`@include('livewire.partials.task-card-mobile', [...])`, and both looked correct in review — but a real
mobile swipe on either board silently called the *base* `TaskBoard::swipeIntent()` action, never the
concept's own `swipeIntentSimple()`/`swipeIntentEisenhower()`. No error anywhere; the swipe visibly worked
most of the time anyway, which is exactly what made it easy to miss.
**Cause:** `task-card-mobile.blade.php`'s own `@php` block unconditionally recomputed
`$rightIntent`/`$leftIntent` from the task's own 3-Things-shaped logic (`$isInbox ? ... : ...`), silently
clobbering whatever the including view had just passed in — Blade turns `@include(..., ['rightIntent' =>
...])` array keys into real PHP variables in the included view's scope, but nothing stops the partial's own
code from reassigning them right back over top. Separately, `swipeCard` in `app.js` had its `$wire` call
hardcoded to `.swipeIntent(...)`, so even a `wireMethod` key correctly threaded through would have been
ignored anyway. The bug was masked rather than visible: for a *non-inbox* task, the base file's own default
formula (`$task->is_today ? 'untoday' : 'today'` / `'edit'`) happens to compute the exact same values the
concept wanted, so the swipe "worked" — it just always called the wrong Livewire method, which for those two
intents behaves almost identically to the concept's own override. Only a still-`list='inbox'` task (flagged
important/today, so still visible in a quadrant/flat list despite being nominally "unsorted") would expose
the real divergence.
**Fix:** use `??`, not a bare assignment, so an explicitly-passed value survives:
`$rightIntent = $rightIntent ?? ($isInbox ? 'todos' : ...)`. Do the same for `$wireMethod`, defaulting to
`'swipeIntent'`. In PHP, `??` only falls through on `null`/undefined — so a caller can still force "no action
on this side" with an explicit **empty string** (`''`), which is *not* null and therefore survives the
coalesce untouched; `swipeCard` already treats a falsy `rightIntent`/`leftIntent` as the dead side (resists,
never commits), so `''` is the correct way to say "nothing here" without also meaning "use the default".
Route `swipeCard.fire()`'s final call through `this.$wire[this.wireMethod](...)` instead of a hardcoded
method name, defaulting `wireMethod` itself to `'swipeIntent'` in the `cfg` destructuring so every existing
call site (which never passes it) keeps its exact prior behavior. **The general lesson:** a partial that
computes a variable for itself must guard that computation with `??` (or an `isset()`/`empty()` check, as
appropriate) the moment it's plausible that some future caller wants to override it — a bare `=` inside an
`@php` block silently wins over anything passed in through `@include`'s array, and unlike most Blade
mistakes, this one produces no error, no warning, and can look correct in a diff review of the *including*
file alone (the bug lives entirely in the file that was never touched by the branch that introduced it).

### The inline `@php(...)` directive silently swallows the rest of a Blade view when its expression contains parentheses

**Symptom:** a view fails with `syntax error, unexpected token "endif", expecting end of file` — pointing at the compiled view, not at
anything that looks wrong in the source (found on `reminder-badges.blade.php`).
**Cause:** `@php($today = auth()->user()->localToday())` is the one-line form of `@php`, but with nested parentheses Blade's matcher
does not find the end of the directive correctly and treats it as the start of a `@php … @endphp` block — so everything after it
is compiled as raw PHP and the later `@if`/`@endif` pairs no longer balance.
**Fix:** use the block form (`@php` … `@endphp`) whenever the expression calls anything, e.g. `auth()->user()->…`. The one-line
form is only safe for expressions without parentheses.
### A literal directive word inside a `{{-- ... --}}` Blade comment can swallow everything before it
**Symptom:** a brand-new partial (`partials/mehr-nav-links.blade.php`, Mobile Header Redesign) threw
`ErrorException: Undefined variable $mehrShowAgendaNav` at the exact line that used it — even though the
variable was plainly assigned a few lines earlier inside a `@php ... @endphp` block at the top of the same
file. Dumping the *compiled* view from `storage/framework/views/` (not the source `.blade.php`) showed the
compiled PHP was missing its entire top portion — the doc comment, the whole `@php` block, and several
`@if` blocks that came after it — starting only partway through the file, right after the block's closing
`--}}`. `php artisan view:clear` did not change anything; this reproduced fresh on every recompile, so it
was never a stale-cache problem.
**Cause:** the file's opening documentation comment (`{{-- ... --}}`) contained the literal words `@php`,
`@include`, and `@endphp` in its prose (describing what the partial itself does and referencing another
Known Issue by name). Something in this app's Blade compilation pipeline — plausibly an interaction with
Livewire 4's `ExtendBlade` compiler extension, given every compiled `@if`/`@endif` pair in this codebase's
views is wrapped in extra `ExtendBlade::isRenderingLivewireComponent()` bookkeeping — ends up treating a
directive-shaped word found *inside* a `{{-- --}}` comment as a real directive before (or instead of) the
comment being stripped as inert text, rather than the comment being removed as one opaque block first the
way it is in stock Blade. The practical effect: content between the first such literal directive-shaped
word and the *real* directive that legitimately closes it (in this case, a later, unrelated `@endphp`/`@if`
pair) silently vanishes from the compiled output, taking a working `@php` block and several `@if` sections
down with it — with no compile-time error, since from the compiler's confused perspective the result was
still syntactically valid PHP, just missing the variables that block was supposed to define.
**Fix:** never write the literal token `@php`, `@include`, `@endphp`, `@if`, `@foreach` (or any other
Blade directive name preceded by `@`) inside a `{{-- ... --}}` comment in this codebase — rephrase around
it (e.g. "its own inline-PHP block" instead of "its own `@php` block", "included from" instead of
"`@include`d from"). This cost real debugging time because the resulting error (`Undefined variable`, at a
line far from the actual defect) gives no hint that the true cause is a comment several lines *above* it —
when an "undefined variable" error names a variable that is visibly assigned earlier in the same file,
suspect the compiled view before the source: dump `storage/framework/views/<hash>.php` (found via
`grep -rl '<the undefined variable name>' storage/framework/views/`) and check whether the compiled output
is missing content that exists in the `.blade.php` source — if it's short a whole section, look for a
`{{-- --}}` comment mentioning a directive name by its literal `@`-prefixed form anywhere above the gap.

### `property_exists()` on an Eloquent attribute lies — always go through Sanctum's own `tokenCan()`
**Symptom, caught in review before it ever shipped:** an early draft of the MCP server's ability check
(`App\Http\Controllers\Api\McpController`) tried to read a Sanctum token's `abilities` array directly —
`property_exists($token, 'abilities') ? (array) $token->abilities : ['*']` — reasoning that a real
`PersonalAccessToken` has an `abilities` property and a session's `TransientToken` doesn't. This is
backwards. `Laravel\Sanctum\PersonalAccessToken` is a normal Eloquent model: `->abilities` is a magic
attribute backed by the protected `$attributes` array (via `__get`), which `property_exists()` does **not**
see — it only reports real, declared object properties. `Laravel\Sanctum\TransientToken`, by contrast,
*does* declare a real `public $abilities = ['*'];` property. So the check above returns `true` (and
therefore the correct scoped array) for exactly the case that has no real abilities to read, and `false`
(silently defaulting to `['*']`, i.e. full access) for every real, scoped `PersonalAccessToken` — the
precise opposite of the intended behavior, and a real MCP token created with only `mcp:read` would have
gotten `mcp:write`/`mcp:delete` anyway.
**Fix:** never hand-inspect a token object's shape to answer "what can this ability check do". Use
`Laravel\Sanctum\HasApiTokens::tokenCan(string $ability): bool` on the authenticated **user**, not the
token — it already dispatches correctly for both cases (`PersonalAccessToken::can()` checks its real
abilities array, `TransientToken::can()` always returns `true`) without the caller needing to know which
one it's holding. `McpServer`/`McpController` take a `callable(string): bool` built from `$user->tokenCan(...)`
rather than a raw abilities array, for exactly this reason — the general lesson being that `tokenCan()`
(or any library-provided ability check) should always be preferred over re-deriving "does this token allow
X" from the token's own structure, however obvious the structure looks from the outside.

### Livewire's `morph.removing` hook is not called for keyed nodes that are swapped out
**Symptom:** an "animate it out before it's removed" hook (`Livewire.hook('morph.removing', ({ el, skip }) =>
…)`, calling `skip()` and removing the node itself after an animation) never fires for a `wire:key`ed
element — the node just disappears instantly. Board cards and other unkeyed nodes *do* trigger it, which
makes the hook look reliable until it's needed on a keyed list (found building the live header badges).
**Cause:** Livewire's morph (`context.patchChildren` in `livewire.js`) handles a key mismatch by
holding the old node in `fromKeyHoldovers` and calling a raw `.remove()` / `.replaceWith()`, bypassing
`context.removing` entirely; only the unkeyed/leftover-removal path runs `shouldSkip(context.removing, …)`.
**Fix:** don't animate an exit from the client. Render the leaving element once more from the server (a
"ghost": inert, `aria-hidden`, the exit animation class, dropped again by the next render) — see
`HeaderBadgeRow::withLeavingBadges()`. It's morph-agnostic and testable in PHPUnit. (Also: a hidden Browser
pane doesn't advance CSS animations — verify end states with `document.getAnimations().forEach(a =>
a.finish())`, not by waiting.)

### `php artisan down`/`up` inside a test leaks maintenance mode into every other test running in parallel
**Symptom:** a single new test calling `$this->artisan('down')`, doing one assertion, then
`$this->artisan('up')` in a `finally` block — a seemingly self-contained round trip — caused **every other,
completely unrelated test in the same file** to fail with an unexpected `503` response, even tests that ran
nowhere near it in declaration order and touched none of the same code. `storage/framework/down` did not
exist on disk either before or after the full run, which made it look at first like the maintenance window
couldn't possibly have been active during those other tests' requests.
**Cause:** `php artisan test` in this project's setup runs the suite across **multiple parallel worker
processes** (evidenced by 1300+ tests completing in ~60s) — and `artisan down`/`up` don't touch anything
test-isolated (no DB transaction, no per-worker sandbox); they write to and delete one real,
**process-wide** file, `storage/framework/down`, on the shared filesystem. The instant one worker's test
called `down`, every other worker's in-flight HTTP request — regardless of which test or file it belonged
to — started seeing a real `503` from `PreventRequestsDuringMaintenance`, for as long as that file existed.
By the time the *whole* run finished, the offending test's own `up` call had already cleaned the file back
up, which is why inspecting the filesystem afterward showed nothing wrong — the damage was only visible
mid-run, in test results that had no apparent connection to the change.
**Fix:** never call the real `artisan('down')`/`('up')` commands from a test in this project. To test
maintenance-mode *rendering* (which status/view a 503 produces), throw the exact exception
`PreventRequestsDuringMaintenance` itself throws from a throwaway route instead — same technique already
used to test the generic 500 page:
```php
Route::get('/__test-maintenance', fn () => throw new \Symfony\Component\HttpKernel\Exception\HttpException(503, 'Service Unavailable'));
$this->get('/__test-maintenance')->assertStatus(503);
```
This exercises the identical view-resolution path with zero shared global state. **The general lesson:**
in this test suite specifically, any Artisan command whose effect is a *file on disk* rather than a
database row (maintenance mode is the only one so far, but a future one could exist) is unsafe to run
directly from a test — simulate its *effect* instead of invoking the real command.

---

## 11. Key commands

```powershell
# (run in PowerShell — see §4 for full paths if these aren't resolving on PATH)
composer install            # PHP dependencies
npm install                 # JS dependencies
php artisan migrate         # run migrations
php artisan test            # run the test suite
npm run dev                 # Vite dev server (assets)
php artisan serve           # PHP dev server  (http://127.0.0.1:8000)
```
