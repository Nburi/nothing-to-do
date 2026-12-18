{{-- Round 2 (2026-12-18): the "Zeitzone" card. One select of IANA zones, grouped by region; the device's zone as one tap. --}}
@php
    $btn = 'inline-flex min-h-11 w-fit items-center rounded-card border border-line px-4 text-sm font-medium text-ink transition hover:border-ink-faint focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent disabled:opacity-60';
@endphp
<div class="flex flex-col gap-4" data-timezone-settings>
    <div>
        <h3 class="mb-1 text-base font-medium text-ink">{{ __('timezone.settings.title') }}</h3>
        <p class="text-sm leading-relaxed text-ink-soft">{{ __('timezone.settings.intro') }}</p>
    </div>

    <p class="text-sm text-ink" data-timezone-current>
        @if ($user->timezone)
            {{ __('timezone.settings.current', ['zone' => \App\Support\TimezoneDefaults::label($user->timezone), 'time' => $localTime, 'offset' => $offset]) }}
        @else
            {{ $user->timezone_auto_dst
                ? __('timezone.settings.legacy_dst', ['offset' => $baseOffset, 'time' => $localTime])
                : __('timezone.settings.legacy', ['offset' => $baseOffset, 'time' => $localTime]) }}
        @endif
    </p>

    @if ($browser)
        <button type="button" wire:click="useDevice" wire:loading.attr="disabled" wire:target="useDevice,zone" class="{{ $btn }}" data-timezone-device>
            {{ __('timezone.settings.use_device', ['zone' => \App\Support\TimezoneDefaults::label($browser)]) }}
        </button>
    @endif

    <div class="flex flex-col gap-1.5">
        <label for="timezone-zone" class="text-xs font-medium text-ink-faint">{{ __('timezone.settings.pick') }}</label>
        <select id="timezone-zone" wire:model.live="zone" wire:loading.attr="disabled" wire:target="useDevice,zone"
            @class(['min-h-11 w-full max-w-sm rounded-card border border-line bg-surface px-3 text-sm text-ink focus:border-accent focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent', 'ring-2 ring-bad' => $errors->has('zone')])
            @error('zone') aria-invalid="true" aria-describedby="timezone-zone-error" @enderror>
            @unless ($user->timezone)
                <option value="">{{ __('timezone.settings.choose') }}</option>
            @endunless
            @foreach ($groups as $region => $zones)
                <optgroup label="{{ __('timezone.regions.'.$region) === 'timezone.regions.'.$region ? $region : __('timezone.regions.'.$region) }}">
                    @foreach ($zones as $option)
                        <option value="{{ $option }}">{{ str_replace('_', ' ', str_contains($option, '/') ? substr($option, strpos($option, '/') + 1) : $option) }} · {{ \App\Support\TimezoneDefaults::formatOffset(\App\Support\TimezoneDefaults::offsetMinutes($option)) }}</option>
                    @endforeach
                </optgroup>
            @endforeach
        </select>
    </div>

    <span wire:loading wire:target="useDevice,zone" class="text-xs text-ink-faint" role="status">{{ __('timezone.settings.saving') }}</span>
    @if ($saved)
        <p class="rounded-card bg-good-soft px-3 py-2 text-sm text-ink" role="status" data-timezone-saved wire:key="timezone-saved-{{ $user->timezone }}">{{ __('timezone.settings.saved') }}</p>
    @endif
    @error('zone')
        <p id="timezone-zone-error" data-field-error role="alert" class="text-xs text-signal">{{ $message }}</p>
    @enderror
</div>
