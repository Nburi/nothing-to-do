{{-- One task row in a column (Werkbank) or a list sheet (Stapel).
     @param Task $task, string $layout, string $mode, bool $suggested, bool $locked (session runs),
     ?string $keyScope (the same task in a second place, e.g. the reminder, needs its own wire:key),
     bool $tagged (say „Wichtig" in words; false where the surrounding list already says it),
     bool $sortable (step 4.8: a slot of the board order; only loose rows of a column, a sheet or the band) --}}
@php
    $canStart = in_array($task->list, \App\Models\Task::WORK_LISTS, true);
    $meta = \App\Shell\TaskFace::meta($task);
    // Step 4.6 (R5): „Wichtig" is shown by shape and word as well as colour: a solid flag, the word, a thicker edge.
    $marked = (bool) $task->is_important;
    $key = $layout.'-'.$mode.'-'.(isset($keyScope) ? $keyScope.'-' : '').'item-'.$task->id;
    // TEST_NOTES item 4: on the phone a row can be swiped (resources/js/item-swipe.js).
    // Inbox: right = To-do, left = Task. To-do / Task: right = Starten, left = Bearbeiten.
    $swipe = $layout === 'stapel' ? match (true) {
        $task->list === 'inbox' => ['right' => 'todos', 'left' => 'tasks'],
        $canStart => ['right' => 'start', 'left' => 'edit'],
        default => null,
    } : null;
    $swipeLook = [
        'todos' => ['bg' => 'var(--t-area-2)', 'fg' => '#fff'],
        'tasks' => ['bg' => 'var(--t-area-1)', 'fg' => '#fff'],
        'start' => ['bg' => 'var(--t-accent)', 'fg' => 'var(--t-accent-fg)'],
        'edit' => ['bg' => 'var(--t-soft)', 'fg' => 'var(--t-bg)'],
    ];
@endphp
<li
    wire:key="{{ $key }}"
    data-fold-from
    @if ($sortable ?? false) data-entry="task:{{ $task->id }}" data-title="{{ $task->title }}" @endif
    @class([
        // TEST_NOTES item 7: circle and Start centred on the row; equal gap to the right edge and between controls.
        'group relative flex items-center gap-3 rounded-card bg-surface py-2.5 pl-3 pr-3 text-sm wb:gap-2.5',
        'wb:pl-7' => $sortable ?? false,
        'ring-3 ring-accent-soft' => $suggested ?? false,
        'shadow-[inset_4px_0_0_var(--t-warn)]' => $marked,
        'touch-pan-y' => $swipe !== null,
    ])
    style="border: var(--t-bw) solid {{ ($suggested ?? false) ? 'var(--t-accent)' : 'var(--t-line)' }}"
    @if ($swipe)
        x-data="itemSwipe(@js(['id' => $task->id] + $swipe))" data-swipe="{{ $swipe['right'] }}|{{ $swipe['left'] }}"
        @pointerdown="down($event)" @pointermove="move($event)" @pointerup="up($event)" @pointercancel="reset()"
        x-bind:style="rowStyle"
    @endif
>
    @if ($swipe)
        {{-- The gap the moving row opens, in the colour of the action; inside the row so it moves with it. --}}
        @foreach (['right' => $swipe['right'], 'left' => $swipe['left']] as $side => $action)
            <span aria-hidden="true" x-show="dir === '{{ $side }}'" x-cloak
                @class(['pointer-events-none absolute -inset-y-px flex items-center gap-1.5 px-4 text-sm font-semibold', 'right-full justify-end rounded-l-card' => $side === 'right', 'left-full justify-start rounded-r-card' => $side === 'left'])
                x-bind:style="panelStyle"
                style="background: {{ $swipeLook[$action]['bg'] }}; color: {{ $swipeLook[$action]['fg'] }}">
                <span class="whitespace-nowrap" x-bind:class="progress >= 1 ? 'scale-105' : ''" style="transition: transform 120ms">{{ $side === 'left' ? '← ' : '' }}{{ __('shell.swipe.'.$action) }}{{ $side === 'right' ? ' →' : '' }}</span>
            </span>
        @endforeach
    @endif
    @if ($sortable ?? false)
        <x-shell.action key="reorder" :layout="$layout" :mode="$mode" data-grip aria-pressed="false"
            :aria-label="__('shell.order.grip_named', ['title' => $task->title])" :title="__('shell.order.grip')"
            class="absolute left-1.5 top-1/2 z-10 grid h-9 w-4 -translate-y-1/2 place-items-center rounded-full text-ink-faint opacity-0 transition hover:text-ink focus:outline-hidden focus-visible:opacity-100 focus-visible:ring-2 focus-visible:ring-accent wb:cursor-grab wb:group-hover:opacity-100">@include('shell.icon', ['name' => 'grip', 'class' => 'size-3.5'])</x-shell.action>
    @endif
    {{-- The circle ticks the item off without a session (TEST_NOTES 5); the toast offers "Rückgängig".
         The button is larger than the circle it draws (negative margin), so the row keeps its layout;
         the row centres it vertically (TEST_NOTES 7). --}}
    <x-shell.action key="done" :layout="$layout" :mode="$mode"
        wire:click="$dispatch('item-done', { id: {{ $task->id }} })"
        :title="__('items.menu.done', ['title' => $task->title])" :aria-label="__('items.menu.done', ['title' => $task->title])"
        class="group/done -m-[5px] grid size-7 shrink-0 cursor-pointer place-items-center rounded-full focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent">
        <span class="grid size-[18px] place-items-center rounded-full border-2 border-ink-faint text-transparent transition group-hover/done:border-accent group-hover/done:text-accent" aria-hidden="true">
            <svg class="size-2.5" viewBox="0 0 12 12" fill="none"><path d="M2.5 6.4 4.8 8.7 9.5 3.4" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" /></svg>
        </span>
    </x-shell.action>
    {{-- Persona review (three personas): a click on the card's text opens Bearbeiten, as everybody tried. Buttons and
         links inside keep their own click; a swipe or a drag fires no click. The ⋯ menu stays the keyboard way. --}}
    <div class="min-w-0 flex-1 cursor-pointer" data-item-open
        @click="if (! $event.target.closest('a, button, [role=menu], input, textarea')) Livewire.dispatch('item-edit', { id: {{ $task->id }} })">
        <p data-fold-title title="{{ $task->title }}" @class(['line-clamp-3 leading-snug wrap-break-word text-ink', 'font-medium' => ! $marked, 'font-semibold' => $marked])>{{ $task->title }}</p>
        @if ($task->area || $meta)
            <p class="mt-0.5 flex flex-wrap items-center gap-x-1.5 text-xs text-ink-faint">
                @if ($task->area)
                    <span data-fold-area class="inline-flex items-center gap-1 font-medium text-ink-soft">
                        <span class="size-2 rounded-full" style="background: {{ \App\Shell\TaskFace::areaColor($task->area->color) }}"></span>{{ $task->area->name }}
                    </span>
                    @if ($meta)<span aria-hidden="true">·</span>@endif
                @endif
                @if ($meta)<span>{{ $meta }}</span>@endif
            </p>
        @endif
        {{-- Step family: a task that came from another app through the hub says where from („↳ aus Agenda“, docs/family.md 6.2). --}}
        @if ($task->hub_source_name)
            @php
                $threadUrl = is_string($task->hub_source_url) && preg_match('#^https?://\S+$#', $task->hub_source_url) ? $task->hub_source_url : null;
                $threadColor = is_string($task->hub_source_color) && preg_match('/^#[0-9A-Fa-f]{6}$/', $task->hub_source_color) ? $task->hub_source_color : null;
            @endphp
            <p class="mt-0.5 flex items-center gap-1.5 text-xs text-ink-faint" data-hub-thread>
                @if ($threadColor)<span class="size-1.5 shrink-0 rounded-full" style="background: {{ $threadColor }}" aria-hidden="true"></span>@endif
                @if ($threadUrl)
                    <a href="{{ $threadUrl }}" rel="noopener" class="underline decoration-line underline-offset-2 hover:text-ink focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent" aria-label="{{ __('family.thread.open', ['source' => $task->hub_source_name]) }}">{{ __('family.thread.from', ['source' => $task->hub_source_name]) }}</a>
                @else
                    <span>{{ __('family.thread.from', ['source' => $task->hub_source_name]) }}</span>
                @endif
            </p>
        @endif
        @if ($aside = \App\Shell\TaskFace::aside($task))
            <p class="mt-0.5 text-xs italic text-ink-faint" data-set-aside>{{ $aside }}</p>
        @endif
        @if ($marked && ($tagged ?? true))
            <p class="mt-1"><span data-important-tag class="inline-flex items-center gap-1 rounded-[5px] bg-warn-soft px-1.5 py-px font-mono text-[10.5px] font-medium uppercase tracking-wider text-warn">@include('shell.icon', ['name' => 'flag', 'class' => 'size-3', 'filled' => true]){{ __('shell.important.label') }}</span></p>
        @endif
        @if ($suggested ?? false)
            <p class="mt-1 font-mono text-[10.5px] font-medium uppercase tracking-wider text-accent-ink">{{ __('shell.start_here') }}</p>
        @endif
        {{-- Stapel: flag and ⋯ sit small under the text, so the title keeps the width. On the Werkbank the wrapper
             dissolves and both float top right on hover, positioned from the row. --}}
        <div class="mt-1.5 -ml-1 flex items-center gap-4 wb:contents">
    {{-- Step 4.6: one tap marks or unmarks. On the desktop it shows on hover and focus like Start; on touch it is always there. --}}
    @php
        $flagClass = implode(' ', array_filter([
            'task-action size-7 wb:size-9 wb:bg-surface',
            $canStart ? 'wb:right-[3.5rem]' : 'wb:right-1.5',
            $marked ? 'bg-warn-soft text-warn hover:brightness-95' : 'text-ink-faint hover:bg-warn-soft hover:text-warn',
        ]));
    @endphp
    <x-shell.action key="important" :layout="$layout" :mode="$mode"
        wire:click="setImportant({{ $task->id }}, {{ $marked ? 'false' : 'true' }})" wire:loading.attr="disabled"
        :aria-pressed="$marked ? 'true' : 'false'" :title="__('shell.important.'.($marked ? 'unmark' : 'mark'))" :aria-label="__('shell.important.label').': '.$task->title"
        class="{{ $flagClass }}">@include('shell.icon', ['name' => 'flag', 'class' => 'size-4', 'filled' => $marked])</x-shell.action>
    {{-- Step 4.9: ⋯ opens Bearbeiten, Verschieben, Löschen. Next to the flag on the desktop, last on touch. --}}
    @php
        $menuClass = implode(' ', [
            'grid size-7 wb:size-9 shrink-0 cursor-pointer place-items-center rounded-full text-ink-faint transition hover:bg-paper hover:text-ink focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent',
            'wb:absolute wb:top-1.5 wb:m-0 wb:bg-surface wb:opacity-0 wb:shadow-card wb:group-hover:opacity-100 wb:group-focus-within:opacity-100 wb:focus-visible:opacity-100',
            $canStart ? 'wb:right-[6.25rem]' : 'wb:right-[3.125rem]',
        ]);
    @endphp
    @include('shell.item-menu', ['task' => $task, 'layout' => $layout, 'mode' => $mode, 'trigger' => $menuClass])
        </div>
    </div>
    @if ($canStart)
        @php
            $startClass = 'task-action size-10 bg-accent-soft text-accent-ink hover:brightness-95 wb:size-9 wb:right-1.5 wb:bg-surface wb:text-ink-faint wb:hover:bg-accent-soft wb:hover:text-accent-ink wb:hover:brightness-100 disabled:hover:bg-transparent';
            // 4.5 round 4 (TESTBERICHT C192): on the board the desktop Start is always there, quiet, in the row
            // like on the phone (not a hover icon over the title). In a session the rows' Start is disabled,
            // so there it stays a hover icon instead of a column of greyed-out buttons.
            if ($mode === 'board') {
                $startClass .= ' wb:static wb:opacity-100 wb:shadow-none';
            }
            $startTitle = ($locked ?? false) ? __('shell.session.not_now') : __('shell.start_this');
        @endphp
        @if ($mode === 'board')
            {{-- From the board, a start folds the board away (step 3.1). --}}
            <x-shell.action key="start" :layout="$layout" :mode="$mode"
                @click="foldInto($el, () => $wire.start({{ $task->id }}))" wire:loading.attr="disabled"
                :disabled="$locked ?? false" :title="$startTitle" :aria-label="__('shell.start_this').': '.$task->title"
                class="{{ $startClass }}">@include('shell.icon', ['name' => 'play', 'class' => 'size-4'])</x-shell.action>
        @else
            <x-shell.action key="start" :layout="$layout" :mode="$mode"
                wire:click="start({{ $task->id }})" wire:loading.attr="disabled"
                :disabled="$locked ?? false" :title="$startTitle" :aria-label="__('shell.start_this').': '.$task->title"
                class="{{ $startClass }}">@include('shell.icon', ['name' => 'play', 'class' => 'size-4'])</x-shell.action>
        @endif
    @endif
</li>
