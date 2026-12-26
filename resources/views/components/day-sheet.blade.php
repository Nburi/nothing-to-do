{{-- A Tagesüberblick drill-down: bottom sheet on a phone, dialog from sm up.
     Always rendered (hidden), so it opens without a round trip and Livewire keeps its rows fresh. --}}
@props(['name', 'title'])

<div x-show="sheet === '{{ $name }}'" x-cloak class="fixed inset-0 z-50 flex items-end justify-center sm:items-center" role="dialog" aria-modal="true" aria-label="{{ $title }}">
    <div class="absolute inset-0 bg-ink/40" @click="sheet = null"></div>
    <div x-trap.noscroll="sheet === '{{ $name }}'" class="animate-rise relative flex max-h-[88dvh] w-full max-w-md flex-col rounded-t-2xl border border-line bg-surface shadow-map sm:rounded-card">
        <div class="flex items-center justify-between py-2 pl-5 pr-2">
            <h2 class="text-lg font-semibold text-ink">{{ $title }}</h2>
            <button type="button" @click="sheet = null" aria-label="Schliessen" class="flex h-11 w-11 items-center justify-center rounded-card text-xl text-ink-soft transition hover:bg-paper hover:text-ink">×</button>
        </div>
        <div class="overflow-y-auto px-5 pb-6">
            {{ $slot }}
        </div>
    </div>
</div>
