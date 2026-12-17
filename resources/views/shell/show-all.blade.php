{{-- 4.5 #7: a list with more than Board::LIST_LIMIT loose tasks. „Alle zeigen" shows the rest in place (page state,
     Board::toggleShowAll), „Weniger zeigen" folds back. The Inbox keeps its „Sortieren" link instead.
     @param string $list, int $rest (tasks beyond the limit), bool $open --}}
<li>
    <button type="button" wire:click="toggleShowAll('{{ $list }}')" wire:loading.attr="disabled" wire:target="toggleShowAll('{{ $list }}')"
        aria-expanded="{{ $open ? 'true' : 'false' }}" data-show-all="{{ $list }}"
        class="min-h-11 px-1 text-xs font-semibold wb:min-h-9 text-ink-soft underline decoration-line underline-offset-4 transition hover:text-ink focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent disabled:opacity-60">
        {{ $open ? __('shell.show_less') : __('shell.show_all', ['count' => $rest]) }}
    </button>
</li>
