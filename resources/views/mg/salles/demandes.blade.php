@extends('layouts.app')
@section('title', 'Demandes de salles')

@section('breadcrumb')
<ol class="breadcrumb mb-0"><li class="breadcrumb-item">Moyens généraux</li><li class="breadcrumb-item"><a href="{{ route('mg.salles.index') }}">Salles de réunion</a></li><li class="breadcrumb-item active">Demandes</li></ol>
@endsection

@php $S = \App\Models\ReservationSalle::STATUTS; @endphp

@section('content')
<div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h4 mb-1"><i class="fas fa-clipboard-check me-2 text-muted"></i>Demandes d'occupation des salles</h1>
        <p class="text-muted mb-0" style="font-size:.85rem;">Une demande en attente bloque provisoirement le créneau. Validez-la ou refusez-la (motif transmis au demandeur).</p>
    </div>
    <a href="{{ route('mg.salles.index') }}" class="btn btn-outline-secondary"><i class="fas fa-door-open me-1"></i>Salles</a>
</div>

<ul class="nav nav-pills mb-3 gap-1">
    @foreach($S as $k => [$lib, $coul, $ic])
        <li class="nav-item"><a class="nav-link {{ $statut === $k ? 'active' : '' }}" href="{{ route('mg.reservations-salles.index', ['statut' => $k]) }}"><i class="fas {{ $ic }} me-1"></i>{{ $lib }} <span class="badge bg-light text-dark ms-1">{{ $compteurs[$k] ?? 0 }}</span></a></li>
    @endforeach
    <li class="nav-item"><a class="nav-link {{ $statut === null ? 'active' : '' }}" href="{{ route('mg.reservations-salles.index', ['statut' => '']) }}">Toutes</a></li>
</ul>

<div class="card data-card mb-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size:.85rem;">
            <thead style="background:#F8FAFC;"><tr><th class="ps-3">Salle</th><th>Créneau</th><th>Objet</th><th>Demandeur</th><th>Statut</th><th class="text-end pe-3">Décision</th></tr></thead>
            <tbody>
            @forelse($demandes as $r)
                <tr>
                    <td class="ps-3"><strong>{{ $r->salle?->nom }}</strong>@if($r->salle?->capacite)<div class="small text-muted">{{ $r->salle->capacite }} places</div>@endif</td>
                    <td>{{ $r->creneau }}</td>
                    <td>{{ $r->objet }}
                        @if($r->nb_participants)<div class="small text-muted"><i class="fas fa-users me-1"></i>{{ $r->nb_participants }} personnes</div>@endif
                        @if($r->besoins)<div class="small text-muted"><i class="fas fa-clipboard-list me-1"></i>{{ $r->besoins }}</div>@endif
                        @if($r->evenement)<div class="small"><a href="{{ route('intranet.evenements.show', $r->evenement) }}"><i class="fas fa-calendar-check me-1"></i>{{ $r->evenement->titre }}</a></div>@endif</td>
                    <td>{{ trim(($r->demandeur->prenoms ?? '').' '.($r->demandeur->name ?? '')) }}@if($r->demandeur?->poste)<div class="small text-muted">{{ $r->demandeur->poste }}</div>@endif</td>
                    <td><span class="badge" style="background:{{ $r->statut_couleur }}1A;color:{{ $r->statut_couleur }};"><i class="fas {{ $r->statut_icone }} me-1"></i>{{ $r->statut_libelle }}</span>
                        @if($r->traitePar)<div class="small text-muted">par {{ $r->traitePar->prenoms }} {{ $r->traitePar->name }}</div>@endif
                        @if($r->motif)<div class="small text-muted">« {{ $r->motif }} »</div>@endif</td>
                    <td class="text-end pe-3 text-nowrap">
                        @if($r->statut === 'en_attente')
                            @can('validate:salle')
                            <form action="{{ route('mg.reservations-salles.valider', $r) }}" method="POST" class="d-inline">@csrf
                                <button class="btn btn-sm btn-success"><i class="fas fa-check me-1"></i>Valider</button></form>
                            <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#refus" data-url="{{ route('mg.reservations-salles.refuser', $r) }}" data-objet="{{ $r->salle?->nom }} — {{ $r->creneau }}"><i class="fas fa-xmark me-1"></i>Refuser</button>
                            @endcan
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">{{ $statut === 'en_attente' ? 'Aucune demande en attente.' : 'Aucune demande.' }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
{{ $demandes->links() }}

