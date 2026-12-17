<?php

/**
 * What the notification cards say when "Allow notifications" cannot work or fails. One plain
 * sentence per cause, each with what to do. The keys are the reason codes of resources/js/app.js
 * (pushEnable / pushCard); tests/Feature/PushSubscribeErrorsTest.php keeps both languages complete.
 */
return [
    // Hub family run: the operator's command only for admins (and in the log), never in a person's hint.
    'admin_hint' => 'For admins: “php artisan app:push-doctor” shows what is missing and how to fix it.',
    'reasons' => [
        // The server side: the visitor cannot fix these, the operator can.
        'no_key' => 'Notifications are not set up in this app yet. This is not a problem with your device. Please tell whoever runs the app.',
        'bad_key_server' => 'Notifications are set up wrongly in this app right now. This is not a problem with your device. Please tell whoever runs the app.',
        'bad_key' => 'Your browser refused to set up notifications. Reload the page and try again. If it stays this way, please tell whoever runs the app.',
        'server' => 'Your device signed up, but the server did not save it. The sign-up was undone. Reload the page and try again. If it stays this way, sign out and back in.',

        // The browser or the device.
        'insecure' => 'Notifications only work over a secure connection. This page is open without https. Open it with the address that starts with https://.',
        'ios_home' => 'On an iPhone or iPad notifications only work when the app is on the Home Screen: Share › Add to Home Screen, then open the app from there.',
        'unsupported' => 'This browser cannot receive notifications. Use a current version of Chrome, Edge, Firefox or Safari.',
        'denied' => 'Notifications are blocked for this site. Allow them in the browser settings (lock next to the address › Notifications › Allow, on an iPhone under Settings › Notifications) and reload the page.',
        'dismissed' => 'The prompt was closed without an answer. Tap “Allow notifications” again and choose “Allow”.',
        'no_service_worker' => 'The app’s background service is not ready. Reload the page and try again. If that does not help, clear this site’s data in the browser.',
        'push_service' => 'Your browser’s push service refused the sign-up. This happens without a connection and in browsers that switch off Google’s push service (Brave: Settings › Privacy › “Use Google services for push messaging”). Check that and try again.',
        'unknown' => 'That did not work. Reload the page and try again.',
    ],
];
