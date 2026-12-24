# Changelog

Notable changes per version. Format of the version number: `docs/VERSIONING.md`.

## 2.8.0_1 (2026-12-18)

Niels' round 2 decisions (`docs/steps/timezones.md`).

- New: time zones by name. The account keeps its IANA zone; days, appointments, deadlines and reminders follow it,
  summer hour included, also outside Europe. A „Zeitzone“ card in the settings („Wie dein Gerät“ as one tap).
- New: accounts still on UTC see one card „Stimmt deine Zeitzone?“ with the device's zone as a one-tap fix, once.
  Appointments from the Kalender move with the zone.
- Changed: „Demnächst fällig“ looks 14 days ahead, like the hub's „Deadlines“ card.
- Changed: a day is a weekday within the next seven days („muss bis Sa“), after that a date („Di 29.12.“), on cards,
  in toasts and in the hub.
- Changed: the Hilfe-Center articles use the glossary words (a data migration that never overwrites an admin's edit).
- New: hub-client 0.3. Signing out in the nothing-to-do hub ends the person's web sessions here too („Überall
  abmelden“); API and MCP tokens stay. A finished deadline stays in the hub, ticked off.
- Fixed: the last two tap targets under 44 px on the phone; a zone save without an answer says so.
- Docs (2026-12-24): `docs/deployment.md`, tick lists for the server, the first deploy, every update, the check afterwards
  and connecting the hub. `docs/RELEASE_RUNBOOK.md` is up to date again: 41 migrations instead of 21, new packages, the
  worker, and two more flags for the compare in step 11, which would have stopped the night with a false alarm.

## 2.7.0_1 (2026-12-17)

What the hub's family run found (`docs/steps/family-run.md`).

- New: „Offene To-Dos“ in the nothing-to-do hub (Inbox and To-Dos to tick off), a deadline right at capture in the hub,
  the deadlines card looks two weeks ahead and opens „Demnächst fällig“.
- Fixed: new accounts take the browser's time zone (or Europe/Zurich), not UTC; Kalender appointments are no longer an
  hour early for them.
- Fixed: no stack of prompts on the first sign-in: the evening offer and its battery question only for someone who
  works in sessions, „Nicht mehr anbieten“, no introduction over the settings, the week plan's first run can be skipped
  for good.
- Changed: „nothing-to-do hub“ everywhere, plain push hints (the command for admins only), the current app visible in
  the switcher, a waiting state on the hub sign-in, the „+“ steps aside while typing in the settings.
- Changed: SQLite waits for its lock (WAL, IMMEDIATE); hub-client 0.2.1.

## 2.6.0_2 (2026-12-17)

- Security: the tests no longer carry a fixed VAPID key pair in `phpunit.xml`. GitGuardian reported it as a leaked
  secret in the public repository. Every test process now makes its own pair (`tests/bootstrap.php`). The pair was
  meant for the tests only; real keys belong only in each server's `.env`.

## 2.6.0_1 (2026-12-17)

Niels' decisions from the persona review (`docs/steps/persona-decisions.md`).

- New: a date while capturing. „Steuern bis Freitag“ shows a chip „Muss bis · morgen“ before saving (kind one tap
  away, × to drop it); „Datum“ picks one by hand. German and Swiss formats; rather nothing than a wrong guess.
- New: the week plan's first run for an empty account (categories, then blocks with fitting defaults), and six guided
  tours on the real interface, started from Einstellungen › Rundgänge.
- New: „Nur Liste“. Without a block the board is a plain list: no time line, battery, Feierabend or block card until
  the first block (or the switch in the settings).
- New: „Session beenden“ can be taken back; a pomodoro session can go on free at once; free sessions of 15 and 20 min.
- Changed: one glossary (`CONVENTIONS.md`): Session, Fokuszeit, Deadline, Inbox, Feierabend, To-Do, Task; the menu is
  „Woche“ with „Zeitplan“ and „Wochenplan“; the category switch is „Blöcke sind Fokuszeit“.
- Changed: „Wartet auf“ / „Blockiert durch“ only inside one project or group (groups get „Wartet auf“ too); earlier
  links stay visible and can be let go.
