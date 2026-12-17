<?php

namespace App\Services\Planning;

use App\Models\Task;
use App\Models\User;
use App\Planning\Session\Phase;
use App\Planning\Session\SessionEngine;
use App\Planning\Session\SessionState;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * The plan of a running work session as the focus screen and the API show it (step focus-flex): the current
 * task, then what comes after it, each with the minutes planned for it, and the planned work against the work
 * time left. Read-only. Tasks finished or deleted elsewhere since they were planned simply drop out.
 */
final readonly class SessionPlan
{
    /**
     * @param  Collection<int, array{task: Task, minutes: int}>  $upcoming  in order
     */
    public function __construct(
        public ?Task $current,
        public int $currentMinutes,
        public int $currentLeftMinutes,
        public Collection $upcoming,
        public int $plannedMinutes,
        public ?int $workMinutesLeft,
        public int $currentOverMinutes = 0,
    ) {}

    public static function of(User $user, SessionState $state, SessionEngine $engine, CarbonImmutable $now): self
    {
        if ($state->phase === Phase::Idle) {
            return new self(null, 0, 0, collect(), 0, null);
        }

        $ids = array_values(array_filter([$state->taskId, ...$state->plan]));
        $tasks = $ids === [] ? collect() : Task::forUser($user)->active()->with('area')->whereIn('id', $ids)->get()->keyBy('id');
        $minutes = fn (Task $t): int => $state->minutesFor($t->id)
            ?? min(SessionEngine::MAX_ITEM_MINUTES, max(SessionEngine::MIN_MINUTES, $t->toPlannedTask()->remainingMinutes()));

        $current = $state->taskId === null ? null : $tasks->get($state->taskId);
        $currentMinutes = $current === null ? 0 : $minutes($current);
        $worked = $state->phase === Phase::Work ? intdiv($engine->taskWorkedSeconds($state, $now), 60) : 0;
        $currentLeft = max(0, $currentMinutes - $worked);
        $currentOver = $current === null ? 0 : max(0, $worked - $currentMinutes);

        $upcoming = collect($state->plan)
            ->map(fn (int $id) => $tasks->get($id))
            ->filter()
            ->map(fn (Task $t) => ['task' => $t, 'minutes' => $minutes($t)])
            ->values();

        $left = $engine->workSecondsLeft($state, $now);

        return new self(
            $current,
            $currentMinutes,
            $currentLeft,
            $upcoming,
            $currentLeft + (int) $upcoming->sum('minutes'),
            // Rounded up (persona review R0a/R1): a plan that just fits is not „1 min mehr geplant“ seconds after the start,
            // and the plan never says „Zeit um“ while the timer still runs.
            $left === null ? null : intdiv($left + 59, 60),
            $currentOver,
        );
    }

    /** Minutes planned beyond the work time left (0 when it fits or the session is open). */
    public function overBy(): int
    {
        return $this->workMinutesLeft === null ? 0 : max(0, $this->plannedMinutes - $this->workMinutesLeft);
    }

    /** @return list<int> the tasks in this plan, current first */
    public function ids(): array
    {
        return array_values(array_filter([$this->current?->id, ...$this->upcoming->map(fn (array $r) => $r['task']->id)->all()]));
    }

    /** @return array<string, mixed> for the API and MCP */
    public function toArray(): array
    {
        $row = fn (Task $t, int $m) => ['task_id' => $t->id, 'title' => $t->title, 'list' => $t->list, 'minutes' => $m];

        return [
            'current' => $this->current === null ? null : [...$row($this->current, $this->currentMinutes), 'minutes_left' => $this->currentLeftMinutes],
            'upcoming' => $this->upcoming->map(fn (array $r) => $row($r['task'], $r['minutes']))->all(),
            'planned_minutes' => $this->plannedMinutes,
            'work_minutes_left' => $this->workMinutesLeft,
            'over_by_minutes' => $this->overBy(),
        ];
    }
}
