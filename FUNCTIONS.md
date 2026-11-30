# FUNCTIONS

What the app can do and how it works. This file was listed in CLAUDE.md but did not exist; it starts here with
the board order and grows with every step. The step notes in `docs/steps/` stay the detailed source.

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
- **Every change leaves a toast with „Rückgängig"** (10 s): a save, a move and a delete. Undo puts the item back exactly,
  also its place in the list. There is no confirm dialog.
- **Delete is a soft delete** (`tasks.deleted_at`): day plans and parts stay, so undo loses nothing. The task of a running
  session cannot be deleted. The REST API and MCP `delete_task` still delete for real.
- A move goes to the bottom of the new list; an edit that keeps the list keeps the place. A date already in the past is
  only refused when it is changed.
- Rules live in `App\Services\Planning\ItemEditor`; the sheet and the toast in `App\Livewire\Shell\ItemEditor`.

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
