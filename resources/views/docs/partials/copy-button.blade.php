{{-- A copy button for the API reference page. Needs the apiDocs() Alpine scope around it.
     @param string $key    unique id of this button; the one that was clicked shows "Kopiert"
     @param string $label  what it copies, for screen readers and the tooltip
     @param string $text   the text to copy, or
     @param string $from   an x-ref name inside the same row whose text content is copied
     @param ?string $caption  a visible word next to the icon ("Kopieren") --}}
@php
    $source = isset($from) ? '$refs.'.$from.'.textContent.trim()' : \Illuminate\Support\Js::from($text);
@endphp
<button type="button" @click="copy({!! $source !!}, @js($key))" aria-label="{{ $label }}" title="{{ $label }}"
    class="inline-flex min-h-11 min-w-11 shrink-0 items-center justify-center gap-1.5 rounded-card px-2.5 text-sm font-medium text-ink-soft transition hover:bg-paper hover:text-ink focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent wb:min-h-9 wb:min-w-9">
    <span x-show="copied !== @js($key)">@include('shell.icon', ['name' => 'copy', 'class' => 'size-4'])</span>
    <span x-show="copied === @js($key)" x-cloak class="text-good">@include('shell.icon', ['name' => 'check', 'class' => 'size-4'])</span>
    @if (filled($caption ?? null))
        <span x-text="copied === @js($key) ? 'Kopiert' : (failed === @js($key) ? 'Fehlgeschlagen' : @js($caption))">{{ $caption }}</span>
    @endif
</button>
