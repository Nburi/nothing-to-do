{{-- Step 4.6, R5 / step 4.8: the „Wichtig" band at the very top of the board. Marked To-dos and Tasks stand
     here, in the shared board order, and leave their column; Start on a row works as ever. The order of the
     band can be changed like any other (drag the grip, press and hold, or Space and the arrows).
     The engine order is unchanged: deadline, „Wichtig", board order.
     @param string $layout, Collection<Task> $tasks (the marked To-dos and Tasks) --}}
@php
    $shown = $tasks->take(\App\Livewire\Shell\Board::LIST_LIMIT);
    $rest = $tasks->count() - $shown->count();
    $headingId = 'important-'.$layout;
@endphp
{{-- Stapel: the band folds into one line (count and the first title) so the list piles stay on the first
     screen; a tap opens it (TEST_NOTES item 2). The Werkbank keeps it open. --}}
@php($stapel = $layout === 'stapel')
<section data-important-reminder class="fold-away flex min-w-0 flex-col gap-2 rounded-panel p-3" style="background: color-mix(in srgb, var(--t-warn) 6%, var(--t-surface)); border: var(--t-bw) solid color-mix(in srgb, var(--t-warn) 45%, var(--t-line)); border-left-width: 4px" aria-labelledby="{{ $headingId }}"
    @if ($stapel) x-data="{ open: false }" :class="open ? '' : '!py-0'" @endif>
    <h3 id="{{ $headingId }}" class="flex items-center gap-2 font-display text-[13px] text-ink" style="font-weight: var(--t-dw)">
        @if ($stapel)
            <button type="button" @click="open = ! open" :aria-expanded="open.toString()" aria-controls="{{ $headingId }}-list" data-important-toggle
                class="-mx-1 flex min-h-11 min-w-0 flex-1 items-center gap-2 rounded-card px-1 text-left focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent">
                @include('shell.icon', ['name' => 'flag', 'class' => 'size-4 shrink-0 text-warn', 'filled' => true])
                <span class="shrink-0">{{ __('shell.important.label') }}</span>
                <em class="shrink-0 font-mono text-xs font-normal not-italic text-ink-faint">{{ $tasks->count() }}</em>
                <span x-show="! open" class="min-w-0 flex-1 truncate font-sans text-[13px] font-normal text-ink-soft">· {{ $tasks->first()?->title }}</span>
                <span x-show="open" class="flex-1"></span>
                <span class="grid shrink-0 place-items-center text-ink-faint transition-transform" :class="open ? 'rotate-90' : '-rotate-90'">@include('shell.icon', ['name' => 'back', 'class' => 'size-4'])</span>
            </button>
        @else
            @include('shell.icon', ['name' => 'flag', 'class' => 'size-4 text-warn', 'filled' => true])
            {{ __('shell.important.label') }}
            <em class="font-mono text-xs font-normal not-italic text-ink-faint">{{ $tasks->count() }}</em>
        @endif
    </h3>
    <div id="{{ $headingId }}-list" class="flex flex-col gap-2" @if ($stapel) x-show="open" x-cloak @endif>
    <ul data-order-list x-data="boardOrder(@js(['text' => __('shell.order')]))" class="flex flex-col gap-1.5">
        @foreach ($shown as $task)
            @include('shell.item', ['task' => $task, 'layout' => $layout, 'mode' => 'board', 'suggested' => $task->id === ($suggestedId ?? null), 'locked' => false, 'keyScope' => 'band', 'tagged' => false, 'sortable' => true])
        @endforeach
    </ul>
    @if ($rest > 0)
        <p class="px-1 text-xs text-ink-faint">{{ __('shell.more_items', ['count' => $rest]) }}</p>
    @endif
    </div>
</section>
