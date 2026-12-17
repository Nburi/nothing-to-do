<?php

// Refactor step 5.1: language setting, first-run tour. Short, plain, a little dry.
return [
    'language' => [
        'title' => 'Language',
        'intro' => 'Which language should the app talk to you in? Dates and numbers follow it.',
        'names' => [
            'de' => 'Deutsch',
            'en' => 'English',
        ],
        'applying' => 'Switching …',
        'unknown' => 'That language does not exist. Pick Deutsch or English.',
    ],

    'tour' => [
        'progress' => ':current of :total',
        'skip' => 'Skip',
        'back' => 'Back',
        'next' => 'Next',
        'done' => 'Let\'s go',
        'example' => 'Call the dentist',
        'step1' => [
            'title' => 'Everything lands in the Inbox first',
            'body' => 'One thought, one line: tap the plus (on a computer also the key C), write it down, Enter. That is all you need to do in the moment. Sorting comes later.',
        ],
        'step2' => [
            'title' => 'Once a day you sort',
            'body' => 'About two minutes, one card at a time: To-do, Task or Later. Everything else can wait until it is its turn.',
        ],
        'step3' => [
            'title' => 'In the evening the board folds away',
            'body' => 'The board suggests one thing. You tap Start, the board folds up, and what stays is the card, the first step and the timer.',
        ],
    ],

    'tour_card' => [
        'title' => 'Tour',
        'intro' => 'The short introduction from the first time: capture, sort, get going in the evening.',
        'open' => 'Show the introduction again',
    ],
    // Decision 7: guided tours on the real interface (App\Shell\Tours, resources/js/guided-tour.js).
    'tours' => [
        'title' => 'Tours',
        'intro' => 'Each tour shows one feature right on the screen. × (or Esc) stops it at any time.',
        'start' => 'Start',
        'next' => 'Next',
        'back' => 'Back',
        'done' => 'Done',
        'end' => 'End the tour',
        'of' => 'of',
        'erfassen' => [
            'title' => 'Capture and board',
            'steps' => [
                ['title' => 'Capture', 'body' => 'Everything on your mind goes in here: the C key on a computer, the plus on a phone. The line reads a date like “bis Freitag” by itself.'],
                ['title' => 'The Inbox', 'body' => 'New things land in the Inbox. From there you sort them to the To-Dos, the Tasks or Later.'],
                ['title' => 'To-Dos and Tasks', 'body' => 'To-Dos are small things without planning. Tasks have a size (Quick, Short, Long, Block) and are planned in sessions.'],
                ['title' => 'What is next', 'body' => 'As soon as you have focus time, nothing-to-do suggests one thing here; “Another” shows something else. Without a week plan you take something straight from a list.'],
            ],
        ],
        'session' => [
            'title' => 'Session and focus',
            'steps' => [
                ['title' => 'Start a session', 'body' => '“Start” begins a session: the board folds away, only the task, its first step and the timer stay.'],
                ['title' => 'The rhythm', 'body' => 'In the pomodoro rhythm 25 minutes of work and 5 minutes of break take turns. “Go on without rhythm” frees a running session; you choose the rhythm in the settings.'],
                ['title' => 'The battery', 'body' => 'The battery says how much energy you have. When it is low, nothing-to-do suggests smaller things.'],
                ['title' => 'Call it a day', 'body' => 'Ten quiet minutes to close the day. The board offers them in the evening; here you start them any time.'],
            ],
        ],
        'wochenplan' => [
            'title' => 'Week plan, categories and areas',
            'steps' => [
                ['title' => 'Schedule and week plan', 'body' => 'The schedule shows your days with dates, the week plan the template that is the same every week.'],
                ['title' => 'Blocks', 'body' => 'On a computer you drag a block in the grid, on a phone you press and hold. A block in a category with “Blocks are focus time” is focus time: nothing-to-do suggests tasks in it.'],
                ['title' => 'A block by hand', 'body' => 'Or add one with “Block” and pick days and time.'],
                ['title' => 'Categories and areas', 'body' => 'A category is time in the week plan, an area the topic of your tasks. Only areas linked to a category get focus time.'],
            ],
        ],
        'projekte' => [
            'title' => 'Projects, groups and “waits on”',
            'steps' => [
                ['title' => 'Project or group', 'body' => 'A project has stages and a roadmap, a group is a plain list of steps.'],
                ['title' => 'Waits on', 'body' => 'In a step’s ⋯ menu choose “waits on”: it steps back until the other one is done. This works only inside one project or group.'],
                ['title' => 'On the board', 'body' => 'Only the next two steps of each project and group are on the board. The rest waits here.'],
            ],
        ],
        'deadlines' => [
            'title' => 'Deadlines and “due soon”',
            'steps' => [
                ['title' => 'Due by, nice by', 'body' => '“Due by” is a fixed deadline, “Nice by” a wish. At capture you set it with “Date”, or just write “bis Freitag”.'],
                ['title' => 'Due soon', 'body' => 'This shows what has to come up soon, also what blocks another task.'],
                ['title' => 'When it gets tight', 'body' => 'When the focus time is not enough for your deadlines, the board says where it gets tight and suggests what helps: make it smaller, move it or add time.'],
            ],
        ],
        'liste' => [
            'title' => 'Just a list (no week plan)',
            'steps' => [
                ['title' => 'A plain list', 'body' => 'As long as your week plan is empty, the board is a list: capture, sort, finish. Nothing more needed.'],
                ['title' => 'Time when you want it', 'body' => 'The time line, battery and call it a day appear with the first block, or when you switch them on here.'],
            ],
        ],
    ],
];
