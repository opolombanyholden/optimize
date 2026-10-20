{{-- ═══════════════════════════════════════════════════════════════
     Alerte tâches personnelles (vérifiée toutes les 2 min) : tâches en retard ou non démarrées
     assignées à l'utilisateur. Liste compacte : libellé, échéance, priorité.
     Ne se rouvre que si une nouvelle tâche apparaît, ou au plus une fois par heure.
═══════════════════════════════════════════════════════════════ --}}
<div class="modal fade" id="prTachesAlertModal" tabindex="-1" aria-labelledby="prTachesAlertLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content ta-modale">
            <div class="modal-header">
                <h5 class="modal-title" id="prTachesAlertLabel">
                    <i class="fas fa-list-check me-2"></i><span id="prTachesTitre">Tâches à traiter</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body p-0">
                <div class="ta-entete"><span>Tâche</span><span>Échéance</span><span>Priorité</span></div>
                <ul class="ta-liste" id="prTachesListe"></ul>
            </div>
            <div class="modal-footer">
                <a href="{{ route('intranet.taches.index', ['scopes' => ['mes']]) }}" class="btn btn-sm ta-voir"><i class="fas fa-list-check me-1"></i>Voir toutes mes tâches</a>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Plus tard</button>
            </div>
        </div>
    </div>
</div>

<style>
.ta-modale { border:1px solid #E5E7EB; border-radius:12px; overflow:hidden; }
.ta-modale .modal-header { background:#EEF4F3; border-bottom:1px solid #99F6E4; padding:.85rem 1.1rem; }
.ta-modale .modal-title { color:#0D9488; font-weight:800; font-size:1rem; margin:0; }
.ta-modale .modal-footer { background:#F8FAFC; border-top:1px solid #E2E8F0; padding:.7rem 1.1rem; justify-content:space-between; }
.ta-voir { background:#0D9488; color:#fff; font-weight:600; }
.ta-voir:hover { background:#0F766E; color:#fff; }
.ta-entete, .ta-ligne { display:grid; grid-template-columns:minmax(0, 1fr) 96px 92px; gap:.6rem; align-items:center; padding:.55rem 1.1rem; }
.ta-entete { font-size:.68rem; text-transform:uppercase; letter-spacing:.05em; color:#94A3B8; font-weight:700; border-bottom:1px solid #F1F5F9; }
.ta-entete span:not(:first-child), .ta-ligne > span { text-align:right; }
.ta-liste { list-style:none; margin:0; padding:0; }
.ta-ligne { border-bottom:1px solid #F1F5F9; font-size:.86rem; }
.ta-ligne:last-child { border-bottom:0; }
.ta-ligne a { color:#0F172A; font-weight:600; text-decoration:none; line-height:1.3; overflow:hidden; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; }   /* libellé lisible : 2 lignes avant de couper */
.ta-ligne a:hover { color:#0D9488; text-decoration:underline; }
.ta-echeance { color:#475569; font-variant-numeric:tabular-nums; }
.ta-echeance.retard { color:#DC2626; font-weight:700; }
.ta-prio { display:inline-flex; align-items:center; gap:.3rem; font-size:.74rem; font-weight:600; }
.ta-prio i { width:8px; height:8px; border-radius:50%; display:inline-block; }
@media (max-width: 575.98px) { .ta-entete, .ta-ligne { grid-template-columns:minmax(0, 1fr) 84px 76px; padding:.5rem .8rem; } }
</style>

<script>
(function () {
    const CHECK_URL   = @json(route('projet.alertes.taches-check'));
    const INTERVAL_MS = 2 * 60 * 1000;      // vérification
    const RAPPEL_MS   = 60 * 60 * 1000;     // même liste : au plus une fois par heure
    const CLE         = 'prTachesAlerte';   // { quand, ids }

    let modal = null, liste, titre;
    const safeUrl = u => /^(https?:|\/)/i.test(String(u ?? '')) ? String(u) : '#';
    function el(tag, attrs, texte) {
        const n = document.createElement(tag);
        for (const k in (attrs || {})) n.setAttribute(k, attrs[k]);
        if (texte !== undefined && texte !== null) n.textContent = String(texte);
        return n;
    }

    function render(data) {
        titre.textContent = data.count + (data.count > 1 ? ' tâches à traiter' : ' tâche à traiter');
        liste.replaceChildren(...data.taches.map(function (t) {
            const li = el('li', { class: 'ta-ligne' });
            li.appendChild(el('a', { href: safeUrl(t.url), title: t.titre }, t.titre || '(sans titre)'));
            li.appendChild(el('span', { class: 'ta-echeance' + (t.en_retard ? ' retard' : ''), title: t.en_retard ? 'Échéance dépassée' : '' }, t.echeance || '—'));
            const p = el('span');
            if (t.priorite) {
                const b = el('span', { class: 'ta-prio', style: 'color:' + (/^#[0-9a-f]{3,8}$/i.test(t.priorite.couleur) ? t.priorite.couleur : '#64748B') });
                b.appendChild(el('i', { style: 'background:currentColor' }));
                b.appendChild(document.createTextNode(t.priorite.libelle));
                p.appendChild(b);
            } else p.textContent = '—';
            li.appendChild(p);
            return li;
        }));
    }

    async function check() {
        if (!modal) return;
        try {
            const r = await fetch(CHECK_URL, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin', cache: 'no-store' });
            if (!r.ok) return;
            const data = await r.json();
            if (!data || !data.count) return;
            // Rouvre seulement si une nouvelle tâche est apparue, ou si le dernier affichage date de plus d'une heure
            let dernier = {};
            try { dernier = JSON.parse(localStorage.getItem(CLE) || '{}'); } catch (e) {}
            const ids = data.taches.map(t => t.id);
            const nouvelle = ids.some(id => !(dernier.ids || []).includes(id));
            if (!nouvelle && Date.now() - (dernier.quand || 0) < RAPPEL_MS) return;
            if (document.querySelector('.modal.show')) return;   // ne pas couvrir une autre fenêtre ouverte
            render(data);
            modal.show();
            try { localStorage.setItem(CLE, JSON.stringify({ quand: Date.now(), ids })); } catch (e) {}
        } catch (e) { /* silencieux */ }
    }

    function demarrer() {
        const m = document.getElementById('prTachesAlertModal');
        liste = document.getElementById('prTachesListe');
        titre = document.getElementById('prTachesTitre');
        if (!m || !liste || typeof bootstrap === 'undefined') return;
        modal = new bootstrap.Modal(m);
        check();
        setInterval(check, INTERVAL_MS);
    }
    if (document.readyState === 'complete') demarrer(); else window.addEventListener('load', demarrer);
})();
</script>
