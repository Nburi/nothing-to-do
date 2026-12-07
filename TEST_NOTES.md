# Testing notes (Mehrtägiger Test)

Sammelliste für Auffälligkeiten beim Testen. Wird gesammelt, später in einem Rutsch umgesetzt und mit **einem** Merge (erst auf Ansage "merge") integriert. Keine PR pro Punkt.

Branch: `claude/stoic-cerf-iv0fzh`

Status: `[ ]` offen · `[x]` umgesetzt

## Offen

- [ ] **1. Bestätigungs-Meldungen blenden nicht aus.** Meldungen wie "x wurde rückgängig gemacht" bleiben stehen. Sie sollen nach kurzer Zeit von selbst verschwinden.
  - Offen: gilt das für alle Bestätigungen/Toasts in der App oder nur für Undo? Beim Umsetzen alle Stellen suchen, die so etwas rendern (ein gemeinsames Verhalten statt Einzelfixes).
- [ ] **2. Hauptinhalt bekommt zu wenig Platz, vor allem mobil.** Auf manchen Seiten belegt der eigentliche Zweck der Seite weniger als die Hälfte des Screens, Beispiel Zeitplan. Regel: der Hauptinhalt muss auf jeder Seite mindestens etwa 3/4 des Screens einnehmen.
  - Offen: Welche Seiten ausser dem Zeitplan betroffen sind, ist noch nicht erfasst. Beim Umsetzen alle Seiten mobil (375 px) durchmessen und den Anteil des Hauptinhalts pro Seite festhalten, bevor etwas geändert wird.
  - Verdacht Zeitplan mobil: Header, Vorschau-/Deadline-Streifen, Template-Zeile und die "Zeichnen:"-Kategoriezeile unten teilen sich den Platz mit dem Raster.

- [ ] **3. Aufgaben lassen sich nicht bearbeiten (Bug, vermutlich hohe Priorität).**
  - Bestätigt: Desktop, Board. Andere Seiten und Mobil sind ungeprüft.
  - Offen, vom Tester noch zu klären: Öffnet sich das Bearbeiten-Sheet gar nicht, oder lässt sich nicht speichern? Gilt es für alle Aufgaben oder nur für bestimmte (Projekt, Hausaufgabe, geteilte Aufgabe)? Gibt es eine Fehlermeldung?
  - Beim Umsetzen zuerst reproduzieren, nicht raten. Relevante Stellen: Doppeltipp auf den Titel und der Stift auf der Karte (`startEdit`), `partials/edit-sheet.blade.php`, `ManagesTasks::saveEdit`.

- [ ] **4. Mobil: Swipe in der Inbox (Wunsch / evtl. Bug).** Der Tester will das Swipen mobil "wieder einführen", um eine einzelne Inbox-Aufgabe zu sortieren. Eine Richtung soll "Bearbeiten" sein, die andere ist noch offen.
  - Befund im Code: Swipe gibt es noch. `task-card-mobile.blade.php` setzt in der Inbox rechts = To-Dos, links = Tasks. Ausserhalb der Inbox ist rechts = Heute/aus Heute, links = Bearbeiten. Das Ziel "wieder einführen" stimmt also nur, wenn das Swipen in der Praxis nicht funktioniert oder in der gewählten Ansicht nicht angeboten wird.
  - Offen: In welchem Listen-Konzept wurde getestet (3 Dinge hat eine Inbox, Simple/Kanban nicht)? Was passiert beim Swipen genau (nichts, falsche Aktion)?
  - Designkonflikt: Sortieren in der Inbox ist eine Zweier-Entscheidung (To-Do oder Task) und braucht beide Richtungen. Wird eine Richtung "Bearbeiten", bleibt nur eine zum Sortieren. Bearbeiten ist schon per Doppeltipp auf den Titel erreichbar. Zu entscheiden: Richtung 1 = To-Do, Richtung 2 = Task (jetziger Stand), oder Richtung 1 = Bearbeiten, Richtung 2 = ein Sortierziel (der andere über das Bearbeiten-Sheet).

