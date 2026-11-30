{{--
    Datenschutzerklärung — static legal page, publicly reachable with no login
    (see routes/web.php). The sections below describe this app's real data
    processing as accurately as the codebase documents it — this is
    intentionally more than generic boilerplate.

    ENTWURF (2026-11-30, feature/release-prep): rewritten for the refactored app. The old text
    described the class Agenda and Projekte. This one is derived from the code (migrations, models,
    controllers) and has NOT been reviewed by a lawyer. Niels reviews before the switch (runbook D3).
    Kept unchanged on purpose: operator name, address, e-mail and the hosting sentence (only a typo
    in "Deutschland" was fixed) — only Niels knows if they are still right.

    [ANZUPASSEN] before going live:
    - Verantwortliche Stelle: must match the Impressum.
    - Hosting-Standort: as written by the operator (Hetzner, EU/Deutschland); confirm.
    - Sitzungen: the text assumes SESSION_DRIVER=database (the default in .env.example), which stores
      IP address and browser string with the session. Confirm what production runs.
    - Aufbewahrung gelöschter Aufgaben: today a task deleted in the new app is only marked as deleted
      and stays in the database until the account is deleted. PR #52 (feature/api-parity) adds
      "app:purge-deleted", which removes them for good after 30 days; when it is merged, replace the
      paragraph marked [30-TAGE] below by the 30-day sentence in the comment next to it.
    - Von einer fachkundigen Stelle prüfen lassen, insbesondere falls auch
      Personen aus der EU die App nutzen (DSGVO-Pflichten zusätzlich zum
      revDSG).
--}}
<x-legal-layout title="Datenschutzerklärung" description="Wie nothing-to-do Daten erhebt, verarbeitet und schützt.">
    <!-- ENTWURF: noch nicht rechtlich geprüft (Niels prüft vor der Umstellung). -->
    <h1>Datenschutzerklärung</h1>
    <p>
        Diese Erklärung beschreibt, welche Personendaten nothing-to-do
        bearbeitet, zu welchem Zweck, und welche Rechte dir dabei zustehen.
    </p>

    <h2>Verantwortliche Stelle</h2>
    <p>
        nothing-to-do<br>
        Nino Baur<br>
        Tuchschmidweg 6, 5000 Aarau, Schweiz<br>
        E-Mail: <a href="mailto:nino.baur@gmx.net">nino.baur@gmx.net</a>
    </p>

    <h2>Welche Daten wir bearbeiten</h2>
    <p>Beim Erstellen eines Kontos und während der Nutzung werden folgende Daten gespeichert:</p>
    <ul>
        <li><strong>Kontodaten:</strong> Name, E-Mail-Adresse, verschlüsseltes Passwort, deine Einstellungen (Sprache, Erscheinungsbild, Zeitzone, Zeiten für den Abend-Hinweis) sowie der Zeitpunkt deiner letzten Anmeldung und deiner letzten Aktivität in der App. Beides ist für niemanden ausser dir sichtbar.</li>
        <li><strong>Inhalte, die du selbst erfasst:</strong> Aufgaben mit allem, was du dazu einträgst (Titel, Fristen, Grösse, erster Schritt, Bereich), Projekte mit ihren Phasen, Gruppen, Notizkarten mit Schlagwörtern, Erinnerungen, Bereiche und Kategorien sowie deine Ideen für Freizeit und Basteln.</li>
        <li><strong>Wochenplan und Sessions:</strong> deine Wochenplan-Blöcke und Pausentage, die Aufteilung von Aufgaben auf einzelne Tage, der Zustand einer laufenden Fokus-Session (Pomodoro) und ein daraus berechneter Hinweis, wenn die Zeit für anstehende Fristen knapp wird.</li>
        <li><strong>Abend:</strong> deine Angabe, wie viel Energie du am Abend noch hast («Akku»), welche Vorschläge du übersprungen hast, welche Freizeit-Ideen dir gezeigt wurden und wann der Abend-Hinweis verschickt wurde.</li>
        <li><strong>Fortschritt:</strong> an welchen Tagen du Aufgaben erledigt hast (für die Anzeige deiner Serie) und welche Bereiche der App du geöffnet hast (für Hinweise auf neue Funktionen).</li>
        <li><strong>Push-Benachrichtigungen (optional):</strong> falls du Browser-Benachrichtigungen aktivierst, wird pro Gerät ein Abonnement gespeichert (Adresse beim Push-Dienst deines Browsers, technische Schlüssel, Browser-Kennung), über das Erinnerungen und Hinweise zugestellt werden.</li>
        <li><strong>Ankunfts-Auslöser (optional):</strong> wenn du auf deinem iPhone einen Kurzbefehl einrichtest, der meldet, dass du zuhause angekommen bist, prüft dein Telefon selbst, ob du angekommen bist. Der Server wertet keinen Standort aus: Es kommt nur ein Aufruf mit deinem Zugangsschlüssel an. Gespeichert werden der Zeitpunkt des Aufrufs (im Protokoll) und, dass für den Abend ein Hinweis verschickt wurde.</li>
        <li><strong>Erfassen-Kurzbefehl (optional):</strong> für das schnelle Erfassen von aussen legst du einen Zugangsschlüssel an. Der Text, den du damit sendest, landet als neue Aufgabe in deinem Eingang. Der Schlüssel wird nur als Prüfwert gespeichert und lässt sich jederzeit löschen.</li>
        <li><strong>Zugangsschlüssel und KI-Verbindungen (optional):</strong> Name und Prüfwert deiner Zugangsschlüssel (API) sowie die Berechtigungen und Zeitpunkte von Verbindungen zu KI-Assistenten (MCP), die du freigegeben hast.</li>
        <li><strong>Support-Anfragen (optional):</strong> was du über das Hilfe-Center an uns schreibst.</li>
        <li><strong>Technische Daten:</strong> eine Sitzungskennung mit Browser-Kennung und IP-Adresse, solange du angemeldet bist, sowie ein Fehlerprotokoll (Art des Fehlers, aufgerufene Adresse, deine Konto-Nummer, Browser-Kennung), das nur dazu dient, Fehler zu finden.</li>
    </ul>
    <p>
        Die frühere Klassen-Agenda (geteilte Hausaufgaben und Prüfungen) gibt es nicht mehr. Was du darin eingetragen
        hattest, bleibt gespeichert, wird aber nirgends mehr angezeigt oder geteilt; es ist weiterhin in deinem
        Datenexport enthalten und wird mit deinem Konto gelöscht.
    </p>

    <h2>Zweck der Bearbeitung</h2>
    <p>
        Deine Daten werden ausschliesslich zur Bereitstellung der App-Funktionen
        verwendet: Speichern und Anzeigen deiner Aufgaben und deines Wochenplans, Planen und Begleiten deiner
        Sessions, Senden von Erinnerungen und Hinweisen, und das Finden technischer Fehler. Es findet keine Analyse
        zu Werbezwecken statt, und Daten werden nicht an Dritte verkauft.
    </p>

    <h2>Sichtbarkeit</h2>
    <p>
        Deine Aufgaben, Projekte, Notizen, dein Wochenplan und alles andere, was du erfasst, sind ausschliesslich für
        dich sichtbar und werden nicht mit anderen Nutzerinnen und Nutzern geteilt. Support-Anfragen und Feedback, das du
        über das Hilfe-Center einreichst, ist nur für dich und für Administratoren der App einsehbar.
    </p>

    <h2>Weitergabe an Dritte</h2>
    <p>
        Falls du Browser-Push-Benachrichtigungen aktivierst, wird die
        Zustellung technisch über den Push-Dienst deines Browser-Anbieters
        abgewickelt (z. B. Google für Chrome/Edge, Mozilla für Firefox, Apple
        für Safari) — diese Anbieter erhalten dabei nur die für die Zustellung
        nötigen technischen Verbindungsdaten, nicht den Inhalt deiner Aufgaben.
        Eine Weitergabe an weitere Dritte findet nicht statt.
    </p>
    <p>
        Optional kannst du in den Einstellungen einen eigenen Zugangsschlüssel
        (API-Token) oder eine Verbindung zu einem KI-Assistenten (MCP) für dein
        eigenes Konto einrichten. In diesem Fall greift ausschliesslich das von
        dir selbst gewählte, autorisierte Programm auf deine eigenen Daten zu —
        diese Verbindung wird ausschliesslich von dir eingerichtet und kann
        jederzeit in den Einstellungen wieder entzogen werden.
    </p>

    <h2>Cookies und lokale Speicherung</h2>
    <p>
        Die App verwendet ein technisch notwendiges Session-Cookie, um dich
        angemeldet zu halten, sowie ein Cookie zum Schutz vor
        Cross-Site-Request-Forgery. Beide sind für den Betrieb der App
        erforderlich und benötigen keine Einwilligung. Als installierbare
        Web-App speichert nothing-to-do zusätzlich einzelne
        Darstellungs-Einstellungen lokal in deinem Browser; diese Daten
        verlassen dein Gerät nicht. Die Schriften werden von unserem eigenen
        Server ausgeliefert; beim Aufruf der App werden keine Schriften,
        Skripte oder Statistik-Dienste von Dritten nachgeladen.
    </p>

    <h2>Hosting</h2>
    <p>
        Die App wird auf Servern von Hetzner in der EU/Deutschland betrieben.
    </p>

    <h2>Aufbewahrungsdauer</h2>
    <p>
        Deine Daten werden gespeichert, solange dein Konto besteht. Löschst du
        dein Konto, werden deine Daten gelöscht bzw. anonymisiert, soweit
        keine gesetzliche Aufbewahrungspflicht entgegensteht.
    </p>
    {{-- [30-TAGE] Heute gilt der folgende Absatz. Wenn PR #52 (app:purge-deleted) gemerged ist, ersetzen durch:
    Löschst du in der App eine Aufgabe, wird sie zunächst nur als gelöscht markiert, damit du das Löschen
    rückgängig machen kannst. Nach 30 Tagen wird sie endgültig gelöscht. --}}
    <p>
        Löschst du in der App eine Aufgabe, wird sie zunächst nur als gelöscht markiert, damit du das Löschen
        rückgängig machen kannst. Sie bleibt dann gespeichert, bis du dein Konto löschst.
    </p>
    <p>
        Das Fehlerprotokoll wird nach 60 Tagen gelöscht.
    </p>

    <h2>Deine Rechte</h2>
    <p>
        Du hast das Recht auf Auskunft über die zu deiner Person gespeicherten
        Daten, auf Berichtigung unrichtiger Daten sowie auf Löschung deines
        Kontos samt Inhalten. Einen vollständigen Export deiner Daten kannst
        du jederzeit selbst in deinem <a href="{{ route('profile.edit') }}">Profil</a>
        herunterladen; dort kannst du dein Konto auch eigenständig löschen.
        Für weitere Anfragen wende dich an die oben genannte Kontaktadresse.
    </p>

    <h2>Änderungen dieser Erklärung</h2>
    <p>
        Wir können diese Datenschutzerklärung anpassen, um sie an geänderte
        Rechtslagen oder neue Funktionen der App anzupassen. Die jeweils
        aktuelle Fassung ist auf dieser Seite abrufbar.
    </p>

    <p>Siehe auch unser <a href="{{ route('impressum') }}">Impressum</a>.</p>
</x-legal-layout>
