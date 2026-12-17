{{-- Decision 7: the week plan's first run (App\Livewire\Shell\WeekFirstRun). Two calm steps on the empty Wochenplan,
     the same on the Werkbank and on the phone; „Selbst einrichten“ leaves it. --}}
@php
    $btn = 'inline-flex min-h-11 wb:min-h-9 items-center justify-center gap-2 rounded-card px-4 text-sm font-semibold transition focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent focus-visible:ring-offset-2 focus-visible:ring-offset-surface disabled:opacity-60';
    $chip = 'inline-flex min-h-11 wb:min-h-9 min-w-11 wb:min-w-9 items-center justify-center rounded-full border px-3 text-sm font-semibold transition focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent';
    $field = 'rounded-card border border-line bg-paper px-3 py-2 text-sm text-ink focus:border-accent focus:ring-0';
    $areas = $this->areas;
@endphp
{{-- After „Anlegen“ the new blocks may sit below the fold of the grid (it opens at 07:00): bring the first into view. --}}
<div x-data @week-plan-created.window="setTimeout(() => document.querySelector('[data-week-grid] [data-block]')?.scrollIntoView({ block: 'nearest', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' }), 200)">
@unless ($skipped)
    <section class="flex flex-col gap-4 rounded-panel bg-surface p-5 shadow-card wb:p-6" style="border: var(--t-bw) solid var(--t-line)" data-week-first-run data-step="{{ $step }}" aria-labelledby="first-run-title">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <span class="font-mono text-[11px] font-medium uppercase tracking-widest text-ink-faint">{{ $step < 3 ? __('week.first_run.eyebrow', ['step' => $step]) : __('week.plan.title') }}</span>
            @if ($step < 3)
                <button type="button" wire:click="skip" class="text-xs font-semibold text-ink-soft underline decoration-line underline-offset-4 hover:text-ink focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent" data-first-run-skip>{{ __('week.first_run.skip') }}</button>
            @endif
        </div>

        @if ($step === 1)
            <div class="flex flex-col gap-1">
                <h2 id="first-run-title" class="font-display text-xl leading-tight text-ink" style="font-weight: var(--t-dw)">{{ __('week.first_run.what_title') }}</h2>
                <p class="max-w-[62ch] text-sm text-ink-soft">{{ __('week.first_run.what_body') }}</p>
            </div>
            <form wire:submit="next" class="flex flex-col gap-3">
                @foreach ($rows as $i => $row)
                    <div class="flex flex-col gap-2.5 rounded-card bg-paper p-3" wire:key="first-run-row-{{ $i }}" data-first-run-row>
                        <div class="flex items-start gap-2">
                            <label class="flex min-w-0 flex-1 flex-col gap-1 text-xs font-semibold text-ink-soft">
                                {{ __('week.first_run.name') }}
                                <input type="text" wire:model="rows.{{ $i }}.name" maxlength="60" autocomplete="off" placeholder="{{ __('week.first_run.name_placeholder.'.min($i, 2)) }}"
                                    @class([$field, 'font-normal', 'border-bad' => $errors->has("rows.{$i}.name")]) @if ($i === 0) autofocus @endif>
                            </label>
                            @if (count($rows) > 1)
                                <button type="button" wire:click="removeRow({{ $i }})" class="mt-5 grid size-11 wb:size-9 shrink-0 place-items-center rounded-full text-ink-soft hover:bg-surface hover:text-ink focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent" aria-label="{{ __('week.first_run.remove') }}">@include('shell.icon', ['name' => 'close', 'class' => 'size-4'])</button>
                            @endif
                        </div>
                        @error("rows.{$i}.name")<p data-field-error role="alert" class="-mt-1 text-xs font-semibold text-bad">{{ $message }}</p>@enderror
                        <div class="flex items-start justify-between gap-3">
                            <p class="min-w-0 text-sm text-ink">
                                <span class="font-semibold">{{ __('week.categories.pomodoro') }}</span>
                                <span class="block text-xs text-ink-faint">{{ $row['focus'] ? __('week.first_run.focus_on') : __('week.first_run.focus_off') }}</span>
                            </p>
                            <button type="button" role="switch" aria-checked="{{ $row['focus'] ? 'true' : 'false' }}" aria-label="{{ __('week.categories.pomodoro') }}"
                                wire:click="setFocus({{ $i }}, {{ $row['focus'] ? 'false' : 'true' }})" data-first-run-focus
                                class="relative mt-0.5 inline-flex h-7 w-12 shrink-0 items-center rounded-full p-0.5 transition motion-reduce:transition-none focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent {{ $row['focus'] ? 'bg-accent' : 'bg-line' }}">
                                <span class="size-6 rounded-full bg-surface shadow-card transition motion-reduce:transition-none {{ $row['focus'] ? 'translate-x-5' : 'translate-x-0' }}"></span>
                            </button>
                        </div>
                        @if ($row['focus'] && $areas->isNotEmpty())
                            <div class="flex flex-col gap-1.5">
                                <p class="text-xs font-semibold text-ink-soft">{{ __('week.first_run.areas') }}</p>
                                <div class="flex flex-wrap gap-1.5" role="group" aria-label="{{ __('week.first_run.areas') }}">
                                    @foreach ($areas as $area)
                                        @php($on = in_array($area->id, $row['areas'], true))
                                        <button type="button" wire:click="toggleArea({{ $i }}, {{ $area->id }})" aria-pressed="{{ $on ? 'true' : 'false' }}"
                                            class="{{ $chip }} {{ $on ? 'border-accent bg-accent-soft text-accent-ink' : 'border-line bg-surface text-ink-soft hover:text-ink' }}">{{ $area->name }}</button>
                                    @endforeach
                                </div>
                                <p class="text-xs text-ink-faint">{{ __('sort.area_hint') }}</p>
                            </div>
                        @endif
                    </div>
                @endforeach
                @error('rows')<p data-field-error role="alert" class="text-xs font-semibold text-bad">{{ $message }}</p>@enderror
                <div class="flex flex-wrap items-center gap-2">
                    <button type="submit" class="{{ $btn }} bg-accent text-accent-fg" wire:loading.attr="disabled" wire:target="next" data-first-run-next>{{ __('week.first_run.next') }}</button>
                    @if (count($rows) < \App\Livewire\Shell\WeekFirstRun::MAX_ROWS)
                        <button type="button" wire:click="addRow" class="{{ $btn }} text-ink-soft hover:text-ink" style="border: var(--t-bw) solid var(--t-line)" data-first-run-add>
                            @include('shell.icon', ['name' => 'plus', 'class' => 'size-4']){{ __('week.first_run.add') }}
                        </button>
                    @endif
                </div>
            </form>
        @elseif ($step === 2)
            <div class="flex flex-col gap-1">
                <h2 id="first-run-title" class="font-display text-xl leading-tight text-ink" style="font-weight: var(--t-dw)">{{ __('week.first_run.when_title') }}</h2>
                <p class="max-w-[62ch] text-sm text-ink-soft">{{ __('week.first_run.when_body') }}</p>
            </div>
            <form wire:submit="create" class="flex flex-col gap-3">
                @foreach ($rows as $i => $row)
                    <fieldset class="flex flex-col gap-2.5 rounded-card bg-paper p-3" wire:key="first-run-when-{{ $i }}">
                        <legend class="sr-only">{{ $row['name'] }}</legend>
                        <p class="font-semibold text-ink" aria-hidden="true">{{ $row['name'] }}
                            <span class="ml-1 text-xs font-normal text-ink-faint">{{ $row['focus'] ? __('week.first_run.is_focus') : __('week.first_run.is_plain') }}</span></p>
                        <div class="flex flex-wrap gap-1.5" role="group" aria-label="{{ __('week.grid.days') }}">
                            @foreach (range(1, 7) as $day)
                                @php($on = in_array($day, $row['days'], true))
                                <button type="button" wire:click="toggleDay({{ $i }}, {{ $day }})" aria-pressed="{{ $on ? 'true' : 'false' }}" aria-label="{{ __('week.days_long.'.$day) }}"
                                    class="{{ $chip }} {{ $on ? 'border-accent bg-accent text-accent-fg' : 'border-line bg-surface text-ink-soft hover:text-ink' }}">{{ __('week.days.'.$day) }}</button>
                            @endforeach
                        </div>
                        @error("rows.{$i}.days")<p data-field-error role="alert" class="text-xs font-semibold text-bad">{{ $message }}</p>@enderror
                        <div class="flex flex-wrap items-end gap-2">
                            <label class="flex flex-col gap-1 text-xs font-semibold text-ink-soft">{{ __('week.first_run.from') }}
                                <input type="time" step="300" wire:model="rows.{{ $i }}.start" @class([$field, 'font-mono', 'border-bad' => $errors->has("rows.{$i}.start")])>
                            </label>
                            <label class="flex flex-col gap-1 text-xs font-semibold text-ink-soft">{{ __('week.first_run.to') }}
                                <input type="time" step="300" wire:model="rows.{{ $i }}.end" @class([$field, 'font-mono', 'border-bad' => $errors->has("rows.{$i}.end")])>
                            </label>
                        </div>
                        @error("rows.{$i}.start")<p data-field-error role="alert" class="text-xs font-semibold text-bad">{{ $message }}</p>@enderror
                        @error("rows.{$i}.end")<p data-field-error role="alert" class="text-xs font-semibold text-bad">{{ $message }}</p>@enderror
                        @if (! $row['focus'] && $row['days'] === [])
                            <p class="text-xs text-ink-faint">{{ __('week.first_run.no_days_ok') }}</p>
                        @endif
                    </fieldset>
                @endforeach
                <div class="flex flex-wrap items-center gap-2">
                    <button type="submit" class="{{ $btn }} bg-accent text-accent-fg" wire:loading.attr="disabled" wire:target="create" data-first-run-create>
                        <span wire:loading.remove wire:target="create">{{ __('week.first_run.create') }}</span>
                        <span wire:loading wire:target="create">{{ __('week.first_run.creating') }}</span>
                    </button>
                    <button type="button" wire:click="back" class="{{ $btn }} text-ink-soft hover:text-ink" style="border: var(--t-bw) solid var(--t-line)">{{ __('week.first_run.back') }}</button>
                </div>
            </form>
        @else
            <div class="flex flex-col gap-1" role="status">
                <h2 id="first-run-title" class="font-display text-xl leading-tight text-ink" style="font-weight: var(--t-dw)">{{ __('week.first_run.done_title') }}</h2>
                <p class="max-w-[62ch] text-sm text-ink-soft">{{ __('week.first_run.done_body') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" wire:click="undo" wire:loading.attr="disabled" class="{{ $btn }} text-ink-soft hover:text-ink" style="border: var(--t-bw) solid var(--t-line)" data-first-run-undo>{{ __('week.first_run.undo') }}</button>
                <button type="button" wire:click="skip" class="{{ $btn }} bg-accent text-accent-fg" data-first-run-close>{{ __('week.first_run.close') }}</button>
            </div>
        @endif
    </section>
@endunless
</div>
