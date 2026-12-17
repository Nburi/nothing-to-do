<?php

namespace App\Planning\Session;

/**
 * The server-owned state of a user's session (risk C14). Stored as is; every
 * device renders from it, so a reload or a second device sees the same timer.
 * Instants are unix timestamps, which keeps the state timezone-free and
 * trivially serialisable.
 *
 * Step focus-flex added the work session around the pomodoros: its mode
 * (pomodoro or free), when it started, how much was worked, where it ends and
 * its plan. Rows stored before that read with the defaults (a pomodoro session
 * without plan), so a session running during the deploy carries on unchanged.
 */
final readonly class SessionState
{
    public const POMODORO = 'pomodoro';

    public const FREE = 'free';

    /**
     * @param  list<int>  $doneTaskIds  tasks finished on $counterDate
     * @param  ?int  $pauseEndsAt  set only while the evening reset holds the pomodoro (step d-reset-pause): when the
     *                             pause ends by itself. A pause the user made leaves it null and stays until Resume.
     * @param  string  $mode  self::POMODORO (25 / 5 / 15) or self::FREE (no breaks, the work session is counted up or down)
     * @param  ?int  $startedAt  when this work session began (unix), null while idle
     * @param  int  $workedBefore  seconds worked in earlier work phases of this work session (pomodoro mode)
     * @param  int  $taskWorkStart  the work clock (seconds) when the current task began, for "how long on this one"
     * @param  ?int  $targetMinutes  free mode: the length the user chose (work time, pauses do not count); null = open
     * @param  ?int  $blockEndsAt  the end of the work block the session runs in (unix, a wall-clock time); null = none
     * @param  list<int>  $plan  what comes after the current task, in order (the session plan)
     * @param  array<int, int>  $planMinutes  task id => minutes planned for it in this session (current and upcoming)
     * @param  list<int>  $removedIds  taken out of this session's plan: never put back by the engine during this session
     */
    public function __construct(
        public Phase $phase,
        public ?int $taskId = null,
        public ?int $phaseStartedAt = null,
        public ?int $pausedAt = null,
        public int $pausedSeconds = 0,
        public int $sessionsToday = 0,
        public ?string $counterDate = null,
        public array $doneTaskIds = [],
        public ?int $pauseEndsAt = null,
        public string $mode = self::POMODORO,
        public ?int $startedAt = null,
        public int $workedBefore = 0,
        public int $taskWorkStart = 0,
        public ?int $targetMinutes = null,
        public ?int $blockEndsAt = null,
        public array $plan = [],
        public array $planMinutes = [],
        public array $removedIds = [],
    ) {}

    public static function idle(): self
    {
        return new self(Phase::Idle);
    }

    public function isPaused(): bool
    {
        return $this->pausedAt !== null;
    }

    public function isFree(): bool
    {
        return $this->mode === self::FREE;
    }

    public function with(mixed ...$changes): self
    {
        return new self(...array_merge(get_object_vars($this), $changes));
    }

    /** Minutes planned for a task in this session, or null when none were set. */
    public function minutesFor(int $taskId): ?int
    {
        return $this->planMinutes[$taskId] ?? null;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $data = ['phase' => $this->phase->value] + get_object_vars($this);
        // JSON objects keep integer keys as strings; a list of pairs survives every encoder the same way.
        $data['planMinutes'] = array_map(fn (int $id, int $m) => [$id, $m], array_keys($this->planMinutes), $this->planMinutes);

        return $data;
    }

    /** @param  array<string, mixed>  $data */
    public static function fromArray(array $data): self
    {
        $minutes = [];
        foreach ($data['planMinutes'] ?? [] as $key => $pair) {
            if (is_array($pair) && count($pair) === 2) {
                $minutes[(int) $pair[0]] = (int) $pair[1];
            } elseif (is_numeric($pair)) {
                $minutes[(int) $key] = (int) $pair;
            }
        }

        return new self(
            Phase::from($data['phase']),
            $data['taskId'] ?? null,
            $data['phaseStartedAt'] ?? null,
            $data['pausedAt'] ?? null,
            (int) ($data['pausedSeconds'] ?? 0),
            (int) ($data['sessionsToday'] ?? 0),
            $data['counterDate'] ?? null,
            array_map('intval', $data['doneTaskIds'] ?? []),
            isset($data['pauseEndsAt']) ? (int) $data['pauseEndsAt'] : null,
            ($data['mode'] ?? self::POMODORO) === self::FREE ? self::FREE : self::POMODORO,
            isset($data['startedAt']) ? (int) $data['startedAt'] : null,
            (int) ($data['workedBefore'] ?? 0),
            (int) ($data['taskWorkStart'] ?? 0),
            isset($data['targetMinutes']) ? (int) $data['targetMinutes'] : null,
            isset($data['blockEndsAt']) ? (int) $data['blockEndsAt'] : null,
            array_values(array_map('intval', $data['plan'] ?? [])),
            $minutes,
            array_values(array_map('intval', $data['removedIds'] ?? [])),
        );
    }
}
