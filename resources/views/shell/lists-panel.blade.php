{{-- The four lists behind tabs, plus „Wichtig" (step 4.6): the Stapel sheet (piles, bottom tabs, drawer)
     and the Werkbank peek panel during a session. Opened by the parent's Alpine `peek`
     (inbox|todos|tasks|later|important).
     @param $layout, $mode, $lists, $entries (step 4.8: cards and rows in the one board order), $resting, $todoSession (To-do session), $counts, $important (open marked tasks), $suggestedId, $locked --}}
<div class="flex min-h-0 flex-1 flex-col">
    @php
        $tabClass = 'shrink-0 rounded-full px-2.5 py-1.5 text-sm font-semibold transition focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent';
    @endphp
    {{-- 4.5 #11: the five tabs fit a 390 px phone. Below 384 px of row the „Wichtig" tab is its flag and count
         (the word stays for screen readers), so it is no longer cut to „Wicht…" at the edge. --}}
    <div class="@container flex gap-0.5 overflow-x-auto border-b border-line px-2 pb-2" role="tablist">
        @foreach (\App\Models\Task::LISTS as $list)
            @if ($list === 'later')
                <x-shell.action key="browse_later" :layout="$layout" :mode="$mode" role="tab"
                    @click="peek = 'later'" x-bind:aria-selected="peek === 'later'"
                    x-bind:class="peek === 'later' ? 'bg-ink text-paper' : 'text-ink-soft hover:text-ink'"
                    class="{{ $tabClass }}">{{ __('shell.lists.later') }} <span class="font-mono text-xs font-normal">{{ $counts['later'] }}</span></x-shell.action>
            @else
                <button type="button" role="tab" @click="peek = '{{ $list }}'" x-bind:aria-selected="peek === '{{ $list }}'"
                    x-bind:class="peek === '{{ $list }}' ? 'bg-ink text-paper' : 'text-ink-soft hover:text-ink'"
                    class="{{ $tabClass }}">{{ __('shell.lists.'.$list) }} <span class="font-mono text-xs font-normal">{{ $counts[$list] }}</span></button>
            @endif
        @endforeach
        <button type="button" role="tab" data-peek-tab="important" @click="peek = 'important'" x-bind:aria-selected="peek === 'important'"
            x-bind:class="peek === 'important' ? 'bg-ink text-paper' : 'text-ink-soft hover:text-ink'"
            class="{{ $tabClass }} inline-flex items-center gap-1">@include('shell.icon', ['name' => 'flag', 'class' => 'size-3.5 text-warn', 'filled' => true])<span class="sr-only @sm:not-sr-only">{{ __('shell.important.label') }}</span> <span class="font-mono text-xs font-normal">{{ $important->count() }}</span></button>
    </div>
    <div class="min-h-0 flex-1 overflow-x-hidden overflow-y-auto overscroll-contain p-3">
        @if ($locked)
            {{-- O8: the start buttons are disabled while a session runs; say why in plain sight, not only in a tooltip. --}}
            <p class="mb-2 px-1 text-xs text-ink-faint" data-locked-hint>{{ __('shell.session.not_now') }}</p>
        @endif
        @foreach (\App\Models\Task::LISTS as $list)
            <div x-show="peek === '{{ $list }}'" x-cloak class="flex flex-col gap-2" role="tabpanel" aria-label="{{ __('shell.lists.'.$list) }}">
            <ul @if (in_array($list, \App\Models\Task::WORK_LISTS, true)) data-order-list x-data="boardOrder(@js(['text' => __('shell.order')]))" @endif class="flex flex-col gap-2">
                @if (in_array($list, \App\Models\Task::WORK_LISTS, true) && $mode === 'board' && $layout === 'stapel' && $entries[$list]->count() > 1)
                    {{-- 4.5 #2: the long press that lifts a card is invisible, so say it once, quietly (touch only). --}}
                    <li class="px-1 text-xs text-ink-faint" data-order-hint>{{ __('shell.order.touch_hint') }}</li>
                @endif
                @if ($list === 'inbox' && $counts['inbox'] > 0)
                    <li>
                        <x-shell.action key="sort" :layout="$layout" :mode="$mode" wire:click="$dispatch('open-sort')" @click="peek = null"
                            class="flex min-h-11 w-full items-center justify-center gap-2 rounded-card bg-accent px-4 font-semibold text-accent-fg transition hover:brightness-110 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent">
                            {{ __('shell.sort_inbox', ['count' => $counts['inbox']]) }}
                        </x-shell.action>
                    </li>
                    @if ($layout === 'stapel')
                        {{-- TEST_NOTES item 4: a row gives no sign it can be swiped, so the list says it once. --}}
                        <li data-swipe-hint class="flex items-center justify-between px-1 text-xs text-ink-faint">
                            <span class="sr-only">{{ __('shell.swipe.hint_label') }}</span>
                            <span aria-hidden="true">← {{ __('shell.swipe.hint_left') }}</span>
                            <span aria-hidden="true">{{ __('shell.swipe.hint_middle') }}</span>
                            <span aria-hidden="true">{{ __('shell.swipe.hint_right') }} →</span>
                        </li>
                    @endif
                @endif
                @if ($list === 'later' && $counts['later'] > 0 && $mode === 'board')
                    <li>
                        <a href="{{ route('shell.ideas') }}" wire:navigate class="flex min-h-11 w-full items-center justify-center gap-2 rounded-card border border-line px-4 text-sm font-semibold text-ink transition hover:bg-paper focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent">{{ __('shell.ideas.as_cards') }}</a>
                    </li>
                @endif
                @if ($list === 'todos')
                    @include('shell.todo-session', ['todoSession' => $todoSession, 'layout' => $layout, 'mode' => $mode, 'suggestedId' => $suggestedId, 'locked' => $locked])
                @endif
                @foreach ($entries[$list] as $entry)
                    @if ($entry['bundle'])
                        @include('shell.bundle', ['bundle' => $entry['bundle'], 'layout' => $layout, 'mode' => $mode, 'suggestedId' => $suggestedId, 'locked' => $locked])
                    @else
                        @include('shell.item', ['task' => $entry['task'], 'layout' => $layout, 'mode' => $mode, 'suggested' => $entry['task']->id === $suggestedId, 'locked' => $locked, 'sortable' => in_array($list, \App\Models\Task::WORK_LISTS, true)])
                    @endif
                @endforeach
                @if ($counts[$list] === 0 && $resting[$list]->isEmpty())
                    <li class="rounded-card border border-dashed border-line p-4 text-sm text-ink-faint">{{ __('shell.empty.'.$list) }}</li>
                @endif
                @if ($lists[$list]->count() > \App\Livewire\Shell\Board::LIST_LIMIT)
                    @if ($list === 'inbox')
                        <li><x-shell.action key="sort" :layout="$layout" :mode="$mode" wire:click="$dispatch('open-sort')" @click="peek = null" class="px-1 text-xs text-ink-soft underline decoration-line underline-offset-4 hover:text-ink focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent">{{ __('shell.more_items', ['count' => $lists[$list]->count() - \App\Livewire\Shell\Board::LIST_LIMIT]) }}</x-shell.action></li>
                    @else
                        @include('shell.show-all', ['list' => $list, 'rest' => $lists[$list]->count() - \App\Livewire\Shell\Board::LIST_LIMIT, 'open' => in_array($list, $showAll, true)])
                    @endif
                @endif
            </ul>
            @if ($resting[$list]->isNotEmpty())
                @include('shell.resting', ['list' => $list, 'cards' => $resting[$list]])
            @endif
            </div>
        @endforeach
        {{-- Step 4.6: everything marked „Wichtig" in one place (Inbox, To-dos, Tasks; parked ideas stay out). --}}
        <ul x-show="peek === 'important'" x-cloak data-peek-panel="important" class="flex flex-col gap-2" aria-label="{{ __('shell.important.label') }}">
            @forelse ($important->take(\App\Livewire\Shell\Board::LIST_LIMIT) as $task)
                @include('shell.item', ['task' => $task, 'layout' => $layout, 'mode' => $mode, 'suggested' => false, 'locked' => $locked, 'keyScope' => 'important', 'tagged' => false])
            @empty
                <li class="rounded-card border border-dashed border-line p-4 text-sm text-ink-faint">{{ __('shell.important.empty') }}</li>
            @endforelse
        </ul>
    </div>
</div>
