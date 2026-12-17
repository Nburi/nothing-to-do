# Step family · nothing-to-do in the app family (the nothing-to-do hub)

Built 2026-12-16/17 on `feature/focus-and-family`, right after focus-flex, while Niels was away. The contract is the
hub's `docs/family.md` (§2–10, checklist §10, row „nothing-to-do“), the manifest template
`protocol/examples/nothing-to-do.manifest.json`, the SDK `nothing-to-do/hub-client` **0.2** and its README. The old
branch `feature/hub-connection` (old `main`) was the template for Passport and the hub login side by side; nothing was
merged from it. Version `2.2.0_1`.

## SDK, not committed yet

The SDK 0.2 is not on GitHub yet. In this worktree it is installed from the local path:

```powershell
composer config repositories.hub-client path "C:/projects/01 projects/hub-client"
composer require nothing-to-do/hub-client:^0.2
```

`composer.json` and `composer.lock` stay **changed but uncommitted** here (orchestrator's rule): the orchestrator commits
the final requirement once the SDK is published. Everything else is committed. New packages: `nothing-to-do/hub-client`,
`laravel/socialite`, `league/oauth1-client`. `composer audit` reports advisories in 20 packages, none of them new ones
(laravel/framework, symfony/*, guzzle, livewire, …): see TODO.

## What was built

| Contract | Here |
|---|---|
| §2 alone | Without `HUB_*` nothing shows: no button, no switcher, no settings section, no word „Hub“ (`FamilyTest::test_without_a_hub_no_page_says_hub` on login, registration, board, settings). Every hub output hangs on `Hub::signInAvailable()` / the SDK. No request waits on the hub: reports go through the queue, the switcher uses the SDK's cache (2 s at most, never on login pages). `phpunit.xml` keeps `HUB_*` empty for every test. |
| §3.1 button | „Mit nothing-to-do hub anmelden“ under the login and the registration form (`auth/hub-sign-in.blade.php`), never bigger than the own button. The SDK texts are published to `lang/vendor/hub-client/{de,en}` and say „nothing-to-do hub“ (decision 7 of the contract). |
| §3.2 accounts | Only `hub_sub` (SDK 0.2; `HUB_LINK_BY_EMAIL` stays off: the password accounts are real users). A hub login whose address has an account here is refused with the SDK's text on the login page; a new one gets a random password and `hub_password_unset`. Test: the take-over attempt stays unlinked. |
| §3.3–3.5 settings | New card **Konto** first in Einstellungen (`Shell\AccountSettings`): signed in as …, **Abmelden** (the new app had no logout of its own), link to the profile page, and — only with a hub — the section „nothing-to-do hub“: connect / disconnect (SDK routes), „Lege zuerst ein Passwort fest …“ for hub-only accounts, **Passwort festlegen** without the old one (then `markPasswordSet`). On `/profile` a hub-only account sets its password without the old one and deletes with its email address; a reset password counts as own. Login of a hub-only account with a password fails with the same message as every wrong password. |
| §4 switcher | `shell/family-apps.blade.php`: „Zum Hub“ and the person's apps (`Hub::familyApps()`), the current one with `aria-current`, an accent dot, a popover on the desktop and a sheet on the phone, arrows and Escape. Werkbank: next to the name in the top bar and on top of the session rail; Stapel: in the board header and the session header; every other phone page in its header. Only with a hub, a connected person and a non-empty list. Registry action `apps` (requires a hub), A11 checks it with a faked hub list in both layouts and modes. |
| §5 logout | Password session → `/` as before. Hub session → `Hub::logoutUrl()` read **before** the session ends, then to the hub („Auch im Hub abmelden?“); hub away → the login page says „Du bist abgemeldet.“ |
| §6.1 widgets | `GET /api/hub/widgets/deadlines` (agenda: what binds in the next 7 days, overdue first, as „Demnächst fällig“), `GET …/today` (checklist: open To-dos plus everything due today or overdue; what was ticked off today stays, checked), `PUT …/today/{id}/done` (undo with `done:false`), `POST …/capture` (into the Inbox). Only the hub's per-user JWT (`RequireHubUserToken` in front of the SDK's `hub`, so the level-2 token can never act as "the first account"). Data match the protocol schemas (tests). |
| §6.2 emitters | `deadline` (own open task with hard or soft deadline, all day on the date that binds first, the description says which; deleted when done, deleted, moved to Later or dateless) and `block` (each week-plan occurrence of the next 14 days with times, the category's colour as hex, the buffers; changes go out at once, `hub:report-blocks` moves the window daily at 00:15). Whole state, growing revision, url back, snapshots at `/api/hub/resources/{deadline,block}`. **Loop protection:** a task with `hub_link_id` is never reported. Unchanged records are not sent again (fingerprint). |
| §6.2 sink `inbox` | `App\Hub\InboxSink`: a homework becomes an Inbox task under its link id (idempotent), title / notes / due (as the soft deadline) follow the source, `done:true` finishes it, `done:false` opens it, DELETE deletes softly. The thread (name, colours, url) is stored and the card says „↳ aus Agenda“ (link to the source). Needs the person's `hubuser` (no level-2 fallback). Wrong data → 422 (the hub shows the reason). |
| §6.3 explain | In the hub section when connected: what goes out (deadlines, blocks → calendar), what comes in (homework → Inbox), „Eingeschaltet wird das im Hub – nichts passiert ohne dich.“, **Verknüpfungen im Hub verwalten**. |
| §8 / K4 | `hub_reports` tracks every report (`HubDeliveryTracker` on the HTTP client's events and failed jobs, the Agenda's pattern). Refused or given-up reports, and pending ones older than 15 minutes (no worker), show in the hub section: „Nicht alles ist beim nothing-to-do hub angekommen.“ with **Erneut senden** (sends today's state again). |

## Data (prod)

Additive only: `users.hub_sub`, `users.hub_password_unset` (SDK migrations, re-runnable), `tasks.hub_link_id` +
`hub_source_*` (unique per user and link), new table `hub_reports`. Nothing renamed or dropped; rollback is each
migration's `down()`.

## Running it

- `.env` (never committed): the block the hub shows when it registers the app (`HUB_URL`, `HUB_APP_ID`, `HUB_CLIENT_ID`,
  `HUB_CLIENT_SECRET`, `HUB_API_TOKEN`, `HUB_APP_TOKEN`, `HUB_WEBHOOK_SECRET`). Without them the app runs alone.
- **Queue worker:** reports to the hub only leave with a worker: `php artisan queue:work` (and after every `.env` change
  `php artisan queue:restart`). On `QUEUE_CONNECTION=sync` a failed report is not retried (it shows as failed, K4).
- **Scheduler:** `hub:report-blocks` runs daily from `schedule:run` (cron as for the other commands).
- All five together locally: the hub's `docs/family.md` §9 (nothing-to-do on port 8201).

## Entscheide für Niels

| # | Decision | Rejected alternative (why) |
|---|---|---|
| F1 | **`today` = open To-dos + everything due today or overdue** (the new app has no „Heute“ list any more). | The old `is_today` flag (no longer set by the new app); the current session plan (empty most of the day). |
| F2 | **A deadline is reported once per task**, on the date that binds first; the description names both dates. | Two items for a task with a hard and a soft date (the calendar would show the task twice). |
| F3 | **Blocks: every occurrence of the next 14 days**, all categories (also fixed blocks like school), with the category colour in its Topografie hex. | Only pomodoro categories (the calendar should show the whole week plan); the theme's colour (the person's theme is not the hub's). |
| F4 | **Inbox tasks stay editable** (sort, size, area) — title, notes, due and done follow the source on every delivery. | Read-only tasks (the Inbox is meant to be sorted). |
| F5 | **New card „Konto“ with „Abmelden“** in the new settings; profile, password and deleting stay on `/profile` for now. | Waiting for a full account page in the new shell (the switch to the new app would leave nobody a way to log out). |
| F6 | `api/hub/*` is **not in the public API reference** (it is the hub's protocol, with the hub's tokens). | Listing it next to the token API (people could not call it anyway). |
| F7 | **Second step `appointments` not built** (calendar events as read-only appointments in the week plan). It needs a new kind of week-plan entry that counts against capacity; not in the manifest until it exists (contract 6.2). | Declaring it now (the hub would fail on it all the time). |

## Not done / open

- The end-to-end run with the real hub and the other three apps (contract §9, persona passes a–f) was not done here: the
  hub and the apps run on the orchestrator's ports. All hub calls are covered with faked hub answers and keys.
- `appointments` sink (second step), see F7.
- `composer.json` / `composer.lock` uncommitted (SDK not published yet).

## End-to-end run with the hub (2026-12-17)

Hub: worktree `family-87a28b` (branch `feature/family`) on 8190, nothing-to-do on 8101 (`family:register-local --only=nothing-to-do
--url=nothing-to-do=http://127.0.0.1:8101 --connect=user@hub.test --fresh`: the old registration pointed at 8201, where nothing ran),
the HUB_* block only in this worktree's `.env`, queue workers in both.

| Pass | Result |
|---|---|
| (a) register here (`e2e-a@focus-flex.test`), then Einstellungen → Konto → „Mit nothing-to-do hub verbinden“, in the hub as `admin@hub.test` „Mit nothing-to-do verbinden und anmelden“ (2026-12-17) | back on Einstellungen#konto with „Der nothing-to-do hub ist jetzt mit deinem Konto verbunden.“, the card says what goes where, „Trennen“ is offered, the switcher appears. The account keeps its password (`hub_password_unset` stays false), `hub_sub` is set. Abmelden asks nothing (signed in locally, §5 is only for a hub login); „Mit nothing-to-do hub anmelden“ then lands on the board in the same account (no second one). Screen: `docs/screens/family-04-pass-a-connected.png`. Seen on the way: after registering, a local run without `APP_SWITCHED` lands on the old `/app/onboarding` (the switch of step 5.4, not part of this step). |
| (b) „Mit nothing-to-do hub anmelden“ as `user@hub.test` | new account here (`hub_password_unset`), lands on the board; the switcher lists Agenda, Voci and nothing-to-do (current). |
| Reports | 1 `deadline` + 10 `block` reports went out, all `sent`; the hub recorded 11 inbound events. Delivery into a calendar could not be seen: for this person the hub offers no link deadline/block → Kalender (Kalender is not in the catalog, hub side). |
| Widgets | „Fristen“ shows the task with its date and „muss · Tasks“; „Heute“ answers („1 offen“ at size s). |
| (c) Abmelden after the hub login | the hub's „Abmelden“ page; „Im Hub angemeldet bleiben“ leads back to `http://127.0.0.1:8101/`. |
| (d) hub processes stopped | the board answers in 0.5 s, the switcher shows the last list, saving a task works, its report waits (`pending`, unreachable) and goes out (`sent`) about a minute after the hub is back. |
| Link „Hausaufgaben → Eingang“ | switched on in the hub; no homework arrived because the Agenda was not running. |

Found on the way (hub side, reported, no hub code changed):
- The hub as one `php artisan serve` process deadlocks a widget: the hub waits on this app, this app asks the hub for its keys
  (JWKS) and times out after 5 s, so the widget says „nothing-to-do ist gerade nicht erreichbar“. As §9 step 2 says: four hub
  processes behind `dev/hub-proxy.mjs`. Even then the very first widget call after a while takes ~4–5 s (keys fetched on demand)
  and the hub may show „nicht erreichbar“ once; a reload works.
- At widget size s the „Schnell erfassen“ field is not visible (hub UI); the endpoint itself is tested here.

Passes (e) and (f) of the hub contract need the other apps' sides and were not run here.

## Review

Code review of the whole diff by a subagent (security at the trust boundaries, account rules, emitters, multi-user
safety, standalone rule). Fixed in `FIX: hub review findings`:
- **Level 2 leak (serious):** without a client id the SDK's `Hub::reportsFor()` says yes for every user, so every
  account's deadlines and blocks would have gone to the hub's one owner. Now only people connected to the hub
  (`hub_sub`) are reported, on every level (`HubReporter::reportsFor`), and no event leaves without its person.
- Logout waited on an unreachable hub each time: after one miss it does not ask again for a minute.
- Revisions now grow strictly per record (two saves in one millisecond).
- The old MCP tool `reschedule_overdue_tasks` updates in bulk (no model events): it now reports the new dates.
- The sink checks the link id from the URL (format, at most 100 characters) and answers 422.
Checked clean: XSS (colours and urls validated, Blade escapes), open redirects, disconnect without a password, the
sink signature, JWT-only widgets, loop protection, no "first user" fallback, the standalone rule.

## Tests

`tests/Feature/Hub/FamilyTest.php` (19): standalone, button and settings with a hub, take-over refused, new hub account,
disconnect needs a password and „Passwort festlegen“, profile for hub-only accounts, logout (password / hub / hub away),
widgets (JWT only, schemas, tick off and undo, capture), deadline emitter (whole state, deleted, unchanged not resent,
loop protection), blocks and snapshots against the schemas, K4 refused + „Erneut senden“, inbox sink (idempotent,
thread, done, signature, 422, link id), level 2 never reports an unconnected person, manifest against the family example. `ActionParityTest` checks the switcher with a hub.
The schema checks read the hub repository next to this one (a family worktree first); without it they are skipped.
