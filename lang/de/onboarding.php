<?php

// Refactor step 5.1: language setting, first-run tour. Short, plain, a little dry; informal "du".
return [
    'language' => [
        'title' => 'Sprache',
        'intro' => 'In welcher Sprache soll die App mit dir reden? Datum und Zahlen richten sich danach.',
        'names' => [
            'de' => 'Deutsch',
            'en' => 'English',
        ],
        'applying' => 'Wird umgestellt …',
        'unknown' => 'Diese Sprache gibt es nicht. Wähle Deutsch oder English.',
    ],

    'tour' => [
        'progress' => ':current von :total',
        'skip' => 'Überspringen',
        'back' => 'Zurück',
        'next' => 'Weiter',
        'done' => 'Los geht\'s',
        'example' => 'Zahnarzt anrufen',
        'step1' => [
            'title' => 'Alles landet zuerst in der Inbox',
            'body' => 'Ein Einfall, eine Zeile: das Plus (am Computer auch die Taste C), hinschreiben, Enter. Mehr musst du in dem Moment nicht tun. Einordnen kommt später.',
        ],
        'step2' => [
            'title' => 'Einmal am Tag sortierst du',
            'body' => 'Etwa zwei Minuten, eine Karte nach der anderen: To-Do, Task oder Später. Alles andere darf warten, bis es dran ist.',
        ],
        'step3' => [
            'title' => 'Abends faltet sich das Board weg',
            'body' => 'Das Board schlägt dir eine Sache vor. Du tippst auf Start, das Board klappt zusammen, und es bleiben die Karte, der erste Schritt und der Timer.',
        ],
    ],

    'tour_card' => [
        'title' => 'Rundgang',
        'intro' => 'Die kurze Einführung vom ersten Mal: festhalten, sortieren, abends loslegen.',
        'open' => 'Einführung nochmal ansehen',
    ],
    // Decision 7: guided tours on the real interface (App\Shell\Tours, resources/js/guided-tour.js).
    'tours' => [
        'title' => 'Rundgänge',
        'intro' => 'Jeder Rundgang zeigt eine Funktion direkt auf der Oberfläche. Mit × (oder Esc) hörst du jederzeit auf.',
        'start' => 'Starten',
        'next' => 'Weiter',
        'back' => 'Zurück',
        'done' => 'Fertig',
        'end' => 'Rundgang beenden',
        'of' => 'von',
        'erfassen' => [
            'title' => 'Erfassen und Board',
            'steps' => [
                ['title' => 'Erfassen', 'body' => 'Alles, was dir einfällt, kommt hier hinein: am Computer mit der Taste C, am Handy mit dem Plus. Ein Datum wie „bis Freitag“ erkennt die Zeile selbst.'],
                ['title' => 'Die Inbox', 'body' => 'Neues landet in der Inbox. Von dort sortierst du es zu den To-Dos, zu den Tasks oder nach Später.'],
                ['title' => 'To-Dos und Tasks', 'body' => 'To-Dos sind Kleines ohne Planung. Tasks haben eine Grösse (Quick, Short, Long, Block) und werden in Sessions geplant.'],
                ['title' => 'Was jetzt dran ist', 'body' => 'Sobald du Fokuszeit hast, schlägt dir nothing-to-do hier eine Sache vor; „Anderes“ zeigt etwas anderes. Ohne Wochenplan nimmst du dir direkt etwas aus einer Liste.'],
            ],
        ],
        'session' => [
            'title' => 'Session und Fokus',
            'steps' => [
                ['title' => 'Eine Session starten', 'body' => 'Mit „Start“ beginnt eine Session: Das Board klappt weg, es bleiben nur der Task, sein erster Schritt und der Timer.'],
                ['title' => 'Der Rhythmus', 'body' => 'Im Pomodoro-Rhythmus wechseln 25 Minuten Arbeit und 5 Minuten Pause. „Ohne Takt weiter“ macht eine laufende Session frei; den Rhythmus wählst du in den Einstellungen.'],
                ['title' => 'Der Akku', 'body' => 'Der Akku sagt, wie viel Kraft du gerade hast. Bei wenig schlägt dir nothing-to-do Kleineres vor.'],
                ['title' => 'Feierabend', 'body' => 'Zehn ruhige Minuten, um den Tag abzuschliessen. Am Abend bietet sie dir das Board an; hier startest du sie jederzeit.'],
            ],
        ],
        'wochenplan' => [
            'title' => 'Wochenplan, Kategorien und Bereiche',
            'steps' => [
                ['title' => 'Zeitplan und Wochenplan', 'body' => 'Der Zeitplan zeigt deine Tage mit Datum, der Wochenplan die Vorlage, die jede Woche gleich ist.'],
                ['title' => 'Blöcke', 'body' => 'Am Computer ziehst du im Raster einen Block auf, am Handy drückst du lange. Ein Block in einer Kategorie mit „Blöcke sind Fokuszeit“ ist Fokuszeit: Darin schlägt dir nothing-to-do Tasks vor.'],
                ['title' => 'Ein Block von Hand', 'body' => 'Oder leg ihn mit „Block“ an und wähl Tage und Zeit.'],
                ['title' => 'Kategorien und Bereiche', 'body' => 'Eine Kategorie ist Zeit im Wochenplan, ein Bereich das Thema deiner Tasks. Nur Bereiche, die mit einer Kategorie verknüpft sind, bekommen Fokuszeit.'],
            ],
        ],
        'projekte' => [
            'title' => 'Projekte, Gruppen und „Wartet auf“',
            'steps' => [
                ['title' => 'Projekt oder Gruppe', 'body' => 'Ein Projekt hat Etappen und einen Fahrplan, eine Gruppe ist eine einfache Liste von Schritten.'],
                ['title' => 'Wartet auf', 'body' => 'Im ⋯-Menü eines Schritts wählst du „Wartet auf“: Er tritt zurück, bis der andere erledigt ist. Das geht nur innerhalb eines Projekts oder einer Gruppe.'],
                ['title' => 'Auf dem Board', 'body' => 'Von jedem Projekt und jeder Gruppe stehen nur die nächsten zwei Schritte auf dem Board. Der Rest wartet hier.'],
            ],
        ],
        'deadlines' => [
            'title' => 'Deadlines und „Demnächst fällig“',
            'steps' => [
                ['title' => 'Muss bis, wäre schön bis', 'body' => '„Muss bis“ ist eine feste Deadline, „Wäre schön bis“ ein Wunsch. Beim Erfassen setzt du sie mit „Datum“, oder du schreibst einfach „bis Freitag“.'],
                ['title' => 'Demnächst fällig', 'body' => 'Hier steht, was bald drankommen muss, auch was einen anderen Task blockiert.'],
                ['title' => 'Wenn es eng wird', 'body' => 'Reicht die Fokuszeit nicht für deine Deadlines, sagt dir das Board, wo es eng wird, und schlägt vor, was hilft: kleiner machen, verschieben oder mehr Zeit.'],
            ],
        ],
        'liste' => [
            'title' => 'Nur eine Liste (ohne Wochenplan)',
            'steps' => [
                ['title' => 'Eine einfache Liste', 'body' => 'Solange dein Wochenplan leer ist, ist das Board eine Liste: erfassen, sortieren, erledigen. Mehr braucht es nicht.'],
                ['title' => 'Zeit, wenn du willst', 'body' => 'Zeitlinie, Akku und Feierabend erscheinen mit dem ersten Block, oder wenn du sie hier einschaltest.'],
            ],
        ],
    ],
];
