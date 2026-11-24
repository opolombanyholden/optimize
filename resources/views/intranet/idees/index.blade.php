@extends('layouts.app')
@section('title', 'Boîte à idées')
@section('breadcrumb')
<ol class="breadcrumb mb-0"><li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Intranet</a></li><li class="breadcrumb-item">Communication</li><li class="breadcrumb-item active">Boîte à idées</li></ol>
@endsection
@php use App\Models\Intranet\Idee; @endphp

@section('content')
<div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div><h1 class="h4 mb-1"><i class="fas fa-lightbulb me-2" style="color:#D97706;"></i>Boîte à idées</h1>
        <p class="text-muted mb-0" style="font-size:.85rem;">Proposez une amélioration, soutenez celles de vos collègues. Une idée retenue rapporte des points au challenge « Les plus actifs ».</p></div>
    @can('create:idee')<a href="{{ route('intranet.idees.create') }}" class="btn btn-primary btn-sm"><i class="fas fa-plus me-1"></i>Proposer une idée</a>@endcan
</div>

<div class="d-flex flex-wrap gap-2 mb-3 align-items-center">
    <a href="{{ route('intranet.idees.index', ['tri' => $tri]) }}" class="btn btn-sm {{ !$statut && !request('mes') ? 'btn-dark' : 'btn-outline-secondary' }}">Toutes</a>
    @foreach(Idee::STATUTS as $k => [$lib, $coul, $ic])
        <a href="{{ route('intranet.idees.index', ['statut' => $k, 'tri' => $tri]) }}" class="btn btn-sm {{ $statut === $k ? 'btn-dark' : 'btn-outline-secondary' }}"><i class="fas {{ $ic }} me-1" style="color:{{ $statut === $k ? '#fff' : $coul }};"></i>{{ $lib }} <span class="badge bg-light text-dark">{{ $compteurs[$k] ?? 0 }}</span></a>
    @endforeach
    <a href="{{ route('intranet.idees.index', ['mes' => 1]) }}" class="btn btn-sm {{ request('mes') ? 'btn-dark' : 'btn-outline-secondary' }}">Mes idées</a>
    <div class="ms-auto small"><a href="{{ request()->fullUrlWithQuery(['tri' => 'recentes']) }}" class="{{ $tri === 'recentes' ? 'fw-bold' : 'text-muted' }}">Récentes</a> · <a href="{{ request()->fullUrlWithQuery(['tri' => 'soutiens']) }}" class="{{ $tri === 'soutiens' ? 'fw-bold' : 'text-muted' }}">Plus soutenues</a></div>
</div>

@include('_partials.filtres', ['liste' => 'idee'])
<div class="d-grid gap-2">
    @forelse($idees as $i)
        @php [$lib, $coul, $ic] = $i->statut_info; $soutenue = isset($soutenues[$i->id]); @endphp
        <div class="card data-card"><div class="card-body d-flex gap-3">
            <form method="POST" action="{{ route('intranet.idees.soutenir', $i) }}" class="text-center" style="width:64px;flex-shrink:0;">@csrf
                <button class="btn btn-sm w-100 {{ $soutenue ? 'btn-warning' : 'btn-outline-warning' }}" @disabled((int) $i->created_by === auth()->id()) title="{{ (int) $i->created_by === auth()->id() ? 'Votre idée' : ($soutenue ? 'Retirer mon soutien' : 'Soutenir cette idée') }}"><i class="fas fa-thumbs-up"></i></button>
                <div class="fw-bold mt-1">{{ $i->likes_count }}</div><div class="text-muted" style="font-size:.65rem;">soutien{{ $i->likes_count > 1 ? 's' : '' }}</div>
            </form>
            <div class="flex-grow-1 min-w-0">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1"><a href="{{ route('intranet.idees.show', $i) }}" class="fw-bold text-decoration-none text-dark">{{ $i->titre }}</a>
                    <span class="small fw-semibold" style="color:{{ $coul }};"><i class="fas {{ $ic }} me-1"></i>{{ $lib }}</span>
                    @if($i->categorie)<span class="badge bg-light text-muted">{{ Idee::CATEGORIES[$i->categorie] ?? $i->categorie }}</span>@endif</div>
                <p class="small text-muted mb-1">{{ \Illuminate\Support\Str::limit($i->description, 220) }}</p>
                <div class="small text-muted">{{ trim(($i->auteur->prenoms ?? '').' '.($i->auteur->name ?? '')) }} · {{ $i->created_at->diffForHumans() }} · <i class="far fa-comment me-1"></i>{{ $i->commentaires_count }}</div>
            </div>
        </div></div>
    @empty
        <div class="card data-card"><div class="card-body text-center text-muted py-5"><i class="fas fa-lightbulb fa-2x mb-2 d-block" style="color:#FDE68A;"></i>Aucune idée ici pour l'instant. Lancez-vous !</div></div>
    @endforelse
</div>
<div class="mt-3">{{ $idees->links() }}</div>
@endsection
