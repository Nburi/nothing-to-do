<?php

namespace App\Livewire\Shell;

use App\Livewire\Concerns\ManagesMembership;
use App\Livewire\Concerns\ManagesNotes;
use App\Livewire\Concerns\ManagesStepMoves;
use App\Models\ProjectStage;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Models\User;
use App\Planning\Session\Phase;
use App\Services\FocusSession;
use App\Services\Projects\NextSteps;
use App\Services\Projects\ProjectEditor;
use App\Support\TaskMutator;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Step 4.3: one group. A few tasks of one list in the group's order; the first two are what the
 * board shows. New steps land in the group's list. Step 4.3b: note cards with #tags (ManagesNotes).
 * Step 4.3c: steps move by dragging, keyboard or the ⋯ menu within the one list (ManagesStepMoves).
 * Step 4.3d: board tasks of the group's list move in and out, the group can be deleted (ManagesMembership).
 */
#[Layout('layouts.shell')]
class GroupPage extends Component
{
    use ManagesMembership;
    use ManagesNotes;
    use ManagesStepMoves;

    #[Locked]
    public int $groupId;

    public ?string $notice = null;

    /** What the notice's "Rückgängig" restores. */
    #[Locked]
    public ?array $undo = null;

    public bool $editingName = false;

    public string $name = '';

    public string $newStep = '';

    public function mount(int $group): void
    {
        $this->groupId = TaskGroup::forUser(Auth::user())->findOrFail($group)->id;
    }

    #[Computed]
    public function user(): User
    {
        return Auth::user();
    }

    #[Computed]
    public function group(): TaskGroup
    {
        return TaskGroup::forUser($this->user)->findOrFail($this->groupId);
    }

    /** @return Collection<int, Task> */
    #[Computed]
    public function steps(): Collection
    {
        return $this->group->tasks()->where('is_completed', false)->with(['area', 'waitsOn:id,title,is_completed'])->orderBy('sort_order')->orderBy('id')->get();
    }

    /** The next steps: the first open ones that wait on nothing open (decision 8: a group has "Wartet auf" too). */
    #[Computed]
    public function nextIds(): array
    {
        return $this->steps
            ->reject(fn (Task $t) => $t->waitsOn !== null && ! $t->waitsOn->is_completed)
            ->take(NextSteps::VISIBLE)->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    /** "Wartet auf …" (decision 8): a step waits on another open step of this group, or on nothing. */
    public function setWaitsOn(int $id, string $onId): void
    {
        $this->guard(function () use ($id, $onId) {
            try {
                app(ProjectEditor::class)->setWaitsOn($this->step($id), $onId === '' ? null : $this->step((int) $onId));
            } catch (\InvalidArgumentException) {
                $this->notice = __('projects.errors.loop');
            }
        });
    }

    #[Computed]
    public function doneCount(): int
    {
        return $this->group->tasks()->where('is_completed', true)->count();
    }

    #[Computed]
    public function locked(): bool
    {
        return app(FocusSession::class)->current($this->user, CarbonImmutable::now())->phase === Phase::Work;
    }

    public function editName(): void
    {
        $this->editingName = true;
        $this->name = $this->group->name;
        $this->resetValidation();
    }

    public function saveName(): void
    {
        $this->validate(['name' => ['required', 'string', 'max:'.TaskGroup::NAME_MAX]], [
            'name.required' => __('projects.errors.name_required'),
            'name.max' => __('projects.errors.name_max', ['max' => TaskGroup::NAME_MAX]),
        ]);
        app(ProjectEditor::class)->rename($this->group, trim($this->name));
        $this->editingName = false;
        $this->fresh();
    }

    public function addStep(): void
    {
        $this->validate(['newStep' => ['required', 'string', 'max:255']], ['newStep.required' => __('projects.errors.title_required')]);
        app(ProjectEditor::class)->addGroupStep($this->user, $this->group, trim($this->newStep));
        $this->newStep = '';
        $this->fresh();
    }

    public function start(int $id): void
    {
        $this->notice = null;
        if ($this->locked) {
            $this->notice = __('projects.not_now');

            return;
        }

        try {
            app(FocusSession::class)->start($this->user, $this->step($id)->id, CarbonImmutable::now());
        } catch (ModelNotFoundException) {
            $this->gone();

            return;
        }

        $this->redirectRoute('shell.board', navigate: true);
    }

    public function done(int $id): void
    {
        $this->guard(function () use ($id) {
            $task = TaskMutator::applyUpdate($this->step($id), $this->user, ['is_completed' => true]);
            $this->undo = ['kind' => 'done', 'id' => $task->id];
            $this->notice = __('projects.done_notice', ['title' => Str::limit($task->title, 60)]);
        });
    }

    public function undoLast(): void
    {
        $undo = $this->undo;
        $this->undo = null;

        if (($undo['kind'] ?? null) === 'move') {
            $this->undoMove($undo);

            return;
        }

        if (in_array($undo['kind'] ?? null, ['adopt', 'release'], true)) {
            $this->undoMembership($undo);

            return;
        }

        if (($undo['kind'] ?? null) === 'note') {
            $this->undoNote($undo);
            $this->notice = __('projects.undone');

            return;
        }

        $task = ($undo['kind'] ?? null) === 'done' ? $this->group->tasks()->whereKey($undo['id'])->first() : null;
        if ($task === null) {
            $this->gone();

            return;
        }

        TaskMutator::applyUpdate($task, $this->user, ['is_completed' => false]);
        $this->notice = __('projects.undone');
        $this->fresh();
    }

    public function dismiss(): void
    {
        $this->notice = null;
        $this->undo = null;
    }

    private function step(int $id): Task
    {
        return Task::forUser($this->user)->active()->whereNull('project_id')->where('group_id', $this->groupId)->findOrFail($id);
    }

    private function guard(callable $action): void
    {
        try {
            $action();
        } catch (ModelNotFoundException) {
            $this->gone();

            return;
        }

        $this->fresh();
    }

    protected function noteOwner(): TaskGroup
    {
        return $this->group;
    }

    /** A group has one list and no stages: "none" is its only lane. */
    protected function stageForKey(string $key): ?ProjectStage
    {
        return $key === 'none' ? null : throw new ModelNotFoundException;
    }

    private function say(string $notice): void
    {
        $this->notice = $notice;
        $this->fresh();
    }

    private function gone(): void
    {
        $this->undo = null;
        $this->notice = __('projects.gone');
        $this->fresh();
    }

    private function fresh(): void
    {
        foreach (['group', 'steps', 'doneCount', 'locked', 'impact'] as $computed) {
            unset($this->{$computed});
        }
    }

    public function render(): View
    {
        return view('livewire.shell.group-page', ['visible' => NextSteps::VISIBLE])->title($this->group->name.' · nothing-to-do');
    }
}
