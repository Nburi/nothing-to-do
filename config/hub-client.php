<?php

/*
 * nothing-to-do hub client. The values in .env come from the hub, shown once when the app
 * is connected ("Für die .env deiner App"). See the package README.
 */
return [

    // Where the hub lives, e.g. https://hub.deine-domain.ch
    'url' => env('HUB_URL'),

    // This app's id in the hub (JWT audience).
    'app_id' => env('HUB_APP_ID'),

    // Level 3: "Mit nothing-to-do anmelden" (OpenID Connect).
    'client_id' => env('HUB_CLIENT_ID'),
    'client_secret' => env('HUB_CLIENT_SECRET'),
    'redirect' => env('HUB_REDIRECT_URI', '/auth/hub/callback'),

    // Level 2: the token the hub sends with every call (widgets, actions, sinks).
    'api_token' => env('HUB_API_TOKEN'),

    // Sending events to the hub (level 2; level 3 may use client credentials instead).
    'app_token' => env('HUB_APP_TOKEN'),

    // Checking that sink deliveries really come from the hub (Standard Webhooks).
    'webhook_secret' => env('HUB_WEBHOOK_SECRET'),

    'users' => [
        'model' => env('HUB_USER_MODEL', 'App\\Models\\User'),
        // Column that stores the hub's user id (`sub`). Publish the migration to add it.
        'sub_column' => 'hub_sub',
        // Level 2 has exactly one user. Null = the first user in the table.
        'single_user_id' => env('HUB_USER_ID'),
    ],

    /*
     * How a hub login relates to the app's own accounts (docs/family.md → "Konten verknüpfen").
     * A hub login is matched by `hub_sub`, never by email alone: with open registration anybody could
     * register somebody else's address first and keep the password to the account their hub items land in.
     */
    'accounts' => [
        // Opt-in: a verified hub email may link to an existing, not yet linked local account whose
        // own address is verified too. Off: such a login is refused with "Melde dich damit an und
        // verbinde nothing-to-do danach in den Kontoeinstellungen." Switch it on only for apps that verify emails.
        'link_by_email' => (bool) env('HUB_LINK_BY_EMAIL', false),
        // Column with the time the local address was verified (needed for link_by_email).
        'verified_at_column' => 'email_verified_at',
        // false: a hub login without a matching account is refused instead of creating one.
        'create' => true,
        // Optional boolean column (migration `add_hub_password_unset_to_users_table`): set on accounts the
        // hub created, whose password nobody chose. "Trennen" waits until the person sets one.
        'password_unset_column' => 'hub_password_unset',
    ],

    // Ready-made routes /auth/hub/redirect, /connect, /callback, /disconnect (level 3).
    'auth_routes' => [
        'enabled' => env('HUB_AUTH_ROUTES', true),
        'prefix' => 'auth/hub',
        'middleware' => ['web'],
        // connect / disconnect are only for signed-in people: add the guard your app uses, e.g. ['auth'].
        'signed_in_middleware' => ['auth'],
        'home' => '/board',
        'login' => '/login',
        // Where "Trennen" goes when the form sends no `return` field.
        'after_disconnect' => '/board/settings#konto',
    ],

    // The app switcher (Hub::familyApps(), docs/protocol/launcher.md). All in seconds.
    'launcher' => [
        'cache_seconds' => 300,
        // How long the last known list is still shown when the hub can't be asked.
        'stale_seconds' => 86400,
        // Time limit for asking the hub while a page is being built.
        'timeout' => 2,
        // After a failure the hub isn't asked again for this long.
        'retry_after' => 60,
    ],

    'logout' => [
        // post_logout_redirect_uri: must be declared in the manifest (auth.post_logout_redirect_uris).
        // Null = the app's start page, which the default manifest declares.
        'post_logout_redirect' => null,

        /*
         * SDK 0.3, "Überall abmelden" (OpenID Connect Back-Channel Logout 1.0, round 2, Niels 2026-12-18). When a
         * person signs out in the hub, the hub calls this app server to server and every web session of that person
         * here ends (`hub.session` in the `web` group). API and MCP tokens stay: they are the person's own
         * connections (Claude, Kurzbefehle), not a browser on a shared computer.
         * Needs a cache all processes share for the replay guard (CACHE_STORE database/redis/file, never array) and
         * HUB_URL equal to the hub's APP_URL.
         */
        'backchannel' => [
            'enabled' => env('HUB_BACKCHANNEL_LOGOUT', true),
            'path' => 'auth/hub/backchannel-logout',
            'column' => 'hub_logged_out_at',
            'max_age' => 120,
            // false: bootstrap/app.php adds `hub.session` to the `web` group itself and runs it before `auth`
            // (appended by the package it ran after `auth`, and a signed-out request reached the page: a 500).
            'push_middleware' => false,
            'guard' => null,
        ],
    ],

    /*
     * The manifest served at /.well-known/nothing-to-do.json (protocol v0.1). `start_url`
     * defaults to APP_URL, `auth.redirect_uris` to the callback above when a client id is set.
     * Null switches the route off (e.g. when you host the file yourself).
     */
    // Step family (docs/steps/family.md): what nothing-to-do offers the hub. Same as the hub's
    // protocol/examples/nothing-to-do.manifest.json, with the `appointments` sink of the second step (built, link 7).
    'manifest' => [
        'protocol' => '0.1',
        'app' => [
            'id' => env('HUB_APP_ID') ?: 'nothing-to-do',
            'name' => 'nothing-to-do',
            // Persona review (Schülerin): the hub's „In nothing-to-do anmelden“ and the switcher open start_url. The
            // landing page at / sent a signed-out person through „Anmelden“ first; /board goes straight to the login
            // with „Mit nothing-to-do hub anmelden“ (and to the board when signed in).
            'start_url' => rtrim((string) env('APP_URL', 'http://localhost'), '/').'/board',
            'description' => 'Aufgaben, Board, Wochenplan und Fokus-Sessions.',
            'icons' => [['src' => '/icons/icon-512.png', 'type' => 'image/png', 'sizes' => '512x512']],
            'theme_color' => '#1F6B3B',
        ],
        'widgets' => [
            [
                'id' => 'deadlines', 'type' => 'agenda', 'title' => 'Deadlines',
                'description' => 'Was in den nächsten zwei Wochen fällig ist: „Muss bis“ und „Wäre schön bis“',
                'sizes' => ['m', 'l'],
                'data' => ['url' => '/api/hub/widgets/deadlines', 'refresh' => 300],
                'link' => '/board?due=1',
                'empty' => ['text' => 'Keine Deadlines in den nächsten zwei Wochen.', 'action' => ['label' => 'Zum Board', 'href' => '/board']],
            ],
            [
                // Hub family run: open To-Dos to tick off in the hub, not only what is marked for today.
                'id' => 'open', 'type' => 'checklist', 'title' => 'Offene To-Dos',
                'description' => 'Was in der Inbox und bei den To-Dos wartet, zum Abhaken',
                'sizes' => ['s', 'm'],
                'data' => ['url' => '/api/hub/widgets/open', 'refresh' => 120],
                'link' => '/board?open=todos',
                'empty' => ['text' => 'Nichts offen. Neues erfasst du unten oder im Board.', 'action' => ['label' => 'Zum Board', 'href' => '/board']],
                'actions' => ['toggle' => ['url' => '/api/hub/widgets/open/{id}/done', 'method' => 'PUT', 'undo' => true]],
            ],
            [
                'id' => 'today', 'type' => 'checklist', 'title' => 'Heute',
                'description' => 'Was heute fällig oder für heute vorgemerkt ist',
                'sizes' => ['s', 'm'],
                'data' => ['url' => '/api/hub/widgets/today', 'refresh' => 120],
                'link' => '/board',
                'empty' => ['text' => 'Heute ist nichts fällig. Deine offenen To-Dos stehen bei „Offene To-Dos“.', 'action' => ['label' => 'Zum Board', 'href' => '/board']],
                'actions' => ['toggle' => ['url' => '/api/hub/widgets/today/{id}/done', 'method' => 'PUT', 'undo' => true]],
            ],
            [
                'id' => 'capture', 'type' => 'form', 'title' => 'Schnell erfassen',
                'description' => 'Ein Gedanke, ein Satz – er landet in der Inbox und wird später sortiert',
                'sizes' => ['s', 'm'],
                'actions' => ['submit' => [
                    'url' => '/api/hub/widgets/capture', 'method' => 'POST', 'label' => 'In die Inbox',
                    'fields' => [
                        ['name' => 'title', 'label' => 'Was steht an?', 'input' => 'text', 'required' => true, 'max' => 200, 'placeholder' => 'z. B. Turnsack mitnehmen'],
                        // Hub family run: a deadline in the same step.
                        ['name' => 'due', 'label' => 'Deadline', 'input' => 'date', 'help' => 'Optional'],
                        ['name' => 'due_kind', 'label' => 'Art', 'input' => 'select', 'options' => [
                            ['value' => 'hard', 'label' => 'Muss bis'],
                            ['value' => 'soft', 'label' => 'Wäre schön bis'],
                        ]],
                    ],
                ]],
            ],
        ],
        'events' => [
            'emits' => [
                ['resource' => 'deadline', 'shape' => 'dated-item', 'label' => 'Deadlines', 'kinds' => ['deadline'], 'snapshot' => '/api/hub/resources/deadline'],
                ['resource' => 'block', 'shape' => 'dated-item', 'label' => 'Blöcke im Wochenplan', 'kinds' => ['event'], 'snapshot' => '/api/hub/resources/block'],
            ],
            'accepts' => [
                ['sink' => 'inbox', 'shape' => 'task', 'label' => 'Inbox', 'url' => '/api/hub/sinks/inbox'],
                // Link 7, the second step: appointments from the Kalender as read-only Termine in the week plan.
                ['sink' => 'appointments', 'shape' => 'dated-item', 'label' => 'Termine', 'kinds' => ['event'], 'url' => '/api/hub/sinks/appointments'],
            ],
        ],
    ],

    'events' => [
        'connection' => env('HUB_EVENTS_CONNECTION'),
        'queue' => env('HUB_EVENTS_QUEUE'),
    ],

    // Seconds the hub's public keys (JWKS) are cached.
    'jwks_cache' => 3600,

    // Sink deliveries older than this are refused (replay protection).
    'webhook_tolerance' => 300,
];
