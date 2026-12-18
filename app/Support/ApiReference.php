<?php

namespace App\Support;

/**
 * The reference behind the page /docs/api: every REST endpoint with a one-line summary,
 * its fields and, where it takes a body, an example. One place to write it, so the page
 * can list it, copy it and build the curl examples from it.
 *
 * Paths are relative to /api and use `{id}` for the record id. A test (ApiReferenceTest)
 * compares this list with the registered routes, so a new route without an entry here
 * (or an entry without a route) fails the suite instead of rotting silently.
 *
 * `/mcp` is deliberately not listed: it is one JSON-RPC endpoint with its own page (/docs/mcp).
 */
final class ApiReference
{
    /**
     * @return list<array{
     *     id: string,
     *     label: string,
     *     intro: string,
     *     endpoints: list<array{
     *         method: string,
     *         path: string,
     *         summary: string,
     *         params: list<array{name: string, type: string, required: bool, desc: string}>,
     *         body: ?array<string, mixed>,
     *         example_path: ?string,
     *         note: ?string,
     *     }>
     * }>
     */
    public static function groups(): array
    {
        return [
            [
                'id' => 'capture',
                'label' => 'Erfassen',
                'intro' => 'Etwas schnell in die Inbox legen, zum Beispiel aus einem Kurzbefehl.',
                'endpoints' => [
                    self::endpoint('POST', '/capture', 'Legt einen Gedanken in die Inbox.',
                        params: [self::field('text', 'Text, bis 500 Zeichen', true, 'Der Gedanke, so wie er ist.')],
                        body: ['text' => 'Kompass für Samstag einpacken'],
                        note: 'Läuft auch mit einem Erfassen-Token, das nichts anderes darf (Einstellungen → Kurzbefehl fürs Erfassen). Höchstens 30 pro Minute. Antwort 201 mit `id`, `title`, `list` und `message`.'),
                    self::endpoint('POST', '/arrival', 'Meldet die Ankunft zuhause und schickt eine Mitteilung an deine Geräte.',
                        note: 'Ein Token mit nur dieser Berechtigung erstellst du mit `php artisan app:arrival-token <E-Mail>`. 409, wenn auf keinem Gerät Mitteilungen erlaubt sind. Höchstens 6 pro Minute.'),
                ],
            ],
            [
                'id' => 'me',
                'label' => 'Account',
                'intro' => 'Dein Profil und die Einstellungen, die nicht zu einer Kategorie gehören.',
                'endpoints' => [
                    self::endpoint('GET', '/me', 'Name, E-Mail, Sprache, Abend-Erinnerungen, Zeitzone, Pomodoro-Rhythmus, lokale Uhrzeit und Board-Zähler.',
                        note: 'Die Zähler (`counts`) heissen inbox, todos, tasks und today. `nudge_times` gilt je Wochentag (1 = Montag), `null` heisst keine Erinnerung.'),
                    self::endpoint('PATCH', '/me', 'Ändert Einstellungen. Nur die mitgeschickten Felder ändern sich.',
                        params: [
                            self::field('locale', 'de | en', false, 'Sprache der App.'),
                            self::field('focus_pomodoro', 'true | false', false, 'Sessions mit Pomodoro-Rhythmus (Standard) oder frei, ohne feste Pausen. Gilt ab der nächsten Session.'),
                            self::field('focus_timer_up', 'true | false', false, 'Freie Sessions: der Timer zeigt die gearbeitete Zeit statt der Restzeit.'),
                            self::field('nudge_times', 'Objekt', false, 'Wochentag 1–7 → "HH:MM" oder null. Nur die genannten Tage ändern sich.'),
                            self::field('task_reset_time', 'HH:MM', false, 'Wann der Tag für die Task-Liste neu beginnt.'),
                            self::field('pomodoro_work', 'Zahl, Minuten', false, 'Länge einer Arbeitsphase.'),
                            self::field('pomodoro_short_break', 'Zahl, Minuten', false, 'Kurze Pause.'),
                            self::field('pomodoro_long_break', 'Zahl, Minuten', false, 'Lange Pause.'),
                            self::field('pomodoro_long_every', 'Zahl', false, 'Nach so vielen Sessions kommt die lange Pause.'),
                            self::field('pomodoro_autostart', 'true | false', false, 'Nächste Phase startet von selbst.'),
                            self::field('notify_event_start', 'true | false', false, 'Mitteilung beim Start eines Termins.'),
                            self::field('notify_event_upcoming', 'true | false', false, 'Mitteilung 5 Minuten vor einem Termin.'),
                            self::field('notify_pomo_start', 'true | false', false, 'Mitteilung beim Start einer Session.'),
                            self::field('notify_break_start', 'true | false', false, 'Mitteilung beim Start einer Pause.'),
                            self::field('timezone_offset', 'Zahl, −12 bis 14', false, 'Stunden zu UTC.'),
                            self::field('timezone_auto_dst', 'true | false', false, 'Sommerzeit automatisch.'),
                        ],
                        body: ['locale' => 'de', 'nudge_times' => ['1' => '19:30', '7' => null]]),
                ],
            ],
            [
                'id' => 'tasks',
                'label' => 'Tasks',
                'intro' => 'Jede Karte auf dem Board: Inbox, To-dos, Tasks und Später.',
                'endpoints' => [
                    self::endpoint('GET', '/tasks', 'Listet offene Tasks in der Reihenfolge des Boards.',
                        params: [
                            self::field('list', 'inbox | todos | tasks | later', false, 'Nur diese Liste.'),
                            self::field('today', '0 | 1', false, 'Nur, was für heute fokussiert ist.'),
                            self::field('completed', '0 | 1', false, 'Erledigte mitliefern.'),
                            self::field('size', 'quick | short | long | block', false, 'Nur diese Grösse.'),
                            self::field('area_id', 'Zahl', false, 'Nur dieser Bereich.'),
                            self::field('project_id', 'Zahl', false, 'Nur die Schritte dieses Projekts.'),
                            self::field('stage_id', 'Zahl', false, 'Nur diese Etappe.'),
                            self::field('group_id', 'Zahl', false, 'Nur diese Gruppe.'),
                        ],
                        examplePath: '/tasks?today=1'),
                    self::endpoint('POST', '/tasks', 'Legt einen Task an.',
                        params: self::taskFields(creating: true),
                        body: ['title' => 'Vokabeln lernen', 'list' => 'todos', 'soft_deadline' => '2026-12-11'],
                        note: '`deadline` und `due_date` gehen weiter und meinen dieselben Daten wie `hard_deadline` und `soft_deadline`.'),
                    self::endpoint('GET', '/tasks/{id}', 'Ein Task. Ist er aufgeteilt, mit seinen Teilen (`sessions`).'),
                    self::endpoint('PATCH', '/tasks/{id}', 'Ändert einen Task. Ein einziger Aufruf für jede Karten-Aktion.',
                        params: [
                            ...self::taskFields(creating: false),
                            self::field('is_completed', 'true | false', false, 'Abhaken oder wieder öffnen.'),
                            self::field('is_today', 'true | false', false, 'Heute fokussieren (nur To-dos und Tasks).'),
                        ],
                        body: ['is_completed' => true],
                        note: 'Ein Feld wegzulassen leert es nicht. Zum Leeren schickst du `null`, wo das Feld leer sein darf (zum Beispiel eine Frist).'),
                    self::endpoint('DELETE', '/tasks/{id}', 'Löscht den Task endgültig, mit allen Teilen und Tagesplänen.',
                        note: 'In der App bleibt ein gelöschter Task 30 Tage zurückholbar, über die API nicht. Antwort 204.'),
                    self::endpoint('POST', '/tasks/reorder', 'Sortiert eine Zone der alten Ansicht (Drag and drop).',
                        params: [
                            self::field('list', 'inbox | todos | tasks', true, 'Zielliste.'),
                            self::field('today', 'true | false', false, 'Die Heute-Zone dieser Liste.'),
                            self::field('ids', 'Liste von Zahlen', true, 'Alle IDs der Zone in der neuen Reihenfolge.'),
                        ],
                        note: 'Das neue Board sortiert mit `POST /board/order`.'),
                    self::endpoint('POST', '/board/order', 'Setzt die Reihenfolge auf dem Board. Tasks, Projekte und Gruppen teilen sich eine Ordnung.',
                        params: [self::field('refs', 'Liste, 1–200 Einträge', true, 'Einträge wie "task:12", "project:3" oder "group:4" in der neuen Reihenfolge.')],
                        body: ['refs' => ['task:12', 'project:3', 'task:7']],
                        note: 'Die Einträge tauschen nur die Plätze, die sie schon hatten. Alles andere bleibt, wo es ist. Fremde, unbekannte und erledigte Einträge werden übersprungen.'),
                    self::endpoint('POST', '/board/top', 'Holt einen Eintrag ganz nach oben.',
                        params: [self::field('ref', 'Text', true, '"task:12", "project:3" oder "group:4".')],
                        body: ['ref' => 'task:12']),
                    self::endpoint('PUT', '/tasks/{id}/split', 'Teilt eine lange Aufgabe auf mehrere Tage auf.',
                        params: [
                            self::field('dates', 'Liste von YYYY-MM-DD', false, 'Die Tage, heute bis heute + 13.'),
                            self::field('parts', 'Zahl', false, 'Statt der Tage: die Anzahl Teile, die App schlägt die Tage vor.'),
                            self::field('total_minutes', 'Zahl', false, 'Noch zu planende Arbeit, gleichmässig auf die offenen Teile verteilt.'),
                        ],
                        body: ['dates' => ['2026-12-03', '2026-12-04'], 'total_minutes' => 120],
                        note: 'Pro Tag höchstens ein Teil, mindestens zwei Teile. Erledigte Teile bleiben unangetastet. Nur mit eingeschaltetem Planer, sonst 422.'),
                    self::endpoint('DELETE', '/tasks/{id}/split', 'Hebt die Aufteilung auf. Der Task kehrt in „Nicht eingeplant“ zurück.'),
                    self::endpoint('PATCH', '/task-sessions/{id}', 'Hakt einen Teil eines aufgeteilten Tasks ab oder öffnet ihn wieder.',
                        params: [self::field('done', 'true | false', true, 'Teil erledigt.')],
                        body: ['done' => true],
                        note: 'Der letzte Teil erledigt den Task nicht von selbst.'),
                ],
            ],
            [
                'id' => 'planning',
                'label' => 'Vorschlag, Session und Auslastung',
                'intro' => 'Was jetzt dran ist, die laufende Session und wie voll die nächsten Tage sind.',
                'endpoints' => [
                    self::endpoint('GET', '/suggestion', 'Der eine Vorschlag für jetzt, mit `start_with` und `why`.',
                        note: 'Nur innerhalb eines Pomodoro-Blocks. Sonst kommt `status: outside_blocks` und `next_block_at`.'),
                    self::endpoint('POST', '/suggestion/another', 'Zeigt den nächsten Vorschlag.'),
                    self::endpoint('PUT', '/evening/battery', 'Stellt den Akku für heute Abend ein.',
                        params: [self::field('battery', 'low | okay | good | null', true, '`null` heisst übersprungen. Das Feld muss mitgeschickt werden.')],
                        body: ['battery' => 'okay']),
                    self::endpoint('GET', '/session', 'Die laufende Session, auf jedem Gerät dieselbe, mit ihrem Plan.',
                        note: '`mode` pomodoro: 25 Minuten Arbeit, 5 Minuten Pause, nach jeder vierten 15. `mode` free (Einstellung `focus_pomodoro: false`): keine Pausen, `worked_seconds` und `seconds_to_end` (negativ = über der Zeit, `null` = offen).'),
                    self::endpoint('POST', '/session/{action}', 'Steuert die Session. `action` ist start, done, pause, resume oder stop.',
                        params: [self::field('task_id', 'Zahl', false, 'Bei `start`: der Task (ohne: der übernommene). Bei `done`: Pflicht, der laufende Task.')],
                        body: ['task_id' => 42],
                        examplePath: '/session/start',
                        note: '`done` hakt den Task ab und startet den nächsten Vorschlag in derselben Session, wenn noch mindestens 5 Minuten übrig sind.'),
                    // Step focus-flex: the plan of the running session, its length, reasons, "Demnächst fällig".
                    self::endpoint('POST', '/session/plan', 'Plant einen Task in die laufende Session ein.',
                        params: [
                            self::field('task_id', 'Zahl', true, 'Ein offener Task.'),
                            self::field('minutes', 'Zahl', false, 'Minuten für ihn in dieser Session (5–480). Ohne: seine Grösse.'),
                            self::field('position', 'Zahl', false, 'Platz unter dem, was nach dem laufenden Task kommt (0 = gleich danach). Ohne: am Ende.'),
                        ],
                        body: ['task_id' => 42, 'minutes' => 20],
                        note: '409, wenn keine Session läuft. Die Antwort ist die Session mit `plan`.'),
                    self::endpoint('PATCH', '/session/plan/{id}', 'Ändert Minuten oder Platz eines geplanten Tasks (auch des laufenden).',
                        params: [
                            self::field('minutes', 'Zahl', false, '5–480.'),
                            self::field('position', 'Zahl', false, 'Neuer Platz unter dem, was folgt.'),
                        ],
                        body: ['minutes' => 30],
                        examplePath: '/session/plan/42'),
                    self::endpoint('POST', '/session/plan/{id}/remove', 'Nimmt einen Task aus der Session, mit oder ohne Grund.',
                        params: [
                            self::field('reason', 'blocked | waiting | not_today | too_big | not_needed', false, 'Ohne: einfach raus (kommt in dieser Session nicht zurück).'),
                            self::field('blocker_id', 'Zahl', false, 'Bei `blocked`: der offene Task, auf den er wartet.'),
                            self::field('title', 'Text', false, 'Bei `blocked`: ein neues To-do als Blocker. Bei `too_big`: das erste kleine Stück.'),
                            self::field('note', 'Text', false, 'Bei `waiting`: auf wen oder was (bis 120 Zeichen).'),
                            self::field('days', '1 | 3 | 7', false, 'Bei `waiting`: Pflicht, wann er wieder vorgeschlagen wird.'),
                        ],
                        body: ['reason' => 'blocked', 'title' => 'Folien von Lea holen'],
                        examplePath: '/session/plan/42/remove',
                        note: 'Ein neuer Blocker oder ein erstes Stück nimmt den frei gewordenen Platz ein. `taken` in der Antwort beschreibt, was sich geändert hat. Zwei Tasks können nie aufeinander warten (422).'),
                    self::endpoint('POST', '/session/plan/{id}/now', 'Macht einen geplanten Task jetzt; der laufende kommt oben in den Plan.',
                        examplePath: '/session/plan/42/now'),
                    self::endpoint('PUT', '/session/length', 'Länge einer freien Session (ohne Pomodoro) in Minuten, oder `null` für offen.',
                        params: [self::field('minutes', 'Zahl | null', true, '5–600. `null`: der Timer zählt hoch, ohne Ende.')],
                        body: ['minutes' => 60],
                        note: '422 in einer Pomodoro-Session. Eine längere Session plant den Rest der Zeit dazu.'),
                    self::endpoint('GET', '/due-soon', 'Demnächst fällig: offene Tasks mit Frist in den nächsten 14 Tagen, Überfälliges zuerst.'),
                    self::endpoint('POST', '/tasks/{id}/set-aside', 'Legt einen Task mit Grund beiseite, auch ausserhalb einer Session.',
                        params: [
                            self::field('reason', 'blocked | waiting | not_today | too_big | not_needed', true, 'Wie bei `/session/plan/{id}/remove`.'),
                            self::field('blocker_id', 'Zahl', false, 'Bei `blocked`.'),
                            self::field('title', 'Text', false, 'Bei `blocked` oder `too_big`.'),
                            self::field('note', 'Text', false, 'Bei `waiting`.'),
                            self::field('days', '1 | 3 | 7', false, 'Bei `waiting`.'),
                        ],
                        body: ['reason' => 'not_today'],
                        examplePath: '/tasks/42/set-aside'),
                    self::endpoint('DELETE', '/tasks/{id}/set-aside', 'Holt einen Task zurück: wartet auf nichts mehr und ruht nicht mehr.',
                        examplePath: '/tasks/42/set-aside'),
                    self::endpoint('GET', '/forecast', 'Auslastung pro Tag: Kapazität in Sessions, geplante Minuten, überlastet oder nicht, und was zu spät würde.',
                        note: 'Dazu, welche weichen Termine zuerst rutschen sollen.'),
                    self::endpoint('POST', '/tasks/{id}/drop', 'Legt den Task in „Später“. Es wird nichts gelöscht.'),
                    self::endpoint('POST', '/tasks/{id}/shrink', 'Macht den Task eine Grösse kleiner.'),
                    self::endpoint('POST', '/tasks/{id}/move', 'Schiebt eine Frist, wie „Verschieben“ auf dem Crunch-Screen.',
                        params: [self::field('date', 'YYYY-MM-DD', false, 'Die neue harte Frist, sie muss nach der bisherigen liegen. Ohne `date` rutscht die weiche Frist eine Woche weiter.')],
                        body: ['date' => '2026-12-18'],
                        note: '422, wenn der Task keine Frist dieser Art hat.'),
                    self::endpoint('POST', '/forecast/more-time', 'Legt einen einmaligen Block an („Mehr Zeit“), in den nächsten 14 Tagen.',
                        params: [
                            self::field('date', 'YYYY-MM-DD', true, 'Der Tag.'),
                            self::field('start_time', 'HH:MM', true, 'Beginn.'),
                            self::field('end_time', 'HH:MM', true, 'Ende.'),
                            self::field('category_id', 'Zahl', true, 'Eine Kategorie mit Pomodoro.'),
                        ],
                        body: ['date' => '2026-12-05', 'start_time' => '18:00', 'end_time' => '19:00', 'category_id' => 3],
                        note: 'Rückgängig mit `DELETE /schedule-events/{id}`.'),
                ],
            ],
            [
                'id' => 'areas',
                'label' => 'Bereiche',
                'intro' => 'Namen, die du für Tasks wählst. Welche Bereiche eine Kategorie vorschlägt, setzt `area_ids` bei `PATCH /event-categories/{id}`.',
                'endpoints' => [
                    self::endpoint('GET', '/areas', 'Listet deine Bereiche.'),
                    self::endpoint('POST', '/areas', 'Legt einen Bereich an.',
                        params: [
                            self::field('name', 'Text, bis 60 Zeichen', true, 'Name.'),
                            self::field('color', 'contour | overprint | forest | signal | ink', false, 'Farbe.'),
                        ],
                        body: ['name' => 'Schule', 'color' => 'forest']),
                    self::endpoint('PATCH', '/areas/{id}', 'Benennt einen Bereich um oder färbt ihn um.',
                        params: [
                            self::field('name', 'Text, bis 60 Zeichen', false, 'Name.'),
                            self::field('color', 'contour | overprint | forest | signal | ink', false, 'Farbe.'),
                        ],
                        body: ['name' => 'Uni']),
                    self::endpoint('DELETE', '/areas/{id}', 'Löscht einen Bereich. Kein Task geht dabei verloren.',
                        note: 'Nur die Verknüpfung zu den Tasks fällt weg.'),
                ],
            ],
            [
                'id' => 'projects',
                'label' => 'Projekte',
                'intro' => 'Ein Projekt hat Etappen und Schritte. Jeder Schritt ist ein normaler Task.',
                'endpoints' => [
                    self::endpoint('GET', '/projects', 'Listet Projekte mit aktueller Etappe, Fortschritt und den nächsten zwei Schritten.',
                        note: 'Dasselbe, was das Board zeigt: `current_stage`, `progress`, `next_steps` und `more`.'),
                    self::endpoint('POST', '/projects', 'Legt ein Projekt an.',
                        params: [self::field('name', 'Text, bis 120 Zeichen', true, 'Name.')],
                        body: ['name' => 'Umzug']),
                    self::endpoint('GET', '/projects/{id}', 'Ein Projekt mit allen Etappen, allen Schritten (offen und erledigt) und den Notizen.'),
                    self::endpoint('PATCH', '/projects/{id}', 'Benennt ein Projekt um.',
                        params: [self::field('name', 'Text, bis 120 Zeichen', true, 'Name.')],
                        body: ['name' => 'Umzug im Frühling']),
                    self::endpoint('DELETE', '/projects/{id}', 'Löscht ein Projekt. Jeder Schritt bleibt als normaler Task auf dem Board.',
                        note: 'Etappen und Notizkarten gehen mit.'),
                    self::endpoint('POST', '/projects/{id}/stages', 'Legt eine Etappe an, am Ende der Roadmap.',
                        params: [
                            self::field('name', 'Text, bis 120 Zeichen', true, 'Name.'),
                            self::field('target_date', 'YYYY-MM-DD', false, 'Zieldatum.'),
                        ],
                        body: ['name' => 'Kisten packen', 'target_date' => '2026-12-20']),
                    self::endpoint('PATCH', '/stages/{id}', 'Ändert eine Etappe oder verschiebt sie in der Roadmap.',
                        params: [
                            self::field('name', 'Text, bis 120 Zeichen', false, 'Name.'),
                            self::field('target_date', 'YYYY-MM-DD | null', false, 'Zieldatum.'),
                            self::field('position', 'Zahl ab 0', false, 'Neue Stelle in der Roadmap.'),
                        ],
                        body: ['position' => 0],
                        note: 'Ein „wartet auf“, das der Umzug widerlegen würde, wird gelöst (`move.cleared_waits_on`).'),
                    self::endpoint('DELETE', '/stages/{id}', 'Löscht eine Etappe. Ihre Schritte bleiben im Projekt, ohne Etappe.',
                        note: 'Ihre Notizen gehen zurück nach „Lose“.'),
                    self::endpoint('POST', '/projects/{id}/steps', 'Legt einen Schritt an.',
                        params: [
                            self::field('title', 'Text, bis 500 Zeichen', true, 'Titel.'),
                            self::field('stage_id', 'Zahl | null', false, 'Etappe.'),
                            self::field('list', 'todos | tasks', false, 'Liste, Standard `tasks`.'),
                        ],
                        body: ['title' => 'Kartons besorgen'],
                        note: 'Grösse, Fristen und Bereich setzt `PATCH /tasks/{id}`.'),
                    self::endpoint('PUT', '/tasks/{id}/place', 'Setzt einen offenen Schritt an einen Ort: in eine Etappe, an eine Stelle.',
                        params: [
                            self::field('stage_id', 'Zahl | null', false, '`null` heisst keine Etappe.'),
                            self::field('index', 'Zahl ab 0', false, 'Stelle in der Etappe, Standard ans Ende.'),
                        ],
                        body: ['stage_id' => 5, 'index' => 0],
                        note: 'Umsortieren und Verschieben sind derselbe Aufruf. Derselbe Ort noch einmal ändert nichts (`move.changed` ist false).'),
                    self::endpoint('PUT', '/tasks/{id}/waits-on', 'Legt fest, worauf ein Schritt wartet.',
                        params: [self::field('waits_on_id', 'Zahl | null', true, 'Der Schritt desselben Projekts. `null` löst es.')],
                        body: ['waits_on_id' => 41],
                        note: 'Zwei Schritte, die aufeinander warten würden, gibt es nicht (422).'),
                    self::endpoint('PUT', '/tasks/{id}/bundle', 'Holt einen Task vom Board in ein Projekt oder eine Gruppe, oder wieder heraus.',
                        params: [
                            self::field('project_id', 'Zahl | null', false, 'Das Projekt.'),
                            self::field('stage_id', 'Zahl | null', false, 'Die Etappe im Projekt.'),
                            self::field('group_id', 'Zahl | null', false, 'Die Gruppe.'),
                        ],
                        body: ['project_id' => 3],
                        note: '`{"project_id": null}` nimmt den Task wieder heraus. Hinein darf nur ein offener, loser Task ohne Wiederholung. Eine Gruppe nimmt nur Tasks ihrer Liste (sonst 422). Für den Umzug in ein anderes Projekt erst herausnehmen.'),
                ],
            ],
            [
                'id' => 'groups',
                'label' => 'Gruppen und Notizen',
                'intro' => 'Eine Gruppe ist ein kleines Bündel Schritte in einer Liste. Notizkarten gehören zu einem Projekt oder einer Gruppe.',
                'endpoints' => [
                    self::endpoint('GET', '/task-groups', 'Listet Gruppen.'),
                    self::endpoint('POST', '/task-groups', 'Legt eine Gruppe an, auf Wunsch gleich mit Schritten.',
                        params: [
                            self::field('name', 'Text, bis 120 Zeichen', true, 'Name.'),
                            self::field('list', 'todos | tasks', false, 'Liste der Gruppe.'),
                            self::field('steps', 'Liste von Titeln, bis 50', false, 'Schritte, die gleich mit entstehen.'),
                        ],
                        body: ['name' => 'Einkäufe', 'list' => 'todos', 'steps' => ['Brot', 'Milch']]),
                    self::endpoint('GET', '/task-groups/{id}', 'Eine Gruppe mit ihren Schritten und Notizen.'),
                    self::endpoint('PATCH', '/task-groups/{id}', 'Benennt eine Gruppe um.',
                        params: [self::field('name', 'Text, bis 120 Zeichen', true, 'Name.')],
                        body: ['name' => 'Wocheneinkauf']),
                    self::endpoint('DELETE', '/task-groups/{id}', 'Löst die Gruppe auf. Ihre Tasks bleiben als normale Tasks auf dem Board.',
                        note: 'Die Notizkarten gehen mit.'),
                    self::endpoint('POST', '/task-groups/{id}/steps', 'Legt einen Schritt in der Gruppe an.',
                        params: [self::field('title', 'Text, bis 500 Zeichen', true, 'Titel.')],
                        body: ['title' => 'Eier']),
                    self::endpoint('POST', '/projects/{id}/notes', 'Legt eine Notizkarte in einem Projekt an.',
                        params: [
                            self::field('body', 'Markdown, bis 10000 Zeichen', true, 'Text. `#tags` werden zu geteilten Tags (`tags` in der Antwort).'),
                            self::field('stage_id', 'Zahl | null', false, 'Etappe. Ohne liegt die Karte in „Lose“.'),
                        ],
                        body: ['body' => 'Umzugsfirma anfragen #umzug']),
                    self::endpoint('POST', '/task-groups/{id}/notes', 'Legt eine Notizkarte in einer Gruppe an.',
                        params: [self::field('body', 'Markdown, bis 10000 Zeichen', true, 'Text.')],
                        body: ['body' => 'Nur Bio kaufen']),
                    self::endpoint('PATCH', '/notes/{id}', 'Ändert eine Notizkarte.',
                        params: [
                            self::field('body', 'Markdown, bis 10000 Zeichen', false, 'Text.'),
                            self::field('stage_id', 'Zahl | null', false, 'Etappe (nur bei Projekt-Notizen).'),
                        ],
                        body: ['body' => 'Umzugsfirma angefragt']),
                    self::endpoint('DELETE', '/notes/{id}', 'Löscht eine Notizkarte.'),
                ],
            ],
            [
                'id' => 'reminders',
                'label' => 'Erinnerungen',
                'intro' => '„Nicht vergessen“: eine kurze Notiz für einen bestimmten Tag, bewusst keine Aufgabe.',
                'endpoints' => [
                    self::endpoint('GET', '/reminders', 'Alle Erinnerungen ab heute, früheste zuerst.',
                        params: [self::field('done', '0 | 1', false, '`0` lässt bereits Abgehakte weg.')]),
                    self::endpoint('POST', '/reminders', 'Legt eine Erinnerung an.',
                        params: [
                            self::field('title', 'Text, bis 120 Zeichen', true, 'Woran du denken willst.'),
                            self::field('remind_on', 'YYYY-MM-DD', true, 'Heute bis in einem Jahr.'),
                            self::field('notify_evening_before', 'true | false', false, 'Mitteilung am Vorabend, Standard `true`.'),
                            self::field('notify_on_day', 'true | false', false, 'Mitteilung am Tag selbst, Standard `true`.'),
                        ],
                        body: ['title' => 'Turnschuhe mitnehmen', 'remind_on' => '2026-12-10'],
                        note: 'Mitteilungen gehen nur an Geräte, die sie erlaubt haben. Höchstens 100 kommende Erinnerungen.'),
                    self::endpoint('GET', '/reminders/{id}', 'Eine Erinnerung.'),
                    self::endpoint('PATCH', '/reminders/{id}', 'Ändert eine Erinnerung oder setzt „Hab ich“.',
                        params: [
                            self::field('title', 'Text, bis 120 Zeichen', false, 'Woran du denken willst.'),
                            self::field('remind_on', 'YYYY-MM-DD', false, 'Ein neuer Tag öffnet die Erinnerung wieder.'),
                            self::field('acknowledged', 'true | false', false, '`true` ist „Hab ich“ (danach kommt keine Mitteilung mehr), `false` öffnet wieder.'),
                            self::field('notify_evening_before', 'true | false', false, 'Mitteilung am Vorabend.'),
                            self::field('notify_on_day', 'true | false', false, 'Mitteilung am Tag selbst.'),
                        ],
                        body: ['acknowledged' => true]),
                    self::endpoint('DELETE', '/reminders/{id}', 'Löscht eine Erinnerung.'),
                ],
            ],
            [
                'id' => 'schedule',
                'label' => 'Zeitplan',
                'intro' => 'Termine, Kategorie-Blöcke und der Pomodoro-Fokus-Timer.',
                'endpoints' => [
                    self::endpoint('GET', '/schedule-events', 'Listet Termine und Blöcke eines Tages oder einer Spanne.',
                        params: [
                            self::field('date', 'YYYY-MM-DD', false, 'Ein Tag.'),
                            self::field('start', 'YYYY-MM-DD', false, 'Beginn einer Spanne.'),
                            self::field('end', 'YYYY-MM-DD', false, 'Ende der Spanne, nicht vor `start`.'),
                        ],
                        examplePath: '/schedule-events?date=2026-12-03',
                        note: 'Ohne Parameter: heute. Wiederkehrende Serien entstehen für das Fenster automatisch.'),
                    self::endpoint('GET', '/schedule-events/{id}', 'Ein Termin oder Block.'),
                    self::endpoint('POST', '/schedule-events', 'Legt einen Termin oder einen Kategorie-Block an.',
                        params: [
                            self::field('kind', 'appointment | category', true, 'Termin oder Kategorie-Block.'),
                            self::field('date', 'YYYY-MM-DD', true, 'Der Tag.'),
                            self::field('start_time', 'HH:MM', true, 'Beginn.'),
                            self::field('end_time', 'HH:MM', true, 'Ende, nach dem Beginn.'),
                            self::field('title', 'Text, bis 255 Zeichen', false, 'Pflicht bei `appointment`.'),
                            self::field('color', 'contour | overprint | forest | signal | ink', false, 'Pflicht bei `appointment`.'),
                            self::field('category_id', 'Zahl', false, 'Pflicht bei `category`.'),
                            self::field('recurring', 'true | false', false, 'Wiederkehrend.'),
                            self::field('days', 'Liste 1–7', false, 'Wochentage bei `recurring`, 1 = Montag.'),
                            self::field('buffer_before', 'Zahl, 0–240', false, 'Minuten Puffer davor.'),
                            self::field('buffer_after', 'Zahl, 0–240', false, 'Minuten Puffer danach.'),
                            self::field('linked_task_ids', 'Liste von Zahlen', false, 'Tasks, die an genau dieses Vorkommen gebunden sind. Nicht bei einer Serie.'),
                            self::field('save_as_template', 'true | false', false, 'Bei `appointment`: als Vorlage merken.'),
                        ],
                        body: ['kind' => 'appointment', 'title' => 'Pause', 'color' => 'contour', 'date' => '2026-12-03', 'start_time' => '14:00', 'end_time' => '14:15']),
                    self::endpoint('PATCH', '/schedule-events/{id}', 'Ändert einen Termin. Deckt auch Verschieben und Grösse ändern ab.',
                        params: [
                            self::field('title', 'Text, bis 255 Zeichen', false, 'Titel.'),
                            self::field('color', 'contour | overprint | forest | signal | ink', false, 'Farbe.'),
                            self::field('category_id', 'Zahl | null', false, 'Wechselt zu einem Kategorie-Block oder zurück.'),
                            self::field('date', 'YYYY-MM-DD', false, 'Neuer Tag.'),
                            self::field('start_time', 'HH:MM', false, 'Neuer Beginn.'),
                            self::field('end_time', 'HH:MM', false, 'Neues Ende.'),
                            self::field('buffer_before', 'Zahl, 0–240', false, 'Minuten Puffer davor.'),
                            self::field('buffer_after', 'Zahl, 0–240', false, 'Minuten Puffer danach.'),
                            self::field('linked_task_ids', 'Liste von Zahlen', false, 'Geordnete Liste, die Reihenfolge ist die Vorschlags-Reihenfolge im Fokus-Timer. `[]` löst alle.'),
                        ],
                        body: ['start_time' => '14:30', 'end_time' => '14:45'],
                        note: 'Ein wiederkehrendes Vorkommen auf einen anderen Tag zu schieben löst es aus der Serie und hinterlässt einen Tombstone, damit es nicht neu entsteht.'),
                    self::endpoint('DELETE', '/schedule-events/{id}', 'Löscht einen Einzeltermin oder sagt ein Serien-Vorkommen ab.',
                        note: 'Bei einer Serie fällt nur dieses eine Vorkommen weg.'),
                    self::endpoint('GET', '/schedule-events/focus', 'Der Fokus von jetzt: Block, Phase und Vorschlag.',
                        note: '`focus_session` ist der aktive oder bald startende Pomodoro-Block (oder `null`). `phase` nennt Arbeit oder Pause und die Restsekunden. `suggestion` sagt, was jetzt dran ist.'),
                    self::endpoint('POST', '/schedule-events/{id}/start-focus', 'Startet den Pomodoro-Timer eines Kategorie-Blocks.',
                        note: 'Nur, wenn die Kategorie Pomodoro eingeschaltet hat (sonst 422). Die erste Session startet nie von selbst.'),
                    self::endpoint('POST', '/schedule-events/{id}/stop-focus', 'Beendet die Session ganz.',
                        note: 'Zum Weitermachen braucht es einen neuen `start-focus`.'),
                    self::endpoint('POST', '/schedule-events/{id}/continue-focus', 'Startet die nächste Phase von Hand.',
                        note: 'Nötig, wenn `pomodoro_autostart` aus ist und die Phase fertig ist. Der Timer wartet dann auf diesen Aufruf.'),
                    self::endpoint('POST', '/schedule-events/{id}/skip-focus-break', 'Überspringt die laufende oder kommende Pause und startet die nächste Session.'),
                ],
            ],
            [
                'id' => 'categories',
                'label' => 'Kategorien und Vorlagen',
                'intro' => 'Kategorien für den Zeitplan (Schule, Training, …) und Vorlagen zum schnellen Eintragen.',
                'endpoints' => [
                    self::endpoint('GET', '/event-categories', 'Listet Kategorien.'),
                    self::endpoint('POST', '/event-categories', 'Legt eine Kategorie an.',
                        params: [
                            self::field('name', 'Text, bis 255 Zeichen', true, 'Name.'),
                            self::field('color', 'contour | overprint | forest | signal | ink', true, 'Farbe.'),
                            self::field('pomodoro_enabled', 'true | false', false, 'Pomodoro-Sessions in dieser Kategorie.'),
                            self::field('area_ids', 'Liste von Zahlen', false, 'Bereiche, die diese Kategorie vorschlägt.'),
                        ],
                        body: ['name' => 'Schule', 'color' => 'forest', 'pomodoro_enabled' => true]),
                    self::endpoint('PATCH', '/event-categories/{id}', 'Ändert eine Kategorie.',
                        params: [
                            self::field('name', 'Text, bis 255 Zeichen', false, 'Name.'),
                            self::field('color', 'contour | overprint | forest | signal | ink', false, 'Farbe.'),
                            self::field('pomodoro_enabled', 'true | false', false, 'Pomodoro-Sessions.'),
                            self::field('area_ids', 'Liste von Zahlen', false, 'Bereiche, die diese Kategorie vorschlägt.'),
                        ],
                        body: ['color' => 'signal'],
                        note: 'Umbenennen und Umfärben gilt sofort für alle vergangenen und kommenden Blöcke dieser Kategorie.'),
                    self::endpoint('DELETE', '/event-categories/{id}', 'Löscht eine Kategorie.'),
                    self::endpoint('PUT', '/event-categories/{id}/task-link', 'Legt fest, was die Fokus-Sessions dieser Kategorie vorschlagen.',
                        params: [
                            self::field('source', 'tasks | text', true, 'Woher der Vorschlag kommt.'),
                            self::field('task_ids', 'Liste von Zahlen', false, 'Bei `tasks`: die Tasks, geordnet.'),
                            self::field('text', 'Text, bis 255 Zeichen', false, 'Bei `text`: ein freier Satz.'),
                        ],
                        body: ['source' => 'tasks', 'task_ids' => [12, 7]],
                        note: 'Nur mit `pomodoro_enabled`. Ersetzt eine bestehende Verknüpfung ganz. Die Kategorie zeigt sie als `task_source`, `linked_*` und `pinned_task_ids`.'),
                    self::endpoint('DELETE', '/event-categories/{id}/task-link', 'Entfernt die Verknüpfung.'),
                    self::endpoint('GET', '/event-templates', 'Listet Vorlagen.'),
                    self::endpoint('POST', '/event-templates/{id}/apply', 'Legt aus einer Vorlage einen konkreten Termin an.',
                        params: [
                            self::field('date', 'YYYY-MM-DD', true, 'Der Tag.'),
                            self::field('start_time', 'HH:MM', false, 'Beginn, sonst die Standardzeit der Vorlage.'),
                        ],
                        body: ['date' => '2026-12-03']),
                    self::endpoint('DELETE', '/event-templates/{id}', 'Löscht eine Vorlage.'),
                ],
            ],
        ];
    }

