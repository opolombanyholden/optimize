@extends('layouts.app')

@php $edition = $experience->exists; @endphp
@section('title', $edition ? 'Modifier l\'expérience' : 'Nouvelle expérience')

@section('breadcrumb')
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
        <li class="breadcrumb-item">RH</li>
        <li class="breadcrumb-item"><a href="{{ route('rh.experiences.index') }}">Expériences professionnelles</a></li>
        <li class="breadcrumb-item active">{{ $edition ? 'Modifier' : 'Nouvelle' }}</li>
    </ol>
@endsection

@section('content')
<div class="page-header d-flex justify-content-between align-items-center">
    <div>
        <h1>{{ $edition ? 'Modifier l\'expérience' : 'Nouvelle expérience' }}</h1>
        @if($edition && $experience->declare_par_employe)<p class="text-muted mb-0"><i class="fas fa-user-pen me-1"></i>Déclarée par l'employé dans « Mon compte »</p>@endif
    </div>
    <a href="{{ route('rh.experiences.index') }}" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Retour</a>
</div>

@if($errors->any())<div class="alert alert-danger">@foreach($errors->all() as $err)<div>{{ $err }}</div>@endforeach</div>@endif

<form action="{{ $edition ? route('rh.experiences.update', $experience) : route('rh.experiences.store') }}" method="POST" enctype="multipart/form-data">
    @csrf
    @if($edition) @method('PUT') @endif

    <div class="card data-card mb-4">
        <div class="card-header"><h5><i class="fas fa-briefcase me-2 text-muted"></i>Expérience</h5></div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label for="employee_id" class="form-label">Employé <span class="text-danger">*</span></label>
                    <select name="employee_id" id="employee_id" class="form-select" required>
                        <option value="">-- Sélectionner un employé --</option>
                        @foreach($employees as $employee)
                            <option value="{{ $employee->id }}" @selected(old('employee_id', $experience->employee_id) == $employee->id)>{{ $employee->noms }} {{ $employee->prenoms }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-6">
                    <label for="poste" class="form-label">Poste occupé <span class="text-danger">*</span></label>
                    <input type="text" name="poste" id="poste" class="form-control" maxlength="200" required value="{{ old('poste', $experience->poste) }}">
                </div>
                <div class="col-12 col-md-6">
                    <label for="employeur" class="form-label">Employeur <span class="text-danger">*</span></label>
                    <input type="text" name="employeur" id="employeur" class="form-control" maxlength="200" required value="{{ old('employeur', $experience->employeur) }}">
                </div>
                <div class="col-12 col-md-6">
                    <label for="lieu" class="form-label">Lieu</label>
                    <input type="text" name="lieu" id="lieu" class="form-control" maxlength="150" value="{{ old('lieu', $experience->lieu) }}">
                </div>
                <div class="col-6 col-md-3">
                    <label for="debut" class="form-label">Début</label>
                    <input type="date" name="debut" id="debut" class="form-control" value="{{ old('debut', $experience->debut?->format('Y-m-d')) }}">
                </div>
                <div class="col-6 col-md-3">
                    <label for="fin" class="form-label">Fin</label>
                    <input type="date" name="fin" id="fin" class="form-control" value="{{ old('fin', $experience->fin?->format('Y-m-d')) }}">
                </div>
                <div class="col-6 col-md-3 d-flex align-items-end">
                    <div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="en_cours" id="en_cours" value="1" @checked(old('en_cours', $experience->en_cours))><label class="form-check-label" for="en_cours">Poste actuel</label></div>
                </div>
                <div class="col-6 col-md-3">
                    <label for="statut" class="form-label">Statut</label>
                    <select name="statut" id="statut" class="form-select">
                        <option value="1" @selected((int) old('statut', $experience->statut ?? 1) === 1)>Actif</option>
                        <option value="0" @selected((int) old('statut', $experience->statut ?? 1) === 0)>Inactif (masqué de l'annuaire)</option>
                    </select>
                </div>
                <div class="col-12">
                    <label for="description" class="form-label">Description</label>
                    <textarea name="description" id="description" class="form-control" rows="3" maxlength="3000">{{ old('description', $experience->description) }}</textarea>
                </div>
            </div>
        </div>
    </div>

    <div class="card data-card mb-4">
        <div class="card-header"><h5><i class="fas fa-shield-halved me-2 text-muted"></i>Preuves</h5></div>
        <div class="card-body">
            <div class="row g-3">
                @if($edition && $experience->piecesJointes->isNotEmpty())
                <div class="col-12">
                    @foreach($experience->piecesJointes as $pj)
                        <div class="form-check"><input class="form-check-input" type="checkbox" name="retirer_preuves[]" value="{{ $pj->id }}" id="pj{{ $pj->id }}">
                            <label class="form-check-label" for="pj{{ $pj->id }}"><a href="{{ $pj->url }}" target="_blank" rel="noopener">{{ $pj->nom_original }}</a> <span class="text-muted">— cocher pour retirer</span></label></div>
                    @endforeach
                </div>
                @endif
                <div class="col-12">
                    <label for="preuves" class="form-label">Ajouter des pièces justificatives</label>
                    <input type="file" name="preuves[]" id="preuves" class="form-control" multiple accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx">
                    <div class="form-text">Attestation, contrat, certificat de travail… PDF, image ou Word, 10 Mo maximum par fichier.</div>
                </div>
                <div class="col-12 col-md-4"><label for="preuve_nom" class="form-label">Référent</label><input type="text" name="preuve_nom" id="preuve_nom" class="form-control" maxlength="150" value="{{ old('preuve_nom', $experience->preuve_nom) }}"></div>
                <div class="col-12 col-md-4"><label for="preuve_fonction" class="form-label">Fonction</label><input type="text" name="preuve_fonction" id="preuve_fonction" class="form-control" maxlength="150" value="{{ old('preuve_fonction', $experience->preuve_fonction) }}"></div>
                <div class="col-12 col-md-4"><label for="preuve_contact" class="form-label">Téléphone ou email</label><input type="text" name="preuve_contact" id="preuve_contact" class="form-control" maxlength="150" value="{{ old('preuve_contact', $experience->preuve_contact) }}"></div>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2">
        <a href="{{ route('rh.experiences.index') }}" class="btn btn-outline-secondary">Annuler</a>
        <button type="submit" class="btn btn-primary"><i class="fas fa-check me-1"></i>Enregistrer</button>
    </div>
</form>
@endsection