- [ ] **5. Aufgaben lassen sich im Board nicht direkt abhaken (Bug, vermutlich hohe Priorität).**
  - Offen: Desktop oder Mobil? Welches Listen-Konzept? Reagiert die Checkbox gar nicht, oder wird die Aufgabe erst nach einem Reload erledigt? Gilt es für alle Aufgaben?
  - Präzisierung vom Tester (Punkt 7): Abhaken soll auch "ohne aktive Session" normal im Board gehen. Das deutet darauf hin, dass es nur in bestimmten Situationen klappt. Unklar, was "Session" meint: eine laufende Fokus-/Pomodoro-Session oder die Login-Session (Zeitplan-Block, Fokus-Karte, abgelaufene Anmeldung)?
  - Befund im Code: Die Checkbox auf der Karte (`task-card.blade.php`, `wire:click.stop="toggleComplete(...)"`) hängt an keiner Fokus-Session. Eine Fokus-Abhängigkeit ist dort nicht zu sehen. Bei abgelaufener Login-Session oder Seiten-Token (419) würde Livewire-Abhaken dagegen ohne sichtbaren Fehler scheitern. Beim Reproduzieren beides prüfen: mit und ohne laufende Fokus-Session, und auf einer Seite, die länger offen war.
  - Hypothese: gleiche Ursache wie Punkt 3 (Bearbeiten geht nicht). Beide betreffen Karten im Board, beide sind Livewire-Aktionen auf der Karte. Beim Umsetzen beide zusammen reproduzieren (Browser-Konsole und `/livewire/update`-Request prüfen), bevor einzeln gefixt wird. Falls das Board nach einer Änderung nicht mehr auf Klicks reagiert, ist eher ein JS-Fehler als zwei getrennte Bugs zu erwarten.

- [ ] **6. Quick Capture: Ziele "Idee", "Task", "To-Do" usw. direkt wählbar (Wunsch / evtl. Missverständnis).** Der Tester will per Quick Capture direkt in Ideen, Tasks, To-Dos etc. erfassen.
  - Befund im Code: Die Ziele gibt es schon (`QuickCapture::TARGETS` = Inbox, To-Dos, Tasks, Erinnerung, Gruppe, Projekt, Bastelidee, Agenda). Sie fehlen nur in zwei Fällen: (a) Das Listen-Konzept ist Simple/Kanban (nur noch "Aufgabe") oder Eisenhower (nur noch Inbox/"Aufgabe"). Das ist Absicht, weil diese Konzepte `list` nicht unterscheiden. (b) Das Modul Bastelideen ist in Settings → Module ausgeblendet.
  - Offen: In welchem Listen-Konzept wurde getestet? Ist Bastelideen sichtbar? Mit "Ideen" ist vermutlich Bastelideen gemeint, nicht etwas Neues. Falls doch etwas anderes gemeint ist (z. B. eine Idee als Aufgabe-Typ), bitte klären.
  - Falls der Tester Simple/Kanban/Eisenhower nutzt und trotzdem To-Do/Task wählen will: Das widerspricht der Konzept-Idee (die Auswahl hätte dort keine sichtbare Wirkung im Board). Dann eher das Konzept wechseln als die Chips zurückbringen.

- [ ] **7. Aufgabenkarte: Layout nicht sauber (Abstände zu gering, Elemente nicht mittig).** Screenshot: `docs/test-notes/07-task-card-layout.png` (Karte "Erklärvideo", Untertitel "Short", rechts drei runde Buttons: ..., Flagge, Play).
  - Auf dem Screenshot sichtbar: (a) Der Drag-Griff (Punkte) sitzt unten links, nicht vertikal mittig, und klebt am farbigen linken Rand. (b) Die Checkbox ist oben ausgerichtet und nicht mittig zur Karte. (c) Der rechte Button liegt sehr nah am rechten Kartenrand, deutlich näher als die Lücke zwischen den Buttons. (d) Die Buttons sind gross im Verhältnis zur Kartenhöhe und drücken den Inhalt zusammen.
  - Offen: Auf welcher Seite und Breite entstand der Screenshot (Board Desktop, Mobil, Projektseite)? Welche Karte genau? Es gibt `task-card`, `task-card-mobile` und `project-task-card`. Beim Umsetzen alle drei in denselben Breiten prüfen, nicht nur diese Karte, damit nicht eine Variante gefixt wird und die anderen schief bleiben. Das gilt auch für Punkt 2 (Platz auf Mobil): beides hängt an Karten- und Seitenabständen.

## Umgesetzt

_(noch leer)_
