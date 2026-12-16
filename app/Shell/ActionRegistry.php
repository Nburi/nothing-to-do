<?php

namespace App\Shell;

use InvalidArgumentException;

/**
 * The one list of actions both layouts expose (docs/REFACTOR_PLAN.md § 1, "Parity"; risk C8).
 *
 * Every entry point in a view is an <x-shell.action key="…" layout="…" mode="…">, which refuses
 * a key that is not listed here. ActionParityTest (A11) renders the shell in board and in session
 * mode and checks that every available action has an entry point in Werkbank and in Stapel.
 * Making an action available is one line here; the test then says where entry points are missing.
 */
final class ActionRegistry
{
    public const LAYOUTS = ['werkbank', 'stapel'];

    public const MODES = ['board', 'session'];

    /** key => [refactor step that builds it, available now, modes it exists in (default: both)] */
    private const ACTIONS = [
        'capture' => ['2.3', true],
        'sort' => ['2.3', true],
        'start' => ['2.2', true],
        'swap' => ['2.2', true],
        'battery' => ['2.2', true],
        'browse_later' => ['2.2', true],
        'reset' => ['3.2', true],
        'move_event' => ['4.1', true],
        'week_plan' => ['4.1', true],
        'pause_days' => ['4.1', true],
        'crunch' => ['4.2', true],
        'keep_mine' => ['3.4', true],
        'projects' => ['4.3', true],
        'important' => ['4.6', true],
        'reorder' => ['4.8', true],
        'edit' => ['4.9', true],
        'move' => ['4.9', true],
        'delete' => ['4.9', true],
        'done' => ['4.9', true],
        // Step focus-flex: the plan of the running session (lengths, add, remove with a reason, order) only
        // exists while a session runs; "Demnächst fällig" is one tap away in both modes.
        'plan' => ['focus-flex', true, ['session']],
        'due_soon' => ['focus-flex', true],
        // Step family: the app switcher. Only exists for a person connected to the nothing-to-do hub whose app list is
        // not empty (docs/family.md 4), so A11 checks it with a hub (ActionParityTest), not on every board.
        'apps' => ['family', true, null, 'hub'],
    ];

    /** @return list<Action> */
    public static function all(): array
    {
        $out = [];

        foreach (self::ACTIONS as $key => $entry) {
            $out[] = new Action($key, $entry[0], $entry[1], $entry[2] ?? self::MODES, $entry[3] ?? null);
        }

        return $out;
    }

    /** @return list<Action> */
    public static function available(): array
    {
        return array_values(array_filter(self::all(), fn (Action $a) => $a->available));
    }

    public static function has(string $key): bool
    {
        return array_key_exists($key, self::ACTIONS);
    }

    public static function get(string $key): Action
    {
        if (! self::has($key)) {
            throw new InvalidArgumentException("Unknown shell action [{$key}]. Register it in App\\Shell\\ActionRegistry.");
        }

        $entry = self::ACTIONS[$key];

        return new Action($key, $entry[0], $entry[1], $entry[2] ?? self::MODES, $entry[3] ?? null);
    }
}
