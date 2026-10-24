@extends('layouts.app')
@section('title', 'Règlement du challenge')

@section('breadcrumb')
<ol class="breadcrumb mb-0"><li class="breadcrumb-item">Réseau social</li><li class="breadcrumb-item"><a href="{{ route('challenge.index') }}">Les plus actifs</a></li><li class="breadcrumb-item active">Règlement</li></ol>
@endsection

@php use App\Models\Challenge\Challenge; @endphp

@section('content')
@include('challenge._nav')

<div class="row g-3">
    <div class="col-12 col-xl-7">
        <div class="card data-card mb-3"><div class="card-body">
            <h5 class="mb-1">{{ $c->nom }}</h5>
            @if($c->signature)<p class="text-muted fst-italic mb-3">« {{ $c->signature }} »</p>@endif
            <p class="mb-2">Du <b>{{ $c->debut->translatedFormat('j F Y') }}</b> au <b>{{ $c->fin->translatedFormat('j F Y') }}</b>. Le challenge distingue chaque mois les collaborateurs qui font vivre la plateforme et, sur une base volontaire, ceux qui contribuent au rayonnement de l'Agence sur les réseaux sociaux.</p>
            <p class="mb-0">Score hebdomadaire plafonné à <b>{{ $c->plafond('interne') + $c->plafond('externe') }} points</b> : {{ $c->plafond('interne') }} pour le parcours « {{ Challenge::libelleParcours('interne') }} » et {{ $c->plafond('externe') }} pour le parcours « {{ Challenge::libelleParcours('externe') }} ». Le score du mois additionne les semaines du mois (une semaine compte dans le mois de son jeudi).</p>
        </div></div>

        @foreach(['interne' => 'Comptés automatiquement par la plateforme.', 'externe' => 'Facultatif. Déclarés par l\'agent avec un lien ou une capture, vérifiés par la commission avant attribution.'] as $parcours => $note)
        <div class="card data-card mb-3">
            <div class="card-header"><h5 class="mb-0"><span class="ch-badge-parcours {{ $parcours === 'externe' ? 'ch-ext' : 'ch-int' }} me-2">{{ $c->plafond($parcours) }} pts max. / semaine</span>{{ Challenge::libelleParcours($parcours) }}</h5></div>
            <div class="card-body pb-0"><p class="small text-muted mb-2">{{ $note }}</p></div>
            <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                <thead><tr class="small text-muted"><th class="ps-3">Action</th><th class="text-end">Barème</th><th class="text-end pe-3">Plafond / semaine</th></tr></thead>
                <tbody>
                @foreach($c->actionsDuParcours($parcours) as $a)
                    <tr><td class="ps-3">{{ $a['libelle'] }}</td><td class="text-end text-nowrap">{{ $a['points'] }} pt{{ $a['points'] > 1 ? 's' : '' }} / {{ ($a['unite'] ?? '') === 'jour' ? 'jour' : 'action' }}</td><td class="text-end pe-3 fw-semibold">{{ $a['plafond'] }}</td></tr>
                @endforeach
                </tbody>
            </table></div>
        </div>
        @endforeach

        <div class="card data-card mb-3"><div class="card-body small">
            <h6>Contrôle des points</h6>
            <ul class="mb-3">
                <li>Une action n'est comptée qu'une fois ; les rafraîchissements et répétitions sans valeur sont exclus.</li>
                <li>Une journée compte comme « connexion active » à partir de {{ $c->regle('pages_consultation_utile') }} pages consultées.</li>
                <li>Les idées sont comptées quand un responsable désigné les retient ; les actions ambassadeur après vérification de la commission.</li>
                <li>Toute correction de score est motivée et visible dans l'historique de l'agent.</li>
                <li>Le palmarès est d'abord provisoire : il peut être contesté pendant {{ $c->regle('contestation_jours_ouvres') }} jours ouvrés depuis la page « Les plus actifs ».</li>
            </ul>
            <h6>Volet ambassadeur</h6>
            <p class="mb-3">La participation est volontaire et sans incidence sur l'évaluation professionnelle, la carrière ou l'accès à la plateforme. Les contributions doivent être authentiques, faites depuis ses propres comptes, sans masquer son lien avec l'Agence, sans faux compte, sans avis artificiel ni information confidentielle, et sans pression sur les collègues. Aucun mot de passe de compte personnel n'est demandé.</p>
            <h6>Données personnelles</h6>
            <p class="mb-0">Seules les actions faites dans la plateforme et les déclarations des agents sont utilisées. Les classements affichent le nom des participants. Le détail des points n'est visible que par l'agent et par la commission de validation.</p>
        </div></div>

        @if($c->reglement)
        <div class="card data-card"><div class="card-body"><h6>Dispositions particulières</h6>{!! nl2br(e($c->reglement)) !!}</div></div>
        @endif
    </div>

    <div class="col-12 col-xl-5">
        <div class="card data-card mb-3">
            <div class="card-header"><h5 class="mb-0"><i class="fas fa-gift me-2" style="color:#D97706;"></i>Récompenses mensuelles</h5></div>
            <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                <tbody>
                @foreach($c->prix as $p)
                    <tr><td class="ps-3">{{ $p['libelle'] }}</td><td class="text-end pe-3 fw-semibold text-nowrap">{{ number_format($p['montant'], 0, ',', ' ') }} FCFA</td></tr>
                @endforeach
                <tr class="table-light"><td class="ps-3 fw-bold">Total mensuel</td><td class="text-end pe-3 fw-bold text-nowrap">{{ number_format(collect($c->prix)->sum('montant'), 0, ',', ' ') }} FCFA</td></tr>
                </tbody>
            </table></div>
            <div class="card-body small text-muted">
                <p class="mb-2">Une seule dotation par agent et par mois : un agent qui remporte plusieurs prix reçoit le plus élevé, l'autre revient au suivant éligible.</p>
                <p class="mb-2">Les prix « progression » récompensent la plus forte hausse du taux de réalisation entre la première et la dernière semaine du mois.</p>
                <p class="mb-0">Tirage au sort parmi les agents ayant obtenu au moins {{ $c->regle('tirage_points_internes') }} points internes sur au moins {{ $c->regle('tirage_semaines') }} semaines du mois.</p>
            </div>
        </div>
    </div>
</div>
@endsection
