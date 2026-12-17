{{-- Einstellungen › „Zuletzt gelöscht“ (persona review 2026-12-17): open tasks deleted in the last 30 days, each with
     „Wiederherstellen“. Empty: one calm line. --}}
<div class="flex flex-col gap-4">
    <div>
        <h2 class="text-base font-semibold text-ink">{{ __('shell.trash.title') }}</h2>
        <p class="mt-0.5 text-sm text-ink-soft">{{ __('shell.trash.intro', ['days' => \App\Console\Commands\PurgeDeleted::KEEP_DAYS]) }}</p>
    </div>

    @if ($notice)
        <p wire:key="trash-notice-{{ md5($notice) }}" x-data="autoDismiss({ call: 'dismiss' })" x-show="show" x-transition.opacity class="rounded-card bg-accent-soft px-3 py-2 text-sm text-ink" role="status" data-trash-notice>{{ $notice }}</p>
    @endif

    @if ($this->items->isEmpty())
        <p class="rounded-card border border-dashed border-line px-4 py-3 text-sm text-ink-soft" data-trash-empty>{{ __('shell.trash.empty') }}</p>
    @else
        <ul class="flex flex-col" aria-label="{{ __('shell.trash.title') }}">
            @foreach ($this->items as $task)
                <li wire:key="trash-{{ $task->id }}" class="flex flex-wrap items-center gap-x-3 gap-y-2 border-t border-line py-3 first:border-t-0" data-trash-row="{{ $task->id }}">
                    <div class="min-w-40 flex-1">
                        <p class="line-clamp-2 text-sm font-medium text-ink wrap-break-word" title="{{ $task->title }}">{{ $task->title }}</p>
                        <p class="text-xs text-ink-faint">{{ __('shell.lists.'.$task->list) }} · {{ __('shell.trash.deleted_at', ['date' => \App\Support\UserClock::now(auth()->user(), \Carbon\CarbonImmutable::instance($task->deleted_at))->locale(app()->getLocale())->isoFormat('D. MMM, HH:mm')]) }}</p>
                    </div>
                    <button type="button" wire:click="restore({{ $task->id }})" wire:loading.attr="disabled" wire:target="restore({{ $task->id }})"
                        aria-label="{{ __('shell.trash.restore_label', ['title' => \Illuminate\Support\Str::limit($task->title, 60)]) }}"
                        class="inline-flex min-h-11 shrink-0 items-center rounded-card border border-line px-3 text-sm font-semibold text-ink transition hover:border-ink-faint focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent disabled:opacity-60 wb:min-h-9">
                        <span wire:loading.remove wire:target="restore({{ $task->id }})">{{ __('shell.trash.restore') }}</span>
                        <span wire:loading wire:target="restore({{ $task->id }})">{{ __('shell.trash.restoring') }}</span>
                    </button>
                </li>
            @endforeach
        </ul>
    @endif
</div>
