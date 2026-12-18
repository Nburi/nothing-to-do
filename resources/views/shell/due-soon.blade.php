{{-- Step focus-flex: "Demnächst fällig", one panel over both layouts (a panel on the right from 720 px, a sheet
     from the bottom on the phone). Hard and soft deadlines of the next 14 days, overdue first. During a session
     each task can be brought into the session's plan; on the idle board it can be started. Opened by the
     `due_soon` entry points (event `due-open`), closed with Escape, the backdrop or the close button.
     It is read only while open (Board::$dueOpen): a calm skeleton shows until the server has answered.
     @param $groups (DueSoon::for), $loaded (bool), $inSession (bool), $planIds (list<int>), $currentId (?int) --}}
<div x-data="{ open: @js((bool) $loaded), close() { this.open = false; $wire.$set('dueOpen', false, false) } }" @due-open.window="open = true; $wire.$set('dueOpen', true)" @due-close.window="close()" @keydown.escape.window="if (open) close()"
    x-show="open" x-cloak class="fixed inset-0 z-50 flex justify-end wb:items-stretch max-wb:items-end" role="dialog" aria-modal="true" aria-labelledby="due-title" data-due-soon>
    <div class="absolute inset-0 bg-black/40" @click="close()" x-show="open" x-transition.opacity></div>
    <div x-show="open" x-trap.noscroll="open"
        x-transition:enter="transition duration-200 ease-tactile motion-reduce:transition-none" x-transition:enter-start="max-wb:translate-y-full wb:translate-x-full" x-transition:enter-end="translate-x-0 translate-y-0"
        x-transition:leave="transition duration-150 ease-in motion-reduce:transition-none" x-transition:leave-start="translate-x-0 translate-y-0" x-transition:leave-end="max-wb:translate-y-full wb:translate-x-full"
        class="relative flex max-h-[85dvh] w-full flex-col rounded-t-panel bg-surface pb-[env(safe-area-inset-bottom)] shadow-card wb:h-dvh wb:max-h-none wb:w-[420px] wb:rounded-none" style="border-left: var(--t-bw) solid var(--t-line)">
        <div class="flex items-start justify-between gap-3 px-5 pt-4 pb-3">
            <div>
                <h2 id="due-title" class="font-display text-lg text-ink" style="font-weight: var(--t-dw)">{{ __('focus.due.title') }}</h2>
                <p class="text-xs text-ink-soft">{{ __('focus.due.intro') }}</p>
            </div>
            <button type="button" @click="close()" class="grid size-11 wb:size-9 place-items-center rounded-full text-ink-soft hover:bg-paper focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent" aria-label="{{ __('focus.due.close') }}">@include('shell.icon', ['name' => 'close', 'class' => 'size-5'])</button>
        </div>
        <div class="flex-1 overflow-y-auto px-5 pb-6">
            @if (! $loaded)
                <div class="flex flex-col gap-3 pt-4" aria-busy="true" data-due-loading>
                    <span class="sr-only">{{ __('focus.due.loading') }}</span>
                    @foreach ([1, 2, 3] as $i)
                        <div class="h-10 animate-pulse rounded-card bg-paper motion-reduce:animate-none" aria-hidden="true"></div>
                    @endforeach
                </div>
            @else
            @forelse ($groups as $group)
                <section class="flex flex-col pt-3" aria-labelledby="due-{{ $group['key'] }}" wire:key="due-group-{{ $group['key'] }}">
                    <h3 id="due-{{ $group['key'] }}" class="pb-1 font-mono text-[10.5px] font-semibold uppercase tracking-wider {{ $group['overdue'] ? 'text-bad' : 'text-ink-faint' }}">{{ $group['label'] }}@unless ($group['overdue'] || str_ends_with($group['label'], \App\Support\Dates::short($group['key']))) · {{ \App\Support\Dates::short($group['key']) }}@endunless</h3>
                    <ul class="flex flex-col">
                        @foreach ($group['tasks'] as $row)
                            @php
                                $task = $row['task'];
                                $title = \Illuminate\Support\Str::limit($task->title, 80);
                                $planned = in_array($task->id, $planIds, true);
                                $running = $currentId === $task->id;
                                $aside = \App\Shell\TaskFace::aside($task);
                            @endphp
                            <li wire:key="due-{{ $task->id }}" class="flex items-center gap-3 border-t border-line py-2.5 first:border-t-0" data-due-row="{{ $task->id }}">
                                <span class="min-w-0 flex-1">
                                    <span class="line-clamp-2 text-sm text-ink" title="{{ $task->title }}">{{ $title }}</span>
                                    <span class="mt-0.5 flex flex-wrap items-center gap-x-2 text-[11px] text-ink-faint">
                                        <span class="{{ $row['hard'] ? 'font-semibold text-warn' : '' }}">{{ $row['hard'] ? __('focus.due.hard') : __('focus.due.soft') }}@if ($group['overdue']) {{ __('focus.due.was', ['date' => \App\Support\Dates::short(\Carbon\CarbonImmutable::parse($row['date']))]) }}@endif</span>
                                        <span>{{ __('shell.lists.'.$task->list) }}</span>
                                        @if ($task->area)<span class="inline-flex items-center gap-1"><span class="size-1.5 rounded-full" style="background: {{ \App\Shell\TaskFace::areaColor($task->area->color) }}" aria-hidden="true"></span>{{ $task->area->name }}</span>@endif
                                    </span>
                                    @if ($row['for'] ?? null)
                                        <span class="mt-0.5 block text-[11px] text-ink-soft" data-due-for>{{ __('focus.due.for', ['title' => \Illuminate\Support\Str::limit($row['for']->title, 40)]) }}</span>
                                    @endif
                                    @if ($aside)
                                        <span class="mt-0.5 block text-[11px] italic text-ink-faint" data-due-aside>{{ $aside }}</span>
                                    @endif
                                </span>
                                @if ($running)
                                    <span class="shrink-0 text-xs font-semibold text-good">{{ __('focus.due.running') }}</span>
                                @elseif ($planned)
                                    <span class="shrink-0 text-xs font-semibold text-ink-soft">{{ __('focus.due.in_plan') }}</span>
                                @elseif ($aside)
                                    {{-- Blocked or set aside: the reason holds here too (persona review R0a); „Wieder vorschlagen“ is in the row's ⋯ menu. --}}
                                @else
                                    <button type="button" wire:click="takeDue({{ $task->id }})" wire:loading.attr="disabled" aria-label="{{ $inSession ? __('focus.due.take_label', ['title' => $title]) : __('focus.due.start_label', ['title' => $title]) }}"
                                        class="inline-flex min-h-11 wb:min-h-9 shrink-0 items-center gap-1.5 rounded-card border border-line px-3 text-xs font-semibold text-ink transition hover:border-ink-faint focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent disabled:opacity-60">
                                        @include('shell.icon', ['name' => $inSession ? 'plus' : 'play', 'class' => 'size-3.5']){{ $inSession ? __('focus.due.take') : __('focus.due.start') }}
                                    </button>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            @empty
                <p class="mt-6 rounded-card border border-dashed border-line px-4 py-6 text-center text-sm text-ink-faint" data-due-empty>{{ __('focus.due.empty') }}</p>
            @endforelse
            @endif
        </div>
    </div>
</div>
