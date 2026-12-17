{{--
    Step family (docs/family.md 3.1): "Mit nothing-to-do hub anmelden" under the login and the registration form, a
    second way, never bigger than the own button. Renders nothing without a hub (Hub::signInAvailable(), the one switch),
    so an install without one shows no button and no word about it.

    A plain link, not wire:navigate: it leaves for another site. Once clicked it says so and stops reacting (a second
    click would start a second sign-in whose state overwrites the first); pageshow resets it after the back button.
--}}
@if (\NothingToDo\HubClient\Facades\Hub::signInAvailable())
    <div class="mt-6" data-hub-sign-in x-data="{ going: false, slow: false, timer: null }"
        @pageshow.window="going = false; slow = false; clearTimeout(timer)">
        <div class="flex items-center gap-3 text-xs text-ink-faint" aria-hidden="true">
            <span class="h-px flex-1 bg-line"></span>
            oder
            <span class="h-px flex-1 bg-line"></span>
        </div>
        {{-- Hub family run: a cold first sign-in can take ~20 s; say that something happens (spinner, then a hint). --}}
        <a href="{{ route('hub-client.redirect') }}"
            @click="going = true; timer = setTimeout(() => slow = true, 4000)"
            :class="going && 'pointer-events-none'" :aria-busy="going" data-hub-sign-in-button
            class="mt-4 flex min-h-11 w-full items-center justify-center rounded-card border border-line bg-surface px-4 py-2 text-center text-sm font-medium text-ink-soft transition hover:bg-paper hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-overprint">
            <span x-show="! going">{{ __('hub-client::messages.sign_in') }}</span>
            <span x-show="going" x-cloak class="inline-flex items-center gap-2" role="status">
                <svg class="size-4 animate-spin motion-reduce:animate-none" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2.5" opacity=".25"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
                {{ __('family.sign_in.going') }}
            </span>
        </a>
        <p x-show="slow" x-cloak class="mt-2 text-center text-xs text-ink-faint" data-hub-sign-in-slow>{{ __('family.sign_in.slow') }}</p>
    </div>
@endif
