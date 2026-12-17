{{-- Stapel (phone) page header: back link, the page title as the page's h1, and optional actions in
     the slot. Replaces the old "‹ nothing-to-do" bar plus a separate title block, so the content
     starts ~90 px higher (TEST_NOTES item 2). The Werkbank layout keeps its own title in <main>,
     which is hidden below 45rem. @param string $title, ?string $back (url), ?string $backLabel --}}
@props(['title', 'back' => null, 'backLabel' => null, 'sticky' => true])
<header {{ $attributes->class(['top-0 z-20 flex min-h-14 items-center gap-1 bg-paper pl-1 pr-4 pb-1 pt-[max(6px,env(safe-area-inset-top))] wb:hidden', 'sticky' => $sticky]) }}>
    <a href="{{ $back ?? route('shell.board') }}" wire:navigate class="grid size-11 shrink-0 place-items-center rounded-full text-ink-soft hover:bg-surface focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent" aria-label="{{ $backLabel ?? __('shell.ideas.back') }}">@include('shell.icon', ['name' => 'back', 'class' => 'size-5'])</a>
    <h1 class="min-w-0 flex-1 truncate font-display text-xl text-ink" style="font-weight: var(--t-dw)" data-stapel-title>{{ $title }}</h1>
    {{ $slot }}
    {{-- Step family: the app switcher on every phone page (nothing without a hub). --}}
    @include('shell.family-apps')
</header>
