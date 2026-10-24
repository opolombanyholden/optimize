{{-- Application installable (PWA) : manifeste, couleurs, icônes iOS --}}
<link rel="manifest" href="{{ route('pwa.manifest') }}">
<meta name="theme-color" content="{{ config('branding.theme') }}">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="{{ config('branding.name') }}">
<link rel="apple-touch-icon" href="{{ \App\Http\Controllers\PwaController::icone('apple-touch-icon.png') }}">
{{-- Icône d'onglet : vectorielle (instance BRAND_ICONES ou générique), PNG pour une icône chargée dans Administration › Configuration --}}
@if($__svg = \App\Http\Controllers\PwaController::iconeSvg())
    <link rel="icon" type="image/svg+xml" href="{{ $__svg }}">
@endif
@if(\App\Http\Controllers\PwaController::iconePersonnalisee())
    <link rel="icon" type="image/png" sizes="32x32" href="{{ \App\Http\Controllers\PwaController::icone('favicon-32.png') }}">
    <link rel="icon" type="image/png" sizes="48x48" href="{{ \App\Http\Controllers\PwaController::icone('favicon-48.png') }}">
@endif
<script>
    // Service worker : cache des fichiers statiques, page hors connexion, notifications, partage
    if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === 'localhost')) {
        window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
    }
</script>
