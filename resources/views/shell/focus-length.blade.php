{{-- Step focus-flex: how long a free session lasts. Outside a block it starts open (counted up) and asks
     "Wie lange?" with one-tap lengths; inside a block it ends with the block. "Länge ändern" opens the same
     chips later; a choice closes them again, so do Escape and "Schliessen". While the block still runs, a session
     that left it for a length can go back ("Bis Blockende"). A longer length tops the plan up (the notice says how).
     @param $layout, $focus (Board::focusClock) --}}
@php
    $lengths = [15, 20, 25, 45, 60, 90, 120]; // 15 and 20: decision 3
    $open = $focus['target'] === null && $focus['blockEnd'] === null;
    $chip = 'inline-flex min-h-11 wb:min-h-9 items-center rounded-full border px-3.5 text-sm font-semibold transition focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent disabled:opacity-60';
    $on = 'border-accent bg-accent-soft text-accent-ink';
    $off = 'border-line bg-surface text-ink hover:border-ink-faint';
@endphp
<div x-data="{ change: {{ $open ? 'true' : 'false' }}, keep: {{ $open ? 'true' : 'false' }} }" class="flex flex-col items-center gap-2 text-center" data-focus-length
    @keydown.escape.stop="if (! keep) { change = false; $nextTick(() => $refs.change?.focus()) }">
    <button type="button" x-ref="change" x-show="! change" @click="change = true; $nextTick(() => $refs.first?.focus())" @if ($open) x-cloak @endif
        class="text-xs font-semibold text-ink-soft underline decoration-line underline-offset-4 hover:text-ink focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent">{{ __('focus.length.change') }}</button>
    <div x-show="change" @if (! $open) x-cloak @endif class="flex flex-col items-center gap-2">
        <span id="length-{{ $layout }}" class="text-xs font-semibold text-ink-soft">{{ __('focus.length.question') }}</span>
        <div role="group" aria-labelledby="length-{{ $layout }}" class="flex flex-wrap justify-center gap-1.5">
            @if ($focus['blockEnd'] !== null || $focus['blockNow'] !== null)
                @php($atBlock = $focus['blockEnd'] !== null)
                <button type="button" @if (! $atBlock) wire:click="setLengthToBlock" @endif @click="change = keep" wire:loading.attr="disabled" aria-pressed="{{ $atBlock ? 'true' : 'false' }}" x-ref="first"
                    class="{{ $chip }} {{ $atBlock ? $on : $off }}">{{ __('focus.length.until_block', ['time' => $focus['blockEnd'] ?? $focus['blockNow']]) }}</button>
            @endif
            @foreach ($lengths as $minutes)
                @php($pressed = $focus['target'] === $minutes)
                <button type="button" wire:click="setLength({{ $minutes }})" @click="keep = false; change = false" wire:loading.attr="disabled" aria-pressed="{{ $pressed ? 'true' : 'false' }}"
                    @if ($loop->first && $focus['blockEnd'] === null && $focus['blockNow'] === null) x-ref="first" @endif
                    class="{{ $chip }} {{ $pressed ? $on : $off }}">{{ \App\Livewire\Shell\Board::lengthLabel($minutes) }}</button>
            @endforeach
            <button type="button" wire:click="setLength(null)" @click="keep = true" wire:loading.attr="disabled" aria-pressed="{{ $open ? 'true' : 'false' }}"
                class="{{ $chip }} {{ $open ? $on : $off }}">{{ __('focus.length.open') }}</button>
        </div>
        <button type="button" x-show="! keep" @click="change = false; $nextTick(() => $refs.change?.focus())"
            class="text-xs font-medium text-ink-soft underline decoration-line underline-offset-4 hover:text-ink focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent">{{ __('focus.length.close') }}</button>
    </div>
</div>
