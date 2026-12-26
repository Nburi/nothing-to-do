<?php

namespace App\Livewire;

use App\Models\AgendaEntry;
use App\Models\Task;
use App\Services\AppModules;
use App\Services\DayPlanner;
use App\Services\ListConcepts;
use App\Services\Reminders;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The app-wide capture panel. Lives in the layout (not in TaskBoard) so it can
 * be opened from any page — that reach is the whole point of replacing the
 * board's three inline forms with one panel.
 *
 * Open/closed is *not* server state: it's ephemeral UI, so it lives in the
 * Alpine `quickCapture` store (see resources/js/app.js), exactly like the
 * project picker and the draw state. This component only owns what gets
 * written to the database.
 */
class QuickCapture extends Component
{
    /**
     * Capture targets, in the order the chip row renders them. The first three
     * are also the task `list` value they write; the last two go to entirely
     * different tables, which is why this isn't just Task::BOARD_LISTS.
     */
    public const TARGETS = ['inbox', 'todos', 'tasks', 'reminder', 'group', 'project', 'craft', 'agenda'];

    /** Targets that create a Task — the value doubles as the `list` column. */
    public const TASK_TARGETS = ['inbox', 'todos', 'tasks'];

    public string $title = '';

    public string $target = 'inbox';

    public ?string $deadline = null;

    public ?string $dueDate = null;

    /**
     * Pre-filled (never manually toggled from the panel itself) by the
     * "Eisenhower" concept's quadrant tap-to-create — see resetPanel()'s
     * $important/$dueDate params and board-eisenhower.blade.php's "+" per
     * quadrant. Every other capture path leaves this at its default and a
     * freshly captured task's importance is set afterward the same way it
     * always has been (the card's own title-tap), so this needed no new
     * chip/UI in the panel — only a pre-fill hook for one concept's own
     * entry point, exactly the "small, optional-params extension" scoped to
     * this session by PLAN_LIST_CONCEPTS.md §4.
     */
    public bool $important = false;

    public string $notes = '';

    /** One of Task::REPEAT_RULES' keys, or null — same choice as the edit sheet's "Wiederholen". */
    public ?string $repeatRule = null;

    /** A project to file the task into (task targets only); it then lands in the 'projects' list. */
    public ?int $projectId = null;

    /** The task the last save() wrote, for saveAndSplit(). */
    private ?int $createdTaskId = null;

    /**
     * Estimated duration in minutes, for the Planer's own math — never
     * required, mirrors the card-face quick-set field. Relevant for the same
     * targets that write a Task with a real list (todos/tasks/group — never
     * Inbox, which is out of scope for planning), plus Agenda homework
     * (never exams, which the Planer never touches either).
     */
    public ?int $duration = null;

    public string $whereToBegin = '';

    /**
     * Agenda fields. Unlike every other target's extras these are *required*,
     * not optional — an AgendaEntry has no meaning without a subject and a date
     * (see Agenda::save()). The panel mirrors that page's rules rather than
     * inventing looser ones.
     */
    public string $agendaType = 'homework';

    public string $subject = '';

    public ?string $date = null;

    /**
     * Reminder target ("Nicht vergessen", see App\Services\Reminders): which pushes it gets. The day
     * itself reuses $date, like the Agenda — it is reset when the target changes to anything else.
     */
    public bool $reminderEvening = true;

    public bool $reminderOnDay = true;

    /** Null = "nur ich"; a space id = the whole class sees it. Agenda target only. */
    public ?int $agendaSpaceId = null;

    /**
     * Group target. Either an existing group id, or null plus a name in
     * $newGroupName — which is how a group gets created from the keyboard at
     * all, since a group with no first task would be an empty shell.
     */
    public ?int $groupId = null;

    public string $newGroupName = '';

    /** Which of the group's own lists the task lands in. */
    public string $groupList = 'inbox';

    /**
     * The thing captured last, echoed back as a confirmation line so the panel
     * can stay open for the next entry without leaving any doubt that the
     * previous one landed. Null until something has been captured.
     *
     * @var array{title: string, label: string}|null
     */
    public ?array $captured = null;

