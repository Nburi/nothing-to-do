{{-- Step focus-flex: everything planned for the running work session, editable in place (action `plan`, A11).
     The current task, then what follows, each with its minutes (− / +), order (↑ / ↓), "Jetzt machen" and
     "Rausnehmen". Taking a task out asks why, with one-tap reasons and always skippable (SetAside); "Blockiert
     durch …" searches the open tasks or takes a new one. "Hinzufügen" searches the lists or plans a new To-do.
     Planned minutes are measured against the work time left. Shared by Werkbank and Stapel.
     States: empty plan after the current task, nothing found, everything planned, over the time, errors inline.
     @param $layout, $plan (SessionPlan), $session (SessionState), $next (?Task, what Done would bring without a plan),
            $until (?string, H:i the work time ends), $pickable and $blockers (Board::planPickable / blockerOptions),
            $planSearch, $blockerSearch, $blockerFor --}}
@php
    use App\Planning\Session\Phase;
    $p = $layout.'-plan';
    $btn = 'grid size-11 wb:size-8 shrink-0 place-items-center rounded-full text-ink-soft transition hover:bg-paper hover:text-ink focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent disabled:opacity-40';
    $chip = 'inline-flex min-h-11 wb:min-h-9 items-center rounded-full border border-line bg-surface px-3 text-sm font-semibold text-ink transition hover:border-ink-faint focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent disabled:opacity-60';
    $input = 'min-h-11 wb:min-h-10 w-full rounded-card border border-line bg-paper px-3 text-sm text-ink placeholder:text-ink-faint focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent [&::-webkit-search-cancel-button]:appearance-none';
    // A chip that can be chosen (aria-pressed): its two looks are bound together, so the chosen one is visibly chosen.
    $toggle = 'inline-flex min-h-11 wb:min-h-9 items-center rounded-full border px-3 text-sm font-semibold transition focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent';
    $rows = collect();
    if ($plan->current !== null) {
        $rows->push(['task' => $plan->current, 'minutes' => $plan->currentMinutes, 'current' => true]);
    }
    foreach ($plan->upcoming as $row) {
        $rows->push(['task' => $row['task'], 'minutes' => $row['minutes'], 'current' => false]);
    }
    $upcomingCount = $plan->upcoming->count();
    $left = $plan->workMinutesLeft;
    $over = $plan->overBy();
    $fill = $left === null || $left === 0 ? null : min(100, (int) round($plan->plannedMinutes / max(1, $left) * 100));
    $inBreak = $session->phase->isBreak() || $session->phase === Phase::Ready;
