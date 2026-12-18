# Round 2: time zones, 14 days, weekday or date, help centre, done in the hub, tap targets (2026-12-18)

Niels' answers to the open questions of the family run, version 2.8.0_1, branch `feature/timezones`
(stacked on `feature/persona-decisions`, PR #62).

## 1 and 2. Time zones ("Timezones: yes", "timezone settings: yes")

- `users.timezone` (new, nullable, additive) holds the IANA zone. `User::utcOffsetMinutes()` and `UserClock::timezone()`
  use it when it is set, so every time computation (day, week, appointments, deadlines, reminders, pushes) has the
  zone's own summer hour on its own dates, also outside Europe (New York switches two weeks before Zurich) and with
  half hours (Asia/Kolkata +5:30).
- `timezone_offset` and `timezone_auto_dst` stay for the old settings, the API and MCP. They are derived from the zone
  (winter offset, auto DST when the offset changes over the year). Setting an offset on its own (old settings, API,
  MCP) clears the zone: the person chose a fixed offset, that wins. Accounts without a zone behave exactly as before.
- New accounts store the browser's zone (`tz` cookie, now set on every page) or `APP_DEFAULT_USER_TIMEZONE`
  (Europe/Zurich), for registration and for accounts the hub creates at the first sign-in.
- Settings › „Zeitzone": the current zone with the local time and offset, „Wie dein Gerät: …" as one tap, every zone
  grouped by region (Europa, Amerika, Asien, …). Saved at once, with a loading state and an inline error.
- Old accounts at +00:00 without summer time are never changed silently. They see one card „Stimmt deine Zeitzone?"
  (account time vs device time) with „Auf Zurich (Europa) stellen" and „Passt so". Answered or dismissed
  (`users.timezone_checked_at`), it never comes back; choosing a zone in the settings counts as an answer. It never
  shows while the introduction still waits (first sign-in: only the introduction, 27f35e9), and it is a card, not a
  dialog: the full-screen dialogs (evening reset, week plan first run) cover it, so two never ask at once. Accounts
  whose device is on UTC itself are not asked.
- Found while building: appointments from the Kalender are stored in the person's wall time at delivery. After a
  zone change they would stay an hour off until the Kalender sends them again. They now move with the zone (same
  instant, new wall time; `AppointmentsSink::relocalise`). Termine the person typed are wall-clock times and stay.

DST check (tests in `TimezoneTest`): Europe switches on the last Sunday of March and of October at 01:00 UTC
(29.3.2026, 25.10.2026, 28.3.2027, 31.10.2027); New York on 14.3.2027 at 07:00 UTC; Sydney has summer in December.

## 3. 14 days („Hub Cards: yes, use 14 days")

`DueSoon::DAYS` is 14: the app's „Demnächst fällig", the API (`/api/due-soon`), MCP (`get_due_soon`) and the hub's
„Deadlines" card show the same two weeks.

## 4. Weekday or date („better with a week day, if it's in the next 7 days, else a date")

One rule in `DayLabel`: heute, morgen, the weekday up to six days on, after that the date with its weekday
(„Di 29.12."). Seven days on is the same weekday as today, so from there the date says which one.

- Cards and chips: „muss bis Sa", „wäre schön bis Di 29.12." (`TaskFace`, hub widget subtitles).
- Sentences and toasts: „Muss bis Samstag." (`DayLabel::for`, the capture toast, crunch, suggestions).
- Text the hub stores (the dated-item description) always carries the date: „Muss bis Sa 19.12.", it never goes stale.
- The capture chip keeps weekday and date („morgen, Fr 18.12.", „Sa 19.12."): it confirms what was understood
  before saving, so the date stays visible there. My call, easy to change.
- „am Samstag" in quick capture was already a „Muss bis" for the next Saturday (on a Saturday: in seven days); new JS
  cases pin it down next to „am 19.12.".

## 5. Help centre („help-center: yes update them")

The 17 articles live in the production database. Read on 2026-12-18 through the admin MCP tools. 9 articles carry
retired words (Fokus-Timer, Arbeitssession, Sitzung, Termin/Wunschtermin/Stichtag for deadlines, Pomodoro-Timer,
Todo-List); 8 already speak the glossary. The data migration
`2026_12_18_000002_update_help_articles_to_the_glossary` replaces phrase by phrase
(`database/data/help-glossary-2026-12-18.php`) and only while every shipped phrase of the article is still there, so
an admin's edit is never overwritten. It reports changed and skipped articles (log and console). `down()` puts the
shipped phrases back the same way. Twice is harmless.

Open for Niels: most articles still describe the old app (Dashboard, Projekte, Notfallmodus, Agenda, Vorbereiten,
Fortschritt, Listen-Konzepte, Module). The glossary pass does not make them right for the refactor; they need a
content rewrite before the release (or unpublishing what no longer exists).

## 6. Hub decisions

- „.done: yes": a finished task whose deadline went to the hub stays there with `done: true`, reopening sends
  `done: false`. The field comes with SDK 0.3; `HubShapes::sendsDone()` reads the installed SDK's dated-item schema,
  so with 0.2 (no `done`, `additionalProperties: false`) a finished task still goes as `deleted` and nothing breaks.
- „layout: yes" (44-px tap targets): a hit test at 390 px over board, week, week plan and settings (the point under
  the finger must belong to the target). The shell's own 44-px hit area (step 5.2) already covers almost everything.
  Fixed: the „nothing-to-do" name in the phone header (truncate clipped the hit area) and „Meins behalten" (the
  links below took 4 px). Left as it is, a question for Niels: the week's day strip at 390 px holds 9 targets
  (‹, seven days, ›); 9 × 44 px is 396 px, more than the screen. Measured: days 42 × 66, Sunday and ‹ 35 wide.
  Options: keep it (approved one-row header, TEST_NOTES 2), or move ‹ › next to the week range (one row more).

## 7. SDK 0.3 and back-channel logout („Black-Chanel logout: yes")

- `nothing-to-do/hub-client` `^0.2@dev` → `^0.3@dev` (0.3.x-dev 932167a, same VCS repository, nothing else changed).
- Migration `add_hub_logged_out_at_to_users_table` (nullable, additive). `vendor:publish --tag=hub-client-migrations`
  also copied the SDK's two older migrations again; they were already in (2026-12-16) and the copies are removed:
  their `down()` would drop `hub_sub` on a rollback.
- The SDK's route `POST /auth/hub/backchannel-logout` ends every web session of the person the hub signed out.
- Found with 62ca915: appended to the `web` group, `hub.session` ran after `auth`, logged the person out and let the
  request reach the page, which then had no user (a 500). nothing-to-do first placed it itself before `auth`; the
  hub's review found the same, and 932167a places it right after StartSession. nothing-to-do uses that again
  (`push_middleware` true, nothing in `bootstrap/app.php`). Tested: a page behind `web` + `auth` after a logout answers
  with the redirect to the sign-in page; a late retry (the hub's `signed_out_at` before the new session) leaves a
  session started after the sign-out alone. In the browser (62ca915 with the own placement): the next Livewire action
  and the next page load of a signed-out session land on the sign-in page.
- API and MCP tokens stay: they are the person's own connections (Kurzbefehle, Claude), not a browser on a shared
  computer. Sessions end per person (the hub always sends `sub`).
- The manifest announces `auth.backchannel_logout_uri`. After deploying, press „Aktualisieren" for nothing-to-do in
  the hub. `CACHE_STORE` must be shared by all processes (database, as now; never `array`); `HUB_URL` must equal the
  hub's `APP_URL`.
- `dated-item.done` is in the 0.3 schemas: a finished deadline is now an upsert with `done: true` (item 6).

## Reviews

- **R2 (Sonnet), 9 checks:** 8 ok, the zone card partly: a save cut off in the browser showed no error and an old
  „Gespeichert.“ stayed. Fixed (4ffa3cc): after 10 s without an answer „Nicht gespeichert …“ and the stored zone back;
  checked in the browser with the request aborted. Also fixed: the date twice in „Demnächst fällig“ after the first
  week, the header name 43.5 px. R2 ran in the browser where the Markus account was signed in and answered the hint
  there; the account was reset before the persona check.
- **Persona Markus (Opus, 390 px, UTC account, to-dos and Kalender appointments, password sign-in because the hub
  was not running):** goal reached. The card „Stimmt deine Zeitzone?“ explained the wrong „Frei bis 13:00“, one tap
  fixed it, Zahnarzt 14:00, Elternabend 18:30 and Physio 08:15 were right; „Demnächst fällig“ showed 14 days;
  „Geschenk für Lea am Samstag kaufen“ became a „Muss bis morgen“ with „am Samstag“ out of the title. Fixed
  (8aeed3c): the day headings read „Sonntag · 20.12.“ and „So 27.12.“; now always „<Wochentag> · <Datum>“.
  Seen, not changed (not part of this round): the „Demnächst fällig“ entry on the board does not look like a button;
  „0×“ under the week's days is unexplained; „Quick“ is unexplained; an appointment at the bottom of the day sits
  under the „+“; the week page's tab bar has no „Projekte“. The two gift entries were the seeded one plus his own.
- **Back-channel logout in the browser:** with `hub_logged_out_at` set while the settings page was open, the next
  Livewire action answered 302 and the browser landed on the sign-in page; a page load too.
