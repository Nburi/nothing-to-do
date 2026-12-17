<?php

/**
 * What the notification cards say when "Mitteilungen erlauben" cannot work or fails. One plain
 * sentence per cause, each with what to do. The keys are the reason codes of resources/js/app.js
 * (pushEnable / pushCard); tests/Feature/PushSubscribeErrorsTest.php keeps both languages complete.
 */
return [
    // Hub family run: the operator's command only for admins (and in the log), never in a person's hint.
    'admin_hint' => 'Für Admins: «php artisan app:push-doctor» zeigt, was fehlt und wie es behoben wird.',
    'reasons' => [
        // The server side: the visitor cannot fix these, the operator can.
        'no_key' => 'Mitteilungen sind in dieser App noch nicht eingerichtet. Das liegt nicht an deinem Gerät. Sag es bitte dem Betreiber der App.',
        'bad_key_server' => 'Mitteilungen sind in dieser App gerade falsch eingerichtet. Das liegt nicht an deinem Gerät. Sag es bitte dem Betreiber der App.',
        'bad_key' => 'Dein Browser hat die Einrichtung der Mitteilungen abgelehnt. Lade die Seite neu und versuch es nochmal. Bleibt es so, sag es bitte dem Betreiber der App.',
        'server' => 'Dein Gerät hat sich angemeldet, aber der Server hat es nicht gespeichert. Die Anmeldung wurde zurückgesetzt. Lade die Seite neu und versuch es nochmal. Bleibt es so, melde dich ab und wieder an.',

        // The browser or the device.
        'insecure' => 'Mitteilungen gehen nur über eine sichere Verbindung. Diese Seite ist ohne https geöffnet. Öffne sie über die Adresse, die mit https:// beginnt.',
        'ios_home' => 'Auf dem iPhone und iPad gehen Mitteilungen nur, wenn die App auf dem Home-Bildschirm liegt: Teilen › Zum Home-Bildschirm, dann die App von dort öffnen.',
        'unsupported' => 'Dieser Browser kann keine Mitteilungen empfangen. Nimm eine aktuelle Version von Chrome, Edge, Firefox oder Safari.',
        'denied' => 'Mitteilungen sind für diese Seite blockiert. Erlaube sie in den Einstellungen des Browsers (Schloss neben der Adresse › Mitteilungen › Erlauben, auf dem iPhone unter Einstellungen › Mitteilungen) und lade die Seite neu.',
        'dismissed' => 'Die Abfrage wurde geschlossen, ohne zu antworten. Tippe nochmal auf «Mitteilungen erlauben» und wähle dort «Erlauben».',
        'no_service_worker' => 'Der Hintergrunddienst der App ist nicht bereit. Lade die Seite neu und versuch es nochmal. Hilft das nicht, lösche die Website-Daten dieser Seite im Browser.',
        'push_service' => 'Der Push-Dienst deines Browsers hat die Anmeldung abgelehnt. Das passiert bei fehlender Verbindung und in Browsern, die Googles Push-Dienst abschalten (Brave: Einstellungen › Datenschutz › «Google-Dienste für Push-Nachrichten»). Prüfe das und versuch es nochmal.',
        'unknown' => 'Das hat nicht geklappt. Lade die Seite neu und versuch es nochmal.',
    ],
];
