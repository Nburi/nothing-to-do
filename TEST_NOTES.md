# Testing notes (Mehrtägiger Test)

Sammelliste für Auffälligkeiten beim Testen. Wird gesammelt, später in einem Rutsch umgesetzt und mit **einem** Merge (erst auf Ansage "merge") integriert. Keine PR pro Punkt.

Gesammelt auf `claude/stoic-cerf-iv0fzh`. Getestet wurde auf `refactor/refactor` (Dev-Server), nicht auf der Live-App; umgesetzt auf `feature/test-notes-fixes` (ab `refactor/refactor`).

Status: `[ ]` offen · `[x]` umgesetzt · `[–]` geschlossen ohne Änderung

## Offen

_(keine)_

## Umgesetzt

- [x] **1. Bestätigungs-Meldungen blenden nicht aus.**
  - Ursache: jede Seite hatte ihre eigene Kopie der Meldungsleiste, mehrere ohne Timer.
  - Fix: eine gemeinsame Uhr für alle Toasts und Hinweise (`resources/js/toast-timer.js`): 6 s für eine Bestätigung, 10 s mit "Rückgängig" oder bei einem Fehler. Die Uhr steht, solange der Zeiger darauf liegt, der Fokus darin ist oder der Tab im Hintergrund ist, und läuft danach mit mindestens 2 s weiter.
- [x] **2. Hauptinhalt bekommt zu wenig Platz, vor allem mobil.**
  - Messung bei 375 × 812 vorher: Board-Listen beim Öffnen nicht sichtbar, Zeitplan 66 %, Wochenplan 71 %, Ideen 70 %, Projekte 63 %, Projekt 70 %, Gruppe 67 %, Rückblick 63 %, Einstellungen 77 %.
  - Ursache: drei Schichten übereinander (Leiste mit nur "‹ nothing-to-do", Seitentitel mit Erklärsatz, Nav unten), zusammen 28 % des Screens.
  - Fix (Mockup von Niels freigegeben): Titel in die obere Leiste, Erklärsatz weg, Wochenpfeile neben den Tagesstreifen, "Wichtig"-Band auf dem Board einklappbar. Die Nav bleibt 70 px (Entscheid Niels).
- [–] **3. Aufgaben lassen sich nicht bearbeiten.**
  - Auf `refactor/refactor` nicht reproduzierbar: "⋯ → Bearbeiten" öffnet das Sheet und speichert (Inbox und To-do, Desktop und Mobil).
  - Mögliche Ursache für den Eindruck: auf dem Desktop erscheint ⋯ erst beim Hover, und ein Klick auf den Titel öffnet den Editor nicht (die alte App tat das). Entscheid Niels: nichts ändern.
- [x] **4. Mobil: Swipe auf Karten.**
  - Im Refactor gab es kein Swipen auf Karten, nur den Sortier-Stapel. Neu (Mockup freigegeben): in der Inbox rechts = To-do, links = Task, mit Hinweiszeile und "Rückgängig"; in To-dos und Tasks links = Bearbeiten, rechts = Starten. Achsensperre nach ~8 px (vertikal scrollt), Long-Press zum Verschieben gewinnt, solange der Finger stillsteht; kein Swipe mit der Maus. Der Sortier-Stapel bleibt.
- [x] **5. Aufgaben lassen sich im Board nicht direkt abhaken.**
  - Ursache: der Kreis auf der Board-Zeile (`shell/item.blade.php`) war nur gezeichnet (`<span aria-hidden>`); abhaken ging nur über die Session-Karte.
  - Fix: der Kreis ist ein Button (Aktion `done`) und hakt auch ohne Session ab; die Aufgabe landet in "erledigt heute", der Toast bietet "Rückgängig". Die Aufgabe einer laufenden Session wird wie gewohnt abgelehnt.
- [x] **6. Erfassen: Ziel direkt wählbar.**
  - Im Refactor hatte die Erfassungszeile keine Ziele (alles in die Inbox). Neu (Mockup freigegeben): optionale Chips To-do / Task / Später / Erinnerung; "Erinnerung" zeigt Tages-Chips (Morgen / Übermorgen / Wochentag). Ohne Chip geht es wie bisher in die Inbox. Das Ziel wird auf dem Server geprüft.
- [x] **7. Aufgabenkarte: Layout nicht sauber.** Screenshot: `docs/test-notes/07-task-card-layout.png`.
  - Fix (Variante C): Start rechts und vertikal mittig, Flagge und ⋯ kleiner unter dem Text, Griff und Kreis mittig, gleicher Abstand zum rechten Rand wie zwischen den Buttons. Tippfläche bleibt 44 px. Projekt- und Gruppen-Schritte folgen denselben Regeln.
