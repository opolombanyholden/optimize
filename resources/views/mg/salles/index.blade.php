@extends('layouts.app')
@section('title', 'Salles de réunion')

@section('breadcrumb')
<ol class="breadcrumb mb-0"><li class="breadcrumb-item">Moyens généraux</li><li class="breadcrumb-item active">Salles de réunion</li></ol>
@endsection

@section('content')
<div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h4 mb-1"><i class="fas fa-door-open me-2 text-muted"></i>Salles de réunion</h1>
        <p class="text-muted mb-0" style="font-size:.85rem;">{{ $salles->where('actif', true)->count() }} salle(s) proposée(s) aux collaborateurs.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('mg.reservations-salles.index') }}" class="btn btn-outline-secondary"><i class="fas fa-clipboard-check me-1"></i>Demandes
            @if($enAttente)<span class="badge rounded-pill bg-warning text-dark ms-1">{{ $enAttente }}</span>@endif</a>
        @can('create:salle')<a href="{{ route('mg.salles.create') }}" class="btn btn-primary"><i class="fas fa-plus me-1"></i>Nouvelle salle</a>@endcan
    </div>
</div>

<div class="card data-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size:.86rem;">
            <thead style="background:#F8FAFC;"><tr><th class="ps-3">Salle</th><th>Capacité</th><th>Emplacement</th><th>Équipements</th><th class="text-center">Réservations à venir</th><th class="text-center">État</th><th class="text-end pe-3"></th></tr></thead>
            <tbody>
            @forelse($salles as $s)
                <tr class="{{ $s->actif ? '' : 'text-muted' }}">
                    <td class="ps-3"><span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:{{ $s->couleur }};margin-right:.4rem;"></span><strong>{{ $s->nom }}</strong></td>
                    <td>{{ $s->capacite ? $s->capacite.' pers.' : '—' }}</td>
                    <td>{{ $s->emplacement ?: '—' }}</td>
                    <td>@foreach($s->equipements ?? [] as $e)@if(isset(\App\Models\Salle::EQUIPEMENTS[$e]))<i class="fas {{ \App\Models\Salle::EQUIPEMENTS[$e][1] }} me-2 text-muted" title="{{ \App\Models\Salle::EQUIPEMENTS[$e][0] }}"></i>@endif @endforeach</td>
                    <td class="text-center">{{ $s->a_venir }}</td>
                    <td class="text-center">@if($s->actif)<span class="badge bg-success">Proposée</span>@else<span class="badge bg-secondary">Désactivée</span>@endif</td>
                    <td class="text-end pe-3">
                        @can('update:salle')<a href="{{ route('mg.salles.edit', $s) }}" class="btn btn-sm btn-outline-primary" title="Modifier"><i class="fas fa-pen"></i></a>@endcan
                        @can('delete:salle')
                        <form action="{{ route('mg.salles.destroy', $s) }}" method="POST" class="d-inline" onsubmit="return confirm('Supprimer la salle « {{ $s->nom }} » ?');">@csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" title="Supprimer"><i class="fas fa-trash"></i></button></form>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-5"><i class="fas fa-door-closed fa-2x d-block mb-2"></i>Aucune salle. @can('create:salle')<a href="{{ route('mg.salles.create') }}">Ajoutez la première salle</a> pour que les collaborateurs puissent la demander.@endcan</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
