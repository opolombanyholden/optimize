@extends('layouts.app')
@section('title', 'Agents inéligibles')
@section('breadcrumb')
<ol class="breadcrumb mb-0"><li class="breadcrumb-item"><a href="{{ route('challenge.index') }}">Les plus actifs</a></li><li class="breadcrumb-item"><a href="{{ route('challenge.gestion.index') }}">Pilotage</a></li><li class="breadcrumb-item active">Inéligibles</li></ol>
@endsection

@section('content')
@include('challenge._nav')
@include('challenge.gestion._nav')

<div class="row g-3">
    <div class="col-12 col-xl-5">
        <form method="POST" action="{{ route('challenge.gestion.ineligibles.ajouter') }}" class="card data-card">@csrf
            <div class="card-header"><h5 class="mb-0"><i class="fas fa-user-slash me-2 text-muted"></i>Déclarer inéligible</h5></div>
            <div class="card-body">
                <label class="form-label" for="ineUsers">Agents</label>
                <select name="users[]" id="ineUsers" multiple placeholder="Rechercher un agent…" class="@error('users') is-invalid @enderror">
                    @foreach($agents as $a)<option value="{{ $a->id }}" data-sub="{{ $a->poste }}" @selected(in_array($a->id, old('users', [])))>{{ $a->prenoms }} {{ $a->name }}</option>@endforeach
                </select>
                @error('users')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                <label class="form-label mt-3" for="ineMotif">Motif <span class="text-muted fw-normal">(visible des administrateurs seulement)</span></label>
                <input id="ineMotif" name="motif" class="form-control" maxlength="255" value="{{ old('motif') }}" placeholder="Membre de la commission de validation, prestataire, direction…">
                <p class="small text-muted mt-3 mb-0">Un agent inéligible n'apparaît plus dans aucun classement (général, par parcours, de la semaine, podium de l'accueil), ne reçoit ni prix, ni tirage, ni badge, et n'entre plus dans l'effectif de son service. Ses points restent enregistrés : le retirer de la liste le fait réapparaître aussitôt.</p>
            </div>
            <div class="card-footer text-end"><button class="btn btn-primary btn-sm"><i class="fas fa-check me-1"></i>Retirer des classements</button></div>
        </form>
    </div>
    <div class="col-12 col-xl-7">
        <div class="card data-card">
            <div class="card-header d-flex align-items-center"><h5 class="mb-0 me-auto">Agents inéligibles</h5><span class="badge bg-light text-dark">{{ $exclus->count() }}</span></div>
            <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                <thead><tr class="small text-muted"><th class="ps-3">Agent</th><th>Motif</th><th class="d-none d-md-table-cell">Ajouté</th><th class="text-end pe-3"></th></tr></thead>
                <tbody>
                @forelse($exclus as $x)
                    <tr>
                        <td class="ps-3"><div class="fw-semibold">{{ $x->prenoms }} {{ $x->name }}</div>@if($x->poste)<div class="small text-muted">{{ $x->poste }}</div>@endif @if((int) $x->statut !== 1)<span class="badge bg-secondary-subtle text-secondary">Compte inactif</span>@endif</td>
                        <td class="small">{{ $x->motif ?: '—' }}</td>
                        <td class="small text-muted d-none d-md-table-cell text-nowrap">{{ \Carbon\Carbon::parse($x->created_at)->translatedFormat('j M Y') }}@if($x->par_nom)<div>par {{ trim($x->par_prenoms.' '.$x->par_nom) }}</div>@endif</td>
                        <td class="text-end pe-3"><form method="POST" action="{{ route('challenge.gestion.ineligibles.retirer', $x->id) }}" onsubmit="return confirm('Réintégrer {{ e(addslashes(trim($x->prenoms.' '.$x->name))) }} dans les classements ?')">@csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-success text-nowrap"><i class="fas fa-rotate-left me-1"></i>Réintégrer</button></form></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="ps-3 py-4 text-muted small">Aucun agent inéligible : tout le personnel actif participe aux classements.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>
</div>
@endsection
