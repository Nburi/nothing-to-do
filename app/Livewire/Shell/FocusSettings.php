<?php

namespace App\Livewire\Shell;

use App\Services\FocusSession;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * The "Fokus-Sitzungen" card of the settings (step focus-flex): work sessions with the pomodoro rhythm
 * (25 / 5 / 15, the default) or free (no fixed breaks, the timer counts the session up or down), and how
 * the free timer reads. Saved per user; a running session keeps the mode it started with.
 */
class FocusSettings extends Component
{
    public bool $pomodoro = true;

    public bool $countsUp = false;

    /** Decision 5: show the time line, battery and „Feierabend“ before the first block. */
    public bool $timeTools = false;

    public function mount(): void
    {
        $user = Auth::user();
        $this->pomodoro = $user->focus_pomodoro !== false;
        $this->countsUp = (bool) $user->focus_timer_up;
        $this->timeTools = (bool) $user->show_time_tools;
    }

    public function setTimeTools(bool $on): void
    {
        Auth::user()->forceFill(['show_time_tools' => $on])->save();
        $this->timeTools = $on;
        $this->dispatch('focus-saved');
    }

    public function setPomodoro(bool $on): void
    {
        Auth::user()->forceFill(['focus_pomodoro' => $on])->save();
        $this->pomodoro = $on;
        $this->dispatch('focus-saved');
    }

    public function setCountsUp(bool $up): void
    {
        app(FocusSession::class)->setCountsUp(Auth::user(), $up);
        $this->countsUp = $up;
        $this->dispatch('focus-saved');
    }

    public function render(): View
    {
        return view('livewire.shell.focus-settings');
    }
}