    /**
     * ListConcepts' one QuickCapture hook: which target the panel opens on by
     * default — see ListConcepts::defaultCaptureList() for which concepts
     * want the Inbox default vs. writing straight to a real task.
     */
    public function mount(): void
    {
        $this->target = ListConcepts::defaultCaptureList(auth()->user());
    }

    /**
     * TARGETS filtered to modules the user hasn't hidden (Settings' "Module"
     * card) — 'craft' and 'agenda' map to their App\Services\AppModules key;
     * every other target is core Board functionality and always offered.
     * Hiding a module has to remove its capture entry point too, or "hide
     * everything except Agenda" would stay half-done.
     *
     * Under the "Simple"/"Kanban" concepts, Inbox/To-Dos/Tasks additionally
     * collapse into the single 'tasks' target, and under "Eisenhower" To-Dos/
     * Tasks collapse into the single 'inbox' target — none of the three
     * distinguishes `list` for display (see ListConcepts,
     * PLAN_LIST_CONCEPTS.md §4), so offering three separate chips advertises
     * a distinction that doesn't exist under any of them. Whichever chip is
     * kept is not a new target: it's already what
     * ListConcepts::defaultCaptureList() returns for that concept, and
     * QuickCapture::save()'s 'default' arm already writes any TASK_TARGETS
     * value straight to `list`, so no new capture logic exists either — only
     * which chips are offered changes.
     *
     * @return list<string>
     */
    #[Computed]
    public function availableTargets(): array
    {
        $user = auth()->user();

        $targets = array_values(array_filter(self::TARGETS, function (string $target) use ($user) {
            $moduleKey = match ($target) {
                'craft' => 'crafts',
                'agenda' => 'agenda',
                default => null,
            };

            return $moduleKey === null || AppModules::isVisible($user, $moduleKey);
        }));

        if (in_array(ListConcepts::for($user), ['simple', 'kanban'], true)) {
            $targets = array_values(array_filter($targets, fn (string $t) => ! in_array($t, ['inbox', 'todos'], true)));
        }

        if (ListConcepts::for($user) === 'eisenhower') {
            $targets = array_values(array_filter($targets, fn (string $t) => ! in_array($t, ['todos', 'tasks'], true)));
        }

        return $targets;
    }

    /**
     * Human label per target — used for the chips and the confirmation line.
     * 'tasks' reads "Aufgabe" under the "Simple"/"Kanban" concepts (see
     * availableTargets() above) rather than "Task" — once Inbox/To-Dos are
     * gone from the chip row, "Task" would misleadingly imply the size
     * distinction 3 Things makes, which neither concept has. 'inbox' reads
     * "Aufgabe" under "Eisenhower" for the same reason — "Inbox" would
     * misleadingly imply an unsorted/triage step that concept doesn't have
     * either (a captured task already lands in the right quadrant via its
     * is_important/isUrgent() flags).
     */
    public static function labelFor(string $target): string
    {
        if ($target === 'tasks' && auth()->user() && in_array(ListConcepts::for(auth()->user()), ['simple', 'kanban'], true)) {
            return 'Aufgabe';
        }

        if ($target === 'inbox' && auth()->user() && ListConcepts::for(auth()->user()) === 'eisenhower') {
            return 'Aufgabe';
        }

        return match ($target) {
            'todos' => 'To-Do',
            'tasks' => 'Task',
            'reminder' => 'Erinnerung',
            'group' => 'Gruppe',
            'project' => 'Projekt',
            'craft' => 'Bastelidee',
            'agenda' => 'Agenda',
            default => 'Inbox',
        };
    }

    /** Distinct subjects already used — same suggestion source as the Agenda page's Fach field. */
    #[Computed]
    public function existingSubjects(): Collection
    {
        return AgendaEntry::query()
            ->visibleTo(auth()->user())
            ->select('subject')
            ->distinct()
            ->orderBy('subject')
            ->pluck('subject');
    }