@endphp
<section data-session-plan wire:poll.60s.visible aria-labelledby="{{ $p }}-title" class="flex w-full flex-col gap-3 rounded-panel bg-surface p-4 shadow-card wb:p-5" style="border: var(--t-bw) solid var(--t-line)"
    x-data="{ adding: false, removing: null, reason: null, note: '', days: null, piece: '' }"
    @plan-removed.window="removing = null; reason = null; note = ''; days = null; piece = ''"
    @keydown.escape.stop="if (removing) { removing = null; reason = null } else if (adding) { adding = false }">
    <div class="sticky top-0 z-10 -mx-1 bg-surface px-1 pb-1">
        <h2 id="{{ $p }}-title" class="font-display text-[17px] text-ink" style="font-weight: var(--t-dw)">{{ __('focus.plan.title') }}</h2>
        <p class="mt-0.5 text-xs text-ink-soft tabular-nums" data-plan-summary>
            {{ __('focus.plan.planned', ['minutes' => $plan->plannedMinutes]) }} ·
            {{ match (true) {
                $left === null => __('focus.plan.open_left'),
                $left === 0 && $until !== null => __('focus.plan.time_up', ['time' => $until]),
                ! $session->isFree() && $until !== null => __('focus.plan.left_pomodoros', ['minutes' => $left, 'time' => $until]),
                ! $session->isFree() => __('focus.plan.left_pomodoro', ['minutes' => $left]),
                $until !== null => __('focus.plan.left_until', ['minutes' => $left, 'time' => $until]),
                default => __('focus.plan.left', ['minutes' => $left]),
            } }}
        </p>
        @unless ($session->isFree())
            {{-- Persona review (Lehrling, R1): working without the 25-minute rhythm was only findable in the settings. --}}
            <a href="{{ route('shell.settings') }}#fokus" wire:navigate data-plan-rhythm class="mt-0.5 inline-block text-xs text-ink-faint underline decoration-line underline-offset-4 hover:text-ink focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent">{{ __('focus.plan.rhythm_hint') }}</a>
        @endunless
    </div>

    @if ($fill !== null)
        <div class="h-1.5 overflow-hidden rounded-full" style="background: color-mix(in srgb, var(--t-ink) 8%, var(--t-surface))" aria-hidden="true">
            <div class="h-full rounded-full {{ $over > 0 ? 'bg-warn' : 'bg-accent' }}" style="width: {{ $fill }}%"></div>
        </div>
    @endif
    @if ($over > 0)
        <p class="text-xs font-semibold text-warn" data-plan-over>{{ __('focus.plan.over', ['minutes' => $over]) }}</p>
    @endif
    @if ($inBreak && $plan->current)
        <p class="text-xs text-ink-soft">{{ __('focus.plan.break_note', ['title' => \Illuminate\Support\Str::limit($plan->current->title, 50)]) }}</p>
    @endif

    <ol class="flex flex-col" aria-label="{{ __('focus.plan.list_label') }}">
        @foreach ($rows as $i => $row)
            @php
                $task = $row['task'];
                $id = $task->id;
                $index = $i - ($plan->current !== null ? 1 : 0);
                $title = \Illuminate\Support\Str::limit($task->title, 80);
            @endphp
            <li wire:key="{{ $p }}-row-{{ $id }}" class="flex flex-col border-t border-line first:border-t-0" data-plan-row="{{ $id }}" @if ($row['current']) data-plan-current @endif>
                <div class="flex items-center gap-2 py-2">
                    <span class="w-11 shrink-0 font-mono text-[10.5px] font-semibold uppercase tracking-wider {{ $row['current'] ? 'text-good' : 'text-ink-faint' }}">{{ $row['current'] ? __('focus.plan.now') : $index + 1 }}</span>
                    <span class="min-w-0 flex-1">
                        <span class="line-clamp-2 text-sm wrap-break-word hyphens-auto {{ $row['current'] ? 'font-semibold text-ink' : 'text-ink' }}" title="{{ $task->title }}">
                            @if ($task->area)<span class="mr-1 inline-block size-2 rounded-full align-middle" style="background: {{ \App\Shell\TaskFace::areaColor($task->area->color) }}" aria-hidden="true"></span>@endif{{ $title }}
                        </span>
                        @if ($aside = \App\Shell\TaskFace::aside($task))
                            <span class="block text-[11px] italic text-ink-faint" data-plan-aside>{{ $aside }}</span>
                        @endif
                    </span>
                    {{-- Minutes: − / + change the number at once, the server gets it after a short pause. --}}
                    <span x-data="planMinutes({{ $id }}, {{ $row['minutes'] }})" class="flex shrink-0 items-center">
                        <button type="button" @click="change(-5)" :disabled="m <= 5" class="{{ $btn }}" aria-label="{{ __('focus.plan.minutes_less', ['title' => $title]) }}">@include('shell.icon', ['name' => 'minus', 'class' => 'size-3.5'])</button>
                        <span class="flex w-16 flex-col items-center leading-tight">
                            <span class="font-mono text-xs tabular-nums text-ink" aria-live="polite" x-text="m + ' min'">{{ __('focus.plan.minutes_value', ['minutes' => $row['minutes']]) }}</span>
                            @if ($row['current'] && $plan->currentOverMinutes > 0)
                                <span class="text-[10.5px] font-semibold tabular-nums text-warn" data-plan-current-over>{{ __('focus.plan.current_over', ['minutes' => $plan->currentOverMinutes]) }}</span>
                            @elseif ($row['current'] && $plan->currentLeftMinutes < $row['minutes'])
                                <span class="text-[10.5px] tabular-nums text-ink-faint" data-plan-current-left>{{ __('focus.plan.current_left', ['minutes' => $plan->currentLeftMinutes]) }}</span>
                            @endif
                        </span>
                        <button type="button" @click="change(5)" :disabled="m >= 480" class="{{ $btn }}" aria-label="{{ __('focus.plan.minutes_more', ['title' => $title]) }}">@include('shell.icon', ['name' => 'plus', 'class' => 'size-3.5'])</button>
                    </span>
                </div>
                <div class="flex flex-wrap items-center justify-end gap-x-1 pb-2 pl-11">
                    @unless ($row['current'])
                        <button type="button" wire:click="movePlan({{ $id }}, {{ $index - 1 }})" wire:loading.attr="disabled" @disabled($index === 0) class="{{ $btn }}" aria-label="{{ __('focus.plan.move_up', ['title' => $title]) }}">@include('shell.icon', ['name' => 'arrow-up', 'class' => 'size-4'])</button>
                        <button type="button" wire:click="movePlan({{ $id }}, {{ $index + 1 }})" wire:loading.attr="disabled" @disabled($index === $upcomingCount - 1) class="{{ $btn }}" aria-label="{{ __('focus.plan.move_down', ['title' => $title]) }}">@include('shell.icon', ['name' => 'arrow-down', 'class' => 'size-4'])</button>
                        <button type="button" wire:click="switchPlan({{ $id }})" wire:loading.attr="disabled" class="inline-flex min-h-11 wb:min-h-8 items-center gap-1 rounded-full px-2.5 text-xs font-semibold text-ink-soft transition hover:bg-paper hover:text-ink focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent" aria-label="{{ __('focus.plan.do_now_label', ['title' => $title]) }}">@include('shell.icon', ['name' => 'play', 'class' => 'size-3.5']){{ __('focus.plan.do_now') }}</button>
                    @endunless
                    <button type="button" @click="removing = removing === {{ $id }} ? null : {{ $id }}; reason = null; note = ''; days = null; piece = ''" :aria-expanded="removing === {{ $id }}" aria-controls="{{ $p }}-why-{{ $id }}"
                        class="inline-flex min-h-11 wb:min-h-8 items-center gap-1 rounded-full px-2.5 text-xs font-semibold text-ink-soft transition hover:bg-paper hover:text-bad focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent" aria-label="{{ __('focus.plan.remove_label', ['title' => $title]) }}">
                        @include('shell.icon', ['name' => 'close', 'class' => 'size-3.5']){{ __('focus.plan.remove') }}
                    </button>
                </div>

                {{-- Why out? One tap, or none at all. --}}
                <div id="{{ $p }}-why-{{ $id }}" x-show="removing === {{ $id }}" x-cloak class="mb-3 flex flex-col gap-3 rounded-card bg-paper p-3" role="group" aria-labelledby="{{ $p }}-why-{{ $id }}-q" data-reasons>
                    <p id="{{ $p }}-why-{{ $id }}-q" class="text-xs font-semibold text-ink-soft">{{ __('focus.reasons.question') }}</p>

                    <div x-show="! reason" class="flex flex-wrap gap-1.5">
                        {{-- Decision 8: „Blockiert durch“ only inside a project or group; a loose task has no such reason. --}}
                        @if ($task->canWait())
                            <button type="button" class="{{ $chip }}" @click="reason = 'blocked'; $wire.set('blockerFor', {{ $id }}); $nextTick(() => $refs.blocker{{ $id }}?.focus())">{{ __('focus.reasons.blocked') }}</button>
                        @endif
                        <button type="button" class="{{ $chip }}" @click="reason = 'waiting'; days = days ?? 3; $nextTick(() => $refs.note{{ $id }}?.focus())">{{ __('focus.reasons.waiting') }}</button>
                        <button type="button" class="{{ $chip }}" wire:click="removeFromPlan({{ $id }}, 'not_today')" wire:loading.attr="disabled">{{ __('focus.reasons.not_today') }}</button>
                        <button type="button" class="{{ $chip }}" @click="reason = 'too_big'; $nextTick(() => $refs.piece{{ $id }}?.focus())">{{ __('focus.reasons.too_big') }}</button>
                        <button type="button" class="{{ $chip }}" wire:click="removeFromPlan({{ $id }}, 'not_needed')" wire:loading.attr="disabled">{{ __('focus.reasons.not_needed_delete') }}</button>
                    </div>
                    <div x-show="! reason" class="flex flex-wrap items-center gap-3">
                        <button type="button" wire:click="removeFromPlan({{ $id }})" wire:loading.attr="disabled" class="inline-flex min-h-11 wb:min-h-9 items-center rounded-card bg-ink px-3.5 text-sm font-semibold text-paper transition hover:brightness-110 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent disabled:opacity-60">{{ __('focus.reasons.none') }}</button>
                        <button type="button" @click="removing = null" class="text-sm font-medium text-ink-soft underline decoration-line underline-offset-4 hover:text-ink focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent">{{ __('focus.reasons.cancel') }}</button>
                    </div>

                    {{-- Blockiert durch …: an open task, or a new one typed here. --}}
                    <div x-show="reason === 'blocked'" x-cloak class="flex flex-col gap-2">
                        <label for="{{ $p }}-blocker-{{ $id }}" class="text-xs font-semibold text-ink-soft">{{ __('focus.reasons.blocker_label') }}</label>
                        <input id="{{ $p }}-blocker-{{ $id }}" x-ref="blocker{{ $id }}" type="search" wire:model.live.debounce.250ms="blockerSearch" maxlength="200" autocomplete="off"
                            placeholder="{{ __('focus.reasons.blocker_placeholder') }}" class="{{ $input }}" aria-describedby="{{ $p }}-blocker-{{ $id }}-hint"
                            @keydown.enter.prevent="{{ $blockerFor === $id && $blockers['tasks']->count() === 1 ? '$wire.removeFromPlan('.$id.", 'blocked', { blocker_id: ".$blockers['tasks']->first()->id.' })' : ($blockerFor === $id && $blockers['tasks']->isEmpty() ? "if (\$wire.blockerSearch.trim() !== '') \$wire.removeFromPlan(".$id.", 'blocked', { title: \$wire.blockerSearch })" : '') }}">
                        @error('reason.blocker')<p data-field-error role="alert" class="text-xs font-semibold text-signal">{{ $message }}</p>@enderror
                        @if ($blockerFor === $id)
                            <ul class="flex flex-col gap-1" wire:loading.class="opacity-60" wire:target="blockerSearch">
                                @forelse ($blockers['tasks'] as $b)
                                    <li wire:key="{{ $p }}-blocker-{{ $id }}-{{ $b->id }}">
                                        <button type="button" wire:click="removeFromPlan({{ $id }}, 'blocked', { blocker_id: {{ $b->id }} })" wire:loading.attr="disabled" wire:target="blockerSearch, removeFromPlan"
                                            class="flex min-h-11 wb:min-h-9 w-full items-center justify-between gap-2 rounded-card px-2.5 text-left text-sm text-ink transition hover:bg-surface focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent">
                                            <span class="line-clamp-1">{{ $b->title }}</span>
                                            <span class="shrink-0 text-[11px] text-ink-faint">{{ __('shell.lists.'.$b->list) }}</span>
                                        </button>
                                    </li>
                                @empty
                                    <li class="px-2.5 text-xs text-ink-faint">{{ __('focus.reasons.blocker_none') }}</li>
                                @endforelse
                                @if ($blockers['more'] > 0)
                                    <li class="px-2.5 text-xs text-ink-faint">{{ __('focus.plan.more', ['count' => $blockers['more']]) }}</li>
                                @endif
                                @if (trim($blockerSearch) !== '' && ! $blockers['exact'])
                                    <li>
                                        <button type="button" wire:click="removeFromPlan({{ $id }}, 'blocked', { title: @js($blockerSearch) })" wire:loading.attr="disabled" wire:target="blockerSearch, removeFromPlan"
                                            class="flex min-h-11 wb:min-h-9 w-full items-center gap-2 rounded-card px-2.5 text-left text-sm font-semibold text-accent-ink transition hover:bg-surface focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent">
                                            @include('shell.icon', ['name' => 'plus', 'class' => 'size-3.5']){{ __('focus.reasons.blocker_new', ['title' => \Illuminate\Support\Str::limit(trim($blockerSearch), 60)]) }}
                                        </button>
                                    </li>
                                @endif
                            </ul>
                        @endif
                        <p id="{{ $p }}-blocker-{{ $id }}-hint" class="text-xs text-ink-faint">{{ __('focus.reasons.blocker_hint') }}</p>
                        <button type="button" @click="reason = null" class="self-start text-sm font-medium text-ink-soft underline decoration-line underline-offset-4 hover:text-ink focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent">{{ __('focus.reasons.back') }}</button>
                    </div>

                    {{-- Wartet auf …: who or what (optional) and when to suggest it again. --}}
                    <form x-show="reason === 'waiting'" x-cloak class="flex flex-col gap-2" @submit.prevent="$wire.removeFromPlan({{ $id }}, 'waiting', { note, days })">
                        <label for="{{ $p }}-note-{{ $id }}" class="text-xs font-semibold text-ink-soft">{{ __('focus.reasons.note_label') }}</label>
                        <input id="{{ $p }}-note-{{ $id }}" x-ref="note{{ $id }}" type="text" x-model="note" maxlength="{{ \App\Services\Planning\SetAside::NOTE_MAX }}" autocomplete="off" placeholder="{{ __('focus.reasons.note_placeholder') }}" class="{{ $input }}">
                        @error('reason.note')<p data-field-error role="alert" class="text-xs font-semibold text-signal">{{ $message }}</p>@enderror
                        <fieldset class="flex flex-col gap-1.5">
                            <legend class="mb-1 text-xs font-semibold text-ink-soft">{{ __('focus.reasons.days_label') }}</legend>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach (\App\Services\Planning\SetAside::WAIT_DAYS as $d)
                                    <button type="button" @click="days = {{ $d }}" :aria-pressed="days === {{ $d }}" :class="days === {{ $d }} ? 'border-accent bg-accent-soft text-accent-ink' : 'border-line bg-surface text-ink hover:border-ink-faint'" class="{{ $toggle }}">{{ __('focus.reasons.days_'.$d) }}</button>
                                @endforeach
                            </div>
                        </fieldset>
                        @error('reason.days')<p data-field-error role="alert" class="text-xs font-semibold text-signal">{{ $message }}</p>@enderror
                        <div class="flex flex-wrap items-center gap-3">
                            <button type="submit" wire:loading.attr="disabled" class="inline-flex min-h-11 wb:min-h-9 items-center rounded-card bg-ink px-3.5 text-sm font-semibold text-paper transition hover:brightness-110 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent disabled:opacity-60">{{ __('focus.reasons.set_aside') }}</button>
                            <button type="button" @click="reason = null" class="text-sm font-medium text-ink-soft underline decoration-line underline-offset-4 hover:text-ink focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent">{{ __('focus.reasons.back') }}</button>
                        </div>
                    </form>

                    {{-- Zu gross: an optional first piece that fits now. --}}
                    <form x-show="reason === 'too_big'" x-cloak class="flex flex-col gap-2" @submit.prevent="$wire.removeFromPlan({{ $id }}, 'too_big', { title: piece })">
                        <label for="{{ $p }}-piece-{{ $id }}" class="text-xs font-semibold text-ink-soft">{{ __('focus.reasons.piece_label') }}</label>
                        <input id="{{ $p }}-piece-{{ $id }}" x-ref="piece{{ $id }}" type="text" x-model="piece" maxlength="{{ \App\Services\Planning\Capture::MAX_LENGTH }}" autocomplete="off" placeholder="{{ __('focus.reasons.piece_placeholder') }}" class="{{ $input }}">
                        @error('reason.title')<p data-field-error role="alert" class="text-xs font-semibold text-signal">{{ $message }}</p>@enderror
                        <div class="flex flex-wrap items-center gap-3">
                            <button type="submit" wire:loading.attr="disabled" :disabled="piece.trim() === ''" class="inline-flex min-h-11 wb:min-h-9 items-center rounded-card bg-ink px-3.5 text-sm font-semibold text-paper transition hover:brightness-110 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent disabled:opacity-60">{{ __('focus.reasons.piece_submit') }}</button>
                            <button type="button" wire:click="removeFromPlan({{ $id }}, 'too_big')" wire:loading.attr="disabled" class="inline-flex min-h-11 wb:min-h-9 items-center rounded-card border border-line px-3.5 text-sm font-semibold text-ink transition hover:bg-surface focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent disabled:opacity-60">{{ __('focus.reasons.just_remove') }}</button>
                            <button type="button" @click="reason = null" class="text-sm font-medium text-ink-soft underline decoration-line underline-offset-4 hover:text-ink focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent">{{ __('focus.reasons.back') }}</button>
                        </div>
                    </form>
                </div>
            </li>
        @endforeach
    </ol>

    @if ($upcomingCount === 0)
        <p class="rounded-card border border-dashed border-line px-3 py-2.5 text-center text-xs text-ink-faint" data-plan-empty>{{ $next ? __('focus.plan.empty_after_next', ['title' => \Illuminate\Support\Str::limit($next->title, 60)]) : __('focus.plan.empty_after') }}</p>
    @endif

    {{-- Hinzufügen: search the lists or plan a new To-do. --}}
    <div class="flex flex-col gap-2">
        <div x-show="! adding" class="flex flex-wrap items-center justify-between gap-2">
            <x-shell.action key="plan" :layout="$layout" mode="session" @click="adding = true; $nextTick(() => $refs.planSearch?.focus())"
                class="inline-flex min-h-11 wb:min-h-9 items-center gap-1.5 rounded-card border border-line px-3.5 text-sm font-semibold text-ink transition hover:border-ink-faint focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent">
                @include('shell.icon', ['name' => 'plus', 'class' => 'size-4']){{ __('focus.plan.add') }}
            </x-shell.action>
            <x-shell.action key="due_soon" :layout="$layout" mode="session" @click="$dispatch('due-open')"
                class="inline-flex min-h-11 wb:min-h-9 items-center gap-1.5 rounded-full px-2.5 text-xs font-semibold text-ink-soft transition hover:bg-paper hover:text-ink focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent">
                @include('shell.icon', ['name' => 'hourglass', 'class' => 'size-3.5']){{ __('focus.due.title') }}
            </x-shell.action>
        </div>
        <div x-show="adding" x-cloak class="flex flex-col gap-2 rounded-card bg-paper p-3" data-plan-add>
            <div class="flex items-center justify-between gap-2">
                <label for="{{ $p }}-search" class="text-xs font-semibold text-ink-soft">{{ __('focus.plan.search_label') }}</label>
                <button type="button" @click="adding = false" class="{{ $btn }}" aria-label="{{ __('focus.plan.close') }}">@include('shell.icon', ['name' => 'close', 'class' => 'size-4'])</button>
            </div>
            <input id="{{ $p }}-search" x-ref="planSearch" type="search" wire:model.live.debounce.250ms="planSearch" maxlength="{{ \App\Services\Planning\Capture::MAX_LENGTH }}" autocomplete="off"
                placeholder="{{ __('focus.plan.search_placeholder') }}" class="{{ $input }}"
                @keydown.enter.prevent="{{ $pickable['tasks']->count() === 1 ? '$wire.addToPlan('.$pickable['tasks']->first()->id.')' : ($pickable['tasks']->isEmpty() && $pickable['planned']->isEmpty() ? "if (\$wire.planSearch.trim() !== '') \$wire.planNew(\$wire.planSearch)" : '') }}">
            @error('planSearch')<p data-field-error role="alert" class="text-xs font-semibold text-signal">{{ $message }}</p>@enderror
            <ul class="flex flex-col gap-1" wire:loading.class="opacity-60" wire:target="planSearch">
                @foreach ($pickable['planned'] as $t)
                    <li wire:key="{{ $p }}-planned-{{ $t->id }}" class="flex min-h-11 wb:min-h-9 items-center justify-between gap-2 px-2.5 text-sm text-ink-faint" data-plan-already>
                        <span class="line-clamp-1">{{ $t->title }}</span>
                        <span class="shrink-0 text-[11px] font-semibold">{{ __('focus.due.in_plan') }}</span>
                    </li>
                @endforeach
                @foreach ($pickable['tasks'] as $t)
                    <li wire:key="{{ $p }}-pick-{{ $t->id }}">
                        <button type="button" wire:click="addToPlan({{ $t->id }})" wire:loading.attr="disabled" wire:target="planSearch, addToPlan" aria-label="{{ __('focus.plan.add_label', ['title' => \Illuminate\Support\Str::limit($t->title, 80)]) }}"
                            class="flex min-h-11 wb:min-h-9 w-full items-center justify-between gap-2 rounded-card px-2.5 text-left text-sm text-ink transition hover:bg-surface focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent">
                            <span class="min-w-0">
                                <span class="line-clamp-1">{{ $t->title }}</span>
                                @if ($aside = \App\Shell\TaskFace::aside($t))<span class="line-clamp-1 text-[11px] italic text-ink-faint">{{ $aside }}</span>@endif
                            </span>
                            <span class="flex shrink-0 items-center gap-2 text-[11px] text-ink-faint">{{ __('shell.lists.'.$t->list) }}@include('shell.icon', ['name' => 'plus', 'class' => 'size-3.5'])</span>
                        </button>
                    </li>
                @endforeach
            </ul>
            @if ($pickable['more'] > 0)
                <p class="px-2.5 text-xs text-ink-faint">{{ __('focus.plan.more', ['count' => $pickable['more']]) }}</p>
            @endif
            @if (trim($planSearch) !== '' && ! $pickable['exact'])
                <button type="button" wire:click="planNew(@js($planSearch))" wire:loading.attr="disabled" wire:target="planSearch, planNew"
                    class="flex min-h-11 wb:min-h-9 w-full items-center gap-2 rounded-card px-2.5 text-left text-sm font-semibold text-accent-ink transition hover:bg-surface focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent">
                    @include('shell.icon', ['name' => 'plus', 'class' => 'size-3.5']){{ __('focus.plan.add_new', ['title' => \Illuminate\Support\Str::limit(trim($planSearch), 60)]) }}
                </button>
                @if ($pickable['tasks']->isEmpty() && $pickable['planned']->isEmpty())
                    <p class="px-2.5 text-xs text-ink-faint">{{ __('focus.plan.nothing_found') }}</p>
                @endif
            @elseif ($pickable['tasks']->isEmpty() && trim($planSearch) === '')
                <p class="px-2.5 text-xs text-ink-faint">{{ __('focus.plan.all_planned') }}</p>
            @endif
        </div>
    </div>
</section>
