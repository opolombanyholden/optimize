@extends('layouts.app')
@section('title', 'Paramètres du challenge')
@section('breadcrumb')
<ol class="breadcrumb mb-0"><li class="breadcrumb-item"><a href="{{ route('challenge.index') }}">Les plus actifs</a></li><li class="breadcrumb-item"><a href="{{ route('challenge.gestion.index') }}">Pilotage</a></li><li class="breadcrumb-item active">Paramètres</li></ol>
@endsection

@php
    $conf = config('challenge');
    $debutDefaut = today()->isMonday() ? today() : today()->next(\Carbon\Carbon::MONDAY);
    $v = fn($cle, $defaut) => old($cle, $defaut);
    $bareme = $c?->bareme ?? $conf['bareme'];
    $prix = $c?->prix ?? $conf['prix'];
    $regle = fn($k) => $c ? $c->regle($k) : $conf['regles'][$k];
@endphp

@section('content')
@include('challenge._nav')
@if($c) @include('challenge.gestion._nav') @endif

<form method="POST" action="{{ route('challenge.gestion.parametres.enregistrer') }}">@csrf @method('PUT')
@unless($c)
    <div class="alert alert-info"><i class="fas fa-flag-checkered me-1"></i>Aucun challenge n'existe encore. Les valeurs proposées reprennent le document de cadrage (pilote de {{ $conf['duree_mois'] }} mois, {{ number_format($conf['cagnotte'], 0, ',', ' ') }} FCFA par mois) : ajustez-les puis enregistrez pour lancer le challenge.</div>
@endunless
<div class="row g-3">
    <div class="col-12 col-xl-6">
        <div class="card data-card mb-3"><div class="card-header"><h5 class="mb-0">Identité et durée</h5></div><div class="card-body"><div class="row g-3">
            <div class="col-md-7"><label class="form-label">Nom <span class="text-danger">*</span></label><input name="nom" class="form-control" required maxlength="120" value="{{ $v('nom', $c->nom ?? $conf['nom']) }}"></div>
            <div class="col-md-5"><label class="form-label">Cagnotte mensuelle (FCFA)</label><input type="number" name="cagnotte" class="form-control" min="0" value="{{ $v('cagnotte', $c->cagnotte ?? $conf['cagnotte']) }}"></div>
            <div class="col-12"><label class="form-label">Signature</label><input name="signature" class="form-control" maxlength="160" value="{{ $v('signature', $c->signature ?? $conf['signature']) }}"></div>
            <div class="col-md-4"><label class="form-label">Début <span class="text-danger">*</span></label><input type="date" name="debut" class="form-control" required value="{{ $v('debut', $c?->debut?->toDateString() ?? $debutDefaut->toDateString()) }}"></div>
            <div class="col-md-4"><label class="form-label">Fin <span class="text-danger">*</span></label><input type="date" name="fin" class="form-control" required value="{{ $v('fin', $c?->fin?->toDateString() ?? $debutDefaut->copy()->addMonthsNoOverflow($conf['duree_mois'])->subDay()->toDateString()) }}"></div>
            <div class="col-md-4 d-flex align-items-end"><div class="form-check form-switch mb-2"><input type="hidden" name="actif" value="0"><input class="form-check-input" type="checkbox" name="actif" value="1" id="actif" @checked($v('actif', $c->actif ?? true))><label class="form-check-label" for="actif">Actif</label></div></div>
        </div></div></div>

        <div class="card data-card mb-3"><div class="card-header"><h5 class="mb-0">Règles</h5></div><div class="card-body"><div class="row g-3">
            <div class="col-md-6"><label class="form-label">Plafond interne / semaine</label><input type="number" name="plafond_interne" class="form-control" min="0" value="{{ $v('plafond_interne', $c ? $c->plafond('interne') : $conf['parcours']['interne']['plafond']) }}"></div>
            <div class="col-md-6"><label class="form-label">Plafond ambassadeur / semaine</label><input type="number" name="plafond_externe" class="form-control" min="0" value="{{ $v('plafond_externe', $c ? $c->plafond('externe') : $conf['parcours']['externe']['plafond']) }}"></div>
            <div class="col-md-6"><label class="form-label">Pages pour une « connexion active »</label><input type="number" name="pages_consultation_utile" class="form-control" min="1" value="{{ $v('pages_consultation_utile', $regle('pages_consultation_utile')) }}"></div>
            <div class="col-md-6"><label class="form-label">Délai de contestation (jours ouvrés)</label><input type="number" name="contestation_jours_ouvres" class="form-control" min="0" value="{{ $v('contestation_jours_ouvres', $regle('contestation_jours_ouvres')) }}"></div>
            <div class="col-md-6"><label class="form-label">Tirage : points internes minimum</label><input type="number" name="tirage_points_internes" class="form-control" min="0" value="{{ $v('tirage_points_internes', $regle('tirage_points_internes')) }}"></div>
            <div class="col-md-6"><label class="form-label">… atteints sur au moins (semaines)</label><input type="number" name="tirage_semaines" class="form-control" min="1" max="5" value="{{ $v('tirage_semaines', $regle('tirage_semaines')) }}"></div>
            <div class="col-12"><label class="form-label">Dispositions particulières du règlement</label><textarea name="reglement" class="form-control" rows="5" maxlength="50000" placeholder="Modalités de remise des lots, composition de la commission, conservation des données…">{{ $v('reglement', $c->reglement ?? '') }}</textarea></div>
        </div></div></div>
    </div>

    <div class="col-12 col-xl-6">
        <div class="card data-card mb-3"><div class="card-header"><h5 class="mb-0">Barème</h5></div>
            <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                <thead><tr class="small text-muted"><th class="ps-3">Action</th><th style="width:110px;">Points</th><th style="width:120px;" class="pe-3">Plafond / sem.</th></tr></thead>
                <tbody>
                @foreach($bareme as $code => $a)
                    <tr><td class="ps-3 small"><span class="ch-badge-parcours {{ $a['parcours'] === 'externe' ? 'ch-ext' : 'ch-int' }} me-1">{{ $a['parcours'] === 'externe' ? 'Amb.' : 'Int.' }}</span>{{ $a['libelle'] }}</td>
                        <td><input type="number" name="bareme[{{ $code }}][points]" class="form-control form-control-sm" min="0" max="100" value="{{ old("bareme.$code.points", $a['points']) }}"></td>
                        <td class="pe-3"><input type="number" name="bareme[{{ $code }}][plafond]" class="form-control form-control-sm" min="0" max="500" value="{{ old("bareme.$code.plafond", $a['plafond']) }}"></td></tr>
                @endforeach
                </tbody>
            </table></div>
        </div>
        <div class="card data-card mb-3"><div class="card-header"><h5 class="mb-0">Prix mensuels (FCFA)</h5></div>
            <div class="table-responsive"><table class="table table-sm align-middle mb-0"><tbody>
                @foreach($prix as $p)
                    <tr><td class="ps-3 small">{{ $p['libelle'] }}</td><td class="pe-3" style="width:150px;"><input type="number" name="prix[{{ $p['code'] }}][montant]" class="form-control form-control-sm" min="0" value="{{ old("prix.{$p['code']}.montant", $p['montant']) }}"></td></tr>
                @endforeach
            </tbody></table></div>
            <div class="card-footer small text-muted">Ordre d'attribution : de haut en bas. Une seule dotation par agent et par mois.</div>
        </div>
    </div>
</div>
<div class="d-flex justify-content-end"><button class="btn btn-primary"><i class="fas fa-save me-1"></i>{{ $c ? 'Enregistrer' : 'Lancer le challenge' }}</button></div>
</form>
@endsection
