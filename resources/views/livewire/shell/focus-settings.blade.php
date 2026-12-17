<div class="flex flex-col gap-4" data-focus-settings>
    <div>
        <h3 class="mb-1 text-base font-medium text-ink">{{ __('focus.settings.title') }}</h3>
        <p class="text-sm leading-relaxed text-ink-soft">{{ __('focus.settings.intro') }}</p>
    </div>

    <div class="flex items-start justify-between gap-4">
        <div class="min-w-0">
            <p id="focus-pomodoro-label" class="text-sm font-semibold text-ink">{{ __('focus.settings.pomodoro_label') }}</p>
            <p id="focus-pomodoro-hint" class="mt-0.5 text-sm leading-relaxed text-ink-soft">{{ $pomodoro ? __('focus.settings.pomodoro_on') : __('focus.settings.pomodoro_off') }}</p>
        </div>
        <button type="button" role="switch" aria-checked="{{ $pomodoro ? 'true' : 'false' }}" aria-labelledby="focus-pomodoro-label" aria-describedby="focus-pomodoro-hint"
            wire:click="setPomodoro({{ $pomodoro ? 'false' : 'true' }})" wire:loading.attr="disabled" data-pomodoro-switch
            class="relative mt-0.5 inline-flex h-7 w-12 shrink-0 items-center rounded-full p-0.5 transition motion-reduce:transition-none focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent focus-visible:ring-offset-2 focus-visible:ring-offset-surface disabled:opacity-60 {{ $pomodoro ? 'bg-accent' : 'bg-line' }}">
            <span class="size-6 rounded-full bg-surface shadow-card transition motion-reduce:transition-none {{ $pomodoro ? 'translate-x-5' : 'translate-x-0' }}"></span>
        </button>
    </div>

    @unless ($pomodoro)
        <div class="flex flex-col gap-2">
            <p id="focus-display-label" class="text-sm font-semibold text-ink">{{ __('focus.settings.display_label') }}</p>
            <div class="inline-flex w-fit max-w-full flex-wrap rounded-card border border-line bg-paper p-0.5" role="radiogroup" aria-labelledby="focus-display-label">
                @foreach ([false => 'display_down', true => 'display_up'] as $up => $key)
                    <button type="button" role="radio" aria-checked="{{ $countsUp === (bool) $up ? 'true' : 'false' }}" wire:key="display-{{ $key }}"
                        wire:click="setCountsUp({{ $up ? 'true' : 'false' }})" wire:loading.attr="disabled"
                        @class([
                            'min-h-11 rounded-[calc(var(--radius-card)-2px)] px-3.5 py-1.5 text-left text-sm font-medium transition focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent',
                            'bg-surface text-ink shadow-card' => $countsUp === (bool) $up,
                            'text-ink-soft hover:text-ink' => $countsUp !== (bool) $up,
                        ])>{{ __('focus.settings.'.$key) }}</button>
                @endforeach
            </div>
            <p class="text-xs text-ink-faint">{{ __('focus.settings.display_hint') }}</p>
        </div>
    @endunless

    <p class="text-xs leading-relaxed text-ink-faint">{{ __('focus.settings.categories_note') }}</p>

    {{-- Decision 5: „Nur Liste“ until the first block; here the time tools can come earlier. --}}
    <div class="flex items-start justify-between gap-4" data-time-tools>
        <div class="min-w-0">
            <p id="focus-tools-label" class="text-sm font-semibold text-ink">{{ __('focus.time_tools.label') }}</p>
            <p id="focus-tools-hint" class="mt-0.5 text-sm leading-relaxed text-ink-soft">{{ __('focus.time_tools.hint') }}</p>
        </div>
        <button type="button" role="switch" aria-checked="{{ $timeTools ? 'true' : 'false' }}" aria-labelledby="focus-tools-label" aria-describedby="focus-tools-hint"
            wire:click="setTimeTools({{ $timeTools ? 'false' : 'true' }})" wire:loading.attr="disabled" data-time-tools-switch
            class="relative mt-0.5 inline-flex h-7 w-12 shrink-0 items-center rounded-full p-0.5 transition motion-reduce:transition-none focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent focus-visible:ring-offset-2 focus-visible:ring-offset-surface disabled:opacity-60 {{ $timeTools ? 'bg-accent' : 'bg-line' }}">
            <span class="size-6 rounded-full bg-surface shadow-card transition motion-reduce:transition-none {{ $timeTools ? 'translate-x-5' : 'translate-x-0' }}"></span>
        </button>
    </div>

    {{-- "Gespeichert." only after a save that worked (event from the server), gone again after a moment. --}}
    <p class="min-h-4 text-xs text-ink-faint" role="status" x-data="{ saved: false, t: null }"
        @focus-saved.window="saved = true; clearTimeout(t); t = setTimeout(() => saved = false, 2500)">
        <span x-show="saved" x-transition.opacity.duration.150ms>{{ __('focus.settings.saved') }}</span>
    </p>
</div>
