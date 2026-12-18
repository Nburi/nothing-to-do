<?php

/*
 * Round 2 (Niels 2026-12-18, "help-center: yes update them"): the Hilfe-Center articles in Niels' glossary words
 * (CONVENTIONS.md › Glossar). Read from production on 2026-12-18 through the admin MCP tools.
 *
 * slug => list of [shipped phrase, glossary phrase]. App\Support\HelpGlossaryUpdate replaces a phrase only while
 * every shipped phrase of the article is still there, so an admin's edit is never overwritten; down() puts the
 * shipped phrases back the same way. Articles without a retired word are not listed: willkommen… is, but
 * was-ist-der-unterschied…, hilfe-bekommen…, gruppen…, module-ausblenden…, agenda…, claude-mit…, wochenplan… and
 * deine-serie… already speak the glossary.
 */
return [
    'willkommen-bei-nothing-to-do' => [
        ['Mehrere davon passen in eine einzige Arbeitssession.', 'Mehrere davon passen in eine einzige Session.'],
        ['zwischen anderen Todo-List Konzepten auswählen', 'zwischen anderen To-Do-Listen-Konzepten auswählen'],
        ['Ein **Zeitplan** mit eingebautem Fokus-Timer', 'Ein **Zeitplan** mit eingebauten Sessions'],
    ],
    'aufgaben-blitzschnell-erfassen' => [
        ['Zusatzfelder (Termin, Notizen, Fach …)', 'Zusatzfelder (Deadline, Notizen, Fach …)'],
    ],
    'listen-konzepte-wahle-deine-ansicht' => [
        ['Aufgaben mit festem Stichtag lassen sich nicht aus „dringend“ herausziehen.', 'Aufgaben mit einer „Muss bis“-Deadline lassen sich nicht aus „dringend“ herausziehen.'],
    ],
    'vorbereiten-fur-morgen' => [
        ['nach unten verschiebt auf später in derselben Sitzung.', 'nach unten verschiebt auf später in derselben Runde.'],
    ],
    'was-bedeutet-heute' => [
        ['## Wichtig vs. Heute vs. Termin', '## Wichtig vs. Heute vs. Deadline'],
        ['- **Termin/Wunschtermin** – ein Datum, hart (Termin, extern gesetzt) oder weich (Wunschtermin, selbst gewählt)', '- **Deadline** – ein Datum, „Muss bis“ (fest, oft von aussen gesetzt) oder „Wäre schön bis“ (selbst gewählt)'],
    ],
    'projekte-und-notfallmodus' => [
        ['Auch der Fokus-Timer schlägt dir zuerst', 'Auch die Session schlägt dir zuerst'],
    ],
    'benachrichtigungen-einrichten' => [
        ['- **Fokus-Phasen** – Beginn einer Arbeits- und einer Pausenphase im Pomodoro-Timer.', '- **Fokuszeit und Pausen** – Beginn einer Fokuszeit und einer Pause in einer Session.'],
        ['Über **Automatisch erkennen** wird sie von deinem Gerät übernommen.', 'Mit **Wie dein Gerät** übernimmst du die Zeitzone deines Geräts, die Sommerzeit stellt sich dann von selbst um.'],
    ],
    'die-api-automationen-und-apple-kurzbefehle' => [
        ['den Fokus-Timer starten oder die Anzahl', 'eine Session starten oder die Anzahl'],
        ['Fokus-Timer starten, stoppen, fortsetzen und Pausen überspringen.', 'Sessions starten, stoppen, fortsetzen und Pausen überspringen.'],
    ],
    'zeitplan-fokus-timer' => [
        ['mit eingebautem Pomodoro-Fokus-Timer.', 'mit eingebauten Sessions im Pomodoro-Rhythmus.'],
        ['## Der Fokus-Timer', '## Die Session'],
        ['Eine Kategorie kann einen Pomodoro-Timer haben (in den Einstellungen aktivierbar).', 'Eine Kategorie kann Sessions im Pomodoro-Rhythmus haben (in den Einstellungen aktivierbar).'],
        ['Der Timer schlägt dir sogar vor', 'Die Session schlägt dir sogar vor'],
    ],
];
