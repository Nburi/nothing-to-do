# Changelog

Notable changes per version. Format of the version number: `docs/VERSIONING.md`.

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
