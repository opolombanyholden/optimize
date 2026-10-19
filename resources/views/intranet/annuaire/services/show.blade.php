@extends('layouts.app')
@section('title', $service->label . ' — Annuaire')

@section('breadcrumb')
<ol class="breadcrumb mb-0" style="font-size:.78rem;">
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Intranet</a></li>
    <li class="breadcrumb-item">Annuaire</li>
    <li class="breadcrumb-item"><a href="{{ route('intranet.annuaire.services.index') }}">Entités</a></li>
    @if($service->parent)<li class="breadcrumb-item"><a href="{{ route('intranet.annuaire.services.show', $service->parent) }}">{{ $service->parent->label }}</a></li>@endif
    <li class="breadcrumb-item active">{{ $service->label }}</li>
</ol>
@endsection

@section('content')
@php
    $color = '#0D9488';
    $peutRattacher = auth()->user()->can('assign:organisation');
    $peutModifier = auth()->user()->can('update:organisation');
@endphp
<div class="page-intranet" style="--accent: {{ $color }};">

    <div class="contact-detail-header" style="border-top-color: {{ $color }};">
        <div class="contact-detail-photo" style="background: {{ $color }}; display:flex;align-items:center;justify-content:center;">
            <i class="fas fa-sitemap" style="color:#fff;font-size:1.5rem;"></i>
        </div>
        <div class="contact-detail-identity">
            <div class="contact-detail-badges">
                <span class="opp-stage-badge" style="background:#0F766E;" title="Chaque entité de l'organigramme est une équipe formelle"><i class="fas fa-sitemap me-1"></i>Équipe formelle</span>
                @if($service->code)<code class="opp-ref">{{ $service->code }}</code>@endif
                @if($service->type)<span class="opp-stage-badge" style="background:#475569;">{{ $service->type->label }}</span>@endif
                <span class="opp-stage-badge" style="background:{{ $color }};">{{ $service->membres->count() }} collaborateur(s)</span>
                @if((int) $service->statut !== 1)<span class="opp-stage-badge" style="background:#94A3B8;">Inactive</span>@endif
            </div>
            <h1 class="contact-detail-name">{{ $service->label }}</h1>
            @if($service->parent)
            <a href="{{ route('intranet.annuaire.services.show', $service->parent) }}" class="contact-detail-orga"><i class="fas fa-arrow-up-from-bracket"></i> {{ $service->parent->label }}</a>
            @endif
        </div>
        <div class="contact-detail-actions">
            <a href="{{ route('intranet.annuaire.services.index') }}" class="btn btn-light"><i class="fas fa-arrow-left me-1"></i> Toutes les entités</a>
            @include('intranet.annuaire._bouton-dossier', ['dossier' => $service->dossier, 'peut' => \App\Http\Controllers\Intranet\Annuaire\ServiceController::peutCreerDossier($service), 'action' => route('intranet.annuaire.services.dossier', $service)])
            @if($peutModifier)
                <a href="{{ route('systeme.organisations.edit', $service->id) }}" class="btn btn-light"><i class="fas fa-pen-to-square me-1"></i> Modifier</a>
            @endif
            @if($peutRattacher)
            <button class="btn btn-intranet" style="background:{{ $color }};" data-bs-toggle="modal" data-bs-target="#modalAddMember">
                <i class="fas fa-user-plus me-1"></i> Rattacher des collaborateurs
            </button>
            @endif
        </div>
    </div>

    @if($service->introduction || $service->description)
    <div class="contact-detail-card mt-3">
        <h4 class="contact-detail-card-title"><i class="fas fa-align-left"></i> Présentation</h4>
        @if($service->introduction)<p style="font-size:.88rem;color:#334155;font-weight:500;">{{ $service->introduction }}</p>@endif
        @if($service->description)<p style="font-size:.85rem;color:#475569;white-space:pre-line;" class="mb-0">{{ $service->description }}</p>@endif
    </div>
    @endif

    <div class="row g-4 mt-1">
        <div class="col-lg-8">
            {{-- Collaborateurs rattachés --}}
            <div class="contact-detail-card">
                <h4 class="contact-detail-card-title"><i class="fas fa-users"></i> Collaborateurs ({{ $service->membres->count() }})</h4>
                @if($service->membres->count())
                <div class="row g-2">
                    @foreach($service->membres as $m)
                    @php
                        $palette = ['#7C3AED','#059669','#D97706','#0891B2','#0D9488','#4F46E5','#DC2626','#16A34A'];
                        $col = $palette[$m->id % 8];
                        $initials = strtoupper(substr($m->prenoms ?? $m->name, 0, 1)) . strtoupper(substr($m->name, 0, 1));
                    @endphp
                    <div class="col-md-6">
                        <div class="d-flex align-items-center gap-2 p-2" style="background:#F8FAFC;border-radius:8px;">
                            <div class="contact-avatar-letters" style="width:36px;height:36px;background:{{ $col }};font-size:.7rem;font-weight:700;color:#fff;display:flex;align-items:center;justify-content:center;border-radius:50%;flex-shrink:0;">{{ $initials }}</div>
                            <div style="flex:1;min-width:0;">
                                <a href="{{ route('intranet.annuaire.collaborateurs.show', $m) }}" style="text-decoration:none;color:inherit;">
                                    <strong style="font-size:.8rem;">{{ $m->prenoms }} {{ $m->name }}</strong>
                                </a>
                                <div style="font-size:.65rem;color:#64748B;">{{ $m->pivot->poste ?: $m->poste }}</div>
                            </div>
                            @if($m->pivot->est_principal)<span class="opp-stage-badge" style="background:#16A34A;font-size:.55rem;">Principale</span>@endif
                            @if($peutRattacher)
                            <form action="{{ route('intranet.annuaire.services.membres.detach', [$service, $m]) }}" method="POST" onsubmit="return confirm('Retirer ce collaborateur de l\'entité ?');">
                                @csrf @method('DELETE')
                                <button class="ged-action-btn" title="Retirer de l'entité" aria-label="Retirer {{ $m->prenoms }} {{ $m->name }} de l'entité"><i class="fas fa-xmark text-danger" style="font-size:.7rem;"></i></button>
                            </form>
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>
                @else
                <p class="text-muted small mb-0">Aucun collaborateur rattaché à cette entité.@if($peutRattacher) Utilisez « Rattacher des collaborateurs ».@endif</p>
                @endif
            </div>

            {{-- Sous-entités --}}
            @if($service->enfants->count())
            <div class="contact-detail-card mt-3">
                <h4 class="contact-detail-card-title"><i class="fas fa-sitemap"></i> Sous-entités ({{ $service->enfants->count() }})</h4>
                <div class="d-flex flex-column gap-2">
                    @foreach($service->enfants as $sub)
                    <a href="{{ route('intranet.annuaire.services.show', $sub) }}" class="d-flex align-items-center gap-2 p-2" style="background:#F8FAFC;border-radius:8px;text-decoration:none;color:inherit;">
                        <i class="fas fa-sitemap" style="color:{{ $color }};"></i>
                        <strong style="flex:1;font-size:.85rem;">{{ $sub->label }}</strong>
                        <span style="font-size:.7rem;color:#64748B;">{{ $sub->membres_count }} collaborateur(s)</span>
                        @if($sub->chef)<span style="font-size:.7rem;color:#64748B;">Responsable : {{ $sub->chef->prenoms }} {{ $sub->chef->name }}</span>@endif
                    </a>
                    @endforeach
                </div>
            </div>
            @endif
        </div>

        <div class="col-lg-4">
            <div class="contact-detail-card">
                <h4 class="contact-detail-card-title"><i class="fas fa-circle-info"></i> Informations</h4>
                <ul class="contact-info-list">
                    @if($service->chef)
                    <li><strong>Responsable :</strong> <a href="{{ route('intranet.annuaire.collaborateurs.show', $service->chef) }}">{{ $service->chef->prenoms }} {{ $service->chef->name }}</a></li>
                    @endif
                    @if($service->type)<li><strong>Nature :</strong> {{ $service->type->label }}</li>@endif
                    @if($service->email)<li><i class="fas fa-envelope"></i> <a href="mailto:{{ $service->email }}">{{ $service->email }}</a></li>@endif
                    @if($service->adresse_interne)<li><i class="fas fa-door-closed"></i> {{ $service->adresse_interne }}</li>@endif
                    @if($service->tel_interne)<li><i class="fas fa-phone-volume"></i> Poste {{ $service->tel_interne }}</li>@endif
                    @if($service->telephone)<li><i class="fas fa-phone"></i> {{ $service->telephone }}</li>@endif
                    @if($service->localisation)<li><i class="fas fa-location-dot"></i> {{ $service->localisation }}</li>@endif
                    <li><strong>Effectif :</strong> {{ $service->membres->count() }}</li>
                </ul>
                <p class="text-muted mb-0 mt-2" style="font-size:.72rem;"><i class="fas fa-circle-info me-1"></i>Informations issues de Système → Organisations.</p>
            </div>
            @include('systeme.organisations._carte', ['org' => $service])
        </div>
    </div>
