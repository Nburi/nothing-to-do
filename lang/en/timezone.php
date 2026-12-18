<?php

// Round 2 (2026-12-18): the time zone card in the settings and the one-time hint "Is your time zone right?".
return [
    'settings' => [
        'title' => 'Time zone',
        'intro' => 'Your days, appointments, deadlines and reminders follow it. Summer time switches by itself.',
        'current' => ':zone · it is :time for you now (:offset).',
        'legacy' => 'No time zone yet: a fixed offset of :offset, without summer time. It is :time for you now.',
        'legacy_dst' => 'No time zone yet: a fixed offset of :offset with European summer time. It is :time for you now.',
        'use_device' => 'Like your device: :zone',
        'pick' => 'Choose a time zone',
        'choose' => 'Please choose …',
        'saving' => 'Saving …',
        'saved' => 'Saved. Times in the app now follow this time zone.',
        'failed' => 'Not saved: no answer came back. Check your connection and choose the time zone again.',
        'unknown' => 'We don\'t know this time zone. Please pick one from the list.',
    ],

    'hint' => [
        'title' => 'Is your time zone right?',
        'body' => 'Your account counts in UTC, where it is :account now. Your device is set to :zone, where it is :device. Appointments and deadlines are only right with the right time zone.',
        'accept' => 'Switch to :zone',
        'accepting' => 'Switching …',
        'dismiss' => 'It\'s fine',
        'done' => 'Done: your time zone is now :zone.',
        'settings' => 'Change it in the settings',
        'close' => 'Close',
    ],

    'regions' => [
        'Europe' => 'Europe',
        'America' => 'America',
        'Asia' => 'Asia',
        'Africa' => 'Africa',
        'Australia' => 'Australia',
        'Pacific' => 'Pacific',
        'Atlantic' => 'Atlantic',
        'Indian' => 'Indian Ocean',
        'Antarctica' => 'Antarctica',
        'Arctic' => 'Arctic',
        'UTC' => 'UTC',
    ],
];
