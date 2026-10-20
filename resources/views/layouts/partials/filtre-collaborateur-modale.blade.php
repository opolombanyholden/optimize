{{-- Sélecteur « Filtrer par collaborateur » : super-admin (tous) et responsables d'entité (leurs entités) --}}
<div class="modal fade" id="fcModale" tabindex="-1" aria-labelledby="fcModaleTitre" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content fc-modale" action="{{ route('filtre-collaborateur.definir') }}" method="POST">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title" id="fcModaleTitre"><i class="fas fa-user-check me-2"></i>Filtrer par collaborateur</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <label for="fcChoix" class="form-label fw-semibold">Collaborateur</label>
                <select id="fcChoix" name="collaborateur" data-natif required placeholder="Tapez un nom…"></select>
                <p class="fc-aide mt-2 mb-0">
                    Les listes n'afficheront que ce que cette personne a créé ou ce qui la concerne (assignée, participante, ses dossiers RH…).
                    @unlessrole('super-admin')
                        Vous pouvez choisir les membres des entités dont vous êtes responsable ; vous ne voyez que les informations auxquelles vous avez déjà accès.
                    @endunlessrole
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-sm fc-valider"><i class="fas fa-filter me-1"></i>Filtrer</button>
            </div>
        </form>
    </div>
</div>

<style>
.fc-bandeau { display:flex; flex-wrap:wrap; align-items:center; gap:.75rem; background:#F0FDFA; border:1px solid #99F6E4; border-left:4px solid #0D9488; border-radius:10px; padding:.6rem .9rem; margin-bottom:1rem; }
.fc-avatar { width:34px; height:34px; border-radius:50%; background:#0D9488; color:#fff; font-weight:700; font-size:.8rem; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
.fc-texte { flex:1 1 260px; min-width:0; line-height:1.3; }
.fc-texte strong { display:block; color:#134E4A; font-size:.9rem; }
.fc-texte span { color:#475569; font-size:.8rem; }
.fc-actions { display:flex; flex-wrap:wrap; gap:.35rem; }
.fc-btn { background:#fff; border:1px solid #99F6E4; color:#0F766E; font-weight:600; }
.fc-btn:hover { background:#CCFBF1; color:#134E4A; }
.fc-retirer { background:#0D9488; color:#fff; font-weight:600; }
.fc-retirer:hover { background:#0F766E; color:#fff; }
.fc-modale .modal-header { background:#F0FDFA; border-bottom:1px solid #99F6E4; }
.fc-modale .modal-title { color:#0F766E; font-weight:800; font-size:1rem; }
.fc-aide { font-size:.8rem; color:#64748B; }
.fc-valider { background:#0D9488; color:#fff; font-weight:600; }
.fc-valider:hover { background:#0F766E; color:#fff; }
.fc-opt small { color:#94A3B8; margin-left:.35rem; }
</style>

<script>
(function () {
    const URL_LISTE = @json(route('filtre-collaborateur.collaborateurs'));
    const ACTUEL = @json(\App\Support\FiltreCollaborateur::cible()?->id);
    let ts = null;
    document.addEventListener('shown.bs.modal', async function (e) {
        if (e.target.id !== 'fcModale' || ts) return;
        const sel = document.getElementById('fcChoix');
        try {
            const r = await fetch(URL_LISTE, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            const liste = r.ok ? await r.json() : [];
            const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
            ts = new TomSelect(sel, {
                options: liste.map(u => ({ value: String(u.id), text: u.nom, poste: u.poste || '', email: u.email || '' })),
                items: ACTUEL ? [String(ACTUEL)] : [],
                searchField: ['text', 'poste', 'email'],
                maxOptions: 500,
                render: {
                    option: d => '<div class="fc-opt">' + esc(d.text) + (d.poste ? '<small>' + esc(d.poste) + '</small>' : '') + '</div>',
                    no_results: () => '<div class="no-results">Aucun collaborateur</div>',
                },
            });
            ts.focus();
        } catch (err) { /* liste indisponible : le formulaire reste vide */ }
    });
})();
</script>
