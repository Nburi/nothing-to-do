<?php

namespace App\Shell;

/**
 * Decision 7 (Niels, 2026-12-17): guided tours on the real interface, one per main feature. resources/js/guided-tour.js
 * runs them; Einstellungen › Rundgänge starts them (`?rundgang=<id>`). Never started by itself.
 *
 * A step is a page (route name and parameters) and a CSS target on it. The first visible match counts, so a target
 * can name the Werkbank's and the Stapel's element at once; a step without target (or with one that is not on
 * screen) shows its card in the middle. Texts: lang/<locale>/onboarding.php › tours.<id>.steps.<n>.
 * FirstRunAndToursTest renders every page and checks that every target is there.
 */
final class Tours
{
    /** @var array<string, list<array{route: string, params?: array<string, string>, target: ?string}>> */
    public const STEPS = [
        'erfassen' => [
            ['route' => 'shell.board', 'target' => '[data-guide="capture"]'],
            ['route' => 'shell.board', 'target' => '[data-guide="inbox"]'],
            ['route' => 'shell.board', 'target' => '[data-guide="lists"]'],
            ['route' => 'shell.board', 'target' => '[data-guide="suggestion"]'],
        ],
        'session' => [
            ['route' => 'shell.board', 'target' => '[data-guide="suggestion"]'],
            ['route' => 'shell.board', 'target' => null],
            ['route' => 'shell.board', 'target' => '[data-guide="battery"]'],
            ['route' => 'shell.board', 'target' => '[data-guide="reset"]'],
        ],
        'wochenplan' => [
            ['route' => 'shell.week', 'target' => '[data-guide="week-tabs"]'],
            ['route' => 'shell.week', 'target' => '[data-week-grid]'],
            ['route' => 'shell.week', 'target' => '[data-add-block]'],
            ['route' => 'shell.settings', 'target' => '#kategorien'],
        ],
        'projekte' => [
            ['route' => 'shell.projects', 'target' => '[data-guide="projects-new"]'],
            ['route' => 'shell.projects', 'target' => null],
            ['route' => 'shell.projects', 'target' => null],
        ],
        'deadlines' => [
            ['route' => 'shell.board', 'target' => '[data-guide="capture"]'],
            ['route' => 'shell.board', 'target' => '[data-guide="due-soon"]'],
            ['route' => 'shell.board', 'target' => null],
        ],
        'liste' => [
            ['route' => 'shell.board', 'target' => '[data-guide="lists"]'],
            ['route' => 'shell.settings', 'target' => '[data-time-tools]'],
        ],
    ];

    /**
     * The tours with their texts in the current language, for the layout's #tour-config.
     *
     * @return array<string, array{title: string, steps: list<array{page: string, target: ?string, title: string, body: string}>}>
     */
    public static function config(): array
    {
        $tours = [];
        foreach (self::STEPS as $id => $steps) {
            $tours[$id] = [
                'title' => __("onboarding.tours.{$id}.title"),
                'steps' => array_map(fn (array $step, int $n) => [
                    'page' => route($step['route'], $step['params'] ?? [], false),
                    'target' => $step['target'],
                    'title' => __("onboarding.tours.{$id}.steps.{$n}.title"),
                    'body' => __("onboarding.tours.{$id}.steps.{$n}.body"),
                ], $steps, array_keys($steps)),
            ];
        }

        return [
            'tours' => $tours,
            'labels' => [
                'next' => __('onboarding.tours.next'),
                'back' => __('onboarding.tours.back'),
                'done' => __('onboarding.tours.done'),
                'end' => __('onboarding.tours.end'),
                'of' => __('onboarding.tours.of'),
            ],
        ];
    }

    /** @return list<string> */
    public static function ids(): array
    {
        return array_keys(self::STEPS);
    }
}
