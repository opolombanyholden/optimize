{{-- Application installable (PWA) : manifeste, couleurs, icônes iOS --}}
<link rel="manifest" href="{{ route('pwa.manifest') }}">
<meta name="theme-color" content="#4F46E5">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="{{ config('branding.name') }}">
<link rel="apple-touch-icon" href="{{ asset('img/pwa/apple-touch-icon.png') }}">
<link rel="icon" type="image/svg+xml" href="{{ asset('img/pwa/icone.svg') }}">
<script>
    // Service worker : cache des fichiers statiques, page hors connexion, notifications, partage
    if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === 'localhost')) {
        window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
    }
</script>
