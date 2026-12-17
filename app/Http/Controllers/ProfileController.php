<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Services\DataExport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Download everything the user has written into the app as one JSON file.
     * A GET on purpose (it changes nothing, and a plain link works without JS);
     * no-store so a shared machine's cache never keeps a copy of someone's data.
     */
    public function export(Request $request): StreamedResponse
    {
        $data = DataExport::for($request->user());
        $filename = 'nothing-to-do-export-'.now()->format('Y-m-d').'.json';

        return response()->streamDownload(
            function () use ($data) {
                echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            },
            $filename,
            ['Content-Type' => 'application/json; charset=utf-8', 'Cache-Control' => 'no-store, private'],
        );
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        // Step family (docs/family.md 3.5): an account of the nothing-to-do hub confirms with its email address.
        if (\NothingToDo\HubClient\HubAccounts::hasLocalPassword($user)) {
            $request->validateWithBag('userDeletion', ['password' => ['required', 'current_password']]);
        } else {
            $email = $request->validateWithBag('userDeletion', ['email' => ['required', 'string']])['email'];
            if (\Illuminate\Support\Str::lower(trim($email)) !== \Illuminate\Support\Str::lower($user->email)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['email' => __('family.profile.delete_email_mismatch')])->errorBag('userDeletion');
            }
        }

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
