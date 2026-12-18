<?php

// Round 2 (2026-12-18): the time zone card in the settings and the one-time hint "Stimmt deine Zeitzone?".
return [
    'settings' => [
        'title' => 'Zeitzone',
        'intro' => 'Danach richten sich deine Tage, Termine, Deadlines und Erinnerungen. Die Sommerzeit stellt sich von selbst um.',
        'current' => ':zone · bei dir ist es jetzt :time (:offset).',
        'legacy' => 'Noch ohne Zeitzone: feste Abweichung :offset, ohne Sommerzeit. Bei dir ist es jetzt :time.',
        'legacy_dst' => 'Noch ohne Zeitzone: feste Abweichung :offset mit europäischer Sommerzeit. Bei dir ist es jetzt :time.',
        'use_device' => 'Wie dein Gerät: :zone',
        'pick' => 'Zeitzone wählen',
        'choose' => 'Bitte wählen …',
        'saving' => 'Speichern …',
        'saved' => 'Gespeichert. Zeiten in der App folgen jetzt dieser Zeitzone.',
        'failed' => 'Nicht gespeichert: Es kam keine Antwort. Prüf die Verbindung und wähl die Zeitzone nochmal.',
        'unknown' => 'Diese Zeitzone kennen wir nicht. Wähl bitte eine aus der Liste.',
    ],

    'hint' => [
        'title' => 'Stimmt deine Zeitzone?',
        'body' => 'Dein Konto rechnet mit UTC, dort ist es jetzt :account. Dein Gerät ist auf :zone gestellt, dort ist es :device. Termine und Deadlines stimmen erst mit der richtigen Zeitzone.',
        'accept' => 'Auf :zone stellen',
        'accepting' => 'Stelle um …',
        'dismiss' => 'Passt so',
        'done' => 'Erledigt: Deine Zeitzone ist jetzt :zone.',
        'settings' => 'In den Einstellungen ändern',
        'close' => 'Schliessen',
    ],

    'regions' => [
        'Europe' => 'Europa',
        'America' => 'Amerika',
        'Asia' => 'Asien',
        'Africa' => 'Afrika',
        'Australia' => 'Australien',
        'Pacific' => 'Pazifik',
        'Atlantic' => 'Atlantik',
        'Indian' => 'Indischer Ozean',
        'Antarctica' => 'Antarktis',
        'Arctic' => 'Arktis',
        'UTC' => 'UTC',
    ],
];
