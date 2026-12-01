<?php

/**
 * What the notification cards say when "Allow notifications" cannot work or fails. One plain
 * sentence per cause, each with what to do. The keys are the reason codes of resources/js/app.js
 * (pushEnable / pushCard); tests/Feature/PushSubscribeErrorsTest.php keeps both languages complete.
 */
return [
    'reasons' => [
        // The server side: the visitor cannot fix these, the operator can.
        'no_key' => 'Notifications are not set up on this server yet: the push keys are missing. This is not a problem with your device. Whoever runs the server sets them up with “php artisan app:push-doctor”.',
        'bad_key_server' => 'The push keys of this server are entered wrongly or do not belong together. This is not a problem with your device. Whoever runs the server finds the error with “php artisan app:push-doctor”.',
        'bad_key' => 'Your browser rejected the server’s push key. Reload the page and try again. If it stays this way, tell the operator: “php artisan app:push-doctor” shows the error.',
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
