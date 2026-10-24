@extends('layouts.app')
@section('title', 'Pilotage du challenge')
@section('breadcrumb')
<ol class="breadcrumb mb-0"><li class="breadcrumb-item"><a href="{{ route('challenge.index') }}">Les plus actifs</a></li><li class="breadcrumb-item active">Pilotage</li></ol>
@endsection

@section('content')
@include('challenge._nav')
@include('challenge.gestion._nav')

<div class="row g-3 mb-3">
    @foreach($kpi as [$lib, $n, $pct, $cible, $ic])
        <div class="col-6 col-xl-3"><div class="card data-card h-100"><div class="card-body">
            <div class="d-flex justify-content-between"><span class="small text-muted">{{ $lib }}</span><i class="fas {{ $ic }} text-muted"></i></div>
            <div class="fs-3 fw-bold" style="color:#4F46E5;">{{ $pct }} %</div>
            <div class="small">{{ $n }} / {{ $eligibles }} agents</div>
            <div class="ch-jauge my-2"><i style="width:{{ min(100, $pct) }}%"></i></div>
            <div class="small text-muted">Cible : {{ $cible }}</div>
        </div></div></div>
    @endforeach
</div>

<div class="row g-3">
    <div class="col-12 col-xl-7">
        <div class="card data-card mb-3">
            <div class="card-header"><h5 class="mb-0"><i class="fas fa-chart-column me-2 text-muted"></i>Participation par semaine</h5></div>
            <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                <thead><tr class="small text-muted"><th class="ps-3">Semaine</th><th class="text-end">Agents actifs (interne)</th><th class="text-end">Actions</th><th class="text-end pe-3">Ambassadeurs actifs</th></tr></thead>
                <tbody>
                @forelse($parSemaine as $sem => $l)
                    @php $i = $l->firstWhere('parcours', 'interne'); $e = $l->firstWhere('parcours', 'externe'); @endphp
                    <tr><td class="ps-3">{{ \Carbon\Carbon::parse($sem)->translatedFormat('j M') }} <span class="text-muted small">S{{ \Carbon\Carbon::parse($sem)->isoWeek }}</span></td>
                        <td class="text-end">{{ $i->agents ?? 0 }}</td><td class="text-end">{{ ($i->actions ?? 0) + ($e->actions ?? 0) }}</td><td class="text-end pe-3">{{ $e->agents ?? 0 }}</td></tr>
                @empty
                    <tr><td colspan="4" class="ps-3 text-muted small">Aucune action enregistrée pour l'instant.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>

        <div class="card data-card">
            <div class="card-header d-flex align-items-center"><h5 class="mb-0 me-auto"><i class="fas fa-sitemap me-2 text-muted"></i>Mobilisation par service (mois en cours)</h5>
                @if(auth()->user()->can('export:challenge') || auth()->user()->can('validate:challenge'))<a href="{{ route('challenge.gestion.export') }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-file-csv me-1"></i>Exporter le mois</a>@endif</div>
            <div class="table-responsive" style="max-height:420px;"><table class="table table-sm align-middle mb-0">
                <thead><tr class="small text-muted"><th class="ps-3">Entité</th><th class="text-end">Effectif</th><th class="text-end">Participation</th><th class="text-end pe-3">Moyenne</th></tr></thead>
                <tbody>
                @forelse($services as $e)
                    <tr><td class="ps-3">{{ $e['nom'] }}</td><td class="text-end">{{ $e['effectif'] }}</td>
                        <td class="text-end"><span style="color:{{ $e['taux_participation'] >= 60 ? '#059669' : ($e['taux_participation'] >= 30 ? '#D97706' : '#DC2626') }};" class="fw-semibold">{{ $e['taux_participation'] }} %</span></td>
                        <td class="text-end pe-3 ch-pts">{{ $e['moyenne'] }}</td></tr>
                @empty
                    <tr><td colspan="4" class="ps-3 text-muted small">Aucun agent rattaché à une entité.</td></tr>
                @endforelse
                </tbody>
            </table></div>
            <div class="card-footer small text-muted">Les services en rouge sont peu mobilisés : à relancer par les relais de service.</div>
        </div>
    </div>

    <div class="col-12 col-xl-5">
        <div class="card data-card mb-3"><div class="card-body">
            <h6 class="mb-3">À traiter</h6>
            <a href="{{ route('challenge.gestion.declarations') }}" class="d-flex justify-content-between text-decoration-none py-2 border-bottom"><span><i class="fas fa-bullhorn me-2" style="color:#DB2777;"></i>Déclarations ambassadeur</span><span class="badge {{ $enAttente ? 'bg-warning text-dark' : 'bg-light text-muted' }}">{{ $enAttente }}</span></a>
            <a href="{{ route('challenge.gestion.palmares') }}" class="d-flex justify-content-between text-decoration-none py-2 border-bottom"><span><i class="fas fa-scale-balanced me-2 text-muted"></i>Contestations ouvertes</span><span class="badge {{ $contestations ? 'bg-warning text-dark' : 'bg-light text-muted' }}">{{ $contestations }}</span></a>
            <a href="{{ route('intranet.idees.index', ['statut' => 'proposee']) }}" class="d-flex justify-content-between text-decoration-none py-2"><span><i class="fas fa-lightbulb me-2" style="color:#D97706;"></i>Idées déposées depuis le lancement</span><span class="badge bg-light text-muted">{{ $idees->n ?? 0 }} dont {{ $idees->retenues ?? 0 }} retenues</span></a>
        </div></div>

        <div class="card data-card mb-3"><div class="card-body">
            <h6 class="mb-3">Actions de la semaine</h6>
            @foreach($c->bareme as $code => $a)
                <div class="d-flex justify-content-between small py-1 border-bottom"><span><span class="ch-badge-parcours {{ $a['parcours'] === 'externe' ? 'ch-ext' : 'ch-int' }} me-1">{{ $a['parcours'] === 'externe' ? 'Amb.' : 'Int.' }}</span>{{ $a['libelle'] }}</span><b>{{ $parAction[$code] ?? 0 }}</b></div>
            @endforeach
        </div></div>

        <div class="card data-card"><div class="card-body">
            <h6 class="mb-3">Palmarès</h6>
            @foreach($c->mois() as $p)
                @php $pal = $palmares->get($p); @endphp
                <div class="d-flex justify-content-between align-items-center small py-1">
                    <span>{{ \App\Services\Challenge\Palmares::nomMois($p) }}</span>
                    <span class="badge {{ !$pal ? 'bg-light text-muted' : ($pal->statut === 'definitif' ? 'bg-success' : 'bg-warning text-dark') }}">{{ !$pal ? 'Non publié' : ($pal->statut === 'definitif' ? 'Définitif' : 'Provisoire') }}</span>
                </div>
            @endforeach
        </div></div>
    </div>
</div>
@endsection
