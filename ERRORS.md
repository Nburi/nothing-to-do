# Errors that may come back

Errors and surprises worth remembering, with the fix. Newest first.

## GitGuardian reports a "Vapid Key" leak: the test key pair in `phpunit.xml` (2026-12-17)

**Symptom.** GitGuardian reported a "Vapid Key" leak for `Nburi/nothing-to-do` (public repository).

**Cause.** `phpunit.xml` carried a fixed VAPID key pair for the tests since 2026-07-21 (`d362095`). It was a test-only
key (the local `.env` files use other keys), but any key in a public repository counts as leaked, and every push that
touches the lines around it can raise the alert again.

**Fix.** `tests/bootstrap.php` makes a fresh pair per test process; `phpunit.xml` has no key values any more. It derives
the public key from 32 random bytes with OpenSSL, because `VAPID::createVapidKeys()` fails on Windows PHP without an
OpenSSL config ("Unable to create the key"). Never commit a key, not even for tests: generate it at runtime.
Locally on Windows, `PushKeys::generate()` (`app:push-doctor --generate` and four `PushDoctorTest` cases) fails the
same way unless `OPENSSL_CONF` points at PHP's bundled config, e.g. `OPENSSL_CONF=C:/php/extras/ssl/openssl.cnf`.

## "Bearbeiten does nothing" was a measurement artefact; board check-off was missing (2026-12-10)

**Symptom.** A multi-day test reported that tasks on the desktop board could neither be edited nor ticked off.
The first reproduction attempt was made against `main`, where both work (the notes' code pointers were written
against `main`, but the tester used `refactor/refactor`). On `refactor/refactor`, a Playwright check also seemed to
confirm "Bearbeiten" in the ⋯ menu doing nothing: no dialog after 1.5 s, and later 3 to 7 s until it appeared.

**Cause.** No bug in editing. Playwright's `locator.click()` waits until the menu item is stable after the popover
animation, which made the delay look like the app's. Measured inside the page (click via `element.click()`, poll for
`[data-item-editor]`), the request goes out after 6 ms and the sheet shows after ~300 ms. Check-off, however, was
really missing: the circle on a board row (`shell/item.blade.php`) was a decorative `<span aria-hidden>`; tasks
could only be finished from the session card.

**Fix.** The circle is now the `done` action (`ActionRegistry`), sending `item-done` to `ItemEditor`, which ticks
the task off through `TaskMutator` (streak, Agenda sync as everywhere) with a "Rückgängig" toast. The task of a
running session is refused like a delete. **Lessons:** check which branch a tester used before reproducing (the
screenshots show it), and time UI latency in the page, not through Playwright's actionability waits.

## Push does not subscribe: the card does nothing or says it failed (2026-12-01)

**Symptom.** On the dev server, "Mitteilungen erlauben" did nothing, on the phone and on the desktop alike. The old
settings card had no `catch`; the new one ended in one generic "Das hat nicht geklappt". C2, C13 and C25 all need a subscription.

**Most likely cause.** The dev server has no (or malformed) `VAPID_PUBLIC_KEY` / `VAPID_PRIVATE_KEY` in its `.env`
(`.env.example` ships them empty; this server was set up after production, ERRORS.md 2026-11-16 already hit it). The browser
needs the public key as `applicationServerKey`; Chromium answers an empty or short one with
`InvalidAccessError: The provided applicationServerKey is not valid.` (reproduced), which the cards swallowed. It
hits every browser and device alike, which is why phone and desktop failed together.

**Other causes the cards now name** (each its own sentence in `lang/de/push.php`): the page is open over plain http
(browsers hide push outside https and localhost); iPhone/iPad Safari tab instead of the Home Screen app; permission blocked;
prompt closed; service worker never ready (it installs only when all its precached files load, and
`navigator.serviceWorker.ready` then never settles); the browser vendor's push service refused or hung (20 s limit);
the server did not save the subscription (the browser subscription is taken back so the card does not say "on").

**Check.** On the server: `php artisan app:push-doctor` (read-only). It prints the three VAPID values, that the public key
is a 65 byte P-256 point and the private key belongs to it, the subject, `APP_URL` over https, `public/sw.js`, the number
of subscriptions, and one `Fix:` line per problem. `php artisan app:push-doctor --generate` prints a fresh pair and the
three `.env` lines; it writes nothing.

