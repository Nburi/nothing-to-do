<?php

namespace App\Livewire\Shell;

use App\Console\Commands\PurgeDeleted;
use App\Models\Task;
use App\Services\Planning\ItemEditor;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Einstellungen › „Zuletzt gelöscht“ (persona review 2026-12-17, R1 phone H1): a deleted task stays for
 * PurgeDeleted::KEEP_DAYS days, but once the toast with „Rückgängig“ was gone there was no way back. Here the
 * open tasks deleted in that time can be taken back, exactly where they were (ItemEditor::restore).
 */
class RecentlyDeleted extends Component
{
    /** At most this many rows; the rest is still kept and comes up as the newer ones are taken back. */
    public const LIMIT = 20;

    public ?string $notice = null;

    /** @return Collection<int, Task> */
    #[Computed]
    public function items(): Collection
    {
        return Task::forUser(Auth::user())->active()->onlyTrashed()
            ->where('deleted_at', '>=', now()->subDays(PurgeDeleted::KEEP_DAYS))
            ->orderByDesc('deleted_at')
            ->limit(self::LIMIT)
            ->get(['id', 'title', 'list', 'deleted_at']);
    }

    public function restore(int $taskId, ItemEditor $items): void
    {
        try {
            $task = $items->restore(Auth::user(), $taskId);
        } catch (ModelNotFoundException) {
            // Taken back on another device, or purged meanwhile: say so instead of failing.
            $this->notice = __('shell.trash.gone');
            unset($this->items);

            return;
        }

        $this->notice = __('shell.trash.restored', ['title' => Str::limit($task->title, 60), 'list' => __('shell.lists.'.$task->list)]);
        unset($this->items);
    }

    /** The notice's own timer (autoDismiss) ends it. */
    public function dismiss(): void
    {
        $this->notice = null;
    }

    public function render(): View
    {
        return view('livewire.shell.recently-deleted');
    }
}
