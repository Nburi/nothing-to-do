{{-- Decision 4 (2026-12-17): the deadline of a capture, recognised in the text (resources/js/capture-date.js) or
     picked here. Lives inside a captureLine; nothing is saved before Enter. The chip says what was recognised and
     from which words, the two kinds are one tap apart, × turns a recognised date down for this text.
     @param bool $compact (the Werkbank's top-bar line: the field has its own calendar button, no "+ Datum") --}}
@php
    $dueDays = auth()->check() ? \App\Http\Controllers\ShellCaptureController::dueDays(auth()->user()) : [];
    $dueChip = 'inline-flex min-h-11 wb:min-h-9 items-center gap-1.5 rounded-full border px-3 text-sm transition focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent';
@endphp
<div x-show="due" x-cloak class="flex flex-wrap items-center gap-1.5" data-capture-due>
    <span class="inline-flex overflow-hidden rounded-full border border-line" role="group" aria-label="{{ __('capture.due.kind_label') }}">
        @foreach (['hard', 'soft'] as $kind)
            <button type="button" @click="setKind('{{ $kind }}')" data-capture-due-kind="{{ $kind }}"
                x-bind:aria-pressed="due?.kind === '{{ $kind }}' ? 'true' : 'false'"
                x-bind:class="due?.kind === '{{ $kind }}' ? 'bg-accent text-accent-fg' : 'bg-paper text-ink-soft hover:text-ink'"
                class="min-h-11 wb:min-h-9 px-3 text-sm font-semibold focus:outline-hidden focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-accent">{{ __('capture.due.'.$kind) }}</button>
        @endforeach
    </span>
    <button type="button" @click="dateOpen = ! dateOpen" x-bind:aria-expanded="dateOpen ? 'true' : 'false'" data-capture-due-date
        class="{{ $dueChip }} border-accent bg-paper font-semibold text-ink" aria-label="{{ __('capture.due.change') }}" title="{{ __('capture.due.change') }}">
        @include('shell.icon', ['name' => 'calendar', 'class' => 'size-4']) <span x-text="dueText()"></span>
    </button>
    <button type="button" @click="dropDue()" data-capture-due-drop aria-label="{{ __('capture.due.drop') }}" title="{{ __('capture.due.drop') }}"
        class="grid size-11 wb:size-9 place-items-center rounded-full text-ink-soft transition hover:bg-paper hover:text-ink focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent">
        @include('shell.icon', ['name' => 'close', 'class' => 'size-4'])
    </button>
    <p x-show="due?.phrase" class="w-full text-xs text-ink-faint" data-capture-due-from>{{ __('capture.due.from') }} „<span x-text="due?.phrase"></span>“</p>
</div>
@unless ($compact ?? false)
    <button type="button" x-show="! due && ! dateOpen && target !== 'reminder'" x-cloak @click="dateOpen = true" data-capture-due-add
        class="{{ $dueChip }} self-start border-dashed border-line bg-paper text-ink-soft hover:text-ink">
        @include('shell.icon', ['name' => 'calendar', 'class' => 'size-4']) {{ __('capture.due.add') }}
    </button>
@endunless
<div x-show="dateOpen && target !== 'reminder'" x-cloak class="flex flex-wrap items-center gap-1.5" role="group" aria-label="{{ __('capture.due.day_label') }}" data-capture-due-days>
    @foreach ($dueDays as $day)
        <button type="button" @click="pickDue('{{ $day['date'] }}')" data-capture-due-day="{{ $day['date'] }}"
            x-bind:aria-pressed="due?.date === '{{ $day['date'] }}' ? 'true' : 'false'"
            x-bind:class="due?.date === '{{ $day['date'] }}' ? 'border-accent bg-accent text-accent-fg' : 'border-line bg-paper text-ink-soft hover:text-ink'"
            class="{{ $dueChip }}">{{ \Illuminate\Support\Str::ucfirst($day['label']) }}</button>
    @endforeach
    <label class="{{ $dueChip }} border-line bg-paper text-ink-soft">
        <span class="sr-only">{{ __('capture.due.other') }}</span>
        <input type="date" min="{{ $dueDays[0]['date'] ?? '' }}" @change="pickDue($event.target.value, $event.target)" form="" data-capture-due-input
            class="border-0 bg-transparent p-0 text-sm text-ink focus:ring-0">
    </label>
</div>