    /**
     * Every endpoint as "METHOD /path", flattened. The test compares this with the registered routes.
     *
     * @return list<string>
     */
    public static function signatures(): array
    {
        $signatures = [];

        foreach (self::groups() as $group) {
            foreach ($group['endpoints'] as $endpoint) {
                $signatures[] = $endpoint['method'].' '.$endpoint['path'];
            }
        }

        return $signatures;
    }

    /**
     * A curl call for one endpoint, ready to paste with the token filled in. Paths with `{id}` get an
     * example id (42) unless the endpoint names its own `example_path`.
     */
    public static function curl(array $endpoint, string $apiBase): string
    {
        $path = $endpoint['example_path'] ?? str_replace('{id}', '42', $endpoint['path']);
        $verb = $endpoint['method'] === 'GET' ? 'curl' : 'curl -X '.$endpoint['method'];

        $lines = [
            $verb." '".$apiBase.$path."'",
            '  -H "Authorization: Bearer DEIN_TOKEN"',
            '  -H "Accept: application/json"',
        ];

        if ($endpoint['body'] !== null) {
            $json = json_encode($endpoint['body'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

            $lines[] = '  -H "Content-Type: application/json"';
            $lines[] = "  -d '".str_replace("'", "'\\''", $json)."'";
        }

        return implode(" \\\n", $lines);
    }

    /** The fields POST and PATCH of /tasks share. */
    private static function taskFields(bool $creating): array
    {
        return [
            self::field('title', 'Text, bis 500 Zeichen', $creating, 'Titel.'),
            self::field('list', 'inbox | todos | tasks | later', false, $creating ? 'Liste, Standard `inbox`.' : 'Wechselt die Liste.'),
            self::field('hard_deadline', 'YYYY-MM-DD | null', false, 'Harte Frist.'),
            self::field('soft_deadline', 'YYYY-MM-DD | null', false, 'Weiche Frist.'),
            self::field('size', 'quick | short | long | block', false, 'Grösse.'),
            self::field('area_id', 'Zahl | null', false, 'Bereich.'),
            self::field('first_step', 'Text, bis 255 Zeichen', false, 'Womit du anfängst.'),
            self::field('notes', 'Markdown, bis 5000 Zeichen', false, 'Notizen.'),
            self::field('is_important', 'true | false', false, 'Wichtig.'),
            self::field('repeat_rule', 'daily | weekdays | weekly | monthly', false, 'Wiederholung.'),
            self::field('duration_minutes', 'Zahl, 1–600', false, 'Geschätzte Dauer in Minuten.'),
        ];
    }

    /**
     * @param  list<array{name: string, type: string, required: bool, desc: string}>  $params
     * @param  ?array<string, mixed>  $body  A body that works as sent; the page turns it into the curl example.
     * @return array{method: string, path: string, summary: string, params: array, body: ?array, example_path: ?string, note: ?string}
     */
    private static function endpoint(string $method, string $path, string $summary, array $params = [], ?array $body = null, ?string $examplePath = null, ?string $note = null): array
    {
        return [
            'method' => $method,
            'path' => $path,
            'summary' => $summary,
            'params' => $params,
            'body' => $body,
            'example_path' => $examplePath,
            'note' => $note,
        ];
    }

    /** @return array{name: string, type: string, required: bool, desc: string} */
    private static function field(string $name, string $type, bool $required, string $desc): array
    {
        return ['name' => $name, 'type' => $type, 'required' => $required, 'desc' => $desc];
    }
}
