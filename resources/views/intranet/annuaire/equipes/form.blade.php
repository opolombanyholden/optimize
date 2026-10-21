@extends('layouts.app')
@php $edition = $equipe->exists; @endphp
@section('title', $edition ? 'Modifier — '.$equipe->nom : 'Nouvelle équipe')

@section('breadcrumb')
<ol class="breadcrumb mb-0" style="font-size:.78rem;">
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Intranet</a></li>
    <li class="breadcrumb-item">Annuaire</li>
    <li class="breadcrumb-item"><a href="{{ route('intranet.annuaire.equipes.index') }}">Équipes</a></li>
    <li class="breadcrumb-item active">{{ $edition ? 'Modifier' : 'Nouvelle équipe' }}</li>
</ol>
@endsection

@push('styles')
<style>
.eq-form { max-width:1040px; margin:0 auto; }
.eq-entete { position:relative; border-radius:18px; overflow:hidden; background:#fff; border:1px solid #E2E8F0; }
.eq-couv { position:relative; height:210px; background:var(--eq-c, #7C3AED); background-image:linear-gradient(135deg, rgba(255,255,255,.18), rgba(0,0,0,.18)); background-size:cover; background-position:center; cursor:pointer; }
.eq-couv.a-image { background-image:none; }
.eq-couv img { width:100%; height:100%; object-fit:cover; display:block; }
.eq-couv .eq-depot { position:absolute; inset:0; display:flex; align-items:center; justify-content:center; gap:.5rem; color:#fff; font-weight:600; font-size:.88rem; background:rgba(15,23,42,.0); opacity:0; transition:opacity .15s, background .15s; }
.eq-couv:hover .eq-depot, .eq-couv.survol .eq-depot, .eq-couv:not(.a-image) .eq-depot { opacity:1; }
.eq-couv:hover .eq-depot, .eq-couv.survol .eq-depot { background:rgba(15,23,42,.35); }
.eq-couv:not(.a-image) .eq-depot { background:none; text-shadow:0 1px 6px rgba(0,0,0,.35); }
.eq-couv-actions { position:absolute; right:.75rem; bottom:.75rem; display:flex; gap:.4rem; z-index:2; }
.eq-couv-actions .btn { background:rgba(255,255,255,.9); border:0; font-size:.75rem; border-radius:999px; }
.eq-corps { display:flex; gap:1.1rem; align-items:flex-end; padding:0 1.4rem 1.2rem; margin-top:-56px; position:relative; }
.eq-avatar { width:112px; height:112px; border-radius:24px; border:5px solid #fff; background:var(--eq-c, #7C3AED); color:#fff; display:grid; place-items:center; font-size:2rem; font-weight:800; flex-shrink:0; overflow:hidden; position:relative; cursor:pointer; box-shadow:0 10px 24px -14px rgba(15,23,42,.6); }
.eq-avatar img { width:100%; height:100%; object-fit:cover; }
.eq-avatar .eq-depot { position:absolute; inset:0; display:grid; place-items:center; background:rgba(15,23,42,.45); color:#fff; font-size:1.1rem; opacity:0; transition:opacity .15s; }
.eq-avatar:hover .eq-depot, .eq-avatar.survol .eq-depot { opacity:1; }
.eq-titre { flex:1; min-width:0; align-self:flex-start; margin-top:64px; }
.eq-titre input { font-size:1.45rem; font-weight:700; border:0; border-bottom:2px dashed #E2E8F0; border-radius:0; padding:.15rem 0; box-shadow:none !important; background:transparent; }
.eq-titre input:focus { border-bottom-color:var(--eq-c, #7C3AED); }
.eq-carte { background:#fff; border:1px solid #E2E8F0; border-radius:16px; padding:1.2rem 1.3rem; margin-top:1rem; }
.eq-carte h2 { font-size:.95rem; font-weight:700; margin:0 0 .2rem; }
.eq-carte .eq-aide { font-size:.8rem; color:#64748B; margin-bottom:.9rem; }
.eq-teintes { display:flex; flex-wrap:wrap; gap:.4rem; align-items:center; }
.eq-teinte { width:28px; height:28px; border-radius:50%; border:3px solid #fff; box-shadow:0 0 0 1px #E2E8F0; cursor:pointer; }
.eq-teinte[aria-pressed="true"] { box-shadow:0 0 0 2px #0F172A; }
.eq-nature { display:flex; gap:.75rem; align-items:flex-start; border:2px solid #E2E8F0; border-radius:14px; padding:.8rem .9rem; cursor:pointer; height:100%; transition:border-color .15s, background .15s; }
.eq-nature i { font-size:1.1rem; color:#94A3B8; margin-top:.15rem; width:20px; text-align:center; }
.eq-nature strong { display:block; font-size:.9rem; color:#0F172A; }
.eq-nature small { display:block; font-size:.76rem; color:#64748B; }
.btn-check:checked + .eq-nature { border-color:var(--eq-c, #7C3AED); background:#FAF5FF; }
.btn-check:checked + .eq-nature i { color:var(--eq-c, #7C3AED); }
.btn-check:focus-visible + .eq-nature { outline:3px solid rgba(124,58,237,.35); outline-offset:2px; }
.eq-barre { position:sticky; bottom:0; z-index:5; background:rgba(248,250,252,.92); backdrop-filter:blur(6px); border-top:1px solid #E2E8F0; padding:.75rem 0; margin-top:1rem; display:flex; justify-content:flex-end; gap:.5rem; }
.eq-entete :focus-visible { outline:3px solid rgba(124,58,237,.45); outline-offset:2px; }
@media (max-width: 575.98px) { .eq-corps { flex-direction:column; align-items:flex-start; margin-top:-48px; } .eq-titre { margin-top:0; width:100%; } .eq-avatar { width:92px; height:92px; } .eq-couv { height:150px; } }
</style>
@endpush

@section('content')
<div class="page-intranet eq-form" style="--accent:#7C3AED;">
    <form method="POST" enctype="multipart/form-data" id="eqForm" action="{{ $edition ? route('intranet.annuaire.equipes.update', $equipe) : route('intranet.annuaire.equipes.store') }}">
        @csrf
        @if($edition) @method('PUT') @endif
        <input type="hidden" name="couleur" id="eqCouleur" value="{{ old('couleur', $equipe->couleur_affichage) }}">
        <input type="hidden" name="retirer_avatar" id="eqRetirerAvatar" value="0">
        <input type="hidden" name="retirer_couverture" id="eqRetirerCouv" value="0">
        <input type="file" name="couverture" id="eqFichierCouv" accept="{{ \App\Support\Fichiers::accept('image') }}" hidden>
        <input type="file" name="avatar" id="eqFichierAvatar" accept="{{ \App\Support\Fichiers::accept('image') }}" hidden>

        @if($errors->any())
            <div class="alert alert-danger">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
        @endif

        {{-- En-tête : couverture, image de profil et nom, avec aperçu immédiat --}}
        <div class="eq-entete" id="eqEntete" style="--eq-c: {{ old('couleur', $equipe->couleur_affichage) }};">
            <div class="eq-couv {{ $equipe->couverture ? 'a-image' : '' }}" id="eqCouv" role="button" tabindex="0" aria-label="Choisir l'image de couverture (glisser-déposer possible)">
                @if($equipe->couverture)<img src="{{ $equipe->couvertureUrl() }}" alt="">@endif
                <div class="eq-depot"><i class="fas fa-image"></i><span id="eqCouvTexte">{{ $equipe->couverture ? 'Changer la couverture' : 'Ajouter une image de couverture' }}</span></div>
                <div class="eq-couv-actions">
                    <button type="button" class="btn btn-sm" id="eqCouvRetirer" {{ $equipe->couverture ? '' : 'hidden' }}><i class="fas fa-trash me-1"></i>Retirer</button>
                </div>
            </div>
            <div class="eq-corps">
                <div class="eq-avatar" id="eqAvatar" role="button" tabindex="0" aria-label="Choisir l'image de profil de l'équipe (glisser-déposer possible)">
                    @if($equipe->avatar)<img src="{{ $equipe->avatarUrl() }}" alt="">@else<span id="eqInitiales">{{ $equipe->nom ? $equipe->initiales : '' }}</span>@endif
                    <div class="eq-depot"><i class="fas fa-camera"></i></div>
                </div>
                <div class="eq-titre">
                    <label for="eqNom" class="visually-hidden">Nom de l'équipe</label>
                    <input type="text" name="nom" id="eqNom" class="form-control" maxlength="255" required value="{{ old('nom', $equipe->nom) }}" placeholder="Nom de l'équipe (ex. Comité de direction, Taskforce Guichet unique…)" autofocus>
                    <div class="d-flex flex-wrap gap-2 mt-2" style="font-size:.75rem;">
                        <button type="button" class="btn btn-link btn-sm p-0" id="eqAvatarChoisir"><i class="fas fa-camera me-1"></i>Image de profil</button>
                        <button type="button" class="btn btn-link btn-sm p-0 text-danger" id="eqAvatarRetirer" {{ $equipe->avatar ? '' : 'hidden' }}>Retirer l'image de profil</button>
                    </div>
                </div>
            </div>
        </div>
        <div class="text-muted mt-1" style="font-size:.74rem;">Couverture : format large (ex. 1500 × 400), 8 Mo max · Profil : image carrée, 5 Mo max · JPG, PNG ou WebP.</div>

        {{-- Type d'équipe de travail --}}
        @php $nature = old('nature', $equipe->nature ?: 'perenne'); @endphp
        <div class="eq-carte">
            <h2>Type d'équipe de travail</h2>
            <p class="eq-aide">Les directions, services et cellules de l'organigramme sont déjà des <strong>équipes formelles</strong> (Annuaire → Entités) : inutile de les recréer ici.</p>
            <div class="row g-2" role="radiogroup" aria-label="Type d'équipe">
                @foreach(['perenne' => ['fa-infinity', 'Pérenne', 'Fonctionne dans la durée : comité, commission, communauté de pratique…'],
                          'ponctuelle' => ['fa-hourglass-half', 'Ponctuelle', 'Créée pour une circonstance : projet, événement, mission, taskforce…']] as $val => [$ic, $lib, $aide])
                    <div class="col-md-6">
                        <input type="radio" class="btn-check" name="nature" id="nature_{{ $val }}" value="{{ $val }}" @checked($nature === $val)>
                        <label class="eq-nature" for="nature_{{ $val }}">
                            <i class="fas {{ $ic }}"></i>
                            <span><strong>{{ $lib }}</strong><small>{{ $aide }}</small></span>
                        </label>
                    </div>
                @endforeach
            </div>
            <div class="row g-2 mt-1" id="eqPeriode" @if($nature !== 'ponctuelle') hidden @endif>
                <div class="col-sm-6 col-md-4">
                    <label for="eqDebut" class="form-label mb-1" style="font-size:.82rem;">Début</label>
                    <input type="date" name="date_debut" id="eqDebut" class="form-control" value="{{ old('date_debut', $equipe->date_debut?->toDateString() ?? now()->toDateString()) }}">
                </div>
                <div class="col-sm-6 col-md-4">
                    <label for="eqFin" class="form-label mb-1" style="font-size:.82rem;">Fin prévue <span class="text-muted fw-normal">(facultatif)</span></label>
                    <input type="date" name="date_fin" id="eqFin" class="form-control" value="{{ old('date_fin', $equipe->date_fin?->toDateString()) }}">
                </div>
                <div class="col-md-4 d-flex align-items-end"><div class="text-muted" style="font-size:.76rem;">Une fois la date de fin passée, l'équipe est classée parmi les équipes terminées.</div></div>
            </div>
        </div>

        {{-- Présentation --}}
        <div class="eq-carte">
            <h2>Présentation</h2>
            <p class="eq-aide">À quoi sert cette équipe ? Elle apparaît sur la fiche de l'équipe dans l'annuaire.</p>
            <label for="eqDesc" class="visually-hidden">Description</label>
            <textarea name="description" id="eqDesc" rows="3" maxlength="2000" class="form-control" placeholder="Mission, périmètre, fréquence des réunions…">{{ old('description', $equipe->description) }}</textarea>
            <div class="mt-3">
                <div class="form-label mb-1" style="font-size:.82rem;">Couleur de l'équipe <span class="text-muted fw-normal">(utilisée sans image)</span></div>
                <div class="eq-teintes" role="group" aria-label="Couleur de l'équipe">
                    @foreach(['#7C3AED', '#4F46E5', '#0891B2', '#0D9488', '#059669', '#D97706', '#DC2626', '#DB2777', '#334155'] as $t)
                        <button type="button" class="eq-teinte" style="background:{{ $t }}" data-teinte="{{ $t }}" aria-label="Couleur {{ $t }}" aria-pressed="{{ strtolower(old('couleur', $equipe->couleur_affichage)) === strtolower($t) ? 'true' : 'false' }}"></button>
                    @endforeach
                    <input type="color" class="form-control form-control-color ms-1" id="eqTeinteLibre" value="{{ old('couleur', $equipe->couleur_affichage) }}" title="Autre couleur" aria-label="Autre couleur">
                </div>
            </div>
        </div>

        {{-- Membres --}}
        <div class="eq-carte">
            <h2>Membres</h2>
            <p class="eq-aide">Ajoutez des collaborateurs un par un, une entité entière ou une liste collée. Les <strong>animateurs</strong> pilotent l'équipe.</p>
            @include('intranet.annuaire.equipes._selecteur-membres', ['sid' => 'smEquipe', 'membresInitiaux' => old('membres', $membresInitiaux), 'envoyerVide' => true])
        </div>

        <div class="eq-barre">
            <a href="{{ $edition ? route('intranet.annuaire.equipes.show', $equipe) : route('intranet.annuaire.equipes.index') }}" class="btn btn-light">Annuler</a>
            <button type="submit" class="btn btn-intranet" style="background:linear-gradient(135deg,#7C3AED,#5B21B6);">
                <i class="fas fa-check me-1"></i>{{ $edition ? 'Enregistrer les modifications' : 'Créer l\'équipe' }}
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const $ = id => document.getElementById(id);
    const entete = $('eqEntete'), nom = $('eqNom');

    // Initiales en direct quand il n'y a pas d'image de profil
    function initiales() {
        const el = $('eqInitiales'); if (!el) return;
        const m = nom.value.trim().split(/[\s\-—]+/).filter(Boolean);
        el.textContent = ((m[0] || '').charAt(0) + (m[1] || '').charAt(0)).toUpperCase();
    }
    nom.addEventListener('input', initiales); initiales();

    // Couleur
    function teinte(c) {
        $('eqCouleur').value = c; entete.style.setProperty('--eq-c', c); $('eqTeinteLibre').value = c;
        document.querySelectorAll('.eq-teinte').forEach(b => b.setAttribute('aria-pressed', b.dataset.teinte.toLowerCase() === c.toLowerCase()));
    }
    document.querySelectorAll('.eq-teinte').forEach(b => b.addEventListener('click', () => teinte(b.dataset.teinte)));
    $('eqTeinteLibre').addEventListener('input', function () { teinte(this.value); });

    // Images : clic, clavier, glisser-déposer, aperçu immédiat
    function zoneImage(zone, fichier, retirer, champRetirer, max, apercu, texteRetrait) {
        const ouvrir = () => fichier.click();
        zone.addEventListener('click', e => { if (!e.target.closest('button')) ouvrir(); });
        zone.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); ouvrir(); } });
        ['dragenter', 'dragover'].forEach(t => zone.addEventListener(t, e => { e.preventDefault(); zone.classList.add('survol'); }));
        ['dragleave', 'drop'].forEach(t => zone.addEventListener(t, () => zone.classList.remove('survol')));
        zone.addEventListener('drop', function (e) {
            e.preventDefault(); const f = e.dataTransfer.files[0]; if (!f) return;
            const dt = new DataTransfer(); dt.items.add(f); fichier.files = dt.files; fichier.dispatchEvent(new Event('change'));
        });
        fichier.addEventListener('change', function () {
            const f = this.files[0]; if (!f) return;
            if (!/^image\/(jpeg|png|webp)$/.test(f.type)) { alert('Choisissez une image JPG, PNG ou WebP.'); this.value = ''; return; }
            if (f.size > max * 1024 * 1024) { alert('Image trop lourde : ' + max + ' Mo au maximum.'); this.value = ''; return; }
            apercu(URL.createObjectURL(f)); champRetirer.value = '0'; retirer.hidden = false;
        });
        retirer.addEventListener('click', function (e) {
            e.stopPropagation(); fichier.value = ''; champRetirer.value = '1'; apercu(null); retirer.hidden = true;
        });
    }
    zoneImage($('eqCouv'), $('eqFichierCouv'), $('eqCouvRetirer'), $('eqRetirerCouv'), 8, function (url) {
        const z = $('eqCouv'); z.querySelector('img')?.remove();
        if (url) { const i = document.createElement('img'); i.src = url; i.alt = ''; z.prepend(i); }
        z.classList.toggle('a-image', !!url); $('eqCouvTexte').textContent = url ? 'Changer la couverture' : 'Ajouter une image de couverture';
    });
    zoneImage($('eqAvatar'), $('eqFichierAvatar'), $('eqAvatarRetirer'), $('eqRetirerAvatar'), 5, function (url) {
        const z = $('eqAvatar'); z.querySelector('img')?.remove(); $('eqInitiales')?.remove();
        if (url) { const i = document.createElement('img'); i.src = url; i.alt = ''; z.prepend(i); }
        else { const s = document.createElement('span'); s.id = 'eqInitiales'; z.prepend(s); initiales(); }
    });
    $('eqAvatarChoisir').addEventListener('click', () => $('eqFichierAvatar').click());

    // Période visible pour une équipe ponctuelle
    document.querySelectorAll('input[name="nature"]').forEach(r => r.addEventListener('change', () => {
        $('eqPeriode').hidden = document.querySelector('input[name="nature"]:checked').value !== 'ponctuelle';
    }));
    // La couleur choisie colore aussi les cartes de choix
    document.querySelector('.eq-form').style.setProperty('--eq-c', $('eqCouleur').value);
    document.querySelectorAll('.eq-teinte, #eqTeinteLibre').forEach(el => el.addEventListener(el.type === 'color' ? 'input' : 'click', () => document.querySelector('.eq-form').style.setProperty('--eq-c', $('eqCouleur').value)));

    // Entrée dans la recherche de membres : ne pas envoyer le formulaire
    $('eqForm').addEventListener('keydown', e => { if (e.key === 'Enter' && e.target.matches('.sm-champ, .sm-filtre-entites')) e.preventDefault(); });
})();
</script>
@endpush
