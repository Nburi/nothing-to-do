<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-mode="{{ \App\Support\Theme::current()['mode'] }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        @include('partials.theme-style')
        @include('partials.pwa-head')

        <title>{{ config('app.name', 'nothing-to-do') }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="min-h-dvh bg-paper font-sans text-ink antialiased">
        <div class="flex min-h-dvh flex-col items-center justify-center px-5 py-12">
            <a href="{{ url('/') }}" class="mb-8 flex items-center gap-2.5" wire:navigate>
                <x-logo class="h-7 w-7 text-forest" />
                <span class="text-lg font-medium tracking-tight">nothing-to-do</span>
            </a>

            <div class="w-full max-w-sm rounded-card border border-line bg-surface p-7 shadow-map">
                {{ $slot }}
            </div>

            <p class="mt-8 text-xs text-ink-faint">Drei Listen. Ein Tag. Nichts zu tun.</p>
            <p class="mt-2 flex items-center gap-3 text-xs text-ink-faint">
                <a href="{{ route('impressum') }}" class="transition hover:text-ink-soft">Impressum</a>
                <a href="{{ route('datenschutz') }}" class="transition hover:text-ink-soft">Datenschutz</a>
            </p>
        </div>

        @livewireScripts
        {{-- Hub family run: the browser's zone for a new account (App\Support\TimezoneDefaults), also for the hub sign-in. --}}
        <script>
            try { document.cookie = 'tz=' + encodeURIComponent(Intl.DateTimeFormat().resolvedOptions().timeZone || '') + ';path=/;max-age=2592000;samesite=lax'; } catch (e) {}
        </script>
    </body>
</html>
