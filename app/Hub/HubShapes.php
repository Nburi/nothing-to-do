<?php

namespace App\Hub;

use App\Models\EventCategory;
use App\Models\EventTemplate;
use App\Models\ScheduleEvent;
use App\Models\Task;
use App\Planning\Block;
use App\Support\Dates;
use Illuminate\Support\Str;

/**
 * What this app reports to the hub (docs/family.md 6.2), as `dated-item` shapes (protocol/schemas/shape-dated-item.json).
 *
 * - `deadline`: an own open task with a hard or soft deadline, all day on the date that binds first; the description says
 *   which kind it is. Never a task that arrived through a sink (loop protection), never an idea in Later (someday).
 * - `block`: one occurrence of the week plan in the next days, with its times, the category's colour and the buffers.
 */
final class HubShapes
{
    /** Days of the week plan that are reported, from today on. */
    public const BLOCK_DAYS = 14;

    /** The palette keys of categories in their Topografie colours (config/themes.php), as hex for other apps. */
    private const COLORS = [
        'overprint' => '#A4197D',
        'forest' => '#1F6B3B',
        'contour' => '#8F5F1F',
        'signal' => '#A8392A',
    ];

    /** @internal tests only: pretend the SDK's dated-item has (true) or lacks (false) the `done` field */
    public static ?bool $doneFieldOverride = null;

    private static ?bool $doneField = null;

    /**
     * Round 2 (Niels 2026-12-18, ".done: yes"): a finished task stays in the hub, ticked off, instead of vanishing.
     * The `done` field comes with SDK 0.3; until the installed SDK's dated-item schema knows it, a finished task goes
     * as `deleted`, as before (the 0.2 schema refuses unknown fields).
     */
    public static function sendsDone(): bool
    {
        if (self::$doneFieldOverride !== null) {
            return self::$doneFieldOverride;
        }

        return self::$doneField ??= (function (): bool {
            try {
                $file = rtrim(\NothingToDo\HubClient\Protocol::schemas(), '/\\').'/shape-dated-item.json';
                $schema = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;

                return isset($schema['properties']['done']);
            } catch (\Throwable) {
                return false;
            }
        })();
    }

    /** Whether a task is reported as a `deadline` at all (a finished one too, once the hub can show it ticked off). */
    public static function reportsDeadline(Task $task): bool
    {
        return $task->hub_link_id === null
            && (! $task->is_completed || self::sendsDone())
            && ! $task->trashed()
            && $task->list !== Task::LATER
            && ($task->hardDeadline() !== null || $task->softDeadline() !== null);
    }

    /** @return array<string, mixed> */
    public static function deadline(Task $task): array
    {
        $hard = $task->hardDeadline()?->toDateString();
        $soft = $task->softDeadline()?->toDateString();
        $binding = $hard === null ? $soft : ($soft === null ? $hard : min($hard, $soft));

        $lines = array_filter([
            // Stored in the hub and read later: always the date, with its weekday („Muss bis Sa 19.12.“).
            $hard !== null ? __('family.shape.hard', ['date' => \App\Services\Planning\DayLabel::dated($hard)]) : null,
            $soft !== null ? __('family.shape.soft', ['date' => \App\Services\Planning\DayLabel::dated($soft)]) : null,
        ]);

        return array_filter([
            'title' => Str::limit($task->title, 197),
            'start' => $binding,
            'all_day' => true,
            'kind' => 'deadline',
            'category' => $task->area?->name !== null ? Str::limit($task->area->name, 57) : null,
            'description' => implode("\n", $lines),
            'url' => url('/board'),
            // SDK 0.3: true when ticked off, false when open (or reopened), so the hub shows it either way.
            'done' => self::sendsDone() ? (bool) $task->is_completed : null,
        ], fn ($v) => $v !== null && $v !== '');
    }

    /**
     * @param  array<int, EventCategory>  $categories  by id
     * @param  array<int, array{0: int, 1: int}>  $templateBuffers  template id => [before, after]
     * @param  array<int, array{0: int, 1: int}>  $eventBuffers  schedule event id => [before, after]
     * @return array<string, mixed>
     */
    public static function block(Block $block, array $categories, array $templateBuffers, array $eventBuffers): array
    {
        $category = $block->categoryId !== null ? ($categories[$block->categoryId] ?? null) : null;
        [$before, $after] = $block->eventId !== null ? ($eventBuffers[$block->eventId] ?? [0, 0]) : ($templateBuffers[$block->templateId] ?? [0, 0]);
        $title = trim((string) ($block->title ?: $category?->name ?: __('family.shape.block')));

        return array_filter([
            'title' => Str::limit($title, 197),
            'start' => $block->start->toIso8601String(),
            'end' => $block->end->toIso8601String(),
            'all_day' => false,
            'kind' => 'event',
            'category' => $category?->name !== null ? Str::limit($category->name, 57) : null,
            'color' => self::COLORS[$category?->color ?? ''] ?? null,
            'buffer_before_minutes' => $before > 0 ? min(1440, $before) : null,
            'buffer_after_minutes' => $after > 0 ? min(1440, $after) : null,
            'url' => url('/board/week'),
        ], fn ($v) => $v !== null && $v !== '');
    }

    /** The stable id of one occurrence: its date and the template (or the one-off event) it comes from. */
    public static function blockId(Block $block): string
    {
        return $block->templateId !== null ? "{$block->date}.t{$block->templateId}" : "{$block->date}.e{$block->eventId}";
    }

    /** @return array{0: array<int, array{0: int, 1: int}>, 1: array<int, array{0: int, 1: int}>} buffers of templates and events */
    public static function buffers(int $userId): array
    {
        $read = fn ($rows) => $rows->mapWithKeys(fn ($r) => [$r->id => [(int) $r->buffer_before, (int) $r->buffer_after]])->all();

        return [
            $read(EventTemplate::where('user_id', $userId)->get(['id', 'buffer_before', 'buffer_after'])),
            $read(ScheduleEvent::where('user_id', $userId)->get(['id', 'buffer_before', 'buffer_after'])),
        ];
    }

    public static function fingerprint(array $data): string
    {
        return hash('sha256', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
