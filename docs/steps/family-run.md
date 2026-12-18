# Hub family run: what nothing-to-do fixed (2026-12-17)

The hub ran all four apps together (R0, R1, R4 Lina 15 / Markus 44 „nur To-Dos und Termine“ / Dario 17, R2). Findings:
the hub's `docs/review/family-run.md`, sections 3 and 5. Fixed on `feature/persona-decisions` (PR #62), version 2.7.0_1.

| # | Finding | Fix |
|---|---|---|
| 1 | New accounts had `timezone_offset = 0`: Kalender appointments an hour early, „Zeitzone (+00:00)“ | The guest pages write the browser's zone into a `tz` cookie (`Intl.DateTimeFormat().resolvedOptions().timeZone`, not encrypted). A registration without the browser fields and an account the hub just created (Login event) take that zone, else `APP_DEFAULT_USER_TIMEZONE` (Europe/Zurich): its winter offset plus `timezone_auto_dst` when the zone changes over the year (`App\Support\TimezoneDefaults`). Existing accounts are not changed. |
| 2 | Three full-screen prompts after the first sign-in (intro, Feierabend, Akku) plus the week plan assistant; even before signing out | The evening offer (and its battery question) only for someone who has worked in a session or switched the time tools on; skipping the offer asks no battery question; „Nicht mehr anbieten“ turns it off for good (all weekday times empty, the settings bring it back). The introduction never opens over the settings (where „Abmelden“ is). The week plan's first run shows only on the week page and „Überspringen“ is for good (`users.week_first_run_dismissed_at`, additive); „Mit Hilfe einrichten“ brings it back. The tours stay, started only from the settings. |
| 3 | The hub showed no to-dos; „Heute“ only what is marked for today („0 offen“) | New checklist widget `open` „Offene To-Dos“ (Inbox, then To-Dos, tick off with undo, `PUT /api/hub/widgets/open/{id}/done`); „Heute“ has an empty state that points to it. Manifest checked against the SDK's schemas. |
| 4 | No deadline at capture; the deadlines card missed an item due in 8 days and had no way to all | The capture form has „Deadline“ (date) and „Art“ („Muss bis“ / „Wäre schön bis“); the card looks 14 days ahead (the app's „Demnächst fällig“ keeps 7) and links to `/board?due=1`, which opens „Demnächst fällig“. |
| 5 | „In den Eingang“, „Zum Hub“, „im Hub verwalten“ | „In die Inbox“, „Zum nothing-to-do hub“, „im nothing-to-do hub …“, the card is „Deadlines“, the sink label „Inbox“. `GlossaryTest` also reads the hub-client texts and the manifest. |
| 6 | Settings showed `php artisan app:push-doctor` | Plain sentences („Sag es bitte dem Betreiber der App.“); the command shows to admins only and goes to the log (at most hourly). |
| 7 | The current app in the switcher was marked only for screen readers | A visible „hier“ and the accent background. |
| 8 | „Mit nothing-to-do hub anmelden“ waited ~20 s without a sign | Spinner and „Verbinde mit dem nothing-to-do hub …“; after 4 s „Beim ersten Mal kann das bis zu 20 Sekunden dauern.“ |
| 9 | At 390 px the „+“ covered „Passwort wiederholen“ in the settings | The „+“ steps aside while a field is being typed in. |
| 10 | „database is locked“ | SQLite: `busy_timeout` 5000, `journal_mode` WAL, `transaction_mode` IMMEDIATE (`DB_BUSY_TIMEOUT`, `DB_JOURNAL_MODE`, `DB_TRANSACTION_MODE`). |
| 11 | Tests needed a hub checkout | hub-client 0.2.1 (3dcf7b0, untagged) ships `Protocol::schemas()`; the tests take it first. |

## Time zones and summer time (question 1)

A stored offset follows the summer hour only with `timezone_auto_dst = 1`: `User::utcOffsetMinutes()` then adds one hour
when Europe/Zurich has summer time (+1 in winter, +2 in summer, tested). With `timezone_auto_dst = 0` the offset is
fixed: such an account is an hour behind from the end of March to the end of October. That is what the old hub accounts
had (0 and no auto DST: two hours off in summer for Zurich).

Limits that stay (not changed, user data): auto DST uses the European dates (a zone in the US switches a few weeks
apart). A fix would store the IANA zone name (`users.timezone`, additive) and let `UserClock` use it; existing accounts
would keep offset and auto DST until they choose a zone. Not done without asking.

Correction (round 2, 2026-12-18): the column is decimal (4,2), not whole hours; only `TimezoneDefaults::forZone()`
rounded. Round 2 stores the IANA zone and keeps half hours (`docs/steps/timezones.md`).

Existing accounts with `0` and no auto DST (made by the hub before this fix) keep their values. The new app's settings
show the zone but have no field to change it (only the old app's settings at `/app/settings` do): a zone choice in the
new settings, or a one-off correction of those accounts, is open for Niels (user data: only with his yes).

## What another app has to change

- **Hub** (family example `protocol/examples/nothing-to-do.manifest.json`, also shipped by hub-client): the widget
  `open`, the capture fields `due` / `due_kind`, the words „Deadlines“, „In die Inbox“ and the sink label „Inbox“.
  nothing-to-do's tests no longer require the example to be equal; they check the shared ids, events and sinks.

## R2 (fs-fix-verifizierer, Sonnet, 2026-12-17)

Fixed and seen in the browser: the zone of a new account („Europe/Zurich“), only the introduction after the first
sign-in (no evening offer, no battery question, also not after closing it), no introduction over the settings and
„Abmelden“ reachable, the week plan's first run stays skipped after a reload and comes back with „Mit Hilfe
einrichten“, only „nothing-to-do hub“ and no „artisan“ in the settings, the „+“ steps aside on focus (390), the sign-in
button spins and says it can take 20 s. Not testable that night: the evening offer of an account with sessions (none
was due). No new errors. Note: with the hub down, the sign-in ends on the browser's own error page (the redirect goes to
the hub); not part of these fixes.
