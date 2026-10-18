@extends('layouts.app')

@section('title', 'Expériences professionnelles')

@section('breadcrumb')
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
        <li class="breadcrumb-item">RH</li>
        <li class="breadcrumb-item active">Expériences professionnelles</li>
    </ol>
@endsection

@section('content')
<div class="page-header d-flex justify-content-between align-items-center">
    <div>
        <h1>Expériences professionnelles</h1>
        <p class="text-muted mb-0">Parcours des employés, saisi par les RH ou déclaré dans « Mon compte »</p>
    </div>
    @can('create:experience')
    <a href="{{ route('rh.experiences.create') }}" class="btn btn-primary"><i class="fas fa-plus me-1"></i>Nouvelle expérience</a>
    @endcan
</div>

<div class="card data-card mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('rh.experiences.index') }}" class="row g-3 align-items-end">
            <div class="col-12 col-md-3">
                <label for="q" class="form-label">Recherche</label>
                <input type="text" name="q" id="q" class="form-control" placeholder="Poste, employeur…" value="{{ request('q') }}">
            </div>
            <div class="col-12 col-md-3">
                <label for="employee_id" class="form-label">Employé</label>
                <select name="employee_id" id="employee_id" class="form-select" onchange="this.form.submit()">
                    <option value="">Tous les employés</option>
                    @foreach($employees as $employee)
                        <option value="{{ $employee->id }}" @selected(request('employee_id') == $employee->id)>{{ $employee->noms }} {{ $employee->prenoms }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-3">
                <label for="source" class="form-label">Saisie</label>
                <select name="source" id="source" class="form-select" onchange="this.form.submit()">
                    <option value="">Toutes</option>
                    <option value="employe" @selected(request('source') === 'employe')>Déclarées par l'employé</option>
                    <option value="rh" @selected(request('source') === 'rh')>Saisies par les RH</option>
                </select>
            </div>
            <div class="col-12 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="fas fa-search me-1"></i>Filtrer</button>
                <a href="{{ route('rh.experiences.index') }}" class="btn btn-outline-secondary"><i class="fas fa-times me-1"></i>Réinitialiser</a>
            </div>
        </form>
    </div>
</div>

<div class="card data-card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5><i class="fas fa-briefcase me-2 text-muted"></i>Liste des expériences</h5>
        <span class="text-muted">{{ $experiences->total() }} résultat(s)</span>
    </div>
    <div class="card-body p-0">
        @if($experiences->isEmpty())
            <div class="empty-state"><i class="fas fa-inbox"></i><p>Aucune expérience trouvée</p></div>
        @else
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr><th>Employé</th><th>Poste</th><th>Employeur</th><th>Période</th><th>Preuves</th><th class="text-end">Actions</th></tr>
                    </thead>
                    <tbody>
                        @foreach($experiences as $x)
                        <tr>
                            <td>@if($x->employee)<a href="{{ route('rh.employees.show', $x->employee_id) }}">{{ $x->employee->noms }} {{ $x->employee->prenoms }}</a>@endif</td>
                            <td>{{ $x->poste }} @include('rh._partials.source-parcours')</td>
                            <td>{{ $x->employeur }}@if($x->lieu)<div class="text-muted" style="font-size:.78rem;">{{ $x->lieu }}</div>@endif</td>
                            <td style="font-size:.82rem;">{{ $x->periode ?? '-' }}</td>
                            <td>@include('rh._partials.preuves')</td>
                            <td class="text-end text-nowrap">
                                @can('update:experience', $x)
                                <a href="{{ route('rh.experiences.edit', $x) }}" class="btn btn-sm btn-outline-secondary" title="Modifier"><i class="fas fa-pen"></i></a>
                                @endcan
                                @can('delete:experience', $x)
                                <form action="{{ route('rh.experiences.destroy', $x) }}" method="POST" class="d-inline" onsubmit="return confirm('Confirmer la suppression ?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Supprimer"><i class="fas fa-trash"></i></button>
                                </form>
                                @endcan
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

@if($experiences->hasPages())
<div class="d-flex justify-content-center mt-4">{{ $experiences->links() }}</div>
@endif
@endsection
