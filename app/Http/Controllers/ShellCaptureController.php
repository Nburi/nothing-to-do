<?php

namespace App\Http\Controllers;

use App\Models\Reminder;
use App\Models\Task;
use App\Models\User;
use App\Services\Planning\Capture;
use App\Services\Reminders;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;

/**
 * The capture line of the new app (R3, step 2.3). Plain JSON instead of a Livewire call, so the
 * Alpine island keeps the typed text and shows a calm message when the connection drops, and a
 * Livewire re-render never eats what is being typed. Same Capture service as the API (step 1.5).
 *
 * Optional target (TEST_NOTES item 6): To-do, Task, Später or Erinnerung (with a day). No target is
 * the Inbox, as before. The answer carries a signed undo URL, so "Rückgängig" can take back what this
 * capture made, wherever it landed, and nothing else.
 *
 * Decision 4 (2026-12-17): an optional deadline, `due_on` with `due_kind` (hard = "Muss bis", soft = "Wäre
 * schön bis"). The capture line recognises it in the text or the person picks it with the date chip
 * (resources/js/capture-date.js); the client sends it explicitly and the text without the date words, so
 * the server never guesses. Not for a reminder, which has its own day.
 */
class ShellCaptureController extends Controller
{
    /** How long "Rückgängig" can take a fresh capture back. */
    public const UNDO_MINUTES = 10;

    /** How many days ahead the Erinnerung chips offer (tomorrow first). */
    public const REMINDER_DAYS = 6;

    public const TARGETS = [...Capture::LISTS, 'reminder'];

    public function store(Request $request, Capture $capture): JsonResponse
    {
        $user = $request->user();
        $input = $request->validate([
            'target' => ['nullable', 'string', Rule::in(self::TARGETS)],
            'remind_on' => ['nullable', 'required_if:target,reminder', 'date_format:Y-m-d'],
            'due_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:'.$user->localToday()->toDateString(), 'before:'.$user->localToday()->addYears(10)->toDateString()],
            'due_kind' => ['nullable', 'required_with:due_on', Rule::in(['hard', 'soft'])],
        ], [
            'remind_on.required_if' => __('capture.line.day_missing'),
            'due_on.after_or_equal' => __('capture.due.past'),
            'due_on.*' => __('capture.due.invalid'),
            'due_kind.*' => __('capture.due.invalid'),
        ]);
        $target = $input['target'] ?? null;

        if ($target === 'reminder') {
            $reminder = Reminders::create($user, ['title' => $capture->text($request->input('text')), 'remind_on' => $input['remind_on']]);

            return response()->json([
                'id' => $reminder->id,
                'title' => $reminder->title,
                'message' => __('capture.saved_reminder', ['day' => self::dayLabel($user, $reminder->remind_on->toDateString())]),
                'undo_url' => $this->undoUrl('shell.capture.undo_reminder', ['reminder' => $reminder->id]),
            ], 201);
        }

        $task = $target === null
            ? $capture->inbox($user, $request->input('text'))
            : $capture->into($user, $request->input('text'), $target);

        $message = $target === null ? __('capture.saved') : __('capture.saved_to.'.$target);
        if (($input['due_on'] ?? null) !== null) {
            $hard = $input['due_kind'] === 'hard';
            $task->forceFill([$hard ? 'hard_deadline' : 'soft_deadline' => $input['due_on']])->save();
            // "Mi 23.12." ends with its own dot: one full stop, never two.
            $message .= ' '.rtrim(__($hard ? 'capture.due.saved_hard' : 'capture.due.saved_soft', ['day' => self::dueLabel($user, $input['due_on'])]), '.').'.';
        }

        return response()->json([
            'id' => $task->id,
            'title' => $task->title,
            'list' => $task->list,
            'inbox' => Task::forUser($user)->active()->inList('inbox')->count(),
            'message' => $message,
            'undo_url' => $this->undoUrl('shell.capture.undo', ['task' => $task->id]),
        ], 201);
    }

    /**
     * Undo a capture, only right after it was captured. Unsigned (the older client): only an untouched
     * Inbox item. Signed (the URL the capture answered with): the item it made, in whatever list.
     */
    public function destroy(Request $request, int $task): JsonResponse
    {
        $row = Task::forUser($request->user())
            ->whereKey($task)
            ->when(! $request->hasValidRelativeSignature(), fn ($query) => $query->where('list', 'inbox'))
            ->where('is_completed', false)
            ->where('created_at', '>=', now()->subMinutes(self::UNDO_MINUTES))
            ->first();

        if ($row === null) {
            return response()->json(['message' => __('capture.undo_gone')], 404);
        }

        $row->forceDelete();

        return response()->json(['message' => __('capture.undone')]);
    }

    /** Undo a reminder made by the capture line; the route is signed, so only that one. */
    public function destroyReminder(Request $request, int $reminder): JsonResponse
    {
        $row = Reminder::forUser($request->user())
            ->whereKey($reminder)
            ->where('created_at', '>=', now()->subMinutes(self::UNDO_MINUTES))
            ->first();

        if ($row === null) {
            return response()->json(['message' => __('capture.undo_gone_reminder')], 404);
        }

        Reminders::delete($row);

        return response()->json(['message' => __('capture.undone')]);
    }

    /**
     * The Erinnerung chips: tomorrow, the day after, then weekday names.
     *
     * @return list<array{date: string, label: string}>
     */
    public static function reminderDays(User $user): array
    {
        $today = $user->localToday();

        return array_map(function (int $ahead) use ($user, $today) {
            $date = $today->copy()->addDays($ahead)->toDateString();

            return ['date' => $date, 'label' => self::dayLabel($user, $date)];
        }, range(1, self::REMINDER_DAYS));
    }

    private static function dayLabel(User $user, string $date): string
    {
        $day = $user->localToday()->copy()->startOfDay();
        $ahead = (int) round($day->diffInDays(Carbon::parse($date)->startOfDay(), false));

        return match ($ahead) {
            0 => __('capture.days.today'),
            1 => __('capture.days.tomorrow'),
            2 => __('capture.days.after_tomorrow'),
            default => Carbon::parse($date)->locale(app()->getLocale())->isoFormat('dddd'),
        };
    }

    /**
     * The date chip's days for a deadline: today, then the next six.
     *
     * @return list<array{date: string, label: string}>
     */
    public static function dueDays(User $user): array
    {
        $today = $user->localToday();

        return array_map(function (int $ahead) use ($user, $today) {
            $date = $today->copy()->addDays($ahead)->toDateString();

            return ['date' => $date, 'label' => $ahead === 0 ? __('capture.days.today') : self::dayLabel($user, $date)];
        }, range(0, self::REMINDER_DAYS));
    }

    /** "heute", "morgen", or the weekday with the date: "Fr 19.12.". */
    public static function dueLabel(User $user, string $date): string
    {
        $ahead = (int) round($user->localToday()->copy()->startOfDay()->diffInDays(Carbon::parse($date)->startOfDay(), false));

        return match ($ahead) {
            0 => __('capture.days.today'),
            1 => __('capture.days.tomorrow'),
            default => Carbon::parse($date)->locale(app()->getLocale())->isoFormat('dd D.M.'),
        };
    }

    /** @param  array<string, int>  $parameters */
    private function undoUrl(string $route, array $parameters): string
    {
        return URL::temporarySignedRoute($route, now()->addMinutes(self::UNDO_MINUTES), $parameters, absolute: false);
    }
}