**Fix.** Put the three lines into the server's `.env`, run `php artisan config:clear` (a cached config keeps the old
values), serve the site over https, reload, tap "Mitteilungen erlauben" again. Production keeps its own pair for good:
a changed public key invalidates every existing subscription (the browser code drops a subscription made with another key
and subscribes again on the next tap, but people have to tap). Never commit keys or `.env`.

**Local note (Windows).** `--generate` and the key-pair check need PHP's openssl to find `openssl.cnf`; if it fails
with "Unable to create the key", set `OPENSSL_CONF=C:\php\extras\ssl\openssl.cnf`.

## C8: tasks could not be created at first, then it worked (not reproduced, 2026-11-23)

**Symptom.** In the C-tests of 2026-11-17 Niels could not create tasks on the first try; the second try worked
("hat jetzt funktioniert"). Nothing else is known: which screen, which message.

**Tried, none failed** (local dev server, throwaway accounts): the capture line (key C) right after
registration and right after a fresh login (cookies cleared, login, `/app`, `/board`, capture at once):
`POST /board/capture` answered 201 every time, no 4xx and no console error. Settings → Kategorien: creating a
category with and without Pomodoro, no error. Code read: `ShellCaptureController` → `Capture::inbox` only
validates `required|string|max:500`; the 4.1 changes (soft-deleted categories, `exists:event_categories`
rules) only touch schedule events and week blocks, never task creation; "+ Bereich" creates an area from
name, colour and sort order only, and the old `QuickCapture` does not read areas.

**Most likely cause, unproven.** `captureLine.save()` (`resources/js/app.js`) shows "Gerade keine Verbindung.
Dein Text bleibt im Feld." for every answer that is neither 2xx nor 422 (419 expired session or token, 401,
429, 5xx) and when the connection itself fails. On a cold or busy dev server a request can run into PHP's 30 s
limit (seen locally with several sessions running: "Maximum execution time of 30 seconds exceeded" while
compiling a view); the retry then works. If it comes back: note the exact message, the screen and the HTTP
status of the failed request (browser network tab) before retrying.

## The block popover fell out of view after a click on a day chip (2026-11-23)

**Symptom.** C17: in the new-block popover, a click on another day under "An diesen Tagen" made the popover
disappear. The form was still open on the server (`toggleDay` had run, the chip was on); the popover sat
below the visible page. Not specific to paused weeks.

**Cause.** `weekEditor.place()` positions the popover by writing `left`, `top` and `data-placement` onto the
section. Livewire's morph copies the server markup's attributes on every re-render (a day chip, a category,
any action), which has neither, so the fixed element dropped to its static position at the bottom of the
page. It only came back when the popover happened to change size (the ResizeObserver runs `place()` again),
which is why it looked random.

**Fix.** `wire:ignore.self` on the section (`shell/week-form.blade.php`): its own attributes are left alone,
the children still update, and a new mode or block has a new `wire:key`, so a new element that is placed anew.
A PHP test cannot run the morph; `test_the_form_stays_open_and_placed_…` pins the attribute.

**Rule:** an element that JavaScript positions or styles must not be morphed by Livewire. Mark it
`wire:ignore.self`, or write the position through Alpine bindings that the morph keeps.

## A stored local instant reads back an hour off (2026-11-16)

**Symptom.** In step 3.4 the free-time idea changed on every reload and "Andere" ran out after one tap.
`evenings.idea_slot_until` never matched the slot it was written for.

**Cause.** The slot's end was a `CarbonImmutable` in the user's timezone (Europe/Zurich). Eloquent writes a
datetime as its wall clock (`Y-m-d H:i:s`) without converting it, and reads it back as UTC (the app timezone),
so 00:00 Zurich came back as 00:00 UTC, one hour later.

**Fix.** Convert to UTC before writing (`$slot->until->utc()`), like every other timestamp of the evening row,
which are written from `CarbonImmutable::now()`. Rule: never hand a local-zone Carbon to an Eloquent datetime
column; compare instants with `getTimestamp()`.