    /**
     * The quick day choices of the reminder target: tomorrow, the day after and then the next
     * five days by weekday name — the way "Mittwoch" is actually said. Today is deliberately not
     * offered as a chip (a reminder for right now is a task); the date field still accepts it.
     *
     * @return list<array{date: string, label: string}>
     */
    #[Computed]
    public function reminderDays(): array
    {
        $today = auth()->user()->localToday();
        $wd = ['Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag'];
        $days = [];

        for ($i = 1; $i <= 7; $i++) {
            $day = $today->copy()->addDays($i);
            $days[] = [
                'date' => $day->toDateString(),
                'label' => match ($i) {
                    1 => 'Morgen',
                    2 => 'Übermorgen',
                    default => $wd[$day->dayOfWeek],
                },
            ];
        }

        return $days;
    }

    /** The projects a captured task can be filed into. */
    #[Computed]
    public function projects(): Collection
    {
        return auth()->user()->projects()->ordered()->get();
    }

    /** The task groups a captured task can be filed into. */
    #[Computed]
    public function taskGroups(): Collection
    {
        return auth()->user()->taskGroups()->ordered()->get();
    }

    /** The classes this user can file an agenda entry into. Empty for most users. */
    #[Computed]
    public function agendaSpaces(): Collection
    {
        return auth()->user()->agendaSpaces()->ordered()->get();
    }

    /**
     * The "Für" default when the agenda target is freshly selected — same
     * reasoning as Agenda::openCreateForm()'s equivalent default: which class
     * is meant is only unambiguous when there's exactly one. Two or more stays
     * private, same as before.
     */
    private function defaultAgendaSpaceId(): ?int
    {
        return $this->agendaSpaces->count() === 1 ? $this->agendaSpaces->first()->id : null;
    }

    /** The notes buffer rendered to safe HTML for the panel's preview (task targets only). */
    #[Computed]
    public function notesHtml(): string
    {
        return Task::renderNotesMarkdown($this->notes);
    }

    public function setTarget(string $target): void
    {
        if (! in_array($target, $this->availableTargets, true)) {
            return; // a target that isn't ours — or that's currently hidden — is simply ignored, never trusted
        }

        $this->target = $target;

        // Fields that don't exist for the new target would otherwise be carried
        // along invisibly and written on the next save. A group capture writes a
        // task, so it keeps the task fields.
        if (! in_array($target, [...self::TASK_TARGETS, 'group'], true)) {
            $this->dueDate = null;
            $this->notes = '';
            $this->repeatRule = null;
        }

        // A project takes single tasks only — a group task can't also be in a project.
        if (! in_array($target, self::TASK_TARGETS, true)) {
            $this->projectId = null;
        }

        // Duration is narrower than deadline/notes above: Inbox writes a Task
        // too, but it's out of the Planer's scope (untriaged), so it doesn't
        // get asked for one either — same rule as the card-face ghost.
        if (! in_array($target, ['todos', 'tasks', 'group'], true)) {
            $this->duration = null;
        }

        if ($target !== 'group') {
            $this->groupId = null;
            $this->newGroupName = '';
            $this->groupList = 'inbox';
        }

        if ($target !== 'craft') {
            $this->whereToBegin = '';
        } else {
            $this->deadline = null;
        }

        // The date field is shared by the Agenda and the reminder target; any other target drops it.
        if (! in_array($target, ['agenda', 'reminder'], true)) {
            $this->date = null;
        }

        if ($target === 'reminder') {
            $tomorrow = auth()->user()->localToday()->addDay()->toDateString();

            if ($this->date === null || $this->date < auth()->user()->localToday()->toDateString()) {
                $this->date = $tomorrow;
            }
        }

        if ($target !== 'agenda') {
            $this->subject = '';
            $this->agendaType = 'homework';
            $this->agendaSpaceId = null;
        } else {
            $this->deadline = null;
            $this->agendaSpaceId = $this->defaultAgendaSpaceId();
        }

        $this->resetValidation();
    }

