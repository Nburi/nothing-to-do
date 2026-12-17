{{-- The capture sheet (step 2.3): + on mobile, and C or the rail's + on desktop when no top-bar
     field is on screen (session mode). Lives in the layout, outside every Livewire component.
     Also the toast with "Rückgängig" for every capture. --}}
@php
    $captureConfig = [
        'url' => route('shell.capture'),
        'messages' => ['empty' => __('capture.empty'), 'offline' => __('capture.line.offline'), 'limit' => __('capture.line.limit'), 'failed' => __('capture.request_failed')],
        'hints' => ['' => __('capture.line.hint')] + __('capture.line.hints'),
    ];
    // Decision 4: what the date chip needs to read and name a date in the person's time.
    if (auth()->check()) {
        $captureToday = auth()->user()->localToday();
        $captureConfig['due'] = [
            'today' => $captureToday->toDateString(),
            'tomorrow' => $captureToday->copy()->addDay()->toDateString(),
            'todayLabel' => __('capture.days.today'),
            'tomorrowLabel' => __('capture.days.tomorrow'),
            'past' => __('capture.due.past'),
            'weekdays' => array_map(fn (int $i) => \Illuminate\Support\Carbon::create(2026, 1, 4)->addDays($i)->locale(app()->getLocale())->isoFormat('dd'), range(0, 6)),
        ];
    }
    // TEST_NOTES item 6: optional targets; none picked = the Inbox. A reminder needs a day.
    $captureDays = auth()->check() ? \App\Http\Controllers\ShellCaptureController::reminderDays(auth()->user()) : [];
    $chipClass = 'inline-flex min-h-11 items-center gap-1.5 rounded-full border px-3 text-sm transition focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent';