- Changed: a crunch whose late work sits in an area no focus category takes says so and offers to link a category;
  „Mehr Zeit“ is never offered in a category that cannot help.
- Changed: Kalender appointments bring their colour, place and note; a date-only end is the last day.

## 2.5.0_1 (2026-12-17)

Termine aus dem Kalender (the hub's link 7, `docs/steps/family.md` › Termine aus dem Kalender).

- New: appointments from the Kalender arrive through the hub as read-only Termine in the week plan. They show on the
  time line, the week and the day, take the work time they overlap (with the way there and back) and say where they
  come from („↳ aus Kalender“, a link back). All-day appointments take no hours. They are never reported back.
- Changed: hub-client 0.2 comes from GitHub (dev constraint until v0.2.0 is tagged); guzzle 7.19.1 (security).

## 2.4.0_1 (2026-12-17)

Fixes from the persona review (`docs/steps/persona-review.md`, branch `feature/focus-and-family`, part 4).

- New: Einstellungen › „Zuletzt gelöscht“: open tasks deleted in the last 30 days with „Wiederherstellen“.
- New: a click on a card's text opens „Bearbeiten“.
- New: a pomodoro session's plan links „Lieber ohne 25-Minuten-Takt? Umstellen“ to the focus settings.
- Changed: a blocker shows the deadline it carries in „Demnächst fällig“ („damit „X“ weitergeht“); blocked or resting
  rows there offer no start.
- Changed: „Wartet auf …“ never lets a task sleep past its hard deadline.
- Changed: „Kleiner machen“ is „Kleiner einstufen“ and has „Rückgängig“; „Session beenden“ says what happened.
- Changed: an account without any block hears how to get suggestions; deadlines without work time say so instead of
  „Sessions fehlen“; a date on an Inbox card shows.
- Changed: the hub opens the app at /board; after the switch a new registration lands on the new board.
- Fixed: the „Konto löschen“ dialog lay under its backdrop (Tailwind 4); a hub account was asked for a password there;
  „Laravel“ in titles and texts; the open app switcher under the phone tab bar; „1 min mehr geplant“ and „Zeit um“ a
  minute early; an error toast with a ✓; deletion times in UTC; sorting an Inbox item wiped a date set on it before.

## 2.3.0_1 (2026-12-17)

Refactor leftovers from the reviews 3.6 and 4.5, dependency updates (branch `feature/focus-and-family`, part 3).

- New: a list with more than 40 loose tasks ends in „Alle zeigen (+ N)“ instead of a plain „+ N weitere“; „Weniger
  zeigen“ folds back (4.5 #7).
- New: on the desktop board every startable row shows its Start (quiet, in the row, not over the title), like on the
  phone (4.5 round 4, TESTBERICHT C192 — Niels' call, own commit).
- New: a brand-new account with no task and no block is not offered the evening reset on its first evening; the board
  and the tour come first (4.5 #14 — Niels' call, own commit).
- Fixed: the Werkbank top bar fits from 720 px to 1280 px (it scrolled sideways up to about 1100 px), the To-do session
  start button wraps in a narrow column (O17).
- Fixed: the list sheet's tabs fit a 390 px phone („Wichtig“ was cut to „Wicht…“), the phone head keeps the name on one
  line with the app switcher (4.5 #11).
- Dependencies: npm and composer updates within their version ranges; `npm audit` and `composer audit` clean.

## 2.2.0_1 (2026-12-17)

nothing-to-do in the app family (`docs/steps/family.md`, the hub's `docs/family.md`).

- New: „Mit nothing-to-do hub anmelden“ on the login and registration pages, only where a hub is set up. Accounts are
  matched only through the hub account, never by email; a hub login for an address that has an account here is refused.
- New: Einstellungen › „Konto“ with „Abmelden“ and, with a hub, connect / disconnect, „Passwort festlegen“ for accounts
  the hub created, what the links do and „Verknüpfungen im Hub verwalten“, and „Erneut senden“ when reports did not
  arrive. Logging out of a hub session lets the hub ask „Auch im Hub abmelden?“.
- New: the app switcher („Zum Hub“ and your other apps) in both layouts, only when connected.
- New for the hub: widgets „Fristen“, „Heute“ (tick off) and „Schnell erfassen“; deadlines and week-plan blocks are
  reported (with snapshots); homework from the Agenda arrives in the Inbox with „↳ aus Agenda“ on the card.
- Without a hub nothing of this shows; the app runs as before.

## 2.1.0_1 (2026-12-16)

Focus sessions without pomodoro, the session plan and reasons (`docs/steps/focus-flex.md`, branch `feature/focus-and-family`).

- New: Einstellungen › „Fokus-Sitzungen“: work sessions with the pomodoro rhythm (default, unchanged) or free. A free
  session has no break screens; its timer counts up (time worked) or down to the end of the work block or a length you
  pick on the focus screen („Wie lange?“, or „Offen“). Tap the timer to switch; past the end it shows the overtime.
- New: „Plan dieser Sitzung“ on the focus screen: the current task and what follows, with minutes (− / +), order,
  „Jetzt machen“, „Hinzufügen“ (search your lists or plan a new To-do), planned minutes against the time left.
  „Fertig“ follows the plan.
- New: taking a task out asks why (one tap, always skippable): Blockiert durch … (an open task or a new one; it is
  suggested first and carries the deadline), Wartet auf … (note, back in 1/3/7 days), Heute nicht, Zu gross (a first
  small piece), Nicht mehr nötig. „Rückgängig“ puts everything back. Board rows say „wartet auf …“ / „ruht bis …“.
- New: „Demnächst fällig“: the deadlines of the next 7 days, one tap from the focus screen and the board, with
  „In diese Sitzung“ / „Starten“.
- API and MCP: session plan, length, reasons, due soon and the two settings (`docs/api`).

## 2.0.0_4 (2026-12-10)

Fixes from the multi-day test (`TEST_NOTES.md`).

- Fixed: confirmations and notices stayed on screen. All of them now share one clock: 6 s, or 10 s with "Rückgängig"
  or after an error; it pauses on hover, focus and in a background tab.
- Fixed: a task could not be ticked off on the board without a session. The circle on a row is now a button; the toast
  offers "Rückgängig".
- Changed: phone pages give the content more room (title in the top bar, no explanation sentence, collapsible
  "Wichtig" band on the board). The task row is cleaned up: grip, circle and Start centred, even gaps to the edge.
- New: swipe on phone rows. Inbox: right = To-do, left = Task. To-dos and Tasks: left = Bearbeiten, right = Starten.
- New: optional targets when capturing: To-do, Task, Später, Erinnerung (with day chips). No target = Inbox as before.

## 2.0.0_3 (2026-12-02)

- New: the API documentation (`/docs/api`) is rebuilt in the look of the new app: a short guide to the first request, a Shortcut
  example for the inbox, and all 75 REST endpoints in one list with a filter and copy buttons (URL and curl per endpoint).
  A test keeps the list in step with the routes. The settings link to it.

## 2.0.0_2 (2026-12-01)

- Fixed: "Mitteilungen erlauben" failed silently. Both notification cards (new and old settings) now end in a plain German
  sentence with what to do for every cause: no push keys on the server, wrong keys, plain http, iPhone without the
  Home Screen app, blocked permission, closed prompt, service worker not ready, push service refused or hung, server did
  not save. A half-finished subscription is taken back; a subscription made with an older key is replaced.
- New: `php artisan app:push-doctor` checks the VAPID keys, https, `public/sw.js` and subscriptions (read-only, one
  `Fix:` line per problem); `--generate` prints a fresh key pair and the `.env` lines (writes nothing).

## 2.0.0_1 (2026-11-30)

The refactor release candidate: the app has a version number for the first time.

- New: version number in `config/app.php`, shown at the bottom of the settings.
- New: the landing page (`/`, `/dashboard`, after login) can lead everybody to `/board`; off until the switch
  (`APP_SWITCHED`, runbook D5).
- New: `php artisan app:reset-tour` shows the first-run tour once more to existing users at the switch.
- Changed: the Datenschutz page describes the new app (draft, legal review pending).

The rest of the refactor (Werkbank and Stapel layouts, pomodoro sessions, areas, week plan, evening row, note
cards, project stages, and the migration of all data) is described in `docs/REFACTOR_PLAN.md` and
`FUNCTIONS.md`. Everything before the refactor was not versioned.
