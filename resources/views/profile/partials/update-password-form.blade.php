<section>
    <header>
        {{-- Step family (docs/family.md 3.5): an account the nothing-to-do hub created has no password anyone knows. --}}
        @php($hubOnly = ! \NothingToDo\HubClient\HubAccounts::hasLocalPassword(auth()->user()))
        <h2 class="text-base font-medium text-ink">{{ $hubOnly ? __('family.profile.set_password_title') : 'Passwort ändern' }}</h2>
        <p class="mt-1 text-sm text-ink-soft">{{ $hubOnly ? __('family.profile.set_password_intro') : 'Verwende ein langes, zufälliges Passwort für mehr Sicherheit.' }}</p>
    </header>

    <form method="post" action="{{ route('password.update') }}" class="mt-6 space-y-5">
        @csrf
        @method('put')

        @unless ($hubOnly)
        <div>
            <x-input-label for="update_password_current_password" value="Aktuelles Passwort" />
            <x-text-input id="update_password_current_password" name="current_password" type="password" class="mt-1" autocomplete="current-password" />
            <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-2" />
        </div>
        @endunless

        <div>
            <x-input-label for="update_password_password" value="Neues Passwort" />
            <x-text-input id="update_password_password" name="password" type="password" class="mt-1" autocomplete="new-password" />
            <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="update_password_password_confirmation" value="Passwort bestätigen" />
            <x-text-input id="update_password_password_confirmation" name="password_confirmation" type="password" class="mt-1" autocomplete="new-password" />
            <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>Speichern</x-primary-button>

            @if (session('status') === 'password-updated')
                <p x-data="autoDismiss()" x-show="show" x-transition class="text-sm text-ink-faint">Gespeichert.</p>
            @endif
        </div>
    </form>
</section>
