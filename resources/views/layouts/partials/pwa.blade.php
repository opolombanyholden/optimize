{{-- Version mobile : barre de navigation en bas, installation de l'application, notifications sur l'appareil --}}
@php
    $barre = [
        ['dashboard', 'fa-house', 'Accueil', ['dashboard']],
        ['intranet.mails.index', 'fa-envelope', 'Mail', ['intranet.mails.*']],
        ['intranet.assistant.index', 'fa-wand-magic-sparkles', 'OKULA', ['intranet.assistant.*']],
        ['intranet.taches.index', 'fa-list-check', 'Tâches', ['intranet.taches.*']],
    ];
@endphp
<nav class="pwa-barre d-lg-none" aria-label="Navigation principale">
    @foreach($barre as [$route, $icone, $libelle, $motifs])
        @php $actif = request()->routeIs(...$motifs); @endphp
        <a href="{{ route($route) }}" class="{{ $actif ? 'actif' : '' }} {{ $route === 'intranet.assistant.index' ? 'okula' : '' }}" @if($actif) aria-current="page" @endif>
            <i class="fas {{ $icone }}"></i><span>{{ $libelle }}</span>
        </a>
    @endforeach
    <button type="button" id="pwaMenu" aria-label="Ouvrir le menu"><i class="fas fa-bars"></i><span>Menu</span></button>
</nav>

