@extends('layouts.app')

@php $titre = $liste->exists ? ($lectureSeule ? $liste->nom : 'Modifier la liste') : 'Nouvelle liste de diffusion'; @endphp
@section('title', $titre.' — Mails')

@section('breadcrumb')
<ol class="breadcrumb mb-0">
    <li class="breadcrumb-item"><a href="{{ route('intranet.mails.index') }}">Mails professionnels</a></li>
    <li class="breadcrumb-item"><a href="{{ route('intranet.mails.listes.index') }}">Listes de diffusion</a></li>
    <li class="breadcrumb-item active">{{ $titre }}</li>
</ol>
@endsection

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet" integrity="sha384-piG3EtH1fBnPi68q4spy+Qgpb0dHK1D1dwk0GaHwFkvmUxYi526bBlk3xJcjEBsD" crossorigin="anonymous">
<style>
.ts-dropdown { z-index:10060; }
.ts-dropdown .ld-info { font-size:.72rem; color:#94A3B8; }
.ld-type { display:inline-block; font-size:.6rem; font-weight:700; text-transform:uppercase; letter-spacing:.04em; padding:.05rem .35rem; border-radius:4px; margin-left:.35rem; }
.ld-type-collaborateur { background:#ECFDF5; color:#047857; }
.ld-type-contact, .ld-type-organisation { background:#EEF2FF; color:#4338CA; }
.ld-type-externe { background:#F1F5F9; color:#475569; }
.ld-type-entite { background:#FFF7ED; color:#C2410C; }
.ld-type-equipe { background:#FDF2F8; color:#BE185D; }
.ld-membre-liste { max-height:420px; overflow:auto; }
</style>
@endpush

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0"><i class="fas fa-people-group me-2 text-primary"></i>{{ $titre }}</h1>
    <a href="{{ route('intranet.mails.listes.index') }}" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Listes</a>
</div>

@if($lectureSeule)
    <div class="card"><div class="card-body">
        <p class="text-muted" style="font-size:.85rem;">Liste de {{ trim($liste->proprietaire?->prenoms.' '.$liste->proprietaire?->name) }} — vous pouvez y écrire, seul son propriétaire peut la modifier.</p>
        @if($liste->description)<p>{{ $liste->description }}</p>@endif
        <a href="{{ route('intranet.mails.create', ['a' => 'liste:'.$liste->id]) }}" class="btn btn-primary mb-3"><i class="fas fa-paper-plane me-1"></i>Écrire à cette liste</a>
        <h2 class="h6">{{ $membres->count() }} membre(s)</h2>
        <ul class="list-group list-group-flush ld-membre-liste">
            @foreach($membres as $m)
                <li class="list-group-item px-0" style="font-size:.85rem;"><strong>{{ $m['nom'] }}</strong> <span class="text-muted">· {{ $m['email'] }}</span><span class="ld-type ld-type-{{ $m['type'] }}">{{ $m['info'] }}</span></li>
            @endforeach
        </ul>
    </div></div>
@else
<form method="POST" action="{{ $liste->exists ? route('intranet.mails.listes.update', $liste) : route('intranet.mails.listes.store') }}" class="card">
    @csrf
    @if($liste->exists) @method('PUT') @endif
    <div class="card-body">
        @if($errors->any())
            <div class="alert alert-danger py-2" style="font-size:.85rem;">{{ $errors->first() }}</div>
        @endif
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="ldNom">Nom <span class="text-danger">*</span></label>
                <input type="text" name="nom" id="ldNom" class="form-control" maxlength="150" required value="{{ old('nom', $liste->nom) }}" placeholder="Ex. Comité de direction, Partenaires bancaires…">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="ldDescription">Description</label>
                <input type="text" name="description" id="ldDescription" class="form-control" maxlength="500" value="{{ old('description', $liste->description) }}">
            </div>
            <div class="col-12">
                <label class="form-label" for="ldMembres">Membres</label>
                <input type="text" name="membres" id="ldMembres" autocomplete="off" value="{{ old('membres', $membres->pluck('valeur')->implode(',')) }}">
                <div class="form-text">Recherchez un collaborateur ou un contact CRM, ou tapez une adresse email. Vous pouvez coller plusieurs adresses séparées par des virgules. {{ \App\Http\Controllers\Intranet\MailListeController::MAX_MEMBRES }} membres au maximum.</div>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="ldVisibilite">Qui peut écrire à cette liste ?</label>
                <select name="visibilite" id="ldVisibilite" class="form-select">
                    @foreach(\App\Models\Intranet\MailListe::VISIBILITES as $v => $libelle)
                        <option value="{{ $v }}" @selected(old('visibilite', $liste->visibilite) === $v)>{{ $libelle }}</option>
                    @endforeach
                </select>
                <div class="form-text">Seul vous (et les administrateurs) pouvez modifier la liste.</div>
            </div>
            <div class="col-md-6" id="ldPartageZone">
                <label class="form-label" for="ldPartages">Partagée avec</label>
                <select name="partages[]" id="ldPartages" multiple autocomplete="off"></select>
                <div class="form-text">Des collaborateurs, des entités ou des équipes : leurs membres pourront écrire à la liste.</div>
            </div>
        </div>
    </div>
    <div class="card-footer d-flex justify-content-end gap-2">
        <a href="{{ route('intranet.mails.listes.index') }}" class="btn btn-outline-secondary">Annuler</a>
        <button class="btn btn-primary"><i class="fas fa-save me-1"></i>{{ $liste->exists ? 'Enregistrer' : 'Créer la liste' }}</button>
    </div>
</form>
@endif
@endsection

@unless($lectureSeule)
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js" integrity="sha384-cnROoUgVILyibe3J0zhzWoJ9p2WmdnK7j/BOTSWqVDbC1pVw2d+i6Q/1ESKJKCYf" crossorigin="anonymous"></script>
<script>
(function () {
    const URL_DEST = @json(route('intranet.mails.destinataires'));
    const LIBELLES = { collaborateur: 'Collaborateur', contact: 'CRM', organisation: 'Organisation', externe: 'Adresse libre', entite: 'Entité', equipe: 'Équipe', liste: 'Liste', crm: 'Groupe CRM', crmorg: 'Organisation CRM' };
    const URL_DEV = @json(route('intranet.mails.developper'));
    const estGroupe = v => /^((liste|entite|equipe|crm|crmorg|secteur):\d+|crmcat:[a-z_]+)$/.test(v);
    const estEmail = v => /<?[^\s<>@,;]+@[^\s<>@,;]+\.[^\s<>@,;]+>?\s*$/.test(v);
    const option = (d, esc) => '<div><div>' + esc(d.nom || d.valeur) + (d.type ? '<span class="ld-type ld-type-' + esc(d.type) + '">' + esc(LIBELLES[d.type] || '') + '</span>' : '') + '</div><div class="ld-info">' + esc(d.email || '') + (d.info ? (d.email ? ' · ' : '') + esc(d.info) : '') + '</div></div>';

    // Membres : collaborateurs + contacts CRM + adresses libres
    new TomSelect('#ldMembres', {
        delimiter: ',', persist: false, create: true, createOnBlur: true, maxOptions: 30, maxItems: {{ \App\Http\Controllers\Intranet\MailListeController::MAX_MEMBRES }},
        valueField: 'valeur', labelField: 'valeur', searchField: ['nom', 'email', 'valeur', 'info'],
        options: @json($membres), plugins: ['remove_button'], dropdownParent: 'body', loadThrottle: 250,
        createFilter: v => estEmail(v), shouldLoad: q => q.length >= 2,
            // Efface la recherche après chaque choix (sinon la saisie suivante s'y ajoute)
            onItemAdd: function (valeur) {
                this.setTextboxValue(''); this.refreshOptions(false);
                // Groupe choisi : remplacé par ses membres, un par un
                if (!estGroupe(valeur)) return;
                const ts = this;
                ts.removeItem(valeur, true);
                fetch(URL_DEV + '?jeton=' + encodeURIComponent(valeur), { headers: { 'Accept': 'application/json' } })
                    .then(r => r.ok ? r.json() : []).then(function (membres) {
                        membres.forEach(m => { ts.addOption(m); ts.addItem(m.valeur, true); });
                        ts.refreshItems();
                    }).catch(() => {});
            },
        load: function (q, cb) {
            Promise.all(['collaborateurs', 'crm', 'groupes'].map(s => fetch(URL_DEST + '?source=' + s + '&q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } }).then(r => r.ok ? r.json() : []).catch(() => [])))
                .then(r => cb(r.flat().filter(e => e.email || estGroupe(e.valeur)))).catch(() => cb());
        },
        render: {
            option: option,
            item: (d, esc) => '<div title="' + esc(d.email || d.valeur) + '">' + esc(d.nom || d.valeur) + '</div>',
            option_create: (d, esc) => '<div class="create">Ajouter <strong>' + esc(d.input) + '</strong></div>',
            no_results: () => '<div class="no-results">Tapez une adresse email complète</div>',
        },
    });

    // Partage : collaborateurs, entités, équipes
    const partage = new TomSelect('#ldPartages', {
        valueField: 'valeur', labelField: 'nom', searchField: ['nom', 'info'], plugins: ['remove_button'], dropdownParent: 'body', maxOptions: 50,
        options: @json($ciblesPartage), items: @json(old('partages', $partages)),
        render: { option: option, item: (d, esc) => '<div>' + esc(d.nom) + '<span class="ld-type ld-type-' + esc(d.type) + '">' + esc(LIBELLES[d.type] || '') + '</span></div>' },
    });
    const vis = document.getElementById('ldVisibilite');
    const majPartage = () => document.getElementById('ldPartageZone').classList.toggle('d-none', vis.value !== 'partagee');
    vis.addEventListener('change', majPartage); majPartage();
})();
</script>
@endpush
@endunless
