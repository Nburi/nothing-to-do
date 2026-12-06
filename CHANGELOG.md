# Changelog

Notable changes per version. Format of the version number: `docs/VERSIONING.md`.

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
