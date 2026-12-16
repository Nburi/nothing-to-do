{{-- Step focus-flex: how long a free session lasts. Outside a block it starts open (counted up) and asks
     "Wie lange?" with one-tap lengths; inside a block it ends with the block. "Länge ändern" opens the same
     chips later. A longer length tops the plan up (FocusSession::setLength).
     @param $layout, $focus (Board::focusClock) --}}
@php
    $lengths = [25, 45, 60, 90, 120];
    $open = $focus['target'] === null && $focus['blockEnd'] === null;
    $chip = 'inline-flex min-h-11 wb:min-h-9 items-center rounded-full border px-3.5 text-sm font-semibold transition focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent disabled:opacity-60';
@endphp
<div x-data="{ change: {{ $open ? 'true' : 'false' }} }" class="flex flex-col items-center gap-2 text-center" data-focus-length>
    <button type="button" x-show="! change" @click="change = true" @if ($open) x-cloak @endif
        class="text-xs font-semibold text-ink-soft underline decoration-line underline-offset-4 hover:text-ink focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent">{{ __('focus.length.change') }}</button>
    <div x-show="change" @if (! $open) x-cloak @endif class="flex flex-col items-center gap-2">
        <span id="length-{{ $layout }}" class="text-xs font-semibold text-ink-soft">{{ __('focus.length.question') }}</span>
        <div role="group" aria-labelledby="length-{{ $layout }}" class="flex flex-wrap justify-center gap-1.5">
            @foreach ($lengths as $minutes)
                @php($on = $focus['target'] === $minutes)
                <button type="button" wire:click="setLength({{ $minutes }})" wire:loading.attr="disabled" aria-pressed="{{ $on ? 'true' : 'false' }}"
                    class="{{ $chip }} {{ $on ? 'border-accent bg-accent-soft text-accent-ink' : 'border-line bg-surface text-ink hover:border-ink-faint' }}">{{ \App\Livewire\Shell\Board::lengthLabel($minutes) }}</button>
            @endforeach
            <button type="button" wire:click="setLength(null)" wire:loading.attr="disabled" aria-pressed="{{ $open ? 'true' : 'false' }}"
                class="{{ $chip }} {{ $open ? 'border-accent bg-accent-soft text-accent-ink' : 'border-line bg-surface text-ink hover:border-ink-faint' }}">{{ __('focus.length.open') }}</button>
        </div>
    </div>
</div>