    /**
     * Clears everything, including the confirmation line. Fired by the Alpine
     * store the moment the panel opens, so every session starts clean rather
     * than showing the last one's leftovers.
     *
     * `$target` lets the trigger open the panel on a chip other than Inbox —
     * a page about one specific kind of thing should capture that thing. An
     * unknown value falls back to the Inbox default rather than being trusted.
     *
     * `$important`/`$dueDate` are the "Eisenhower" concept's one capture hook
     * (board-eisenhower.blade.php's per-quadrant "+"): pre-fill the two flags
     * that decide which quadrant a freshly captured task lands in, so tapping
     * a specific quadrant to add something doesn't always dump it into
     * "Nicht wichtig & Nicht dringend" and require a manual drag afterward.
     * No other target/page passes these, so every other capture path is
     * unaffected — $important stays false and $dueDate stays whatever the
     * reset above already cleared it to.
     */
    #[On('quick-capture-opened')]
    public function resetPanel(?string $target = null, ?int $groupId = null, ?bool $important = null, ?string $dueDate = null, ?string $title = null): void
    {
        $this->reset(['title', 'target', 'deadline', 'dueDate', 'important', 'duration', 'notes', 'whereToBegin', 'captured', 'agendaType', 'subject', 'date', 'agendaSpaceId', 'groupId', 'newGroupName', 'groupList', 'reminderEvening', 'reminderOnDay', 'repeatRule', 'projectId']);
        $this->resetValidation();

        // reset() restores 'target' to its bare class-declared default
        // ('inbox'), not mount()'s concept-aware value — recompute it
        // explicitly so a re-opened panel still honors ListConcepts.
        $this->target = ListConcepts::defaultCaptureList(auth()->user());

        if ($target !== null && in_array($target, $this->availableTargets, true)) {
            $this->target = $target;
        }

        if ($important !== null) {
            $this->important = $important;
        }

        if ($dueDate !== null) {
            $this->dueDate = $dueDate;
        }

        // The command palette's "erfassen" action: the sentence the user just
        // typed there arrives pre-filled, so nothing has to be typed twice.
        // Trimmed and capped like the field's own validation would.
        if ($title !== null && trim($title) !== '') {
            $this->title = mb_substr(trim($title), 0, 255);
        }

        if ($this->target === 'reminder') {
            $this->date = auth()->user()->localToday()->addDay()->toDateString();
        }

        // Opened straight onto the agenda target (e.g. Agenda's own page-matching
        // preselect) gets the same single-class default as setTarget() below.
        if ($this->target === 'agenda') {
            $this->agendaSpaceId = $this->defaultAgendaSpaceId();
        }

        // Opened from inside a group: preselect it, so the panel doesn't ask for
        // a name for a new group while standing in an existing one. Checked
        // against the user's own groups — the id comes from the page, but it is
        // still an id arriving from the client.
        if ($groupId !== null && $this->taskGroups->contains('id', $groupId)) {
            $this->groupId = $groupId;
        }
    }

