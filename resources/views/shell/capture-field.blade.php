{{-- The Werkbank top bar's capture line (C). wire:ignore: a re-render never eats typed text.
     @param $mode (board) --}}
{{-- O17: the root keeps the idle width (icon only below 1024 px); the open line lies over the bar to its
     left instead of pushing the bar wider than the window. --}}
<div wire:ignore class="relative h-9 w-9 shrink-0 lg:w-64 xl:w-72" x-data="captureLine('inline')" data-capture-inline data-guide="capture" @capture-focus="focus()">
    <x-shell.action key="capture" layout="werkbank" :mode="$mode ?? 'board'"
        x-show="! active" @click="focus()"
        class="flex h-9 w-full items-center justify-center gap-2 rounded-card border border-line bg-paper text-sm text-ink-faint transition hover:text-ink-soft focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent lg:justify-start lg:px-3">
        @include('shell.icon', ['name' => 'plus', 'class' => 'size-4'])
        <span class="sr-only lg:not-sr-only">{{ __('capture.line.label') }}</span>
        <kbd class="ml-auto hidden rounded border border-line px-1.5 font-mono text-[11px] text-ink-faint lg:inline">{{ __('capture.line.shortcut') }}</kbd>
    </x-shell.action>
    <form x-show="active" x-cloak @submit.prevent="save()" class="absolute top-0 right-0 z-10">
        <label class="flex h-9 w-[min(440px,calc(100vw-12rem))] items-center gap-2 rounded-card border-2 bg-surface px-3 text-sm text-ink"
            :class="error ? 'border-bad' : 'border-accent'">
            <span class="sr-only">{{ __('capture.line.label') }}</span>
            @include('shell.icon', ['name' => 'plus', 'class' => 'size-4 text-ink-faint'])
            <input x-ref="input" x-model="text" type="text" maxlength="{{ \App\Services\Planning\Capture::MAX_LENGTH }}"
                placeholder="{{ __('capture.line.placeholder') }}" autocomplete="off" enterkeyhint="done"
                @keydown.escape.prevent="close()" @blur="if (text.trim() === '' && ! error && ! dateOpen && ! due) active = false"
                :aria-invalid="error ? 'true' : 'false'" aria-describedby="capture-inline-msg"
                class="min-w-0 flex-1 border-0 bg-transparent p-0 text-sm text-ink placeholder:text-ink-faint focus:ring-0">
            <span x-show="saving" class="text-xs text-ink-faint">{{ __('capture.line.saving') }}</span>
            {{-- Decision 4: a date by hand; a date in the text shows its chip below by itself. --}}
            <button type="button" x-show="! saving" @click="dateOpen = ! dateOpen" data-capture-due-toggle
                x-bind:aria-expanded="dateOpen ? 'true' : 'false'" aria-label="{{ __('capture.due.add') }}" title="{{ __('capture.due.add') }}"
                class="grid size-7 place-items-center rounded-full text-ink-faint transition hover:bg-paper hover:text-ink focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent"
                x-bind:class="due ? 'text-accent-ink' : ''">
                @include('shell.icon', ['name' => 'calendar', 'class' => 'size-4'])
            </button>
            <kbd x-show="! saving" class="rounded border border-line px-1.5 font-mono text-[11px] text-ink-faint">Enter</kbd>
        </label>
        <div x-show="error || due || dateOpen" x-cloak class="absolute top-full right-0 left-0 z-40 mt-1.5 flex flex-col gap-2">
            <p id="capture-inline-msg" x-show="error" class="flex items-center gap-2 rounded-card bg-surface px-3 py-2 text-xs font-semibold text-bad shadow-card" style="border: var(--t-bw) solid var(--t-line)" role="alert">
                <span x-text="error"></span>
                <button type="submit" x-show="offline" class="ml-auto font-semibold text-accent-ink underline underline-offset-2">{{ __('capture.line.retry') }}</button>
            </p>
            <div x-show="due || dateOpen" class="flex flex-col gap-2 rounded-card bg-surface p-2 shadow-card" style="border: var(--t-bw) solid var(--t-line)">
                @include('shell.capture-due', ['compact' => true])
            </div>
        </div>
    </form>
</div>
