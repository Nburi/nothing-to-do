<?php

namespace App\Livewire\Shell;

use App\Models\Area;
use App\Models\EventCategory;
use App\Models\EventTemplate;
use App\Models\ScheduleEvent;
use App\Models\User;
use App\Services\Planning\WeekPlanEditor;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Decision 7 (Niels, 2026-12-17): the week plan's first run for an empty account (persona review R1d-M2/M3,
 * R1m-M5). Before, the way to a first block crossed the settings (categories first) and two „+ Block“ with other
 * defaults. Now the empty Wochenplan asks two things on the spot:
 *
 * 1. „Wofür planst du Zeit?“ – one to three categories, each with „Blöcke sind Fokuszeit“ (the first one on) and,
 *    when the person has Bereiche, which of them it takes (all, for a focus category).
 * 2. „Wann?“ – the days and the time of each one's repeating block, with defaults that fit: a focus category
 *    Mon–Fri 18:00–19:30 (three sessions), another one a single evening hour.
 *
 * „Anlegen“ makes the categories and the repeating blocks through the same services as the settings and the grid;
 * „Rückgängig“ takes all of it back. „Selbst einrichten“ hides the first run for this visit. Nothing is forced.
 */
class WeekFirstRun extends Component
{
    public const MAX_ROWS = 3;

    public int $step = 1;

    /** @var list<array{name: string, focus: bool, days: list<int>, start: string, end: string, areas: list<int>}> */
    public array $rows = [];

    public bool $skipped = false;

    /** What „Anlegen“ made, for „Rückgängig“. @var array{categories: list<int>, templates: list<int>}|null */
    #[Locked]
    public ?array $made = null;

    public function mount(): void
    {
        $this->rows = [$this->row(true)];
    }

    #[Computed]
    public function user(): User
    {
        return Auth::user();
    }