</div>

@if($peutRattacher)
{{-- Modale : rattacher un ou plusieurs collaborateurs, chacun avec sa fonction (référentiel RH des postes) --}}
@php
    $palette = ['#7C3AED', '#059669', '#D97706', '#0891B2', '#0D9488', '#4F46E5', '#DC2626', '#16A34A'];
    $donneesCandidats = $candidats->map(fn($u) => [
        'id' => $u->id,
        'nom' => trim($u->prenoms.' '.$u->name),
        'poste' => $u->poste,
        'entite' => ($u->entites->firstWhere('pivot.est_principal', true) ?? $u->entites->first())?->label,
        'email' => $u->email,
        'initiales' => mb_strtoupper(mb_substr($u->prenoms ?: $u->name, 0, 1).mb_substr($u->name, 0, 1)),
        'couleur' => $palette[$u->id % count($palette)],
    ])->values();
@endphp
<div class="modal fade" id="modalAddMember" tabindex="-1" aria-labelledby="amTitre">
    <div class="modal-dialog modal-lg">
        <form method="POST" class="modal-content" id="amForm" action="{{ route('intranet.annuaire.services.membres.attach', $service) }}">
            @csrf
            <div class="modal-header"><h5 class="modal-title" id="amTitre">Rattacher des collaborateurs à « {{ $service->label }} »</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
            <div class="modal-body">
                <label class="form-label" for="amUsers">Collaborateurs <span class="text-danger">*</span></label>
                <select id="amUsers" multiple placeholder="Tapez un prénom, un nom, un poste…" aria-describedby="amAideUsers"></select>
                <div class="form-text" id="amAideUsers">Un ou plusieurs collaborateurs, classés par prénom. Les personnes déjà rattachées ne sont pas proposées.</div>

                <label class="form-label mt-3" for="amFonction">Fonction dans l'entité <span class="text-muted fw-normal">(facultatif)</span></label>
                <select id="amFonction" placeholder="Choisir une fonction du référentiel RH…" aria-describedby="amAideFonction"></select>
                <div class="form-text" id="amAideFonction">Appliquée aux collaborateurs choisis ; modifiable ensuite pour chacun ci-dessous. Vide : chacun garde son poste RH.</div>

                <div id="amLignes" class="am-lignes mt-3" aria-live="polite"></div>

                <div class="row g-3 mt-1">
                    <div class="col-md-6">
                        <label class="form-label" for="amDate">Date d'arrivée</label>
                        <input type="date" name="date_arrivee" id="amDate" class="form-control" value="{{ now()->toDateString() }}">
                    </div>
                    <div class="col-md-6 d-flex align-items-end">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" name="est_principal" id="estPrincipal" value="1" checked>
                            <label class="form-check-label" for="estPrincipal">Entité principale des collaborateurs</label>
                        </div>
                    </div>
                </div>
                <div id="amCaches"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-intranet" id="amValider" style="background:{{ $color }};" disabled><i class="fas fa-user-plus me-2"></i><span id="amTexte">Rattacher</span></button>
            </div>
        </form>
    </div>
