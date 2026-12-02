@php
    use App\Support\ApiReference;

    $panel = 'rounded-panel bg-surface p-5 shadow-card wb:p-7';
    $panelStyle = 'border: var(--t-bw) solid var(--t-line)';
    $code = 'rounded bg-paper px-1.5 py-0.5 font-mono text-[13px] text-ink';
    $block = 'overflow-x-auto rounded-card bg-paper p-4 font-mono text-[13px] leading-relaxed text-ink';
    $badge = fn (string $method): string => match ($method) {
        'GET' => 'bg-paper text-ink-soft ring-1 ring-line',
        'POST' => 'bg-good-soft text-good',
        'DELETE' => 'bg-bad-soft text-bad',
        default => 'bg-warn-soft text-warn',
    };

    // What the filter searches: method, path, summary and field names of each endpoint, per group.
    $index = [];
    $total = 0;
    $everything = [];
    foreach ($groups as $group) {
        $index[$group['id']] = [];
        foreach ($group['endpoints'] as $endpoint) {
            $index[$group['id']][] = mb_strtolower(implode(' ', [
                $group['label'], $endpoint['method'], $endpoint['path'], $endpoint['summary'], ...array_column($endpoint['params'], 'name'),
            ]));
            $everything[] = $endpoint['method'].' '.$apiBase.$endpoint['path'];
            $total++;
        }
    }

    $captureExample = ['method' => 'POST', 'path' => '/capture', 'body' => ['text' => 'Kompass für Samstag einpacken'], 'example_path' => null];
    $meExample = ['method' => 'GET', 'path' => '/me', 'body' => null, 'example_path' => null];