    /**
     * Writes the entry and keeps the panel open with an empty title, so several
     * things can be dumped in a row — the same way the old inline bars stayed
     * put after adding. Closing is always an explicit Escape / click-outside.
     */
    public function save(): void
    {
        $this->title = trim($this->title);
        $this->whereToBegin = trim($this->whereToBegin);
        $this->subject = trim($this->subject);
        $this->newGroupName = trim($this->newGroupName);

        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'target' => ['required', Rule::in($this->availableTargets)],
            'deadline' => ['nullable', 'date'],
            'dueDate' => ['nullable', 'date'],
            'duration' => ['nullable', 'integer', 'min:1', 'max:600'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'whereToBegin' => ['nullable', 'string', 'max:2000'],
            'repeatRule' => ['nullable', Rule::in(array_keys(Task::REPEAT_RULES))],
            'projectId' => ['nullable', 'integer', Rule::exists('projects', 'id')->where('user_id', auth()->id())],
        ];

        // Agenda's extras are required, so they're only enforced when that's the
        // chosen target — otherwise every other capture would demand a Fach.
        if ($this->target === 'agenda') {
            $rules['agendaType'] = ['required', Rule::in(array_keys(AgendaEntry::TYPES))];
            $rules['subject'] = ['required', 'string', 'max:100'];
            $rules['date'] = ['required', 'date'];
            // Same authorization boundary as Agenda::saveEntry(): a space id is
            // only acceptable if it's one this user actually belongs to.
            $rules['agendaSpaceId'] = ['nullable', 'integer', Rule::in($this->agendaSpaces->pluck('id'))];
        }

        // A reminder needs its day (never in the past) and is a little shorter than a task title.
        if ($this->target === 'reminder') {
            $rules['title'] = ['required', 'string', 'max:'.Reminders::TITLE_MAX];
            $rules['date'] = ['required', 'date_format:Y-m-d', 'after_or_equal:'.auth()->user()->localToday()->toDateString()];
            $rules['reminderEvening'] = ['boolean'];
            $rules['reminderOnDay'] = ['boolean'];
        }

        // A group capture needs a group: either an existing one, or a name for a
        // new one. Requiring one of the two is what keeps empty shells from
        // being created — a group's reason to exist is the tasks in it.
        if ($this->target === 'group') {
            $rules['groupId'] = ['nullable', 'integer', Rule::in($this->taskGroups->pluck('id'))];
            $rules['newGroupName'] = [$this->groupId === null ? 'required' : 'nullable', 'string', 'max:255'];
            $rules['groupList'] = ['required', Rule::in(Task::BOARD_LISTS)];
        }

        $this->validate($rules);

        $user = auth()->user();
        $title = $this->title;
        $notes = trim($this->notes);

        if ($this->target === 'reminder') {
            $reminder = Reminders::create($user, [
                'title' => $title,
                'remind_on' => $this->date,
                'notify_evening_before' => $this->reminderEvening,
                'notify_on_day' => $this->reminderOnDay,
            ]);

            // Day and the two switches survive, like the Agenda's Fach: writing down the shoes and the
            // water bottle for the same Wednesday is the normal case.
            $this->captured = ['title' => $title, 'label' => 'Erinnerung · '.$reminder->dateLabel($user->localToday())];
            $this->reset(['title']);
            $this->dispatch('captured');
            $this->dispatch('reminders-changed');

            return;
        }

        if ($this->target === 'group') {
            $group = $this->groupId !== null
                ? $this->taskGroups->firstWhere('id', $this->groupId)
                : $user->taskGroups()->create(['name' => $this->newGroupName, 'sort_order' => 0]);

            $task = $user->tasks()->create([
                'title' => $title,
                'list' => $this->groupList,
                'group_id' => $group->id,
                'deadline' => $this->deadline ?: null,
                'due_date' => $this->dueDate ?: null,
                'duration_minutes' => $this->duration ?: null,
                'notes' => $notes !== '' ? $notes : null,
                'repeat_rule' => $this->repeatRule ?: null,
                'sort_order' => 0,
            ]);
            $this->createdTaskId = $task->id;

            // A group created here becomes the selected one, so the next capture
            // lands in it too — writing down three steps of one thing in a row
            // is the normal case, exactly like the Agenda's Fach.
            $this->groupId = $group->id;
            $this->newGroupName = '';

            $this->captured = ['title' => $title, 'label' => 'Gruppe · '.$group->name];
            $this->reset(['title', 'deadline', 'dueDate', 'important', 'duration', 'notes', 'whereToBegin', 'repeatRule']);
            $this->dispatch('captured');

            return;
        }

        $projectId = in_array($this->target, self::TASK_TARGETS, true) ? $this->projectId : null;

        $created = match ($this->target) {
            'project' => $user->projects()->create([
                'name' => $title,
                'deadline' => $this->deadline ?: null,
                'sort_order' => 0,
            ]),
            'craft' => $user->craftIdeas()->create([
                'title' => $title,
                'where_to_begin' => $this->whereToBegin !== '' ? $this->whereToBegin : null,
            ]),
            'agenda' => $user->agendaEntries()->create([
                'type' => $this->agendaType,
                'subject' => $this->subject,
                'title' => $title,
                'date' => $this->date,
                // Only meaningful for homework — the field isn't even shown for an
                // exam, but guard explicitly the same way Agenda::saveEntry() does.
                'duration_minutes' => $this->agendaType === 'homework' ? ($this->duration ?: null) : null,
                'agenda_space_id' => $this->agendaSpaceId,
            ]),
            default => $user->tasks()->create([
                'title' => $title,
                'list' => $projectId !== null ? 'projects' : $this->target,
                'project_id' => $projectId,
                'repeat_rule' => $this->repeatRule ?: null,
                'is_important' => $this->important,
                'deadline' => $this->deadline ?: null,
                'due_date' => $this->dueDate ?: null,
                // Re-checked here, not just relied on from setTarget()'s clearing —
                // this 'default' arm also covers Inbox, which never gets a duration
                // (out of the Planer's scope), so a stale/crafted value must never
                // slip through just because the property happened to hold one.
                'duration_minutes' => $projectId !== null || in_array($this->target, ['todos', 'tasks', 'group'], true) ? ($this->duration ?: null) : null,
                'notes' => $notes !== '' ? $notes : null,
                'sort_order' => 0,
            ]),
        };

        if ($created instanceof Task) {
            $this->createdTaskId = $created->id;
        }

        // Name the class in the confirmation when one was chosen. Sharing is the
        // one capture here with a consequence beyond your own list, so "→ Agenda"
        // alone would hide the part worth double-checking.
        $label = self::labelFor($this->target);

        if ($this->target === 'agenda' && $this->agendaSpaceId !== null) {
            $label .= ' · '.$this->agendaSpaces->firstWhere('id', $this->agendaSpaceId)?->name;
        }

        if ($projectId !== null) {
            $label = 'Projekt · '.$this->projects->firstWhere('id', $projectId)?->name;
        }

        $this->captured = ['title' => $title, 'label' => $label];

        // The target deliberately survives: capturing three To-Dos in a row
        // shouldn't mean re-picking the chip every time. Agenda's Fach, date,
        // type and class survive for the same reason — writing down three things
        // the teacher just set, all for the same class, is the normal case.
        // Project and repeat are cleared too: the fields fold away after a capture, so a
        // kept value would apply to the next task without being visible.
        $this->reset(['title', 'deadline', 'dueDate', 'important', 'duration', 'notes', 'whereToBegin', 'repeatRule', 'projectId']);

        $this->dispatch('captured');
    }

