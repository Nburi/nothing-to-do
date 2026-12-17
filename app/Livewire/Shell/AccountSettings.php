<?php

namespace App\Livewire\Shell;

use App\Hub\HubConnection;
use App\Hub\HubReporter;
use App\Models\HubReport;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Computed;
use Livewire\Component;
use NothingToDo\HubClient\Facades\Hub;
use NothingToDo\HubClient\HubAccounts;

/**
 * The "Konto" card of the settings (step family): who is signed in, "Abmelden", and — only where a hub is set up
 * (Hub::signInAvailable()) — the nothing-to-do hub section of docs/family.md 3.3–3.5 and 6.3:
 * connect or disconnect (the SDK's routes), "Passwort festlegen" for an account the hub created (no old password
 * asked; afterwards it may disconnect), what the links of this app do and where to switch them on, and (K4) reports
 * that did not arrive, with "Erneut senden". Without a hub the card shows only the account and "Abmelden".
 */
class AccountSettings extends Component
{
    public string $password = '';

    public string $password_confirmation = '';

    /** A calm line after an action (shown in the card, never an alert). */
    public ?string $message = null;

    #[Computed]
    public function hub(): bool
    {
        return Hub::signInAvailable();
    }

    #[Computed]
    public function connected(): bool
    {
        return $this->hub && HubAccounts::isConnected(Auth::user());
    }

    /** Hub review: is the connection still known in the hub? (App\Hub\HubConnection: ok, gone, unreachable, off) */
    #[Computed]
    public function hubStatus(): string
    {
        return $this->connected ? app(HubConnection::class)->status(Auth::user()) : 'off';
    }

    #[Computed]
    public function hasPassword(): bool
    {
        return HubAccounts::hasLocalPassword(Auth::user());
    }

    /** @return array{count: int, failed: int, stuck: bool} what did not reach the hub (K4) */
    #[Computed]
    public function trouble(): array
    {
        if (! $this->connected) {
            return ['count' => 0, 'failed' => 0, 'stuck' => false];
        }

        $rows = app(HubReporter::class)->troubled(Auth::user());

        return [
            'count' => $rows->count(),
            'failed' => $rows->where('status', HubReport::FAILED)->count(),
            'stuck' => $rows->where('status', HubReport::PENDING)->isNotEmpty(),
        ];
    }

    /** "Passwort festlegen": only for an account without an own password; no old password is asked. */
    public function setPassword(): void
    {
        $user = Auth::user();
        if (HubAccounts::hasLocalPassword($user)) {
            return;
        }

        $this->validate(['password' => ['required', 'string', Password::defaults(), 'confirmed']], [], [
            'password' => __('family.account.password'),
        ]);

        $user->forceFill(['password' => Hash::make($this->password)])->save();
        HubAccounts::markPasswordSet($user);

        $this->reset('password', 'password_confirmation');
        unset($this->hasPassword);
        $this->message = __('family.account.password_saved');
    }

    /** "Erneut senden" (K4): every failed or hanging report goes out again with today's state. */
    public function retry(): void
    {
        $count = app(HubReporter::class)->retry(Auth::user());
        unset($this->trouble);
        $this->message = __($count > 0 ? 'family.account.retried' : 'family.account.retry_none');
    }

    public function render(): View
    {
        return view('livewire.shell.account-settings', ['user' => Auth::user()]);
    }
}
