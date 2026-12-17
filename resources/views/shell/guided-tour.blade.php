{{-- Decision 7: a guided tour on the real interface (resources/js/guided-tour.js, App\Shell\Tours). Started only on
     purpose (Einstellungen › Rundgänge). A quiet frame around the element and a small card; nothing is dimmed or
     blocked, Esc ends it. On a phone the card sits at the bottom (or the top, when the element is down there). --}}
<script type="application/json" id="tour-config">{!! json_encode(\App\Shell\Tours::config(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
<div x-data="guidedTour" data-guided-tour>
    <template x-if="tour && step">
        <div>
            <div x-show="frame" aria-hidden="true"
                class="pointer-events-none fixed z-[70] rounded-card ring-2 ring-accent ring-offset-2 ring-offset-paper transition-all duration-200 motion-reduce:transition-none"
                :style="frame ? `top:${frame.top}px;left:${frame.left}px;width:${frame.width}px;height:${frame.height}px` : ''"></div>
            <section x-ref="card" tabindex="-1" role="region" aria-label="{{ __('onboarding.tours.title') }}" :aria-label="tour.title" data-guided-tour-card
                @keydown.escape.window="end()"
                class="fixed z-[71] flex w-[min(340px,calc(100vw-24px))] flex-col gap-2 rounded-panel bg-surface p-4 shadow-card focus:outline-hidden"
                :class="card.centered ? 'left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2' : (card.top === null ? (card.bottom ? 'inset-x-3 mx-auto bottom-[calc(96px+env(safe-area-inset-bottom))]' : 'inset-x-3 mx-auto top-3') : '')"
                :style="(! card.centered && card.top !== null) ? `top:${card.top}px;left:${card.left}px` : ''"
                style="border: var(--t-bw) solid var(--t-line)">
                <div class="flex items-start justify-between gap-3">
                    <p class="font-mono text-[10.5px] font-medium uppercase tracking-widest text-ink-faint" x-text="`${tour.title} · ${index + 1} ${labels.of} ${count}`"></p>
                    <button type="button" @click="end()" :aria-label="labels.end" :title="labels.end"
                        class="-mt-1.5 -mr-1.5 grid size-11 wb:size-8 shrink-0 place-items-center rounded-full text-ink-soft hover:bg-paper hover:text-ink focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent">
                        @include('shell.icon', ['name' => 'close', 'class' => 'size-4'])
                    </button>
                </div>
                <h2 class="font-display text-lg leading-tight text-ink" style="font-weight: var(--t-dw)" x-text="step.title"></h2>
                <p class="text-sm leading-relaxed text-ink-soft" x-text="step.body" aria-live="polite"></p>
                <div class="mt-1 flex items-center justify-end gap-2">
                    <button type="button" x-show="index > 0" @click="back()" x-text="labels.back"
                        class="inline-flex min-h-11 wb:min-h-9 items-center rounded-card px-3 text-sm font-semibold text-ink-soft hover:text-ink focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent"></button>
                    <button type="button" @click="next()" x-text="index + 1 < count ? labels.next : labels.done" data-guided-tour-next
                        class="inline-flex min-h-11 wb:min-h-9 items-center rounded-card bg-accent px-4 text-sm font-semibold text-accent-fg hover:brightness-110 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent focus-visible:ring-offset-2 focus-visible:ring-offset-surface"></button>
                </div>
            </section>
        </div>
    </template>
</div>
