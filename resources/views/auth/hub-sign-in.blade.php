{{--
    Step family (docs/family.md 3.1): "Mit nothing-to-do hub anmelden" under the login and the registration form, a
    second way, never bigger than the own button. Renders nothing without a hub (Hub::signInAvailable(), the one switch),
    so an install without one shows no button and no word about it.

    A plain link, not wire:navigate: it leaves for another site. Once clicked it says so and stops reacting (a second
    click would start a second sign-in whose state overwrites the first); pageshow resets it after the back button.
--}}
@if (\NothingToDo\HubClient\Facades\Hub::signInAvailable())
    <div class="mt-6" data-hub-sign-in>
        <div class="flex items-center gap-3 text-xs text-ink-faint" aria-hidden="true">
            <span class="h-px flex-1 bg-line"></span>
            oder
            <span class="h-px flex-1 bg-line"></span>
        </div>
        <a href="{{ route('hub-client.redirect') }}"
            x-data="{ going: false }" @click="going = true" @pageshow.window="going = false"
            :class="going && 'pointer-events-none opacity-60'" :aria-busy="going"
            class="mt-4 flex min-h-11 w-full items-center justify-center rounded-card border border-line bg-surface px-4 py-2 text-center text-sm font-medium text-ink-soft transition hover:bg-paper hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-overprint">
            <span x-show="! going">{{ __('hub-client::messages.sign_in') }}</span>
            <span x-show="going" x-cloak>{{ __('hub-client::messages.sign_in') }} …</span>
        </a>
    </div>
@endif