</div>
<script type="application/json" id="amCandidats">@json($donneesCandidats)</script>
<script type="application/json" id="amFonctions">@json($fonctions->values())</script>
@endif
@endsection

@if($peutRattacher)
@push('styles')
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
<style>
.am-av { width:30px; height:30px; border-radius:50%; color:#fff; display:inline-grid; place-items:center; font-size:.68rem; font-weight:700; flex-shrink:0; }
.am-opt { display:flex; align-items:center; gap:.6rem; }
.am-opt .n { font-weight:600; font-size:.86rem; color:#0F172A; }
.am-opt .s { font-size:.74rem; color:#64748B; }
.ts-wrapper.multi .ts-control > .item { display:inline-flex; align-items:center; gap:.35rem; border-radius:999px; padding:.15rem .35rem .15rem .2rem; }
.ts-wrapper.multi .ts-control > .item .am-av { width:20px; height:20px; font-size:.55rem; }
.am-lignes:empty { display:none; }
.am-ligne { display:flex; align-items:center; gap:.75rem; padding:.55rem .65rem; border:1px solid #E2E8F0; border-radius:12px; margin-bottom:.45rem; background:#FAFBFC; }
.am-ligne .qui { width:210px; min-width:0; }
.am-ligne .qui .n { font-weight:600; font-size:.86rem; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.am-ligne .qui .s { font-size:.72rem; color:#64748B; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.am-ligne .fonction { flex:1; min-width:0; }
.am-ligne .retirer { border:0; background:none; color:#94A3B8; width:32px; height:32px; border-radius:8px; }
.am-ligne .retirer:hover { background:#FEE2E2; color:#DC2626; }
.am-entete { display:flex; justify-content:space-between; font-size:.72rem; text-transform:uppercase; letter-spacing:.05em; color:#94A3B8; font-weight:600; margin:0 .2rem .35rem; }
@media (max-width: 575.98px) { .am-ligne { flex-wrap:wrap; } .am-ligne .qui { width:calc(100% - 80px); } .am-ligne .fonction { flex-basis:100%; order:3; } }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
<script>
(function () {
    const modale = document.getElementById('modalAddMember');
    if (!modale) return;
    const CANDIDATS = JSON.parse(document.getElementById('amCandidats').textContent);
    const FONCTIONS = JSON.parse(document.getElementById('amFonctions').textContent);
    const PAR_ID = new Map(CANDIDATS.map(c => [String(c.id), c]));
    const norm = t => String(t || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
    const esc = t => String(t ?? '').replace(/[&<>"']/g, x => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[x]));
    const avatar = c => '<span class="am-av" style="background:' + esc(c.couleur) + '">' + esc(c.initiales) + '</span>';
    const sous = c => [c.poste, c.entite].filter(Boolean).map(esc).join(' · ') || esc(c.email || '');
    const lignes = document.getElementById('amLignes'), btn = document.getElementById('amValider'), texte = document.getElementById('amTexte');
    const fonctionsChoisies = new Map();   // id → fonction
    let ts = null, listesFonction = [], commune = null;

    // Fonction proposée par défaut : le poste RH du collaborateur s'il figure au référentiel
    const fonctionParDefaut = c => FONCTIONS.find(f => norm(f) === norm(c.poste)) || '';

    function rendreLignes() {
        listesFonction.forEach(l => l.destroy()); listesFonction = [];
        const ids = ts.getValue();
        lignes.innerHTML = ids.length ? '<div class="am-entete"><span>Collaborateur</span><span>Fonction dans l\'entité</span></div>' : '';
        ids.forEach(function (id) {
            const c = PAR_ID.get(id); if (!c) return;
            if (!fonctionsChoisies.has(id)) fonctionsChoisies.set(id, (commune && commune.getValue()) || fonctionParDefaut(c));
            const ligne = document.createElement('div'); ligne.className = 'am-ligne';
            ligne.innerHTML = avatar(c) + '<div class="qui"><div class="n">' + esc(c.nom) + '</div><div class="s">' + sous(c) + '</div></div>'
                + '<div class="fonction"><select aria-label="Fonction de ' + esc(c.nom) + ' dans l\'entité" placeholder="Fonction (référentiel RH)…"></select></div>'
                + '<button type="button" class="retirer" aria-label="Retirer ' + esc(c.nom) + '"><i class="fas fa-xmark"></i></button>';
            lignes.append(ligne);
            const choix = new TomSelect(ligne.querySelector('select'), {
                options: [{ v: '', t: '— Reprendre son poste RH —' }, ...FONCTIONS.map(f => ({ v: f, t: f }))],
                valueField: 'v', labelField: 't', searchField: ['t'], items: [fonctionsChoisies.get(id)],
                allowEmptyOption: true, maxOptions: 500, plugins: ['dropdown_input'],
                onChange: v => fonctionsChoisies.set(id, v || ''),
            });
            listesFonction.push(choix);
            ligne.querySelector('.retirer').addEventListener('click', () => ts.removeItem(id));
        });
        const n = ids.length;
        btn.disabled = n === 0;
        texte.textContent = n ? 'Rattacher ' + n + ' collaborateur' + (n > 1 ? 's' : '') : 'Rattacher';
    }

    modale.addEventListener('shown.bs.modal', function () {
        if (ts) return;
        ts = new TomSelect('#amUsers', {
            options: CANDIDATS.map((c, i) => ({ ...c, id: String(c.id), ordre: i })),
            valueField: 'id', labelField: 'nom', searchField: ['nom', 'poste', 'entite', 'email'],
            sortField: [{ field: '$score' }, { field: 'ordre' }],   // ordre alphabétique des prénoms, puis pertinence en recherche
            maxOptions: 1000, plugins: ['remove_button', 'clear_button'], closeAfterSelect: false, hidePlaceholder: true,
            render: {
                option: c => '<div class="am-opt">' + avatar(c) + '<div><div class="n">' + esc(c.nom) + '</div><div class="s">' + sous(c) + '</div></div></div>',
                item: c => '<div>' + avatar(c) + esc(c.nom) + '</div>',
                no_results: () => '<div class="no-results">Aucun collaborateur trouvé</div>',
            },
            onItemAdd() { this.setTextboxValue(''); this.refreshOptions(); },   // on tape le nom suivant
            onChange: () => { [...fonctionsChoisies.keys()].forEach(k => { if (!ts.getValue().includes(k)) fonctionsChoisies.delete(k); }); rendreLignes(); },
        });
        // Fonction commune (facultative) : appliquée à tous les collaborateurs choisis
        commune = new TomSelect('#amFonction', {
            options: FONCTIONS.map(f => ({ v: f, t: f })), valueField: 'v', labelField: 't', searchField: ['t'],
            maxOptions: 500, allowEmptyOption: true, plugins: ['clear_button'],
            onChange(v) { ts.getValue().forEach(id => fonctionsChoisies.set(id, v || fonctionParDefaut(PAR_ID.get(id)))); rendreLignes(); },
        });
        // Pas de mise au point automatique : la liste ouverte d'office se refermerait au premier clic dans le champ
    });

    // Envoi : un couple (collaborateur, fonction) par personne
    document.getElementById('amForm').addEventListener('submit', function (e) {
        const ids = ts ? ts.getValue() : [];
        if (!ids.length) { e.preventDefault(); return; }
        const caches = document.getElementById('amCaches'); caches.innerHTML = '';
        ids.forEach((id, i) => {
            caches.insertAdjacentHTML('beforeend', '<input type="hidden" name="membres[' + i + '][id]" value="' + esc(id) + '">'
                + '<input type="hidden" name="membres[' + i + '][poste]" value="' + esc(fonctionsChoisies.get(id) || '') + '">');
        });
        btn.disabled = true;
    });
})();
</script>
@endpush
@endif
