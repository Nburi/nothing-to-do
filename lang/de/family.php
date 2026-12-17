<?php

// Step family: nothing-to-do in the app family (the nothing-to-do hub). Nothing here shows without a hub
// (docs/family.md 2), and no text names HUB_URL, .env or a command (K2).
return [
    'shape' => [
        'hard' => 'Muss bis :date',
        'soft' => 'Wäre schön bis :date',
        'block' => 'Block',
    ],

    'widget' => [
        'hard' => 'muss',
        'soft' => 'wäre schön',
        'today' => 'heute',
        'overdue' => 'überfällig',
        'in_inbox' => 'Inbox',
        'todo' => 'To-Do',
        'done' => '„:title“ erledigt.',
        'reopened' => '„:title“ ist wieder offen.',
        'locked' => 'Das läuft gerade in deiner Session. Mach es dort fertig.',
        'captured' => 'In der Inbox.',
        'capture_field' => 'Was steht an?',
    ],

    'account' => [
        'title' => 'Konto',
        'signed_in_as' => 'Angemeldet als :name · :email',
        'logout' => 'Abmelden',
        'profile' => 'Profil, Passwort, Daten und Konto löschen',
        'status_gone' => 'Der nothing-to-do hub kennt diese Verbindung nicht mehr.',
        'status_gone_hint' => 'Vielleicht wurde sie im nothing-to-do hub getrennt. Verbinde neu, damit Verknüpfungen wieder ankommen; deine Daten hier bleiben, wie sie sind.',
        'status_unreachable' => '(Der nothing-to-do hub ist gerade nicht erreichbar, der Stand ist unbekannt.)',
        'reconnect' => 'Neu verbinden',
        'hub_title' => 'nothing-to-do hub',
        'disconnect_note' => 'Verknüpfungen im nothing-to-do hub liefern dann nichts mehr hierher.',
        'set_password' => 'Passwort festlegen',
        'set_password_intro' => 'Du meldest dich bisher nur über den nothing-to-do hub an. Mit einem eigenen Passwort geht es auch mit E-Mail und Passwort.',
        'password' => 'Neues Passwort',
        'password_confirmation' => 'Passwort wiederholen',
        'password_saved' => 'Dein Passwort ist festgelegt. Du kannst dich jetzt auch mit E-Mail und Passwort anmelden.',
        'links_from_here' => 'Von hier: Deine Deadlines und die Blöcke deines Wochenplans können im Kalender erscheinen.',
        'links_to_here' => 'Hierher: Hausaufgaben aus der Agenda landen in deiner Inbox. Termine aus dem Kalender stehen in deinem Wochenplan und nehmen dort Fokuszeit weg, mit dem Weg davor und danach; ändern kannst du sie im Kalender.',
        'links_consent' => 'Eingeschaltet wird das im nothing-to-do hub – nichts passiert ohne dich.',
        'links_manage' => 'Verknüpfungen im nothing-to-do hub verwalten',
        'failed_title' => 'Nicht alles ist beim nothing-to-do hub angekommen.',
        'failed_count' => '{1} 1 Meldung wartet.|[2,*] :count Meldungen warten.',
        'stuck' => 'Die Übertragung hängt seit über :minutes Minuten. Sie geht weiter, sobald sie wieder läuft.',
        'retry' => 'Erneut senden',
        'retried' => 'Wird erneut gesendet.',
        'retry_none' => 'Es wartet nichts mehr.',
    ],

    'switcher' => [
        'open' => 'Deine Apps',
        'here' => 'hier',
        'current' => 'aktuelle App',
    ],

    'logout' => [
        'done' => 'Du bist abgemeldet.',
    ],

    'thread' => [
        'from' => '↳ aus :source',
        'open' => 'In :source öffnen',
    ],

    'profile' => [
        'set_password_title' => 'Passwort festlegen',
        'set_password_intro' => 'Dein Konto hat noch kein eigenes Passwort, weil du dich über den nothing-to-do hub anmeldest.',
        'delete_confirm_email' => 'Tippe zur Bestätigung deine E-Mail-Adresse ein.',
        'delete_email_mismatch' => 'Das ist nicht die E-Mail-Adresse dieses Kontos.',
    ],
    // Hub family run: the hub sign-in button while it waits.
    'sign_in' => [
        'going' => 'Verbinde mit dem nothing-to-do hub …',
        'slow' => 'Beim ersten Mal kann das bis zu 20 Sekunden dauern.',
    ],
];