@endphp
<script type="application/json" id="capture-config">{!! json_encode($captureConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>

<div x-data x-show="$store.capture.sheetOpen" x-cloak x-trap.noscroll.noautofocus.noreturn="$store.capture.sheetOpen" x-restore-focus="$store.capture.sheetOpen" @keydown.escape.window="if ($store.capture.sheetOpen) $store.capture.sheetOpen = false" class="fixed inset-0 z-[55] flex items-end justify-center wb:items-start wb:pt-[12vh]" role="dialog" aria-modal="true" aria-label="{{ __('capture.line.label') }}">
    <div class="absolute inset-0 bg-black/30" @click="$store.capture.sheetOpen = false"></div>
    <div
        x-data="captureLine('sheet')"
        x-effect="if ($store.capture.sheetOpen) $nextTick(() => $refs.input?.focus())"
        class="relative flex w-full flex-col gap-2 rounded-t-panel bg-surface px-4 pt-2.5 pb-[max(16px,env(safe-area-inset-bottom))] shadow-card wb:w-[min(520px,calc(100vw-32px))] wb:rounded-panel wb:p-4"
        style="border: var(--t-bw) solid var(--t-line)"
    >
        <span class="h-1 w-10 self-center rounded-full bg-line wb:hidden" aria-hidden="true"></span>
        <form @submit.prevent="save()">
            <label class="flex h-12 items-center gap-2 rounded-card border-2 bg-paper px-3 text-ink" :class="error ? 'border-bad' : 'border-accent'">
                <span class="sr-only">{{ __('capture.line.label') }}</span>
                @include('shell.icon', ['name' => 'plus', 'class' => 'size-5 text-ink-faint'])
                <input x-ref="input" x-model="text" type="text" maxlength="{{ \App\Services\Planning\Capture::MAX_LENGTH }}"
                    placeholder="{{ __('capture.line.placeholder') }}" autocomplete="off" enterkeyhint="done"
                    @keydown.escape.prevent="close()" :aria-invalid="error ? 'true' : 'false'"
                    class="min-w-0 flex-1 border-0 bg-transparent p-0 text-base text-ink placeholder:text-ink-faint focus:ring-0">
                <button type="submit" class="grid size-11 place-items-center rounded-full bg-accent text-accent-fg focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent focus-visible:ring-offset-2 focus-visible:ring-offset-paper disabled:opacity-60" :disabled="saving" aria-label="{{ __('capture.line.label') }}">
                    @include('shell.icon', ['name' => 'check', 'class' => 'size-5'])
                </button>
            </label>
        </form>
        <div class="flex flex-wrap gap-1.5" role="group" aria-label="{{ __('capture.line.target_label') }}" data-capture-targets>
            @foreach (\App\Http\Controllers\ShellCaptureController::TARGETS as $target)
                <button type="button" data-capture-target="{{ $target }}" @click="pick('{{ $target }}')"
                    x-bind:aria-pressed="target === '{{ $target }}' ? 'true' : 'false'"
                    x-bind:class="target === '{{ $target }}' ? 'border-accent bg-accent text-accent-fg' : 'border-line bg-paper text-ink-soft hover:text-ink'"
                    class="{{ $chipClass }}">
                    <span class="size-2 rounded-full" style="--dot: {{ ['todos' => 'var(--t-area-2)', 'tasks' => 'var(--t-area-1)', 'later' => 'var(--t-area-3)', 'reminder' => 'var(--t-warn)'][$target] }}" x-bind:class="target === '{{ $target }}' ? 'bg-accent-fg' : 'bg-(--dot)'" aria-hidden="true"></span>
                    {{ __('capture.line.targets.'.$target) }}
                </button>
            @endforeach
        </div>
        @include('shell.capture-due')
        <div x-show="target === 'reminder'" x-cloak class="flex flex-wrap gap-1.5" role="group" aria-label="{{ __('capture.line.day_label') }}" data-capture-days>
            @foreach ($captureDays as $day)
                <button type="button" data-capture-day="{{ $day['date'] }}" @click="day = '{{ $day['date'] }}'"
                    x-bind:aria-pressed="day === '{{ $day['date'] }}' ? 'true' : 'false'"
                    x-bind:class="day === '{{ $day['date'] }}' ? 'border-accent bg-accent text-accent-fg' : 'border-line bg-paper text-ink-soft hover:text-ink'"
                    class="{{ $chipClass }}">{{ \Illuminate\Support\Str::ucfirst($day['label']) }}</button>
            @endforeach
        </div>
        <p class="flex items-center gap-2 text-sm" role="status">
            <span x-show="saving" class="text-ink-faint">{{ __('capture.line.saving') }}</span>
            <span x-show="! saving && error" class="font-semibold text-bad" x-text="error"></span>
            <button type="button" x-show="! saving && offline" @click="save()" class="inline-flex min-h-11 items-center font-semibold text-accent-ink underline underline-offset-2 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent">{{ __('capture.line.retry') }}</button>
            <span x-show="! saving && ! error" class="text-ink-faint" x-text="hint">{{ __('capture.line.hint') }}</span>
            <button type="button" @click="close()" class="ml-auto inline-flex min-h-11 items-center rounded-card px-3 font-semibold text-ink-soft hover:text-ink focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent">{{ __('capture.line.close') }}</button>
        </p>
    </div>
</div>

<div x-data x-show="$store.capture.toast" x-cloak x-transition.opacity data-capture-toast
    class="pointer-events-none fixed inset-x-0 top-[max(12px,env(safe-area-inset-top))] z-[60] flex justify-center px-4 wb:top-16" role="status">
    <p class="pointer-events-auto flex items-center gap-3 rounded-card bg-deep py-2 pr-2 pl-4 text-sm font-semibold text-on-deep shadow-card">
        <span x-show="! $store.capture.error" class="contents">@include('shell.icon', ['name' => 'check', 'class' => 'size-4'])</span>
        <span x-text="$store.capture.toast"></span>
        <button type="button" x-show="$store.capture.undoUrl" @click="$store.capture.undo()" class="inline-flex min-h-11 items-center rounded-card px-3 underline underline-offset-2 hover:bg-white/10 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-on-deep">{{ __('capture.line.undo') }}</button>
    </p>
</div>
