{{-- Onglet « Application » de Mon compte : installation, notifications sur cet appareil, préférences, appareils abonnés --}}
<section class="mp-carte mp-ancre" id="application" style="max-width:720px;">
    <h2><i class="fas fa-mobile-screen-button text-primary"></i> Application {{ config('branding.name') }}</h2>
    <p class="aide">Installez {{ config('branding.name') }} sur votre téléphone ou votre ordinateur : une icône comme une application, un démarrage plus rapide, des raccourcis et le partage de fichiers vers {{ config('branding.name') }}.</p>
    <div id="pwaEtatInstall" class="mb-2" style="font-size:.85rem;"></div>
    <button type="button" class="btn btn-sm btn-primary d-none" data-pwa-installer><i class="fas fa-download me-1"></i>Installer l'application</button>
    <a href="#" class="btn btn-sm btn-outline-secondary d-none" id="pwaChangerServeur"><i class="fas fa-server me-1"></i>Changer de serveur</a>
</section>

<section class="mp-carte" style="max-width:720px;">
    <h2><i class="fas fa-sliders text-primary"></i> Comment être prévenu</h2>
    <p class="aide">Chaque notification apparaît dans la cloche de l'intranet. Elles vous sont aussi envoyées par mail
        (à {{ $u->email }}), sauf si vous le désactivez ci-dessous. Vous pouvez en plus être averti par un son quand {{ config('branding.name') }} est ouvert,
        et sur vos appareils où l'application est installée.</p>
    <form method="POST" action="{{ route('push.preferences') }}">
        @csrf @method('PUT')
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-2" style="font-size:.84rem;">
                <thead><tr><th>Notification</th><th class="text-center" style="width:80px;">Par mail</th><th class="text-center" style="width:70px;">Son</th><th class="text-center" style="width:100px;">Sur l'appareil</th></tr></thead>
                <tbody>
                @foreach(\App\Services\Push::CATEGORIES as $cle => [$libelle, $aide])
                    <tr>
                        <td><strong>{{ $libelle }}</strong><div class="text-muted" style="font-size:.75rem;">{{ $aide }}</div></td>
                        <td class="text-center">
                            @if($cle !== 'messages')
                                <div class="form-check form-switch d-inline-block m-0"><input class="form-check-input" type="checkbox" role="switch" name="mail[{{ $cle }}]" value="1" aria-label="{{ $libelle }} par mail" @checked(\App\Services\Notifier::accepteMail($u, $cle))></div>
                            @else<span class="text-muted" title="Les messages instantanés ne sont pas envoyés par mail">—</span>@endif
                        </td>
                        <td class="text-center">
                            @if($cle !== 'messages')
                                <div class="form-check form-switch d-inline-block m-0"><input class="form-check-input" type="checkbox" role="switch" name="son[{{ $cle }}]" value="1" aria-label="{{ $libelle }} : son" @checked(\App\Services\Notifier::accepteSon($u, $cle))></div>
                            @else<span class="text-muted" title="Les messages instantanés ont leur propre indicateur dans la messagerie">—</span>@endif
                        </td>
                        <td class="text-center"><div class="form-check form-switch d-inline-block m-0"><input class="form-check-input" type="checkbox" role="switch" name="push[{{ $cle }}]" value="1" aria-label="{{ $libelle }} sur l'appareil" @checked(\App\Services\Push::accepte($u, $cle))></div></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <button class="btn btn-sm btn-outline-primary"><i class="fas fa-check me-1"></i>Enregistrer les préférences</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.OptimizeSon && window.OptimizeSon.jouer()"><i class="fas fa-volume-high me-1"></i>Écouter le son</button>
            <span class="text-muted" style="font-size:.75rem;">Le son est joué quand la page est ouverte (vérification chaque minute).</span>
        </div>
    </form>
</section>