{{-- ══ Planning de la semaine ══ --}}
<div class="card data-card mt-3">
    <div class="card-header d-flex align-items-center gap-2">
        <h5 class="mb-0" style="font-size:.95rem;"><i class="fas fa-calendar-week me-2 text-muted"></i>Semaine du {{ $lundi->translatedFormat('j F Y') }}</h5>
        <div class="ms-auto btn-group btn-group-sm">
            <a class="btn btn-outline-secondary" href="{{ request()->fullUrlWithQuery(['semaine' => $lundi->copy()->subWeek()->toDateString()]) }}"><i class="fas fa-chevron-left"></i></a>
            <a class="btn btn-outline-secondary" href="{{ request()->fullUrlWithQuery(['semaine' => today()->toDateString()]) }}">Cette semaine</a>
            <a class="btn btn-outline-secondary" href="{{ request()->fullUrlWithQuery(['semaine' => $lundi->copy()->addWeek()->toDateString()]) }}"><i class="fas fa-chevron-right"></i></a>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-bordered mb-0 sp-table" style="font-size:.76rem;">
            <thead><tr><th style="width:150px;">Salle</th>@for($i = 0; $i < 7; $i++)@php $j = $lundi->copy()->addDays($i); @endphp<th class="{{ $j->isToday() ? 'sp-ajd' : '' }}">{{ ucfirst($j->translatedFormat('D j')) }}</th>@endfor</tr></thead>
            <tbody>
            @forelse($salles as $s)
                <tr><td><span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:{{ $s->couleur }};margin-right:.3rem;"></span><strong>{{ $s->nom }}</strong></td>
                @for($i = 0; $i < 7; $i++)@php $j = $lundi->copy()->addDays($i); @endphp
                    <td class="{{ $j->isToday() ? 'sp-ajd' : '' }}">
                        @foreach($semaine->get($s->id.'|'.$j->toDateString(), collect()) as $r)
                            <div class="sp-bloc {{ $r->statut === 'validee' ? 'valide' : 'attente' }}" title="{{ $r->objet }} — {{ trim(($r->demandeur->prenoms ?? '').' '.($r->demandeur->name ?? '')) }}">{{ $r->debut->format('H\hi') }}–{{ $r->fin->format('H\hi') }} {{ \Illuminate\Support\Str::limit($r->objet, 22) }}</div>
                        @endforeach
                    </td>
                @endfor</tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-3">Aucune salle active.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="refus" tabindex="-1" aria-labelledby="refusTitre" aria-hidden="true">
    <div class="modal-dialog"><form class="modal-content" method="POST" id="refusForm">@csrf
        <div class="modal-header"><h5 class="modal-title" id="refusTitre">Refuser la demande</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
        <div class="modal-body"><p class="text-muted small mb-2" id="refusObjet"></p>
            <label class="form-label">Motif (transmis au demandeur) <span class="text-danger">*</span></label>
            <textarea name="motif" class="form-control" rows="3" required minlength="3" maxlength="500" placeholder="Salle réservée pour la direction, travaux prévus, proposez un autre créneau…"></textarea></div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button><button class="btn btn-danger">Refuser</button></div>
    </form></div>
</div>
@endsection

@push('styles')
<style>
.sp-table th { background:#F8FAFC; font-weight:600; text-align:center; }
.sp-table td { vertical-align:top; min-width:110px; }
.sp-ajd { background:#EEF2FF !important; }
.sp-bloc { border-radius:4px; padding:2px 4px; margin-bottom:3px; color:#fff; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.sp-bloc.valide { background:#0D9488; }
.sp-bloc.attente { background:repeating-linear-gradient(45deg, #D97706, #D97706 6px, #F59E0B 6px, #F59E0B 12px); }
</style>
@endpush

@push('scripts')
<script>
document.getElementById('refus')?.addEventListener('show.bs.modal', function (e) {
    const b = e.relatedTarget;
    document.getElementById('refusForm').action = b.dataset.url;
    document.getElementById('refusObjet').textContent = b.dataset.objet;
});
</script>
@endpush
