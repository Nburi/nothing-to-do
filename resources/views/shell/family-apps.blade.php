{{-- Step family (docs/family.md 4): the app switcher — "Zum Hub" and the person's other apps, from the hub
     (Hub::familyApps(), cached by the SDK, never waits long, never throws). Only when a hub is set up, the person is
     connected to it and the list is not empty; otherwise nothing at all (no empty menu, no placeholder). No counts,
     no badges; an app's accent is a small dot. A popover from 720 px, a sheet from the bottom on the phone
     (popover() in resources/js/popover.js), arrows and Escape like the row menu.
     @param ?string $layout, ?string $mode (the registered entry point `apps`; null on pages outside the board) --}}
@php
    $apps = auth()->check() ? \NothingToDo\HubClient\Facades\Hub::familyApps(auth()->user()) : [];
@endphp
@if ($apps !== [])
    @php
        $item = 'flex min-h-11 w-full items-center gap-2.5 rounded-[6px] px-2.5 text-left text-sm text-ink transition hover:bg-paper focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent wb:min-h-9';
        $safeColor = fn ($c) => is_string($c) && preg_match('/^#[0-9A-Fa-f]{6}$/', $c) ? $c : null;
    @endphp
    <div class="contents" data-family-apps x-data="popover()" :data-open="open"
        @keydown.escape.window="if (open) { open = false; $refs.trigger.focus() }" @click.outside="open = false">
        <x-shell.action key="apps" :layout="$layout ?? null" :mode="$mode ?? null" x-ref="trigger" @click="toggle()" ::aria-expanded="open" aria-haspopup="menu"
            :aria-label="__('family.switcher.open')" :title="__('family.switcher.open')"
            class="grid size-11 shrink-0 place-items-center rounded-full text-ink-soft transition hover:bg-paper hover:text-ink focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent wb:size-9">
            @include('shell.icon', ['name' => 'apps', 'class' => 'size-4'])
        </x-shell.action>
        <div x-show="open" x-cloak class="fixed inset-0 z-40 bg-black/40 wb:hidden" @click="open = false" aria-hidden="true"></div>
        <div x-show="open" x-cloak x-trap.noscroll="open" role="menu" aria-label="{{ __('family.switcher.open') }}"
            @keydown.arrow-down.prevent="$focus.wrap().next()" @keydown.arrow-up.prevent="$focus.wrap().previous()"
            x-ref="panel" :style="style"
            class="fixed inset-x-0 bottom-0 z-50 flex max-h-[85dvh] flex-col gap-0.5 overflow-y-auto rounded-t-panel bg-surface p-3 pb-[max(12px,env(safe-area-inset-bottom))] shadow-card motion-reduce:transition-none wb:inset-x-auto wb:bottom-auto wb:w-60 wb:rounded-card wb:p-2"
            style="border: var(--t-bw) solid var(--t-line)">
            <p class="px-2.5 pt-2 pb-1 font-mono text-[10.5px] uppercase tracking-widest text-ink-faint">{{ __('hub-client::messages.family_label') }}</p>
            <a role="menuitem" href="{{ \NothingToDo\HubClient\Facades\Hub::dashboardUrl() }}" class="{{ $item }} font-semibold">{{ __('hub-client::messages.dashboard') }}</a>
            @foreach ($apps as $app)
                @php
                    $accent = $safeColor($app['accent'] ?? null);
                @endphp
                <a role="menuitem" href="{{ $app['start_url'] }}" @if ($app['current'] ?? false) aria-current="page" data-family-current @endif class="{{ $item }} {{ ($app['current'] ?? false) ? 'bg-accent-soft font-semibold text-accent-ink' : '' }}" wire:key="family-{{ $layout ?? 'page' }}-{{ $app['id'] }}">
                    <span class="grid size-6 shrink-0 place-items-center overflow-hidden rounded-[6px] bg-paper text-[11px] font-semibold text-ink-soft" aria-hidden="true">
                        @if (! empty($app['icon_url']) && str_starts_with((string) $app['icon_url'], 'http'))
                            <img src="{{ $app['icon_url'] }}" alt="" class="size-6 object-cover" loading="lazy">
                        @else
                            {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($app['short_name'] ?? $app['name'], 0, 1)) }}
                        @endif
                    </span>
                    <span class="min-w-0 flex-1 truncate">{{ $app['name'] }}</span>
                    {{-- Hub family run: the current app is marked for everyone, not only for screen readers. --}}
                    @if ($app['current'] ?? false)<span class="shrink-0 rounded-full border border-accent px-1.5 text-[10.5px] font-semibold text-accent-ink">{{ __('family.switcher.here') }}</span><span class="sr-only">({{ __('family.switcher.current') }})</span>@endif
                    @if ($accent)<span class="size-2 shrink-0 rounded-full" style="background: {{ $accent }}" aria-hidden="true"></span>@endif
                </a>
            @endforeach
        </div>
    </div>
@endif