## A push command crashes every tick on a server without VAPID keys (2026-11-16)

**Symptom.** `php artisan app:send-evening-nudges` on the dev worktree failed with
`[VAPID] Public key should be 65 bytes long when decoded.` before looking at a single user.

**Cause.** `AppServiceProvider` builds `WebPush` with the VAPID keys from `.env`; when they are empty,
building `PushNotifier` throws. Injecting it into `handle()` therefore breaks the whole command, even when
nobody is due. (The older push commands have the same shape.)

**Fix.** Resolve `PushNotifier` only when a push is actually sent, inside the guarded block
(`EveningNudge::sendIfDue`). Regression test in `NudgeSchedulerTest`.

**Rule:** never inject `PushNotifier` into a scheduled command's `handle()`; resolve it at send time.

**Follow-up fix (2026-11-25, `feature/push-commands-no-vapid`) for the older commands.** The rule above only
covers commands that can resolve late. For the five older ones (`app:send-progress-reminders`,
`app:send-reminder-notifications`, `app:send-event-start-notifications`, `app:send-event-upcoming-notifications`,
`app:send-day-preview-notifications`) and for `PomodoroSessionService` (injected in its constructor) the cause is now
removed instead: `AppServiceProvider` builds `WebPush` without the `VAPID` block when a key is empty, so building
`PushNotifier` never throws. `PushNotifier::isConfigured()` tells whether keys exist; `PushNotifier::send()` sends
nothing without them and `sendDebug()` (Settings, "Test-Benachrichtigung") says so. The five commands use the trait
`SkipsWithoutPushKeys`: without keys they print one line ("Skipped: no VAPID keys configured") and end with success,
and they stamp nothing as sent, so the notifications still go out once keys are set. Tests:
`tests/Feature/Commands/PushCommandsWithoutVapidTest.php`.
Keys that are set but malformed still throw on purpose: that is a wrong config, not a missing one.

## `npm run build` in a worktree: "Can't resolve 'tailwindcss'" (2026-11-16)

**Symptom.** The build stopped at `resources/css/app.css` with `Can't resolve 'tailwindcss'`.

**Cause.** The worktree's `node_modules` was installed before the Tailwind 4 move (step 2.1) and still had
`tailwindcss` 3.4; `package-lock.json` says 4.3.5.

**Fix.** `npm ci` in the worktree (installs exactly the lockfile; no package changes). After switching to a
branch with a changed `package-lock.json`, run `npm ci` before building.

## SQLite date columns hold two formats (2026-11-08)

**Symptom:** a paused day still showed a block that had been edited "this week only" in the form.

**Cause:** SQLite has no real DATE type. A raw insert (`SchedulePause::pauseRange()`,
`ScheduleEvent::materializeRange()`) stores `2026-11-10`; a write through Eloquent with a `date` cast
stores `2026-11-10 00:00:00`. `ScheduleEvent::scopeVisible()` compared the two columns as strings, so
the pause did not match an occurrence the form had saved.

**Fix:** compare by calendar day: `whereRaw('date(schedule_pauses.date) = date(schedule_events.date)')`.
Found by the property test in `tests/Feature/Refactor/WeekPlanEditorTest.php`, which checks after random
edit sequences that the new `WeekPlanReader` and the old screens show the same blocks.

**Rule:** never compare date columns with `whereColumn` or `=` on SQLite. Use `whereDate()`, the
`forRange()` / `forDay()` scopes, or `date(...)` on both sides.

**Also on `main`:** the live app got the same one-line fix as hotfix PR #14 (`fix/pause-date-compare`, found
through the event form). Its regression test lives in `tests/Unit/SchedulePauseTest.php`
(`test_pause_hides_a_template_occurrence_that_was_saved_through_eloquent`). Merged into the refactor with
`feature/merge-main-hotfix-14`, so both branches now carry the identical code.

## Livewire tests no longer throw `ModelNotFoundException` (2026-11-06)

**Symptom.** After updating Livewire from 4.3.1 to 4.4.8, every ownership test that did
`$this->expectException(ModelNotFoundException::class)` before a `Livewire::test(...)->call(...)`
failed with "Failed asserting that exception ... is thrown" (19 tests).

