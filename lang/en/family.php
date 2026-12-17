<?php

// Step family: nothing-to-do in the app family (the nothing-to-do hub). Nothing here shows without a hub
// (docs/family.md 2), and no text names HUB_URL, .env or a command (K2).
return [
    'shape' => [
        'hard' => 'Fixed deadline: :date',
        'soft' => 'Nice by :date',
        'block' => 'Block',
    ],

    'widget' => [
        'hard' => 'must',
        'soft' => 'nice by',
        'today' => 'today',
        'overdue' => 'overdue',
        'in_inbox' => 'Inbox',
        'todo' => 'To-do',
        'done' => '“:title” done.',
        'reopened' => '“:title” is open again.',
        'locked' => 'This is running in your session. Finish it there.',
        'captured' => 'In the inbox.',
        'capture_field' => 'What is on?',
    ],

    'account' => [
        'title' => 'Account',
        'signed_in_as' => 'Signed in as :name · :email',
        'logout' => 'Sign out',
        'profile' => 'Profile, password, data and deleting the account',
        'status_gone' => 'The nothing-to-do hub no longer knows this connection.',
        'status_gone_hint' => 'It may have been removed in the hub. Connect again so links arrive again; your data here stays as it is.',
        'status_unreachable' => '(The hub cannot be reached right now, the state is unknown.)',
        'reconnect' => 'Connect again',
        'hub_title' => 'nothing-to-do hub',
        'disconnect_note' => 'Links in the hub will then deliver nothing here any more.',
        'set_password' => 'Set a password',
        'set_password_intro' => 'So far you only sign in through the nothing-to-do hub. With a password of your own, email and password work too.',
        'password' => 'New password',
        'password_confirmation' => 'Repeat the password',
        'password_saved' => 'Your password is set. You can now also sign in with email and password.',
        'links_from_here' => 'From here: your deadlines and the blocks of your week plan can appear in the calendar.',
        'links_to_here' => 'To here: homework from the Agenda lands in your inbox. Appointments from the calendar sit in your week plan and take focus time there, with the way there and back; you change them in the calendar.',
        'links_consent' => 'You switch this on in the hub – nothing happens without you.',
        'links_manage' => 'Manage links in the hub',
        'failed_title' => 'Not everything reached the nothing-to-do hub.',
        'failed_count' => '{1} 1 report is waiting.|[2,*] :count reports are waiting.',
        'stuck' => 'Sending has been stuck for more than :minutes minutes. It continues as soon as it runs again.',
        'retry' => 'Send again',
        'retried' => 'Sending again.',
        'retry_none' => 'Nothing is waiting any more.',
    ],

    'switcher' => [
        'open' => 'Your apps',
        'here' => 'here',
        'current' => 'current app',
    ],

    'logout' => [
        'done' => 'You are signed out.',
    ],

    'thread' => [
        'from' => '↳ from :source',
        'open' => 'Open in :source',
    ],

    'profile' => [
        'set_password_title' => 'Set a password',
        'set_password_intro' => 'Your account has no password of its own yet, because you sign in through the nothing-to-do hub.',
        'delete_confirm_email' => 'Type your email address to confirm.',
        'delete_email_mismatch' => 'That is not the email address of this account.',
    ],
    // Hub family run: the hub sign-in button while it waits.
    'sign_in' => [
        'going' => 'Connecting to the nothing-to-do hub …',
        'slow' => 'The first time this can take up to 20 seconds.',
    ],
];
