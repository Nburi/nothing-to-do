{{-- Step focus-flex: the timer of a free work session (pomodoro off). It counts the session up (time worked)
     or down to its end (the block's end or the chosen length); past the end it shows the overtime, nothing
     stops by itself. Tapping it switches the reading (remembered per user, focusTimer in app.js). An open
     session (no end) only counts up. Same island idea as the pomodoro ring: it only counts what the server said.
     @param $layout, $focus (Board::focusClock) --}}
@php
    $fmt = function (int $s): string {
        $s = abs($s);

        return $s >= 3600 ? sprintf('%d:%02d:%02d', intdiv($s, 3600), intdiv($s % 3600, 60), $s % 60) : sprintf('%02d:%02d', intdiv($s, 60), $s % 60);
    };
    $toEnd = $focus['toEnd'];
    $up = $focus['up'] || $toEnd === null;
    $over = ! $up && $toEnd < 0;
    $endLabel = $focus['blockEnd'] !== null
        ? __('focus.timer.until', ['time' => $focus['blockEnd']])
        : ($focus['target'] !== null ? __('focus.timer.of', ['length' => \App\Livewire\Shell\Board::lengthLabel($focus['target'])]) : null);
    $labels = [
        'worked' => $endLabel !== null && $focus['since']
            ? __('focus.timer.since', ['time' => $focus['since']]).' · '.$endLabel
            : __('focus.timer.worked').($focus['since'] ? ' · '.__('focus.timer.since', ['time' => $focus['since']]) : ''),
        'end' => $endLabel,
        'over' => __('focus.timer.overtime'),
        'open' => __('focus.timer.open'),
        'ariaUp' => __('focus.timer.aria_up', ['time' => ':time']),
        'ariaDown' => __('focus.timer.aria_down', ['time' => ':time']),
        'ariaOver' => __('focus.timer.aria_over', ['time' => ':time']),
        'ariaOpen' => __('focus.timer.aria_open', ['time' => ':time']),
    ];
    $circumference = 339.29; // 2 * pi * 54
    $progress = $focus['span'] !== null && $toEnd !== null ? max(0, min(1, 1 - $toEnd / max(1, $focus['span']))) : null;
@endphp
<div wire:key="focus-timer-{{ $layout }}-{{ $focus['key'] }}"
    x-data="freeTimer({{ $focus['worked'] }}, {{ $toEnd ?? 'null' }}, {{ $focus['span'] ?? 'null' }}, {{ $focus['running'] ? 'true' : 'false' }}, {{ $up ? 'true' : 'false' }}, @js($labels))"
    class="flex flex-col items-center gap-1 self-center" data-focus-timer>
    <button type="button" @click="toggle()" :aria-label="aria" aria-label="{{ $up ? str_replace(':time', $fmt($focus['worked']), $labels[$toEnd === null ? 'ariaOpen' : 'ariaUp']) : str_replace(':time', $fmt($toEnd), $labels[$over ? 'ariaOver' : 'ariaDown']) }}"
        @if ($toEnd === null) aria-disabled="true" @endif
        class="relative size-40 rounded-full focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent focus-visible:ring-offset-4 focus-visible:ring-offset-surface wb:size-44 {{ $toEnd === null ? 'cursor-default' : 'cursor-pointer' }}">
        <svg viewBox="0 0 128 128" class="size-full -rotate-90" aria-hidden="true">
            <circle cx="64" cy="64" r="54" fill="none" stroke-width="9" style="stroke: color-mix(in srgb, var(--t-ink) 10%, var(--t-surface))"/>
            @if ($progress !== null)
                <circle cx="64" cy="64" r="54" fill="none" stroke-width="9" stroke-linecap="round"
                    :class="over ? 'stroke-warn' : 'stroke-accent'" class="{{ $over ? 'stroke-warn' : 'stroke-accent' }}"
                    stroke-dasharray="{{ $circumference }}"
                    :stroke-dashoffset="offset({{ $circumference }})"
                    stroke-dashoffset="{{ round($circumference * (1 - $progress), 2) }}"/>
            @endif
        </svg>
        <span class="absolute inset-0 flex flex-col items-center justify-center" role="timer" aria-hidden="true">
            @php($first = ($over ? '+' : '').$fmt($up ? $focus['worked'] : $toEnd))
            <b class="font-mono font-medium tabular-nums tracking-tight {{ strlen($first) > 6 ? 'text-[27px]' : 'text-[34px]' }} {{ $over ? 'text-warn' : 'text-ink' }}" :class="[over ? 'text-warn' : 'text-ink', big.length > 6 ? 'text-[27px]' : 'text-[34px]']" x-text="big">{{ ($over ? '+' : '').$fmt($up ? $focus['worked'] : $toEnd) }}</b>
            <span class="max-w-[8.5rem] text-center text-xs leading-tight text-ink-faint" x-text="small">{{ $up ? ($toEnd === null ? $labels['open'] : $labels['worked']) : ($over ? $labels['over'] : $endLabel) }}</span>
        </span>
    </button>
    @if ($toEnd !== null)
        <span class="text-[11px] text-ink-faint">{{ __('focus.timer.tap_hint') }}</span>
    @endif
</div>
