{{-- Step family: the "Konto" card. The hub part only exists where a hub is set up (Hub::signInAvailable()). --}}
@php
    $btn = 'inline-flex min-h-11 w-fit items-center rounded-card border border-line px-4 text-sm font-medium text-ink transition hover:border-ink-faint focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent disabled:opacity-60';
    $input = 'min-h-11 w-full rounded-card border border-line bg-paper px-3 text-sm text-ink focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent';
    $hubStatus = session('hub_status');
@endphp
<div class="flex flex-col gap-4" data-account-settings>
    <div>
        <h3 class="mb-1 text-base font-medium text-ink">{{ __('family.account.title') }}</h3>
        <p class="text-sm leading-relaxed text-ink-soft">{{ __('family.account.signed_in_as', ['name' => $user->name, 'email' => $user->email]) }}</p>
    </div>

    @if ($message)
        <p class="rounded-card bg-good-soft px-3 py-2 text-sm text-ink" role="status" wire:key="account-message-{{ md5($message) }}">{{ $message }}</p>
    @endif
    @if (is_array($hubStatus) && ($hubStatus['text'] ?? null))
        <p class="rounded-card px-3 py-2 text-sm text-ink {{ ($hubStatus['tone'] ?? '') === 'error' ? 'bg-bad-soft' : 'bg-good-soft' }}" role="status" data-hub-status>{{ $hubStatus['text'] }}</p>
    @endif

    @if ($this->hub)
        <section class="flex flex-col gap-3 rounded-card bg-paper p-4" aria-labelledby="hub-title" data-hub-account>
            <h4 id="hub-title" class="text-sm font-semibold text-ink">{{ __('family.account.hub_title') }}</h4>
            @if ($this->connected && $this->hubStatus === 'gone')
                {{-- Hub review: the hub no longer knows this connection; say so instead of „Verbunden“. --}}
                <div class="flex flex-col gap-2 rounded-card bg-paper p-3" data-hub-status="gone" role="status" style="border: var(--t-bw) solid color-mix(in srgb, var(--t-warn) 40%, var(--t-line))">
                    <p class="text-sm font-semibold text-ink">{{ __('family.account.status_gone') }}</p>
                    <p class="text-sm text-ink-soft">{{ __('family.account.status_gone_hint') }}</p>
                    <a href="{{ route('hub-client.connect', ['return' => '/board/settings#konto']) }}" class="{{ $btn }} self-start">{{ __('family.account.reconnect') }}</a>
                </div>
            @elseif ($this->connected)
                <p class="text-sm text-ink-soft" data-hub-status="{{ $this->hubStatus }}">{{ __('hub-client::messages.connected_as') }}@if ($this->hubStatus === 'unreachable') <span class="text-ink-faint">{{ __('family.account.status_unreachable') }}</span>@endif</p>
                <div class="flex flex-col gap-1 text-sm text-ink-soft">
                    <p>{{ __('family.account.links_from_here') }}</p>
                    <p>{{ __('family.account.links_to_here') }}</p>
                    <p class="text-ink-faint">{{ __('family.account.links_consent') }}</p>
                </div>
                <a href="{{ \NothingToDo\HubClient\Facades\Hub::url('connections') }}" class="{{ $btn }}" rel="noopener">{{ __('family.account.links_manage') }}</a>

                @if ($this->trouble['count'] > 0)
                    <div class="flex flex-col gap-2 rounded-card border border-line bg-surface p-3" role="status" data-hub-trouble>
                        <p class="text-sm font-semibold text-ink">{{ __('family.account.failed_title') }}</p>
                        <p class="text-sm text-ink-soft">
                            {{ trans_choice('family.account.failed_count', $this->trouble['count'], ['count' => $this->trouble['count']]) }}
                            @if ($this->trouble['stuck'] && $this->trouble['failed'] === 0) {{ __('family.account.stuck', ['minutes' => \App\Models\HubReport::STALE_MINUTES]) }} @endif
                        </p>
                        <button type="button" wire:click="retry" wire:loading.attr="disabled" class="{{ $btn }}">{{ __('family.account.retry') }}</button>
                    </div>
                @endif

                @if ($this->hasPassword)
                    <form method="POST" action="{{ route('hub-client.disconnect') }}" class="flex flex-col gap-1">
                        @csrf
                        <input type="hidden" name="return" value="/board/settings#konto">
                        <button type="submit" class="{{ $btn }}">{{ __('hub-client::messages.disconnect') }}</button>
                        <p class="text-xs text-ink-faint">{{ __('family.account.disconnect_note') }}</p>
                    </form>
                @else
                    <p class="text-sm text-ink-soft">{{ __('hub-client::messages.needs_password') }}</p>
                @endif
            @else
                <p class="text-sm text-ink-soft">{{ __('hub-client::messages.not_connected_yet') }}</p>
                <a href="{{ route('hub-client.connect', ['return' => '/board/settings#konto']) }}" class="{{ $btn }}">{{ __('hub-client::messages.connect') }}</a>
            @endif
        </section>
    @endif

    @unless ($this->hasPassword)
        <form wire:submit="setPassword" class="flex flex-col gap-3 rounded-card bg-paper p-4" id="passwort" data-set-password>
            <h4 class="text-sm font-semibold text-ink">{{ __('family.account.set_password') }}</h4>
            <p class="text-sm text-ink-soft">{{ __('family.account.set_password_intro') }}</p>
            <div class="flex flex-col gap-1">
                <label for="account-password" class="text-xs font-semibold text-ink-soft">{{ __('family.account.password') }}</label>
                <input id="account-password" type="password" wire:model="password" autocomplete="new-password" class="{{ $input }}" @error('password') aria-invalid="true" aria-describedby="account-password-error" @enderror>
                @error('password')<p id="account-password-error" data-field-error role="alert" class="text-xs text-signal">{{ $message }}</p>@enderror
            </div>
            <div class="flex flex-col gap-1">
                <label for="account-password-confirmation" class="text-xs font-semibold text-ink-soft">{{ __('family.account.password_confirmation') }}</label>
                <input id="account-password-confirmation" type="password" wire:model="password_confirmation" autocomplete="new-password" class="{{ $input }}">
            </div>
            <button type="submit" wire:loading.attr="disabled" class="{{ $btn }}">{{ __('family.account.set_password') }}</button>
        </form>
    @endunless

    <div class="flex flex-wrap items-center gap-3">
        <a href="{{ route('profile.edit') }}" class="text-sm font-medium text-ink-soft underline decoration-line underline-offset-4 hover:text-ink focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent">{{ __('family.account.profile') }}</a>
        <form method="POST" action="{{ route('logout') }}" class="ml-auto">
            @csrf
            <button type="submit" class="{{ $btn }}" data-logout>{{ __('family.account.logout') }}</button>
        </form>
    </div>
</div>