{{-- Installation sur iPhone / iPad : pas d'installation automatique, on explique le geste --}}
<div class="modal fade" id="pwaIos" tabindex="-1" aria-labelledby="pwaIosTitre">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title" id="pwaIosTitre">Installer {{ config('branding.name') }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
            <div class="modal-body">
                <ol class="mb-0" style="line-height:1.9;">
                    <li>Dans Safari, touchez <strong>Partager</strong> <i class="fas fa-arrow-up-from-bracket"></i> en bas de l'écran.</li>
                    <li>Choisissez <strong>Sur l'écran d'accueil</strong> <i class="far fa-square-plus"></i>.</li>
                    <li>Touchez <strong>Ajouter</strong> : l'icône apparaît avec vos autres applications.</li>
                </ol>
                <p class="text-muted small mt-3 mb-0">Une fois l'application installée, vous pourrez recevoir les notifications sur ce téléphone (iOS 16.4 ou plus récent).</p>
            </div>
        </div>
    </div>
</div>


<style>
.pwa-barre { position:fixed; left:0; right:0; bottom:0; z-index:1040; display:flex; background:rgba(255,255,255,.96); backdrop-filter:blur(10px);
    border-top:1px solid #E2E8F0; padding:4px 4px calc(4px + env(safe-area-inset-bottom)); box-shadow:0 -4px 18px rgba(15,23,42,.06); }
.pwa-barre a, .pwa-barre button { flex:1; display:flex; flex-direction:column; align-items:center; justify-content:center; gap:2px; min-height:52px;
    border:0; background:none; color:#64748B; font-size:.68rem; font-weight:600; text-decoration:none; border-radius:12px; -webkit-tap-highlight-color:transparent; }
.pwa-barre i { font-size:1.12rem; }
.pwa-barre .actif { color:#4F46E5; background:#EEF2FF; }
.pwa-barre .okula i { background:linear-gradient(135deg,#4F46E5,#7C3AED); color:#fff; width:34px; height:34px; border-radius:50%; display:grid; place-items:center; font-size:.9rem; margin-top:-2px; box-shadow:0 4px 12px rgba(124,58,237,.35); }
.pwa-barre a:focus-visible, .pwa-barre button:focus-visible { outline:2px solid #4F46E5; outline-offset:-2px; }
@media (max-width: 991.98px) {
    .main-content { padding-bottom:calc(72px + env(safe-area-inset-bottom)) !important; overflow-x:clip; }   /* gouttières des .row sans défilement horizontal */
    /* la barre du bas remplace les boutons flottants (tâches, réseau social, messagerie) */
    .chat-fab, .rs-fab { display:none !important; }
    .btn, .form-control, .form-select { min-height:42px; }
    .navbar-dropdown-item, .dropdown-item { padding-top:.6rem; padding-bottom:.6rem; }
}
@media (display-mode: standalone) {
    .top-navbar { padding-top:env(safe-area-inset-top); height:calc(var(--navbar-height) + env(safe-area-inset-top)); }
    .main-content { margin-top:calc(var(--navbar-height) + env(safe-area-inset-top)); }
}
@media print { .pwa-barre { display:none !important; } }
</style>


<script>
(function () {
    // Menu : ouvre la barre latérale (même bouton que ☰)
    document.getElementById('pwaMenu')?.addEventListener('click', () => document.getElementById('sidebarToggle')?.click());

    // ── Installation ──
    const estInstallee = matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
    const ios = /iphone|ipad|ipod/i.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    let invite = null;
    function montrerBouton() { document.querySelectorAll('[data-pwa-installer]').forEach(b => b.classList.remove('d-none')); }
    if (!estInstallee) {
        window.addEventListener('beforeinstallprompt', e => { e.preventDefault(); invite = e; montrerBouton(); });
        if (ios) montrerBouton();
    }
    window.addEventListener('appinstalled', () => document.querySelectorAll('[data-pwa-installer]').forEach(b => b.classList.add('d-none')));
    function installer() {
        if (invite) { invite.prompt(); invite.userChoice.finally(() => { invite = null; }); return 'invite'; }
        if (ios) { bootstrap.Modal.getOrCreateInstance(document.getElementById('pwaIos')).show(); return 'ios'; }
        return estInstallee ? 'installee' : 'impossible';
    }
    window.OptimizeInstall = { installer, estInstallee: () => estInstallee, possible: () => !!invite || ios };
    document.addEventListener('click', function (e) {
        const b = e.target.closest('[data-pwa-installer]');
        if (!b) return;
        e.preventDefault();
        installer();
    });

    // ── Notifications push sur cet appareil (utilisé par Mon compte › Notifications) ──
    const CLE = @json(config('services.webpush.public'));
    const versOctets = b64 => { const p = '='.repeat((4 - b64.length % 4) % 4), s = atob((b64 + p).replace(/-/g, '+').replace(/_/g, '/')); return Uint8Array.from([...s].map(c => c.charCodeAt(0))); };
    const entetes = { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content };
    window.OptimizePush = {
        disponible: () => !!CLE && 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window,
        iosNonInstalle: () => ios && !estInstallee,
        async etat() {
            if (!this.disponible()) return 'indisponible';
            if (Notification.permission === 'denied') return 'refuse';
            const reg = await navigator.serviceWorker.ready, ab = await reg.pushManager.getSubscription();
            return ab ? 'actif' : 'inactif';
        },
        async activer() {
            if (await Notification.requestPermission() !== 'granted') return 'refuse';
            const reg = await navigator.serviceWorker.ready;
            const ab = await reg.pushManager.getSubscription() || await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: versOctets(CLE) });
            const r = await fetch(@json(route('push.abonner')), { method: 'POST', headers: entetes, body: JSON.stringify(ab.toJSON()) });
            return r.ok ? 'actif' : 'erreur';
        },
        async desactiver() {
            const reg = await navigator.serviceWorker.ready, ab = await reg.pushManager.getSubscription();
            if (ab) {
                await fetch(@json(route('push.desabonner')), { method: 'DELETE', headers: entetes, body: JSON.stringify({ endpoint: ab.endpoint }) });
                await ab.unsubscribe();
            }
            return 'inactif';
        },
        async tester() { return (await fetch(@json(route('push.tester')), { method: 'POST', headers: entetes })).ok; },
    };
    // Abonnement existant : rappelé au serveur à chaque ouverture (le navigateur peut l'avoir renouvelé)
    if (window.OptimizePush.disponible() && Notification.permission === 'granted') {
        navigator.serviceWorker.ready.then(r => r.pushManager.getSubscription()).then(ab => {
            if (ab) fetch(@json(route('push.abonner')), { method: 'POST', headers: entetes, body: JSON.stringify(ab.toJSON()) }).catch(() => {});
        }).catch(() => {});
    }
})();
</script>