<section class="mp-carte" style="max-width:720px;">
    <h2><i class="fas fa-bell text-primary"></i> Notifications sur cet appareil</h2>
    <p class="aide">Soyez prévenu, même application fermée, d'un nouveau message, d'une tâche qui vous est confiée ou d'une demande à traiter.</p>
    @if(!$pushConfigure)
        <div class="mp-vide">Les notifications ne sont pas encore activées sur ce serveur (clés à configurer par l'administrateur).</div>
    @else
        <div id="pushEtat" class="mb-2" style="font-size:.85rem;" role="status" aria-live="polite">Vérification…</div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-sm btn-primary d-none" id="pushActiver"><i class="fas fa-bell me-1"></i>Activer sur cet appareil</button>
            <button type="button" class="btn btn-sm btn-outline-secondary d-none" id="pushTester"><i class="fas fa-paper-plane me-1"></i>Envoyer une notification de test</button>
            <button type="button" class="btn btn-sm btn-outline-danger d-none" id="pushDesactiver"><i class="fas fa-bell-slash me-1"></i>Désactiver sur cet appareil</button>
        </div>


        @if($appareils->isNotEmpty())
            <div class="fw-semibold mt-3 mb-1" style="font-size:.85rem;">Appareils qui reçoivent vos notifications</div>
            @foreach($appareils as $a)
                <div class="mp-item">
                    <span class="ic"><i class="fas {{ str_contains($a->appareil, 'iPhone') || str_contains($a->appareil, 'Android') ? 'fa-mobile-screen' : 'fa-laptop' }}"></i></span>
                    <div class="flex-grow-1"><div class="t">{{ $a->appareil ?: 'Appareil' }}</div>
                        <div class="s">Ajouté le {{ $a->created_at->format('d/m/Y') }}@if($a->dernier_envoi_at) · dernière notification {{ $a->dernier_envoi_at->diffForHumans() }}@endif</div></div>
                    <form method="POST" action="{{ route('push.retirer', $a) }}" onsubmit="return confirm('Ne plus envoyer de notifications à cet appareil ?');">@csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger" aria-label="Retirer cet appareil"><i class="fas fa-xmark"></i></button></form>
                </div>
            @endforeach
        @endif
    @endif
</section>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const installee = matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
    const etatInstall = document.getElementById('pwaEtatInstall');
    etatInstall.innerHTML = installee
        ? '<i class="fas fa-circle-check text-success me-1"></i>Vous utilisez l\'application installée.'
        : '<i class="fas fa-circle-info text-primary me-1"></i>Application non installée sur cet appareil.';

    // Ouvert depuis le lanceur : retour à l'écran de choix du serveur
    try {
        const lanceur = localStorage.getItem('optimize.lanceur');
        if (lanceur) { const a = document.getElementById('pwaChangerServeur'); a.href = lanceur + '?changer=1'; a.classList.remove('d-none'); }
    } catch (e) {}

    const P = window.OptimizePush, etat = document.getElementById('pushEtat');
    if (!P || !etat) return;
    const btn = { activer: document.getElementById('pushActiver'), tester: document.getElementById('pushTester'), desactiver: document.getElementById('pushDesactiver') };
    function afficher(e) {
        const textes = {
            actif: '<i class="fas fa-circle-check text-success me-1"></i>Notifications activées sur cet appareil.',
            inactif: '<i class="fas fa-circle-minus text-muted me-1"></i>Notifications désactivées sur cet appareil.',
            refuse: '<i class="fas fa-ban text-danger me-1"></i>Notifications bloquées par le navigateur : autorisez-les dans les réglages du site, puis rechargez la page.',
            indisponible: P.iosNonInstalle()
                ? '<i class="fas fa-circle-info text-primary me-1"></i>Sur iPhone et iPad, installez d\'abord l\'application (bouton ci-dessus), puis ouvrez-la pour activer les notifications.'
                : '<i class="fas fa-circle-info text-muted me-1"></i>Ce navigateur ne permet pas les notifications.',
            erreur: '<i class="fas fa-triangle-exclamation text-danger me-1"></i>L\'activation a échoué. Réessayez.',
        };
        etat.innerHTML = textes[e] || '';
        btn.activer.classList.toggle('d-none', !['inactif', 'erreur'].includes(e));
        btn.tester.classList.toggle('d-none', e !== 'actif');
        btn.desactiver.classList.toggle('d-none', e !== 'actif');
    }
    P.etat().then(afficher).catch(() => afficher('indisponible'));
    btn.activer.addEventListener('click', () => { btn.activer.disabled = true; P.activer().then(afficher).catch(() => afficher('erreur')).finally(() => { btn.activer.disabled = false; }); });
    btn.desactiver.addEventListener('click', () => P.desactiver().then(afficher));
    btn.tester.addEventListener('click', function () {
        btn.tester.disabled = true;
        P.tester().then(ok => { etat.innerHTML = ok ? '<i class="fas fa-paper-plane text-success me-1"></i>Notification envoyée : elle doit apparaître dans quelques secondes.' : 'L\'envoi a échoué.'; })
            .finally(() => { btn.tester.disabled = false; });
    });
});
</script>
@endpush