**Cause.** Livewire 4.4 handles `ModelNotFoundException`, `AuthorizationException` and
`HttpException` inside component calls in tests the same way as in a real request: they become an
HTTP error response instead of being rethrown. The guards in the components still work; the data of
the other user stays untouched.

**Fix.** Assert the response instead of the exception:

```php
Livewire::test(TaskBoard::class)
    ->call('startFocusTimer', $foreignEvent->id)
    ->assertStatus(404);
```

Where it matters, also assert that the foreign row is unchanged (`assertDatabaseHas`).

## Vite build: "`@layer base` is used but no matching `@tailwind base` directive" (2026-11-09)

**Symptom.** After the move to Tailwind 4 (step 2.1), `npm run build` in a git worktree failed with a
Tailwind 3 PostCSS error, although the project no longer has a PostCSS config.

**Cause.** Vite looks for `postcss.config.js` in parent folders. A worktree lives inside the main checkout
(`.claude/worktrees/…`), so it found the main checkout's Tailwind 3 config.

**Fix.** `vite.config.js` sets `css: { postcss: {} }`, so Vite never searches upwards. Tailwind 4 runs as
the `@tailwindcss/vite` plugin and needs no PostCSS config.

## MCP OAuth tests fail with `LogicException: Invalid key supplied` (2026-11-16)

**Symptom.** In a fresh checkout, worktree or on CI, every `McpOAuth*` test gets a 500 instead of 200/401.

**Cause.** Passport signs the MCP OAuth tokens with `storage/oauth-private.key` and `storage/oauth-public.key`. Both are gitignored, so a new checkout has none.

**Fix.** Run `php artisan passport:keys --no-interaction` once per checkout. CI does it in the "Prepare environment" step of `.github/workflows/tests.yml`.

## Preflight fails with `Table '<copy>.areas' doesn't exist` on MariaDB (2026-12-01)

**Symptom.** `app:switch-preflight` or `app:rehearsal-snapshot` on a production copy next to the dev database stops with `SQLSTATE[42S02] ... 1146 Table 'nothing_to_do_rehearsal.areas' doesn't exist`, although `SHOW TABLES` of the copy has no such table.

**Cause.** `Schema::getTables()` without a schema lists the tables of every database the DB user may see (Laravel 12+). The dev database already had the refactor tables; the copy (old schema) did not.

**Fix.** `DatabaseSnapshot::tableNames()` asks for `Schema::getCurrentSchemaListing()` only, and the preflight uses it too. Workaround on an old checkout: give the rehearsal user rights on the copy only.

## A worktree's suite fails 20 landing tests after copying `.env` (2026-12-16)

**Symptom.** `DefaultLandingPageRoutingTest`, `SwitchLandingTest`, `UserDefaultLandingRouteTest`, `OnboardingTest` and a few
more expect `/app` but get `/board`.

**Cause.** `APP_SWITCHED=true` in the worktree's `.env` (set to land on the new app). The tests read the real `.env`; the
switch is off by default and the tests assume that.

**Fix.** Leave `APP_SWITCHED` out of a development `.env` (main's `.env` has none). Open `/board` by hand instead.
Since 2026-12-17 `phpunit.xml` forces `APP_SWITCHED=false`, so a dev `.env` with the switch on (to review the app as it
will be after the release) no longer breaks the tests.

## Tests in a second checkout run the first checkout's code (2026-12-16)

**Symptom.** A temporary `git worktree` at an older commit, with `vendor` linked as a directory junction to another
worktree's `vendor`, fails tests that cannot fail at that commit (classes behave like the newer working copy).

**Cause.** Composer's autoloader resolves `App\` from `dirname(vendor)`, and PHP resolves the junction to its target, so
every `App\…` class is loaded from the other worktree.

**Fix.** Copy `vendor` instead of linking it (`robocopy <src>\vendor <dst>\vendor /MIR /MT:16`, then
`php artisan package:discover`). `node_modules` may stay a junction (only the build reads it). Check with
`(new ReflectionClass(SomeClass::class))->getFileName()`.
