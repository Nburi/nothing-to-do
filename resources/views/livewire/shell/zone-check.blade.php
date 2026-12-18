{{-- Round 2 (2026-12-18): the one-time hint "Stimmt deine Zeitzone?" (App\Livewire\Shell\ZoneCheck). A small card,
     never a dialog: on a phone at the top, on a wide screen bottom left, away from the "+" and the tabs. --}}
@php
    $card = 'fixed inset-x-3 top-[max(0.75rem,env(safe-area-inset-top))] z-30 mx-auto flex max-w-md flex-col gap-3 rounded-panel bg-surface p-4 shadow-card wb:inset-x-auto wb:top-auto wb:bottom-6 wb:left-6 wb:mx-0';
    $btn = 'inline-flex min-h-11 items-center justify-center rounded-card px-4 text-sm font-medium transition focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent disabled:opacity-60';
@endphp
<div>
    @if ($open)
        <section class="{{ $card }}" style="border: var(--t-bw) solid var(--t-line)" role="region" aria-labelledby="zone-check-title" data-zone-check>
            <div>
                <h2 id="zone-check-title" class="text-base font-medium text-ink">{{ __('timezone.hint.title') }}</h2>
                <p class="mt-1 text-sm leading-relaxed text-ink-soft">{{ __('timezone.hint.body', ['zone' => $label, 'device' => $deviceTime, 'account' => $accountTime]) }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" wire:click="accept" wire:loading.attr="disabled" wire:target="accept,dismiss" class="{{ $btn }} bg-accent text-accent-fg" data-zone-check-accept>
                    <span wire:loading.remove wire:target="accept">{{ __('timezone.hint.accept', ['zone' => $label]) }}</span>
                    <span wire:loading wire:target="accept">{{ __('timezone.hint.accepting') }}</span>
                </button>
                <button type="button" wire:click="dismiss" wire:loading.attr="disabled" wire:target="accept,dismiss" class="{{ $btn }} border border-line text-ink hover:border-ink-faint" data-zone-check-dismiss>
                    {{ __('timezone.hint.dismiss') }}
                </button>
            </div>
        </section>
    @elseif ($done)
        <section x-data="{ shown: true }" x-show="shown" x-init="setTimeout(() => shown = false, 8000)" class="{{ $card }}" style="border: var(--t-bw) solid var(--t-line)" role="status" data-zone-check-done>
            <p class="text-sm text-ink">{{ __('timezone.hint.done', ['zone' => \App\Support\TimezoneDefaults::label($done)]) }}</p>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('shell.settings') }}#zeitzone" class="{{ $btn }} border border-line text-ink hover:border-ink-faint">{{ __('timezone.hint.settings') }}</a>
                <button type="button" @click="shown = false" class="{{ $btn }} text-ink-soft hover:text-ink">{{ __('timezone.hint.close') }}</button>
            </div>
        </section>
    @endif
</div>
