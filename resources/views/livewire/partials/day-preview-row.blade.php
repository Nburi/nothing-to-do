{{-- One tickable row. $row = {id, title, done, tag?, canToday?, canTomorrow?}; $action = 'toggleTask'|'toggleAgenda'. --}}
<div wire:key="{{ $keyPrefix }}-{{ $action }}-{{ $row['id'] }}" class="flex min-h-[3.25rem] items-center gap-2 border-t border-line py-1">
    <button
        type="button"
        wire:click="{{ $action }}({{ $row['id'] }})"
        wire:loading.attr="disabled"
        aria-pressed="{{ $row['done'] ? 'true' : 'false' }}"
        aria-label="{{ $row['done'] ? 'Wieder öffnen' : 'Erledigt' }}: {{ $row['title'] }}"
        class="group -ml-2.5 flex h-11 w-11 flex-none items-center justify-center disabled:opacity-50"
    >
        <span @class([
            'flex h-[22px] w-[22px] items-center justify-center rounded-full border-2 border-forest transition',
            'bg-forest' => $row['done'],
            'group-hover:bg-forest-soft' => ! $row['done'],
        ])>
            @if ($row['done'])
                <svg class="h-3 w-3 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 13l4 4L19 7"/></svg>
            @endif
        </span>
    </button>
    <span class="min-w-0 flex-1">
        <span @class(['block break-words text-[15px] font-medium', 'text-ink' => ! $row['done'], 'text-ink-faint line-through' => $row['done']])>{{ $row['title'] }}</span>
        @isset($row['tag'])
            <span class="block text-xs text-ink-soft">{{ $row['tag'] }}</span>
        @endisset
    </span>
    @if ($row['canToday'] ?? false)
        <button type="button" wire:click="flagToday({{ $row['id'] }})" wire:loading.attr="disabled" class="hit-area flex-none rounded-lg border border-forest px-2.5 py-1.5 text-xs font-semibold text-forest transition hover:bg-forest-soft disabled:opacity-50">Heute</button>
    @endif
    @if ($row['canTomorrow'] ?? false)
        <button type="button" wire:click="moveToTomorrow({{ $row['id'] }})" wire:loading.attr="disabled" class="hit-area flex-none rounded-lg border border-line px-2.5 py-1.5 text-xs font-medium text-ink-soft transition hover:border-ink-faint hover:text-ink disabled:opacity-50">Morgen</button>
    @endif
</div>
