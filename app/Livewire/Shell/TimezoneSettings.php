<?php

namespace App\Livewire\Shell;

use App\Support\TimezoneDefaults;
use App\Support\UserClock;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * The "Zeitzone" card of the settings (round 2, 2026-12-18, Niels: "timezone settings: yes").
 *
 * The account keeps an IANA zone (`users.timezone`); days, appointments, deadlines and reminders follow it, summer
 * hour included. Accounts from before keep their fixed offset until someone picks a zone here (or answers the
 * one-time hint, App\Livewire\Shell\ZoneCheck). The browser's zone (the `tz` cookie) is offered as one tap.
 */
class TimezoneSettings extends Component
{
    public string $zone = '';

    public bool $saved = false;

    public function mount(): void
    {
        $this->zone = (string) (Auth::user()->timezone ?? '');
    }

    public function updatedZone(): void
    {
        $this->save($this->zone);
    }

    public function useDevice(): void
    {
        $this->save((string) TimezoneDefaults::browserZone(request()));
    }

    private function save(string $zone): void
    {
        $this->saved = false;

        // The card waits for this answer; without one it says the zone was not saved (no connection).
        $this->dispatch('timezone-saved');

        if (! TimezoneDefaults::isValid($zone)) {
            $this->zone = (string) (Auth::user()->timezone ?? '');
            $this->addError('zone', __('timezone.settings.unknown'));

            return;
        }

        $this->resetErrorBag();
        $user = Auth::user();
        $user->forceFill(['timezone' => $zone, 'timezone_checked_at' => $user->timezone_checked_at ?? now()])->save();

        $this->zone = $zone;
        $this->saved = true;
    }

    public function render(): View
    {
        $user = Auth::user();
        $now = UserClock::now($user);
        $browser = TimezoneDefaults::browserZone(request());

        return view('livewire.shell.timezone-settings', [
            'user' => $user,
            'localTime' => $now->format('H:i'),
            'offset' => TimezoneDefaults::formatOffset($user->utcOffsetMinutes()),
            'baseOffset' => TimezoneDefaults::formatOffset((int) round($user->timezoneOffsetHours() * 60)),
            'browser' => $browser !== null && $browser !== $user->timezone ? $browser : null,
            'groups' => TimezoneDefaults::grouped(),
        ]);
    }
}
