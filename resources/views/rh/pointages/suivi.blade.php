@extends('layouts.app')
@section('title', 'Présences du '.$date->format('d/m/Y'))
@section('breadcrumb')
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Accueil</a></li>
        <li class="breadcrumb-item">RH</li>
        <li class="breadcrumb-item"><a href="{{ route('rh.pointages.index') }}">Pointages</a></li>
        <li class="breadcrumb-item active">Présences du jour</li>
    </ol>
@endsection
@php
    $passe = $date->toDateString() < $aujourdhui;
    $etats = ['present' => [$passe ? 'Sans départ' : 'Présents', $passe ? 'Départ non pointé' : 'Présent', 'success', 'fa-user-check'], 'parti' => ['Partis', 'Parti', 'primary', 'fa-person-walking-arrow-right'],
        'justifie' => ['Absences validées', 'Absence validée', 'info', 'fa-calendar-check'], 'absent' => ['Non pointés', 'Non pointé', 'secondary', 'fa-user-xmark'], 'a_valider' => ['À valider', 'À valider', 'warning', 'fa-hourglass-half']];
    $lien = fn(array $q) => route('rh.pointages.suivi', array_filter(array_merge(request()->only('date', 'etat', 'point', 'entite'), $q), fn($v) => $v !== null && $v !== ''));
@endphp
@section('content')
<div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h3 mb-1"><i class="fas fa-user-clock me-2 text-muted"></i>Présences du jour</h1>
        <p class="text-muted mb-0">{{ ucfirst($date->translatedFormat('l j F Y')) }}</p>
    </div>
    <div class="btn-group">
        <a class="btn btn-outline-secondary" href="{{ $lien(['date' => $date->copy()->subDay()->toDateString()]) }}" aria-label="Jour précédent"><i class="fas fa-chevron-left"></i></a>
        <a class="btn btn-outline-secondary" href="{{ $lien(['date' => null]) }}">Aujourd'hui</a>
        @if($passe)<a class="btn btn-outline-secondary" href="{{ $lien(['date' => $date->copy()->addDay()->toDateString()]) }}" aria-label="Jour suivant"><i class="fas fa-chevron-right"></i></a>@endif
    </div>
</div>

<div class="row g-2 mb-3">
    @foreach($etats as $cle => [$pluriel, $un, $couleur, $icone])
    <div class="col-6 col-md">
        <a href="{{ $lien(['etat' => request('etat') === $cle ? null : $cle]) }}" class="card data-card text-decoration-none h-100 {{ request('etat') === $cle ? 'border-primary border-2' : '' }}">
            <div class="card-body py-3"><div class="h3 mb-0 text-body">{{ $chiffres[$cle] ?? 0 }}</div><div class="small text-muted"><i class="fas {{ $icone }} text-{{ $couleur }} me-1"></i>{{ $pluriel }}</div></div>
        </a>
    </div>
    @endforeach
</div>

<form method="GET" class="card data-card mb-3"><div class="card-body row g-2 align-items-end">
    <div class="col-6 col-md-3"><label class="form-label" for="fDate">Date</label><input type="date" class="form-control" id="fDate" name="date" max="{{ $aujourdhui }}" value="{{ $date->toDateString() }}"></div>
    <div class="col-6 col-md-3"><label class="form-label" for="fEntite">Entité</label><select class="form-select" id="fEntite" name="entite"><option value="">Toutes</option>@foreach($entites as $o)<option value="{{ $o->id }}" @selected(request('entite') == $o->id)>{{ $o->label }}</option>@endforeach</select></div>
    <div class="col-6 col-md-3"><label class="form-label" for="fPoint">Lieu</label><select class="form-select" id="fPoint" name="point"><option value="">Tous</option>@foreach($points as $o)<option value="{{ $o->id }}" @selected(request('point') == $o->id)>{{ $o->nom }}</option>@endforeach</select></div>
    @if(request('etat'))<input type="hidden" name="etat" value="{{ request('etat') }}">@endif
    <div class="col-6 col-md-3 d-flex gap-2"><button class="btn btn-outline-primary flex-fill"><i class="fas fa-filter me-1"></i>Filtrer</button><a class="btn btn-light" href="{{ route('rh.pointages.suivi') }}">Effacer</a></div>
</div></form>

<div class="card data-card"><div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead><tr><th>Agent</th><th>Matricule</th><th>État</th><th>Arrivée</th><th>Lieu d'arrivée</th><th>Départ</th><th>Lieu de départ</th><th class="text-end">Heures</th></tr></thead>
        <tbody>
        @forelse($lignes as $l)
            <tr>
                <td>@if($l->p)<a href="{{ route('rh.pointages.show', $l->p) }}" class="fw-semibold text-decoration-none">{{ $l->e->noms }} {{ $l->e->prenoms }}</a>@else<span class="fw-semibold">{{ $l->e->noms }} {{ $l->e->prenoms }}</span>@endif
                    @if($l->e->poste)<div class="small text-muted">{{ $l->e->poste }}</div>@endif</td>
                <td>{{ $l->e->matricule ?? '—' }}</td>
                <td><span class="badge bg-{{ $etats[$l->etat][2] }}">{{ $etats[$l->etat][1] }}</span> @if($l->a_valider)<span class="badge bg-warning text-dark">À valider</span>@endif</td>
                <td>{{ $l->p?->heure_entree ? substr($l->p->heure_entree, 0, 5) : '—' }}</td>
                <td class="small">{{ $l->p?->lieu('entree') ?? ($l->p ? $l->p->mode_libelle : '—') }}</td>
                <td>{{ $l->p?->heure_sortie ? substr($l->p->heure_sortie, 0, 5) : '—' }}</td>
                <td class="small">{{ $l->p?->lieu('sortie') ?? '—' }}</td>
                <td class="text-end">{{ $l->p && $l->p->total > 0 ? number_format($l->p->total, 2, ',', ' ') : '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="8" class="text-center text-muted py-4">Aucun agent ne correspond à ces filtres.</td></tr>
        @endforelse
        </tbody>
    </table>
</div></div>
@endsection