    /**
     * "Aufteilen" needs a stored task, so it saves first and hands the new task
     * to the split sheet. The panel closes, because it sits above that sheet.
     */
    public function saveAndSplit(): void
    {
        $this->createdTaskId = null;
        $this->save();

        $user = auth()->user();
        $task = $this->createdTaskId !== null ? $user->tasks()->find($this->createdTaskId) : null;

        if ($task === null || ! DayPlanner::canSplit($user, $task)) {
            return;
        }

        $this->dispatch('quick-capture-close');
        $this->dispatch('open-split-sheet', taskId: $task->id);
    }

    /** @return array<string, string> */
    protected function messages(): array
    {
        return [
            'title.required' => 'Ohne Titel geht es nicht.',
            'deadline.date' => 'Das ist kein gültiges Datum.',
            'dueDate.date' => 'Das ist kein gültiges Datum.',
            'repeatRule.in' => 'Diese Wiederholung gibt es nicht.',
            'projectId.exists' => 'Dieses Projekt gibt es nicht.',
            'notes.max' => 'Das ist zu lang — höchstens 5000 Zeichen.',
            'whereToBegin.max' => 'Das ist zu lang — höchstens 2000 Zeichen.',
            'subject.required' => 'Für die Agenda fehlt noch das Fach.',
            'subject.max' => 'Das Fach ist zu lang — höchstens 100 Zeichen.',
            'date.required' => 'Für die Agenda fehlt noch das Datum.',
            'date.date' => 'Das ist kein gültiges Datum.',
            'date.after_or_equal' => 'Das liegt schon in der Vergangenheit.',
            'date.date_format' => 'Das ist kein gültiges Datum.',
            'title.max' => 'Zu lang — höchstens :max Zeichen.',
            'newGroupName.required' => 'Wähle eine Gruppe oder gib einer neuen einen Namen.',
            'newGroupName.max' => 'Der Gruppenname ist zu lang — höchstens 255 Zeichen.',
        ];
    }

    public function render()
    {
        return view('livewire.quick-capture');
    }
}
