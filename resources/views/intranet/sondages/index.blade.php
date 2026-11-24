@extends('layouts.app')
@section('title', 'Sondages et quiz')
@section('breadcrumb')
<ol class="breadcrumb mb-0"><li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Intranet</a></li><li class="breadcrumb-item">Communication</li><li class="breadcrumb-item active">Sondages et quiz</li></ol>
@endsection
@php use App\Models\Intranet\Sondage; @endphp

@section('content')
<div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div><h1 class="h4 mb-1"><i class="fas fa-square-poll-vertical me-2 text-muted"></i>Sondages et quiz</h1>
        <p class="text-muted mb-0" style="font-size:.85rem;">Donnez votre avis et testez vos connaissances. Chaque participation compte pour le challenge « Les plus actifs ».</p></div>
    @can('create:sondage')
    <div class="d-flex gap-2"><a href="{{ route('intranet.sondages.create') }}" class="btn btn-primary btn-sm"><i class="fas fa-plus me-1"></i>Sondage</a><a href="{{ route('intranet.sondages.create', ['type' => 'quiz']) }}" class="btn btn-outline-primary btn-sm"><i class="fas fa-plus me-1"></i>Quiz</a></div>
    @endcan
</div>

<ul class="nav nav-pills small gap-1 mb-3">
    @foreach(['ouverts' => 'En cours', 'a_repondre' => 'À répondre', 'clos' => 'Clos', 'mes' => 'Créés par moi'] as $k => $lib)
        <li class="nav-item"><a class="nav-link py-1 {{ $filtre === $k ? 'active' : '' }}" href="{{ route('intranet.sondages.index', ['filtre' => $k]) }}">{{ $lib }}</a></li>
    @endforeach
</ul>

@include('_partials.filtres', ['liste' => 'sondage'])
<div class="row g-3">
    @forelse($sondages as $s)
        @php [$lib, $ic, $coul] = Sondage::TYPES[$s->type]; [$etat, $coulEtat] = $s->etat; $repondu = isset($mesReponses[$s->id]); @endphp
        <div class="col-md-6 col-xl-4"><a href="{{ route('intranet.sondages.show', $s) }}" class="card data-card h-100 text-decoration-none text-reset">
            <div class="card-body d-flex flex-column">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span style="width:36px;height:36px;border-radius:10px;display:grid;place-items:center;background:{{ $coul }}1A;color:{{ $coul }};"><i class="fas {{ $ic }}"></i></span>
                    <span class="small fw-semibold" style="color:{{ $coul }};">{{ $lib }}</span>
                    <span class="ms-auto small fw-semibold" style="color:{{ $coulEtat }};">● {{ $etat }}</span>
                </div>
                <h6 class="fw-bold mb-1">{{ $s->titre }}</h6>
                @if($s->description)<p class="small text-muted mb-2">{{ \Illuminate\Support\Str::limit($s->description, 120) }}</p>@endif
                <div class="mt-auto d-flex justify-content-between align-items-center small text-muted">
                    <span><i class="fas fa-users me-1"></i>{{ $s->reponses_count }} participation{{ $s->reponses_count > 1 ? 's' : '' }}</span>
                    @if($repondu)<span class="text-success fw-semibold"><i class="fas fa-check me-1"></i>Répondu</span>
                    @elseif($s->estOuvert())<span class="btn btn-sm btn-primary py-0">Participer</span>@endif
                </div>
                @if($s->ouvert_au && !$s->estClos())<div class="small text-muted mt-1"><i class="far fa-clock me-1"></i>Jusqu'au {{ $s->ouvert_au->translatedFormat('j F à H\hi') }}</div>@endif
            </div>
        </a></div>
    @empty
        <div class="col-12"><div class="card data-card"><div class="card-body text-center text-muted py-5"><i class="fas fa-square-poll-vertical fa-2x mb-2 d-block" style="color:#CBD5E1;"></i>Rien ici pour l'instant.</div></div></div>
    @endforelse
</div>
@endsection
