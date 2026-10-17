{{--
    Sélecteur de membres d'équipe : recherche instantanée (nom, poste, entité, email), ajout d'une entité entière,
    collage d'une liste d'emails ou de noms, rôle Membre / Animateur par personne.
    Variables : $sid (identifiant unique), $collaborateurs, $entitesSelecteur, $membresInitiaux (facultatif),
                $exclus (ids déjà membres, facultatif), $envoyerVide (bool : envoie aussi une liste vide, pour la synchronisation)
--}}
@php $exclus = $exclus ?? []; $membresInitiaux = $membresInitiaux ?? []; @endphp
@once
@push('styles')
<style>
.sm { --sm-accent:#7C3AED; --sm-trait:#E2E8F0; --sm-doux:#64748B; }
.sm-recherche { position:relative; }
.sm-recherche .form-control { padding-left:2.4rem; height:44px; border-radius:12px; }
.sm-recherche > i { position:absolute; left:.9rem; top:50%; transform:translateY(-50%); color:#94A3B8; }
.sm-propositions { position:absolute; z-index:1070; left:0; right:0; top:calc(100% + 4px); background:#fff; border:1px solid var(--sm-trait); border-radius:12px; box-shadow:0 18px 40px -18px rgba(15,23,42,.35); max-height:340px; overflow:auto; padding:.3rem; display:none; }
.sm-propositions.ouvert { display:block; }
.sm-prop { display:flex; align-items:center; gap:.65rem; padding:.45rem .55rem; border-radius:9px; cursor:pointer; }
.sm-prop.actif, .sm-prop:hover { background:#F5F3FF; }
.sm-prop.pris { opacity:.55; cursor:default; }
.sm-prop .sm-nom { font-weight:600; font-size:.86rem; color:#0F172A; }
.sm-prop .sm-sous { font-size:.74rem; color:var(--sm-doux); }
.sm-prop mark { background:#EDE9FE; color:inherit; padding:0; border-radius:3px; }
.sm-av { width:34px; height:34px; border-radius:50%; color:#fff; display:grid; place-items:center; font-size:.72rem; font-weight:700; flex-shrink:0; }
.sm-raccourcis { display:flex; flex-wrap:wrap; gap:.4rem; margin-top:.55rem; }
.sm-raccourcis .btn { font-size:.78rem; border-radius:999px; }
.sm-panneau { border:1px solid var(--sm-trait); border-radius:12px; padding:.7rem; margin-top:.55rem; background:#FAFAFF; }
.sm-entites { max-height:220px; overflow:auto; margin-top:.4rem; }
.sm-entite { display:flex; align-items:center; justify-content:space-between; gap:.5rem; width:100%; border:0; background:none; text-align:left; padding:.4rem .5rem; border-radius:8px; font-size:.84rem; }
.sm-entite:hover:not(:disabled) { background:#F1F5F9; }
.sm-entite:disabled { color:#94A3B8; }
.sm-entite .sm-compte { font-size:.72rem; color:var(--sm-doux); white-space:nowrap; }
.sm-entete { display:flex; justify-content:space-between; align-items:center; margin:1rem 0 .4rem; font-size:.8rem; color:var(--sm-doux); }
.sm-entete strong { color:#0F172A; }
.sm-liste { list-style:none; padding:0; margin:0; display:grid; grid-template-columns:repeat(auto-fill, minmax(280px, 1fr)); gap:.45rem; }
.sm-ligne { display:flex; align-items:center; gap:.6rem; border:1px solid var(--sm-trait); border-radius:12px; padding:.45rem .55rem; background:#fff; }
.sm-ligne.nouveau { animation:sm-entree .25s ease both; border-color:#C4B5FD; }
@keyframes sm-entree { from { opacity:0; transform:translateY(4px); } }
.sm-ligne .sm-nom { font-weight:600; font-size:.84rem; color:#0F172A; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.sm-ligne .sm-sous { font-size:.72rem; color:var(--sm-doux); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.sm-roles { display:inline-flex; border:1px solid var(--sm-trait); border-radius:999px; padding:2px; flex-shrink:0; }
.sm-roles button { border:0; background:none; font-size:.68rem; font-weight:600; padding:.15rem .5rem; border-radius:999px; color:var(--sm-doux); }
.sm-roles button[aria-pressed="true"] { background:var(--sm-accent); color:#fff; }
.sm-roles button[data-role="animateur"][aria-pressed="true"] { background:#F59E0B; }
.sm-retirer { border:0; background:none; color:#94A3B8; padding:.2rem .35rem; border-radius:6px; flex-shrink:0; }
.sm-retirer:hover { color:#DC2626; background:#FEF2F2; }
.sm-vide { border:1px dashed var(--sm-trait); border-radius:12px; padding:1.1rem; text-align:center; color:var(--sm-doux); font-size:.84rem; }
.sm-statut { font-size:.78rem; min-height:1.2em; margin-top:.4rem; color:#047857; }
.sm-statut.alerte { color:#B45309; }
.sm :focus-visible { outline:3px solid rgba(124,58,237,.35); outline-offset:1px; }
@media (prefers-reduced-motion: reduce) { .sm-ligne.nouveau { animation:none; } }
</style>
@endpush
@push('scripts')
<script type="application/json" id="smDonnees">@json(['collaborateurs' => $collaborateurs, 'entites' => $entitesSelecteur])</script>
<script>
(function () {
    const D = JSON.parse(document.getElementById('smDonnees').textContent);
    const PAR_ID = new Map(D.collaborateurs.map(c => [c.id, c]));
    const norm = t => String(t || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
    D.collaborateurs.forEach(c => { c._n = norm(c.nom); c._t = norm([c.nom, c.poste, c.entite, c.email].join(' ')); });
    const echapper = t => String(t ?? '').replace(/[&<>"']/g, x => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[x]));

    document.querySelectorAll('.sm').forEach(function (racine) {
        const champ = racine.querySelector('.sm-champ'), props = racine.querySelector('.sm-propositions');
        const liste = racine.querySelector('.sm-liste'), vide = racine.querySelector('.sm-vide');
        const caches = racine.querySelector('.sm-caches'), statut = racine.querySelector('.sm-statut');
        const exclus = new Set(JSON.parse(racine.dataset.exclus || '[]'));
        const choisis = new Map();   // id → role
        JSON.parse(racine.dataset.initiaux || '[]').forEach(m => PAR_ID.has(m.id) && choisis.set(m.id, m.role || 'membre'));
        let actif = -1, courants = [];

        function info(t, alerte) { statut.textContent = t; statut.classList.toggle('alerte', !!alerte); }
        function ajouter(id, role, silencieux) {
            if (!PAR_ID.has(id) || exclus.has(id) || choisis.has(id)) return false;
            choisis.set(id, role || 'membre'); if (!silencieux) rendre(id); return true;
        }
        function avatar(c) { return '<span class="sm-av" style="background:' + c.couleur + '" aria-hidden="true">' + echapper(c.initiales) + '</span>'; }
        function sous(c) { return [c.poste, c.entite].filter(Boolean).map(echapper).join(' · ') || echapper(c.email); }
        function rendre(nouveau) {
            // Seules les personnes qui viennent d'être ajoutées sont animées
            const nouveaux = new Set(nouveau === undefined ? [] : [].concat(nouveau));
            liste.innerHTML = '';
            [...choisis.keys()].reverse().forEach(function (id) {
                const c = PAR_ID.get(id), role = choisis.get(id);
                const li = document.createElement('li'); li.className = 'sm-ligne';
                li.innerHTML = avatar(c) + '<div class="flex-grow-1" style="min-width:0"><div class="sm-nom">' + echapper(c.nom) + '</div><div class="sm-sous">' + sous(c) + '</div></div>'
                    + '<span class="sm-roles" role="group" aria-label="Rôle de ' + echapper(c.nom) + '">'
                    + '<button type="button" data-role="membre" aria-pressed="' + (role === 'membre') + '">Membre</button>'
                    + '<button type="button" data-role="animateur" aria-pressed="' + (role === 'animateur') + '">Animateur</button></span>'
                    + '<button type="button" class="sm-retirer" title="Retirer" aria-label="Retirer ' + echapper(c.nom) + '"><i class="fas fa-xmark"></i></button>';
                li.querySelectorAll('.sm-roles button').forEach(b => b.addEventListener('click', () => { choisis.set(id, b.dataset.role); rendre(); }));
                li.querySelector('.sm-retirer').addEventListener('click', () => { choisis.delete(id); rendre(); champ.focus(); });
                if (nouveaux.has(id)) li.classList.add('nouveau');
                liste.appendChild(li);
            });
            vide.hidden = choisis.size > 0;
            const anim = [...choisis.values()].filter(r => r === 'animateur').length;
            racine.querySelector('.sm-compte-total').textContent = choisis.size + ' membre' + (choisis.size > 1 ? 's' : '') + (anim ? ' · ' + anim + ' animateur' + (anim > 1 ? 's' : '') : '');
            racine.querySelector('.sm-tout-retirer').hidden = choisis.size === 0;
            // Champs envoyés avec le formulaire
            caches.innerHTML = racine.dataset.envoyerVide === '1' ? '<input type="hidden" name="membres_envoyes" value="1">' : '';
            let i = 0;
            choisis.forEach(function (role, id) {
                caches.insertAdjacentHTML('beforeend', '<input type="hidden" name="membres[' + i + '][id]" value="' + id + '"><input type="hidden" name="membres[' + i + '][role]" value="' + role + '">'); i++;
            });
            racine.dispatchEvent(new CustomEvent('sm:change', { detail: { total: choisis.size } }));
        }

        // ── Recherche instantanée ──
        function surligner(texte, mots) {
            let h = echapper(texte);
            mots.forEach(m => { if (m.length < 2) return; const i = norm(texte).indexOf(m); if (i >= 0) { const brut = texte.substr(i, m.length); h = h.replace(echapper(brut), '<mark>' + echapper(brut) + '</mark>'); } });
            return h;
        }
        function proposer() {
            const q = norm(champ.value), mots = q.split(/\s+/).filter(Boolean);
            if (!mots.length) { props.classList.remove('ouvert'); champ.setAttribute('aria-expanded', 'false'); return; }
            courants = D.collaborateurs.filter(c => !exclus.has(c.id) && mots.every(m => c._t.includes(m)))
                .sort((a, b) => (b._n.startsWith(mots[0]) - a._n.startsWith(mots[0])) || (choisis.has(a.id) - choisis.has(b.id)) || a._n.localeCompare(b._n))
                .slice(0, 8);
            actif = courants.findIndex(c => !choisis.has(c.id));
            props.innerHTML = courants.length ? '' : '<div class="p-2 text-muted" style="font-size:.82rem;">Aucun collaborateur ne correspond. Essayez un autre nom, un poste ou une entité.</div>';
            courants.forEach(function (c, i) {
                const d = document.createElement('div'); d.className = 'sm-prop' + (choisis.has(c.id) ? ' pris' : '') + (i === actif ? ' actif' : '');
                d.id = racine.id + '-p' + c.id; d.setAttribute('role', 'option'); d.setAttribute('aria-selected', i === actif);
                d.innerHTML = avatar(c) + '<div class="flex-grow-1" style="min-width:0"><div class="sm-nom">' + surligner(c.nom, mots) + '</div><div class="sm-sous">' + [c.poste, c.entite, c.email].filter(Boolean).map(t => surligner(t, mots)).join(' · ') + '</div></div>'
                    + (choisis.has(c.id) ? '<span class="badge text-bg-light"><i class="fas fa-check me-1"></i>Ajouté</span>' : '<i class="fas fa-plus text-muted"></i>');
                d.addEventListener('mousedown', e => { e.preventDefault(); choisir(c); });
                props.appendChild(d);
            });
            props.classList.add('ouvert'); champ.setAttribute('aria-expanded', 'true');
            champ.setAttribute('aria-activedescendant', actif >= 0 ? racine.id + '-p' + courants[actif].id : '');
        }
        function choisir(c) {
            if (choisis.has(c.id)) return;
            ajouter(c.id, 'membre'); info(c.nom + ' ajouté' + (choisis.size > 1 ? '' : '') + '.');
            champ.value = ''; proposer(); champ.focus();
        }
        function deplacer(sens) {
            if (!courants.length) return;
            let i = actif;
            for (let n = 0; n < courants.length; n++) { i = (i + sens + courants.length) % courants.length; if (!choisis.has(courants[i].id)) break; }
            actif = i;
            props.querySelectorAll('.sm-prop').forEach((el, k) => { el.classList.toggle('actif', k === actif); el.setAttribute('aria-selected', k === actif); });
            const el = props.querySelectorAll('.sm-prop')[actif]; el?.scrollIntoView({ block: 'nearest' });
            champ.setAttribute('aria-activedescendant', el ? el.id : '');
        }
        champ.addEventListener('input', proposer);
        champ.addEventListener('focus', proposer);
        champ.addEventListener('blur', () => setTimeout(() => props.classList.remove('ouvert'), 120));
        champ.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown') { e.preventDefault(); deplacer(1); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); deplacer(-1); }
            else if (e.key === 'Enter') { e.preventDefault(); if (courants[actif]) choisir(courants[actif]); }
            else if (e.key === 'Escape') { champ.value = ''; proposer(); }
        });

        // ── Ajouter une entité entière ──
        const panneauEnt = racine.querySelector('.sm-panneau-entites'), filtreEnt = racine.querySelector('.sm-filtre-entites'), boiteEnt = racine.querySelector('.sm-entites');
        function rendreEntites() {
            const q = norm(filtreEnt.value);
            boiteEnt.innerHTML = '';
            D.entites.filter(e => !q || norm(e.nom).includes(q)).forEach(function (e) {
                const restants = e.membres.filter(id => !choisis.has(id) && !exclus.has(id)).length;
                const b = document.createElement('button'); b.type = 'button'; b.className = 'sm-entite'; b.disabled = restants === 0;
                b.innerHTML = '<span>' + echapper(e.nom) + '</span><span class="sm-compte">' + (e.membres.length === 0 ? 'aucun collaborateur rattaché' : restants === 0 ? 'déjà tous ajoutés' : '+ ' + restants + ' collaborateur' + (restants > 1 ? 's' : '')) + '</span>';
                b.addEventListener('click', function () {
                    const ajoutes = e.membres.filter(id => ajouter(id, 'membre', true)); const n = ajoutes.length;
                    rendre(ajoutes); rendreEntites(); info(n + ' membre' + (n > 1 ? 's' : '') + ' de « ' + e.nom + ' » ajouté' + (n > 1 ? 's' : '') + ' (sous-entités comprises).');
                });
                boiteEnt.appendChild(b);
            });
        }
        racine.querySelector('.sm-btn-entite').addEventListener('click', function () {
            panneauColler.hidden = true; panneauEnt.hidden = !panneauEnt.hidden; this.setAttribute('aria-expanded', !panneauEnt.hidden);
            if (!panneauEnt.hidden) { rendreEntites(); filtreEnt.focus(); }
        });
        filtreEnt.addEventListener('input', rendreEntites);

        // ── Coller une liste (emails ou noms) ──
        const panneauColler = racine.querySelector('.sm-panneau-coller'), zoneColler = racine.querySelector('.sm-zone-coller');
        racine.querySelector('.sm-btn-coller').addEventListener('click', function () {
            panneauEnt.hidden = true; panneauColler.hidden = !panneauColler.hidden; this.setAttribute('aria-expanded', !panneauColler.hidden);
            if (!panneauColler.hidden) zoneColler.focus();
        });
        racine.querySelector('.sm-valider-coller').addEventListener('click', function () {
            const morceaux = zoneColler.value.split(/[\n,;]+/).map(t => t.trim()).filter(Boolean);
            let n = 0; const introuvables = [], ajoutes = [];
            morceaux.forEach(function (t) {
                const courriel = (t.match(/[^\s<>]+@[^\s<>]+/) || [])[0];
                let trouves = courriel
                    ? D.collaborateurs.filter(c => norm(c.email) === norm(courriel))
                    : D.collaborateurs.filter(c => c._n === norm(t));
                if (!courriel && !trouves.length) { const mots = norm(t).split(/\s+/); trouves = D.collaborateurs.filter(c => mots.every(m => c._n.includes(m))); }
                if (trouves.length === 1) { if (ajouter(trouves[0].id, 'membre', true)) { n++; ajoutes.push(trouves[0].id); } } else introuvables.push(t + (trouves.length > 1 ? ' (plusieurs personnes)' : ''));
            });
            rendre(ajoutes);
            info(n + ' membre' + (n > 1 ? 's' : '') + ' ajouté' + (n > 1 ? 's' : '') + (introuvables.length ? ' · non reconnu' + (introuvables.length > 1 ? 's' : '') + ' : ' + introuvables.join(', ') : '.'), introuvables.length > 0);
            if (!introuvables.length) { zoneColler.value = ''; panneauColler.hidden = true; } else zoneColler.value = introuvables.map(t => t.replace(/ \(plusieurs personnes\)$/, '')).join('\n');
        });

        racine.querySelector('.sm-tout-retirer').addEventListener('click', function () {
            if (choisis.size > 3 && !confirm('Retirer les ' + choisis.size + ' membres sélectionnés ?')) return;
            choisis.clear(); rendre(); info('Sélection vidée.');
        });
        rendre();
    });
})();
</script>
@endpush
@endonce

<div class="sm" id="{{ $sid }}" data-initiaux='@json($membresInitiaux)' data-exclus='@json(array_values($exclus))' data-envoyer-vide="{{ !empty($envoyerVide) ? '1' : '0' }}">
    <div class="sm-recherche">
        <i class="fas fa-magnifying-glass" aria-hidden="true"></i>
        <input type="text" class="form-control sm-champ" placeholder="Rechercher un collaborateur : nom, poste, entité ou email…" autocomplete="off"
               role="combobox" aria-expanded="false" aria-autocomplete="list" aria-controls="{{ $sid }}-props" aria-label="Rechercher un collaborateur à ajouter">
        <div class="sm-propositions" id="{{ $sid }}-props" role="listbox"></div>
    </div>
    <div class="sm-raccourcis">
        <button type="button" class="btn btn-sm btn-outline-secondary sm-btn-entite" aria-expanded="false"><i class="fas fa-sitemap me-1"></i>Ajouter une entité</button>
        <button type="button" class="btn btn-sm btn-outline-secondary sm-btn-coller" aria-expanded="false"><i class="fas fa-paste me-1"></i>Coller une liste</button>
        <span class="text-muted align-self-center" style="font-size:.74rem;"><kbd>↑</kbd> <kbd>↓</kbd> pour choisir, <kbd>Entrée</kbd> pour ajouter</span>
    </div>
    <div class="sm-panneau sm-panneau-entites" hidden>
        <input type="search" class="form-control form-control-sm sm-filtre-entites" placeholder="Filtrer les entités (direction, service, cellule…)" aria-label="Filtrer les entités">
        <div class="sm-entites"></div>
        <div class="text-muted mt-1" style="font-size:.72rem;">Ajoute tous les collaborateurs rattachés à l'entité et à ses sous-entités (Annuaire → Entités).</div>
    </div>
    <div class="sm-panneau sm-panneau-coller" hidden>
        <label class="form-label mb-1" style="font-size:.8rem;" for="{{ $sid }}-coller">Emails ou noms, un par ligne ou séparés par des virgules</label>
        <textarea id="{{ $sid }}-coller" class="form-control form-control-sm sm-zone-coller" rows="3" placeholder="marie.obame@anpi.ga, Paul Ndong&#10;jean.mba@anpi.ga"></textarea>
        <div class="text-end mt-2"><button type="button" class="btn btn-sm btn-primary sm-valider-coller">Ajouter ces personnes</button></div>
    </div>
    <div class="sm-statut" role="status" aria-live="polite"></div>

    <div class="sm-entete">
        <span><strong class="sm-compte-total">0 membre</strong></span>
        <button type="button" class="btn btn-link btn-sm p-0 text-danger sm-tout-retirer" hidden>Tout retirer</button>
    </div>
    <ul class="sm-liste" aria-label="Membres sélectionnés"></ul>
    <div class="sm-vide">Aucun membre pour l'instant. Recherchez un collaborateur ci-dessus, ajoutez une entité entière ou collez une liste.</div>
    <div class="sm-caches"></div>
</div>
