{{-- The browser's IANA zone for App\Support\TimezoneDefaults: a new account's zone (hub sign-in included), the
     one-time hint "Stimmt deine Zeitzone?" and the zone setting's "Wie dein Gerät". Not encrypted (bootstrap/app.php). --}}
<script>
    try { document.cookie = 'tz=' + encodeURIComponent(Intl.DateTimeFormat().resolvedOptions().timeZone || '') + ';path=/;max-age=2592000;samesite=lax'; } catch (e) {}
</script>