@endphp
<div id="content" class="min-h-dvh" x-data="apiDocs({ index: @js($index) })">
    <div class="hidden wb:block">@include('shell.topbar', ['active' => 'settings'])</div>
    <header class="flex items-center gap-2 px-4 pb-2 pt-[max(12px,env(safe-area-inset-top))] wb:hidden">
        <a href="{{ route('shell.settings') }}" wire:navigate class="grid size-11 place-items-center rounded-full text-ink-soft hover:bg-surface focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent" aria-label="Zurück zu den Einstellungen">@include('shell.icon', ['name' => 'back', 'class' => 'size-5'])</a>
        <span class="font-display text-[15px] text-ink" style="font-weight: var(--t-dw)">nothing-to-do</span>
    </header>

    <p class="sr-only" role="status" aria-live="polite" x-text="announcement"></p>

    <main class="mx-auto flex max-w-4xl flex-col gap-5 px-4 pt-6 pb-24 wb:px-6 wb:py-10">
        <div class="flex flex-col gap-4">
            <div>
                <a href="{{ route('shell.settings') }}" wire:navigate class="hidden text-sm text-ink-faint underline decoration-line underline-offset-4 hover:text-ink wb:inline">Zurück zu den Einstellungen</a>
                <h1 class="font-display mt-2 text-2xl text-ink" style="font-weight: var(--t-dw)">API-Dokumentation</h1>
                <p class="mt-1 max-w-2xl text-sm leading-relaxed text-ink-soft">
                    Mit der REST-API sprichst du nothing-to-do aus anderen Tools an: aus einem Kurzbefehl, einem Skript oder einer Automatisierung. Das meiste, was die App kann, geht auch hier.
                </p>
            </div>

            <div class="flex items-center gap-2 rounded-card bg-surface py-1.5 pl-4 pr-1.5" style="{{ $panelStyle }}">
                <span class="shrink-0 text-xs font-semibold tracking-wide text-ink-faint uppercase">Basis-URL</span>
                <code class="min-w-0 flex-1 truncate font-mono text-[13px] text-ink select-all">{{ $apiBase }}</code>
                @include('docs.partials.copy-button', ['key' => 'base', 'label' => 'Basis-URL kopieren', 'text' => $apiBase, 'caption' => 'Kopieren'])
            </div>

            <nav class="flex flex-wrap gap-1.5 text-sm font-semibold" aria-label="Auf dieser Seite">
                @foreach ([['start', 'Erste Anfrage'], ['kurzbefehl', 'Kurzbefehl'], ['endpunkte', 'Alle Endpunkte'], ['fehler', 'Fehler und Limits']] as [$anchor, $label])
                    <a href="#{{ $anchor }}" class="inline-flex min-h-11 items-center rounded-card px-3 text-ink-soft transition hover:bg-surface hover:text-ink focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent wb:min-h-9" style="border: var(--t-bw) solid var(--t-line)">{{ $label }}</a>
                @endforeach
            </nav>
        </div>

        {{-- 1. The first request --}}
        <section id="start" class="scroll-mt-20 {{ $panel }}" style="{{ $panelStyle }}">
            <h2 class="font-display text-lg text-ink" style="font-weight: var(--t-dw)">Deine erste Anfrage</h2>
            <p class="mt-1 text-sm text-ink-soft">Drei Dinge: ein Token, ein Aufruf, eine Antwort.</p>

            <ol class="mt-5 flex flex-col gap-6">
                <li class="flex gap-3">
                    <span class="grid size-7 shrink-0 place-items-center rounded-full bg-accent-soft text-sm font-semibold text-accent-ink" aria-hidden="true">1</span>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-base font-medium text-ink">Token holen</h3>
                        <p class="mt-1 text-sm leading-relaxed text-ink-soft">Das Token ist dein Schlüssel. Es steht für deinen ganzen Account, also behandle es wie ein Passwort. Du zeigst es nur einmal, kopier es gleich.</p>
                        <ul class="mt-2 flex list-disc flex-col gap-1 pl-5 text-sm leading-relaxed text-ink-soft">
                            <li><span class="font-medium text-ink">Nur erfassen:</span> unter <a href="{{ route('shell.settings') }}" wire:navigate class="text-accent-ink underline underline-offset-4">Einstellungen → Kurzbefehl fürs Erfassen</a>. Dieses Token darf nur etwas in die Inbox legen. Das richtige fürs iPhone.</li>
                            <li><span class="font-medium text-ink">Voller Zugriff:</span> in der alten Ansicht unter <a href="{{ route('settings') }}" class="text-accent-ink underline underline-offset-4">Einstellungen → Shortcuts, API &amp; MCP</a>. Damit geht jeder Endpunkt unten.</li>
                        </ul>
                    </div>
                </li>

                <li class="flex gap-3">
                    <span class="grid size-7 shrink-0 place-items-center rounded-full bg-accent-soft text-sm font-semibold text-accent-ink" aria-hidden="true">2</span>
                    <div class="min-w-0 flex-1" x-data>
                        <h3 class="text-base font-medium text-ink">Anfrage schicken</h3>
                        <p class="mt-1 text-sm leading-relaxed text-ink-soft">Jede Anfrage trägt das Token im Header <code class="{{ $code }}">Authorization</code>. Probier es im Terminal. Ersetze <code class="{{ $code }}">DEIN_TOKEN</code>:</p>
                        <div class="relative mt-3">
                            <pre class="{{ $block }} pr-14" x-ref="first" tabindex="0">{{ ApiReference::curl($meExample, $apiBase) }}</pre>
                            <div class="absolute top-1.5 right-1.5">@include('docs.partials.copy-button', ['key' => 'first', 'label' => 'curl-Befehl kopieren', 'from' => 'first'])</div>
                        </div>
                        <p class="mt-3 text-sm leading-relaxed text-ink-soft">Bei <code class="{{ $code }}">POST</code>, <code class="{{ $code }}">PUT</code> und <code class="{{ $code }}">PATCH</code> schickst du die Felder als JSON im Body mit und setzt dazu <code class="{{ $code }}">Content-Type: application/json</code>.</p>
                    </div>
                </li>

                <li class="flex gap-3">
                    <span class="grid size-7 shrink-0 place-items-center rounded-full bg-accent-soft text-sm font-semibold text-accent-ink" aria-hidden="true">3</span>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-base font-medium text-ink">Antwort lesen</h3>
                        <p class="mt-1 text-sm leading-relaxed text-ink-soft">Alles kommt als JSON zurück. Listen und einzelne Einträge stehen meist unter <code class="{{ $code }}">data</code>. Ein paar Endpunkte, etwa <code class="{{ $code }}">/me</code> und <code class="{{ $code }}">/capture</code>, antworten direkt mit dem Objekt.</p>
                        <pre class="{{ $block }} mt-3" tabindex="0">{"data": [
  {"id": 42, "title": "Vokabeln lernen", "list": "todos", "is_today": true, "soft_deadline": "2026-12-11", …}
]}</pre>
                    </div>
                </li>
            </ol>

            <div class="mt-6 rounded-card bg-paper p-4">
                <h3 class="text-sm font-semibold text-ink">Gut zu wissen</h3>
                <ul class="mt-2 flex list-disc flex-col gap-1 pl-5 text-sm leading-relaxed text-ink-soft">
                    <li>Daten schreibst du als <code class="{{ $code }}">YYYY-MM-DD</code>, Uhrzeiten als <code class="{{ $code }}">HH:MM</code>.</li>
                    <li><code class="{{ $code }}">PATCH</code> ändert nur die Felder, die du mitschickst. Ein Feld wegzulassen leert es nicht. Zum Leeren schickst du <code class="{{ $code }}">null</code>, wo das Feld leer sein darf.</li>
                    <li>Alles gehört deinem Account. Eine fremde oder unbekannte ID gibt <code class="{{ $code }}">404</code>, nie Daten eines anderen.</li>
                </ul>
            </div>
        </section>

        {{-- 2. The Shortcut example --}}
        <section id="kurzbefehl" class="scroll-mt-20 {{ $panel }}" style="{{ $panelStyle }}">
            <h2 class="font-display text-lg text-ink" style="font-weight: var(--t-dw)">Beispiel: Kurzbefehl für die Inbox</h2>
            <p class="mt-1 text-sm text-ink-soft">Du sagst „Hey Siri, notiere“, diktierst einen Gedanken, und er liegt in deiner Inbox. Das braucht das Erfassen-Token aus Schritt 1.</p>

            <ol class="mt-5 flex flex-col gap-5">
                <li class="flex gap-3">
                    <span class="grid size-7 shrink-0 place-items-center rounded-full bg-accent-soft text-sm font-semibold text-accent-ink" aria-hidden="true">1</span>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-base font-medium text-ink">Text diktieren</h3>
                        <p class="mt-1 text-sm leading-relaxed text-ink-soft">Neuer Kurzbefehl in der Kurzbefehle-App. Erste Aktion: <span class="font-medium text-ink">Text diktieren</span>.</p>
                    </div>
                </li>

                <li class="flex gap-3">
                    <span class="grid size-7 shrink-0 place-items-center rounded-full bg-accent-soft text-sm font-semibold text-accent-ink" aria-hidden="true">2</span>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-base font-medium text-ink">Anfrage schicken</h3>
                        <p class="mt-1 text-sm leading-relaxed text-ink-soft">Zweite Aktion: <span class="font-medium text-ink">Inhalte von URL abrufen</span>. Tippe auf den Pfeil, um die Felder zu öffnen, und trage ein:</p>
                        <dl class="mt-3 divide-y divide-line rounded-card bg-paper text-sm">
                            <div class="flex items-center gap-2 py-1 pl-4 pr-1.5">
                                <dt class="w-28 shrink-0 text-ink-soft">URL</dt>
                                <dd class="min-w-0 flex-1 truncate font-mono text-[13px] text-ink">{{ $apiBase }}/capture</dd>
                                @include('docs.partials.copy-button', ['key' => 'sc-url', 'label' => 'URL kopieren', 'text' => $apiBase.'/capture'])
                            </div>
                            <div class="flex items-center gap-2 py-3 pl-4 pr-1.5">
                                <dt class="w-28 shrink-0 text-ink-soft">Methode</dt>
                                <dd class="font-mono text-[13px] text-ink">POST</dd>
                            </div>
                            <div class="flex items-center gap-2 py-1 pl-4 pr-1.5">
                                <dt class="w-28 shrink-0 text-ink-soft">Header</dt>
                                <dd class="min-w-0 flex-1 text-[13px] text-ink"><span class="font-mono">Authorization</span> <span class="text-ink-faint">=</span> <span class="font-mono">Bearer DEIN_TOKEN</span></dd>
                                @include('docs.partials.copy-button', ['key' => 'sc-auth', 'label' => 'Header-Wert kopieren', 'text' => 'Bearer DEIN_TOKEN'])
                            </div>
                            <div class="flex items-start gap-2 py-3 pl-4 pr-4">
                                <dt class="w-28 shrink-0 text-ink-soft">Anfragetext</dt>
                                <dd class="min-w-0 flex-1 text-[13px] text-ink">JSON, ein Feld: <span class="font-mono">text</span> (Text) <span class="text-ink-faint">=</span> die Variable <span class="font-medium">Diktierter Text</span></dd>
                            </div>
                        </dl>
                    </div>
                </li>

                <li class="flex gap-3">
                    <span class="grid size-7 shrink-0 place-items-center rounded-full bg-accent-soft text-sm font-semibold text-accent-ink" aria-hidden="true">3</span>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-base font-medium text-ink">Antwort zeigen <span class="text-sm font-normal text-ink-faint">(optional)</span></h3>
                        <p class="mt-1 text-sm leading-relaxed text-ink-soft"><span class="font-medium text-ink">Wörterbuchwert abrufen</span> mit dem Schlüssel <code class="{{ $code }}">message</code>, danach <span class="font-medium text-ink">Ergebnis anzeigen</span>. Die Antwort ist absichtlich kurz, du zeigst sie so, wie sie ist.</p>
                    </div>
                </li>

                <li class="flex gap-3">
                    <span class="grid size-7 shrink-0 place-items-center rounded-full bg-accent-soft text-sm font-semibold text-accent-ink" aria-hidden="true">4</span>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-base font-medium text-ink">Benennen und auslösen</h3>
                        <p class="mt-1 text-sm leading-relaxed text-ink-soft">Der Name des Kurzbefehls ist dein Siri-Satz („Notiere“). Du kannst ihn auch auf den Home-Bildschirm legen oder dem Action Button geben.</p>
                    </div>
                </li>
            </ol>

            <div class="mt-6">
                <p class="text-sm font-medium text-ink">Dasselbe als curl, zum Testen am Rechner:</p>
                <div class="relative mt-2">
                    <pre class="{{ $block }} pr-14" x-ref="capture" tabindex="0">{{ ApiReference::curl($captureExample, $apiBase) }}</pre>
                    <div class="absolute top-1.5 right-1.5">@include('docs.partials.copy-button', ['key' => 'sc-curl', 'label' => 'curl-Befehl kopieren', 'from' => 'capture'])</div>
                </div>
            </div>

            <div class="mt-6 rounded-card bg-paper p-4">
                <h3 class="text-sm font-semibold text-ink">Mehr Ideen für Kurzbefehle</h3>
                <ul class="mt-2 flex list-disc flex-col gap-1.5 pl-5 text-sm leading-relaxed text-ink-soft">
                    <li><span class="font-medium text-ink">Was steht heute an?</span> <code class="{{ $code }}">GET /tasks?today=1</code>, dann <span class="font-medium text-ink">Wörterbuchwert abrufen</span> <code class="{{ $code }}">data</code> und für jeden Eintrag <code class="{{ $code }}">title</code> anzeigen.</li>
                    <li><span class="font-medium text-ink">Etwas abhaken:</span> <code class="{{ $code }}">GET /tasks</code>, nach dem Titel filtern, dann <code class="{{ $code }}">PATCH /tasks/&lt;id&gt;</code> mit <code class="{{ $code }}">{"is_completed": true}</code>.</li>
                    <li><span class="font-medium text-ink">Session starten:</span> <code class="{{ $code }}">POST /session/start</code>.</li>
                    <li><span class="font-medium text-ink">Zuhause angekommen:</span> eine Automation „Wenn ich mein WLAN betrete“ ruft <code class="{{ $code }}">POST /arrival</code> auf und du bekommst eine Mitteilung.</li>
                </ul>
            </div>
        </section>

        {{-- 3. Every endpoint --}}
        <section id="endpunkte" class="scroll-mt-20 flex flex-col gap-4">
            <div class="flex flex-col gap-3 {{ $panel }}" style="{{ $panelStyle }}">
                <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                    <h2 class="font-display text-lg text-ink" style="font-weight: var(--t-dw)">Alle Endpunkte</h2>
                    <p class="text-sm text-ink-soft">{{ $total }} Endpunkte in {{ count($groups) }} Bereichen. Alle URLs beginnen mit <code class="{{ $code }}">{{ $apiBase }}</code>.</p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <label class="sr-only" for="api-filter">Endpunkte filtern</label>
                    <input id="api-filter" type="search" x-model="q" autocomplete="off" placeholder="Filtern, zum Beispiel „tasks“, „delete“ oder „frist“"
                        class="min-h-11 min-w-0 flex-1 rounded-card border border-line bg-paper px-3 text-sm text-ink placeholder:text-ink-faint focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent wb:min-h-9">
                    @include('docs.partials.copy-button', ['key' => 'all', 'label' => 'Alle Endpunkte als Liste kopieren', 'text' => implode("\n", $everything), 'caption' => 'Alle kopieren'])
                </div>

                <nav class="flex flex-wrap gap-1.5 text-sm" aria-label="Bereiche">
                    @foreach ($groups as $group)
                        <a href="#api-{{ $group['id'] }}" x-show="groupHasMatch('{{ $group['id'] }}')"
                            class="inline-flex min-h-9 items-center rounded-full px-3 text-ink-soft transition hover:text-ink focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent" style="border: var(--t-bw) solid var(--t-line)">{{ $group['label'] }}</a>
                    @endforeach
                </nav>
            </div>

            <div x-show="nothingFound" x-cloak class="rounded-panel bg-surface p-6 text-center shadow-card" style="{{ $panelStyle }}">
                <p class="text-sm font-medium text-ink">Dazu gibt es keinen Endpunkt.</p>
                <p class="mt-1 text-sm text-ink-soft">Probier einen kürzeren Begriff oder lösche den Filter.</p>
                <button type="button" @click="q = ''" class="mt-3 inline-flex min-h-11 items-center rounded-card border border-line px-4 text-sm font-medium text-ink transition hover:border-ink-faint focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent">Filter löschen</button>
            </div>

            @foreach ($groups as $group)
                <section id="api-{{ $group['id'] }}" x-show="groupHasMatch('{{ $group['id'] }}')" class="scroll-mt-20 {{ $panel }}" style="{{ $panelStyle }}">
                    <h3 class="font-display text-base text-ink" style="font-weight: var(--t-dw)">{{ $group['label'] }}</h3>
                    <p class="mt-0.5 text-sm text-ink-soft">{!! preg_replace('/`([^`]+)`/', '<code class="'.$code.'">$1</code>', e($group['intro'])) !!}</p>

                    <ul class="mt-3 -mx-2 flex flex-col divide-y divide-line">
                        @foreach ($group['endpoints'] as $i => $endpoint)
                            @php
                                $rowId = $group['id'].'-'.$i;
                                $url = $apiBase.$endpoint['path'];
                                $inQuery = in_array($endpoint['method'], ['GET', 'DELETE'], true);
                            @endphp
                            <li x-data="{ open: false }" x-show="match($el.dataset.search)" data-search="{{ $index[$group['id']][$i] }}">
                                <div class="flex items-stretch gap-1">
                                    <button type="button" @click="open = ! open" :aria-expanded="open" aria-controls="ep-{{ $rowId }}"
                                        class="flex min-h-11 min-w-0 flex-1 items-start gap-3 rounded-card px-2 py-2.5 text-left transition hover:bg-paper focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent">
                                        <span class="mt-0.5 inline-block w-16 shrink-0 rounded-card px-1.5 py-0.5 text-center font-mono text-[11px] font-semibold {{ $badge($endpoint['method']) }}">{{ $endpoint['method'] }}</span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block font-mono text-[13px] break-all text-ink">{{ $endpoint['path'] }}</span>
                                            <span class="mt-0.5 block text-sm leading-snug text-ink-soft">{{ $endpoint['summary'] }}</span>
                                        </span>
                                        <span class="mt-1 shrink-0 text-ink-faint transition-transform" :class="open && 'rotate-90'" aria-hidden="true">@include('shell.icon', ['name' => 'chevron', 'class' => 'size-4'])</span>
                                    </button>
                                    @include('docs.partials.copy-button', ['key' => 'url-'.$rowId, 'label' => 'URL kopieren: '.$endpoint['method'].' '.$endpoint['path'], 'text' => $url])
                                </div>

                                <div id="ep-{{ $rowId }}" x-show="open" x-cloak class="flex flex-col gap-4 px-2 pt-1 pb-4 wb:pl-[5.5rem]">
                                    @if ($endpoint['note'])
                                        <p class="text-sm leading-relaxed text-ink-soft">{!! preg_replace('/`([^`]+)`/', '<code class="'.$code.'">$1</code>', e($endpoint['note'])) !!}</p>
                                    @endif

                                    @if ($endpoint['params'])
                                        <div>
                                            <h4 class="text-xs font-semibold tracking-wide text-ink-faint uppercase">{{ $inQuery ? 'Query-Parameter' : 'Felder im Body (JSON)' }}</h4>
                                            <ul class="mt-1 divide-y divide-line">
                                                @foreach ($endpoint['params'] as $param)
                                                    <li class="py-2 text-sm wb:grid wb:grid-cols-[15rem_1fr] wb:gap-x-4">
                                                        <div class="flex flex-wrap items-baseline gap-x-2 wb:flex-col wb:items-start wb:gap-0.5">
                                                            <code class="font-mono text-[13px] font-semibold text-ink">{{ $param['name'] }}</code>
                                                            <span class="text-xs text-ink-faint">{{ $param['type'] }}</span>
                                                            @if ($param['required'])
                                                                <span class="rounded-full bg-warn-soft px-2 text-xs font-semibold text-warn">Pflicht</span>
                                                            @endif
                                                        </div>
                                                        <p class="leading-relaxed text-ink-soft">{!! preg_replace('/`([^`]+)`/', '<code class="'.$code.'">$1</code>', e($param['desc'])) !!}</p>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @endif

                                    <div>
                                        <h4 class="text-xs font-semibold tracking-wide text-ink-faint uppercase">Beispiel</h4>
                                        <div class="relative mt-1">
                                            <pre class="{{ $block }} pr-14" x-ref="curl" tabindex="0">{{ ApiReference::curl($endpoint, $apiBase) }}</pre>
                                            <div class="absolute top-1.5 right-1.5">@include('docs.partials.copy-button', ['key' => 'curl-'.$rowId, 'label' => 'curl-Befehl kopieren', 'from' => 'curl'])</div>
                                        </div>
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </section>

        {{-- 4. Errors --}}
        <section id="fehler" class="scroll-mt-20 {{ $panel }}" style="{{ $panelStyle }}">
            <h2 class="font-display text-lg text-ink" style="font-weight: var(--t-dw)">Fehler und Limits</h2>
            <p class="mt-1 text-sm text-ink-soft">Der Statuscode sagt, was schiefging. Bei einem Fehler im Body steht <code class="{{ $code }}">message</code>.</p>

            <dl class="mt-4 divide-y divide-line text-sm">
                @foreach ([
                    ['401', 'Kein Token oder ein ungültiges. Prüfe den Header Authorization.'],
                    ['403', 'Das Token darf das nicht. Ein Erfassen-Token zum Beispiel erreicht nur /capture.'],
                    ['404', 'Den Eintrag gibt es nicht, oder er gehört zu einem anderen Account.'],
                    ['409', 'Das geht gerade nicht, etwa /arrival ohne ein Gerät mit erlaubten Mitteilungen.'],
                    ['422', 'Ein Feld stimmt nicht. Unter errors steht, welches und warum.'],
                    ['429', 'Zu viele Anfragen. /capture erlaubt 30 pro Minute, /arrival 6.'],
                ] as [$status, $text])
                    <div class="flex gap-4 py-2.5">
                        <dt class="w-10 shrink-0 font-mono text-[13px] font-semibold text-ink">{{ $status }}</dt>
                        <dd class="min-w-0 flex-1 leading-relaxed text-ink-soft">{{ $text }}</dd>
                    </div>
                @endforeach
            </dl>

            <pre class="{{ $block }} mt-4" tabindex="0">{"message": "The end time field must be a date after start time.",
 "errors": {"end_time": ["The end time field must be a date after start time."]}}</pre>
        </section>

        <p class="text-sm text-ink-faint">
            Für KI-Assistenten gibt es einen eigenen Zugang, der Claude und andere Modelle direkt mit deinen Tasks verbindet:
            <a href="{{ route('docs.mcp') }}" class="underline decoration-line underline-offset-4 hover:text-ink">MCP-Dokumentation</a>.
        </p>
    </main>
</div>
