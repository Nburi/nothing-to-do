<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    /**
     * Update the user's password.
     */
    public function update(Request $request): RedirectResponse
    {
        // Step family (docs/family.md 3.5): an account of the nothing-to-do hub has no password anyone knows, so it
        // sets one without the old one; afterwards it has an own password (and may disconnect the hub).
        $hubOnly = ! \NothingToDo\HubClient\HubAccounts::hasLocalPassword($request->user());
        $validated = $request->validateWithBag('updatePassword', [
            ...($hubOnly ? [] : ['current_password' => ['required', 'current_password']]),
            'password' => ['required', Password::defaults(), 'confirmed'],
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);
        \NothingToDo\HubClient\HubAccounts::markPasswordSet($request->user());

        return back()->with('status', 'password-updated');
    }
}