    #[Computed]
    public function areas(): Collection
    {
        return Area::forUser($this->user)->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'color']);
    }

    /** Only for an account without categories and blocks (Week shows it then). */
    public static function wanted(User $user): bool
    {
        return $user->week_first_run_dismissed_at === null && self::possible($user);
    }

    /** An account without categories and blocks, where the first run fits (dismissed or not). */
    public static function possible(User $user): bool
    {
        return ! EventCategory::forUser($user)->exists()
            && ! EventTemplate::where('user_id', $user->id)->exists()
            && ! ScheduleEvent::where('user_id', $user->id)->exists();
    }

    public function addRow(): void
    {
        if (count($this->rows) < self::MAX_ROWS) {
            $this->rows[] = $this->row(false);
        }
    }

    public function removeRow(int $index): void
    {
        if (count($this->rows) > 1 && isset($this->rows[$index])) {
            array_splice($this->rows, $index, 1);
            $this->resetValidation();
        }
    }

    /** „Blöcke sind Fokuszeit“ on a row: switched on, it gets the focus defaults where it has none. */
    public function setFocus(int $index, bool $on): void
    {
        if (! isset($this->rows[$index])) {
            return;
        }
        $this->rows[$index]['focus'] = $on;
        if ($on) {
            $defaults = $this->row(true);
            $this->rows[$index]['days'] = $this->rows[$index]['days'] ?: $defaults['days'];
            $this->rows[$index]['areas'] = $this->rows[$index]['areas'] ?: $defaults['areas'];
        }
    }

    public function toggleDay(int $index, int $day): void
    {
        if (! isset($this->rows[$index]) || $day < 1 || $day > 7) {
            return;
        }
        $days = $this->rows[$index]['days'];
        $this->rows[$index]['days'] = in_array($day, $days, true)
            ? array_values(array_diff($days, [$day]))
            : collect([...$days, $day])->sort()->values()->all();
    }

    public function toggleArea(int $index, int $areaId): void
    {
        if (! isset($this->rows[$index])) {
            return;
        }
        $areas = $this->rows[$index]['areas'];
        $this->rows[$index]['areas'] = in_array($areaId, $areas, true) ? array_values(array_diff($areas, [$areaId])) : [...$areas, $areaId];
    }

    /** Step 1 → 2: the names must be there and differ. */
    public function next(): void
    {
        foreach ($this->rows as $i => $row) {
            $this->rows[$i]['name'] = trim((string) $row['name']);
        }
        $this->validate([
            'rows' => ['required', 'array', 'min:1', 'max:'.self::MAX_ROWS],
            'rows.*.name' => ['required', 'string', 'max:60', 'distinct:ignore_case'],
            'rows.*.focus' => ['boolean'],
        ], [
            'rows.*.name.required' => __('week.first_run.name_required'),
            'rows.*.name.max' => __('week.first_run.name_long'),
            'rows.*.name.distinct' => __('week.first_run.name_twice'),
        ]);


        $this->step = 2;
    }

    public function back(): void
    {
        $this->resetValidation();
        $this->step = 1;
    }

    /** „Anlegen“: the categories and their repeating blocks, all or nothing. */
    public function create(): void
    {
        if ($this->made !== null || ! self::wanted($this->user)) {
            $this->dispatch('week-plan-created');

            return;
        }

        $this->validate([
            'rows.*.start' => ['required', 'date_format:H:i'],
            'rows.*.end' => ['required', 'date_format:H:i'],
        ], ['rows.*.start.*' => __('week.first_run.time_invalid'), 'rows.*.end.*' => __('week.first_run.time_invalid')]);

        foreach ($this->rows as $i => $row) {
            if ($row['end'] <= $row['start']) {
                throw ValidationException::withMessages(["rows.{$i}.end" => __('week.first_run.end_after_start')]);
            }
            if ($row['focus'] && $row['days'] === []) {
                throw ValidationException::withMessages(["rows.{$i}.days" => __('week.first_run.days_needed')]);
            }
        }

        $editor = app(WeekPlanEditor::class);
        $made = ['categories' => [], 'templates' => []];
        DB::transaction(function () use ($editor, &$made) {
            foreach ($this->rows as $i => $row) {
                $category = $this->user->eventCategories()->create([
                    'name' => $row['name'],
                    'color' => ScheduleEvent::EVENT_COLORS[$i % count(ScheduleEvent::EVENT_COLORS)],
                    'pomodoro_enabled' => (bool) $row['focus'],
                    'sort_order' => (int) $this->user->eventCategories()->max('sort_order') + 1,
                ]);
                if ($row['areas'] !== []) {
                    $category->syncAreas($row['areas']);
                }
                $made['categories'][] = $category->id;

                if ($row['days'] !== []) {
                    $made['templates'][] = $editor->addRepeating($this->user, $row['days'], $row['start'], $row['end'], $category->id)->id;
                }
            }
        });

        $this->made = $made;
        $this->step = 3;
        $this->dispatch('week-plan-created');
    }

    /** „Rückgängig“: everything the first run made goes again; the first run is back at its second step. */
    public function undo(): void
    {
        if ($this->made === null) {
            return;
        }

        DB::transaction(function () {
            EventTemplate::where('user_id', $this->user->id)->whereIn('id', $this->made['templates'])->get()->each->delete();
            EventCategory::forUser($this->user)->whereIn('id', $this->made['categories'])->get()->each(function (EventCategory $c) {
                $c->areas()->detach();
                $c->delete();
            });
        });

        $this->made = null;
        $this->step = 2;
        $this->dispatch('week-plan-created');
    }

    public function skip(): void
    {
        // Hub family run: skipped is skipped for good, until „Mit Hilfe einrichten“ asks for it again.
        if ($this->made === null) {
            $this->user->forceFill(['week_first_run_dismissed_at' => now()])->save();
        }
        $this->skipped = true;
        $this->dispatch('week-first-run-skipped');
    }

    public function render(): View
    {
        return view('livewire.shell.week-first-run');
    }

    /** @return array{name: string, focus: bool, days: list<int>, start: string, end: string, areas: list<int>} */
    private function row(bool $focus): array
    {
        return [
            'name' => '',
            'focus' => $focus,
            'days' => $focus ? [1, 2, 3, 4, 5] : [],
            'start' => '18:00',
            'end' => $focus ? '19:30' : '19:00',
            // A focus category takes every Bereich at first, so no task is left without time (decision 1).
            'areas' => $focus ? Area::forUser(Auth::user())->pluck('id')->map(fn ($id) => (int) $id)->all() : [],
        ];
    }
}
