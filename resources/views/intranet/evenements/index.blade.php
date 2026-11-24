@extends('layouts.app')

@section('title', 'Événements')

@section('breadcrumb')
<ol class="breadcrumb mb-0" style="font-size:.78rem;">
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Intranet</a></li>
    <li class="breadcrumb-item active">Événements</li>
</ol>
@endsection

@push('styles')
<style>
.evt-badge-suivi { color:#fff; font-size:.68rem; font-weight:700; padding:.15rem .5rem; border-radius:999px; }
.evt-card.annule .evt-title { text-decoration:line-through; opacity:.7; }
</style>
@endpush

@section('content')
<div class="page-intranet">

    <div class="page-header-intranet d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h1 class="page-title">
                <span class="page-title-icon"><i class="fas fa-calendar-check"></i></span>
                Événements
            </h1>
            <p class="page-subtitle">Tous les événements de l'entreprise</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('intranet.calendrier') }}" class="btn btn-light">
                <i class="fas fa-calendar-days me-2"></i> Vue calendrier
            </a>
            @can('create:evenement')
            <a href="{{ route('intranet.evenements.create') }}" class="btn btn-intranet">
                <i class="fas fa-plus me-2"></i> Nouvel événement
            </a>
            @endcan
        </div>
    </div>

    <form method="GET" class="filters-bar mb-4">
        <div class="filters-search">
            <i class="fas fa-magnifying-glass"></i>
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Rechercher un événement…">
        </div>
        <select name="type" class="filters-select" onchange="this.form.submit()">
            <option value="">Tous types</option>
            @foreach($types as $t)
                <option value="{{ $t->id }}" @selected(request('type') == $t->id)>{{ $t->nom }}</option>
            @endforeach
        </select>
        <select name="statut" class="filters-select" onchange="this.form.submit()">
            <option value="">Tous</option>
            <option value="avenir" @selected(request('statut') === 'avenir')>À venir</option>
            <option value="passes" @selected(request('statut') === 'passes')>Passés</option>
            <option value="tenu" @selected(request('statut') === 'tenu')>Ont eu lieu</option>
            <option value="reporte" @selected(request('statut') === 'reporte')>Reportés</option>
            <option value="annule" @selected(request('statut') === 'annule')>Annulés</option>
            @if($aRenseigner)<option value="a_renseigner" @selected(request('statut') === 'a_renseigner')>Mes événements passés à renseigner ({{ $aRenseigner }})</option>@endif
        </select>
        @if(request('q') || request('type') || request('statut'))
        <a href="{{ route('intranet.evenements.index') }}" class="btn-reset">
            <i class="fas fa-xmark"></i> Réinitialiser
        </a>
        @endif
    </form>
    @include('_partials.filtres', ['liste' => 'evenement'])

    @if($aRenseigner && request('statut') !== 'a_renseigner')
        <div class="alert alert-warning d-flex flex-wrap align-items-center gap-2 py-2" style="font-size:.86rem;">
            <i class="fas fa-circle-question"></i>
            <span class="flex-grow-1">{{ $aRenseigner }} de vos événements {{ $aRenseigner > 1 ? 'sont passés' : 'est passé' }} sans que son déroulement soit indiqué (a eu lieu, reporté, annulé).</span>
            <a href="{{ route('intranet.evenements.index', ['statut' => 'a_renseigner']) }}" class="btn btn-sm btn-warning">Les renseigner</a>
        </div>
    @endif

    @if($evenements->count())
    <div class="evenements-grid">
        @foreach($evenements as $ev)
        <article class="evt-card {{ $ev->statut === 'annule' ? 'annule' : '' }}" style="--accent: {{ $ev->couleur_affichee }};">

            {{-- Date à gauche --}}
            <div class="evt-date">
                <div class="evt-date-month">{{ $ev->date_debut->translatedFormat('M') }}</div>
                <div class="evt-date-day">{{ $ev->date_debut->format('d') }}</div>
                <div class="evt-date-year">{{ $ev->date_debut->format('Y') }}</div>
            </div>

            {{-- Corps --}}
            <div class="evt-body">
                <div class="evt-meta-top">
                    @if($ev->type)
                        <span class="evt-type">{{ $ev->type->nom }}</span>
                    @endif
                    @if($ev->statut !== 'prevu')
                        @php [$sl, $sc, $si] = \App\Models\Intranet\Evenement::STATUTS[$ev->statut]; @endphp
                        <span class="evt-badge-suivi" style="background:{{ $sc }};"><i class="fas {{ $si }} me-1"></i>{{ $sl }}</span>
                    @elseif($ev->est_en_cours)
                        <span class="evt-badge-live"><i class="fas fa-circle"></i> En cours</span>
                    @elseif($ev->est_passe)
                        <span class="evt-badge-past">{{ $ev->created_by === auth()->id() ? 'Passé · à renseigner' : 'Passé' }}</span>
                    @endif
                </div>

                <h3 class="evt-title">
                    <a href="{{ route('intranet.evenements.show', $ev) }}">{{ $ev->titre }}</a>
                </h3>

                @if($ev->extrait)
                <p class="evt-extrait">{{ $ev->extrait }}</p>
                @endif

                <div class="evt-info-line">
                    <span><i class="far fa-clock"></i>
                        @if($ev->journee_entiere)
                            Journée entière
                        @else
                            {{ $ev->date_debut->format('H:i') }} – {{ $ev->date_fin->format('H:i') }}
                        @endif
                    </span>
                    @if($ev->lieu)
                        <span><i class="fas fa-location-dot"></i> {{ $ev->lieu }}</span>
                    @endif
                    @if($ev->est_visio)
                        <span class="text-info"><i class="fas fa-video"></i> Visio</span>
                    @endif
                    <span><i class="fas fa-users"></i> {{ $ev->participants_count }} participant{{ $ev->participants_count > 1 ? 's' : '' }}</span>
                </div>
            </div>

            {{-- Action --}}
            <div class="evt-action">
                <a href="{{ route('intranet.evenements.show', $ev) }}" class="evt-action-btn">
                    <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </article>
        @endforeach
    </div>

    <div class="mt-4 d-flex justify-content-center">
        {{ $evenements->links() }}
    </div>

    @else
    <div class="empty-state">
        <div class="empty-state-icon"><i class="fas fa-calendar-check"></i></div>
        <h3>Aucun événement</h3>
        <p>Aucun événement ne correspond à vos critères.</p>
        @can('create:evenement')
        <a href="{{ route('intranet.evenements.create') }}" class="btn btn-intranet">
            <i class="fas fa-plus me-2"></i> Créer le premier événement
        </a>
        @endcan
    </div>
    @endif

</div>
@endsection
