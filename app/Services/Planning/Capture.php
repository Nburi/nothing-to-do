<?php

namespace App\Services\Planning;

use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Refactor step 1.5 (R3): capture is one gesture. Whatever is typed or
 * dictated lands in the Inbox as it is; sorting it (list, size, dates) is
 * the daily sort's job (2.3). The capture line may name a list instead
 * (into()); the API and MCP keep capturing into the Inbox only. One place for every entry point: the capture
 * line (2.3), the REST endpoint for the iPhone Shortcut, the MCP tool.
 *
 * Titles up to MAX_LENGTH characters are kept whole (quality bar: 400
 * character titles). Whitespace is trimmed and runs of it collapse, so a
 * dictated line with a stray newline stays one readable title.
 */
final class Capture
{
    public const MAX_LENGTH = 500;

    /** Lists the capture line can file into directly (TEST_NOTES item 6); no choice is the Inbox. */
    public const LISTS = ['todos', 'tasks', 'later'];

    public function inbox(User $user, mixed $text): Task
    {
        $last = Task::forUser($user)->inList('inbox')->max('sort_order');

        return $user->tasks()->create([
            'title' => $this->text($text),
            'list' => 'inbox',
            'sort_order' => $last === null ? 0 : $last + 1,
        ]);
    }

    /**
     * Capture straight into To-dos, Tasks or Later. The item is captured into the Inbox and moved
     * in one transaction, so it lands exactly where a move from the ⋯ menu would put it.
     */
    public function into(User $user, mixed $text, string $list): Task
    {
        if (! in_array($list, self::LISTS, true)) {
            throw new \InvalidArgumentException("Cannot capture into [{$list}].");
        }

        return DB::transaction(fn () => app(ItemEditor::class)->move($user, $this->inbox($user, $text)->id, $list)['task']);
    }

    /** The typed or dictated line, trimmed and on one line; refused when empty or too long. */
    public function text(mixed $text): string
    {
        $clean = is_string($text) ? trim((string) preg_replace('/\s+/u', ' ', $text)) : $text;

        return Validator::make(['text' => $clean], [
            'text' => ['required', 'string', 'max:'.self::MAX_LENGTH],
        ], [
            'text.required' => __('capture.empty'),
            'text.string' => __('capture.empty'),
            'text.max' => __('capture.too_long', ['max' => self::MAX_LENGTH]),
        ])->validate()['text'];
    }
}
