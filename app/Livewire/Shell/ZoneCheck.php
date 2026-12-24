<?php

namespace App\Livewire\Shell;

use App\Models\User;
use App\Support\TimezoneDefaults;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Round 2 (2026-12-18), Niels: "Timezones: yes". Accounts from before 235231c sit at +00:00 without the summer
 * switch, so a Kalender appointment at 14:00 showed at 13:00 (15:00 in summer). Nothing is changed silently: the
 * account sees one hint, "Stimmt deine Zeitzone?", with the device's zone as a one-tap fix.
 *
 * Once answered or dismissed (`users.timezone_checked_at`) it never comes back. It never shows while the
 * introduction still waits (the first sign-in shows only that, 27f35e9), and it is a small card, not a dialog: the
 * full-screen dialogs (evening reset, week plan's first run) cover it, so two never ask at the same time.
 */
class ZoneCheck extends Component
{
    public bool $open = false;

    #[Locked]
    public ?string $zone = null;

    public function mount(): void
    {
        $user = Auth::user();
        $this->zone = TimezoneDefaults::browserZone(request());
        $this->open = $user instanceof User && ! request()->boolean('tour') && self::wanted($user, $this->zone);
    }

    public static function wanted(User $user, ?string $browserZone): bool
    {
        if ($user->timezone !== null || $user->timezone_checked_at !== null || $user->needsShellTour()) {
            return false;
        }

        if ((float) $user->timezone_offset !== 0.0 || $user->timezone_auto_dst || $browserZone === null) {
            return false;
        }

        // A device that is on UTC itself (no offset, no summer hour) has nothing better to offer.
        $device = TimezoneDefaults::forZone($browserZone);

        return $device['timezone_offset'] !== 0.0 || $device['timezone_auto_dst'];
    }

    public function accept(): void
    {
        $user = Auth::user();
        if (! $this->open || ! TimezoneDefaults::isValid($this->zone)) {
            $this->open = false;

            return;
        }

        $user->forceFill(['timezone' => $this->zone, 'timezone_checked_at' => now()])->save();
        $this->open = false;

        // Every time on the page (timeline, week, deadlines) was drawn with the old offset: load it again.
        session()->flash('timezone_hint_done', $this->zone);
        $this->redirect(url()->previous() ?: route('shell.board'));
    }

    public function dismiss(): void
    {
        Auth::user()->forceFill(['timezone_checked_at' => now()])->save();
        $this->open = false;
    }

    public function render(): View
    {
        $deviceTime = $this->zone !== null ? CarbonImmutable::now($this->zone)->format('H:i') : null;

        return view('livewire.shell.zone-check', [
            'label' => $this->zone !== null ? TimezoneDefaults::label($this->zone) : null,
            'deviceTime' => $deviceTime,
            'accountTime' => CarbonImmutable::now('UTC')->format('H:i'),
            'done' => session('timezone_hint_done'),
        ]);
    }
}
