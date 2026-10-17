@extends('layouts.app')

@section('title', 'Modifier ' . $organisation->label)

@section('breadcrumb')
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
        <li class="breadcrumb-item">Administration</li>
        <li class="breadcrumb-item"><a href="{{ route('systeme.organisations.index') }}">Organisations</a></li>
        <li class="breadcrumb-item active">Modifier</li>
    </ol>
@endsection

@section('content')
<div class="page-header">
    <h1>Modifier : {{ $organisation->label }}</h1>
    <p class="text-muted mb-0">Mettre a jour les informations de l'organisation</p>
</div>

<div class="card data-card">
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data" action="{{ route('systeme.organisations.update', $organisation) }}">
            @csrf
            @method('PUT')

            <div class="row g-3">
                <div class="col-12 col-md-8">
                    <label for="label" class="form-label">Designation <span class="text-danger">*</span></label>
                    <input type="text" name="label" id="label" class="form-control @error('label') is-invalid @enderror" value="{{ old('label', $organisation->label) }}" required>
                    @error('label')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-4">
                    <label for="typesorganisation_id" class="form-label">Type <span class="text-danger">*</span></label>
                    <select name="typesorganisation_id" id="typesorganisation_id" class="form-select @error('typesorganisation_id') is-invalid @enderror" required>
                        <option value="">Selectionner un type</option>
                        @foreach($types as $type)
                            <option value="{{ $type->id }}" {{ old('typesorganisation_id', $organisation->typesorganisation_id) == $type->id ? 'selected' : '' }}>{{ $type->label }}</option>
                        @endforeach
                    </select>
                    @error('typesorganisation_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div class="form-text">
                        @if($types->isEmpty())<span class="text-danger">Aucun type actif.</span>@endif
                        @if(auth()->user()?->hasAnyRole(['super-admin','admin']))
                        <a href="{{ route('admin.referentiel-rh.index', 'types-organisation') }}" target="_blank"><i class="fas fa-list-ul me-1"></i>Gérer les types</a>
                        @endif
                    </div>
                </div>

                @include('systeme.organisations._parent-responsable', ['valParent' => old('peres', $organisation->peres), 'valChef' => old('chefs', $organisation->chefs)])

                <div class="col-12 col-md-2">
                    <label for="code" class="form-label">Code</label>
                    <input type="text" name="code" id="code" class="form-control @error('code') is-invalid @enderror" value="{{ old('code', $organisation->code) }}" maxlength="20" placeholder="DG, DSI, SIT…">
                    @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12 col-md-4">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" name="email" id="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $organisation->email) }}" placeholder="entite@organisation.ga">
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12 col-md-3">
                    <label for="telephone" class="form-label">Téléphone</label>
                    <input type="text" name="telephone" id="telephone" class="form-control @error('telephone') is-invalid @enderror" value="{{ old('telephone', $organisation->telephone) }}" placeholder="+241 …">
                    @error('telephone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12 col-md-3">
                    <label for="localisation" class="form-label">Localisation</label>
                    <input type="text" name="localisation" id="localisation" class="form-control @error('localisation') is-invalid @enderror" value="{{ old('localisation', $organisation->localisation) }}" placeholder="Adresse, quartier, ville…">
                    @error('localisation')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-6 col-md-4">
                    <label for="batiment" class="form-label"><i class="fas fa-building me-1 text-muted"></i>Bâtiment</label>
                    <input type="text" name="batiment" id="batiment" class="form-control @error('batiment') is-invalid @enderror" value="{{ old('batiment', $organisation->batiment) }}" placeholder="ex. A, Siège, Annexe" maxlength="100">
                    @error('batiment')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-6 col-md-2">
                    <label for="etage" class="form-label"><i class="fas fa-layer-group me-1 text-muted"></i>Étage</label>
                    <input type="text" name="etage" id="etage" class="form-control @error('etage') is-invalid @enderror" value="{{ old('etage', $organisation->etage) }}" placeholder="ex. 2, RDC" maxlength="30">
                    @error('etage')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-6 col-md-2">
                    <label for="porte" class="form-label"><i class="fas fa-door-closed me-1 text-muted"></i>N° de porte</label>
                    <input type="text" name="porte" id="porte" class="form-control @error('porte') is-invalid @enderror" value="{{ old('porte', $organisation->porte) }}" placeholder="ex. 214" maxlength="30">
                    @error('porte')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-6 col-md-4">
                    <label for="tel_interne" class="form-label"><i class="fas fa-phone-volume me-1 text-muted"></i>Tél. interne</label>
                    <input type="text" name="tel_interne" id="tel_interne" class="form-control @error('tel_interne') is-invalid @enderror" value="{{ old('tel_interne', $organisation->tel_interne) }}" placeholder="ex. 2045" maxlength="30">
                    @error('tel_interne')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <label for="introduction" class="form-label">Introduction</label>
                    <input type="text" name="introduction" id="introduction" class="form-control @error('introduction') is-invalid @enderror" value="{{ old('introduction', $organisation->introduction) }}" placeholder="Courte description...">
                    @error('introduction')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12">
                    <label for="description" class="form-label">Description</label>
                    <textarea name="description" id="description" rows="4" class="form-control @error('description') is-invalid @enderror" placeholder="Description detaillee...">{{ old('description', $organisation->description) }}</textarea>
                    @error('description')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-4">
                    <label for="ordre" class="form-label">Ordre d'affichage</label>
                    <input type="number" name="ordre" id="ordre" min="0" max="9999" step="1" class="form-control @error('ordre') is-invalid @enderror" value="{{ old('ordre', $organisation->ordre) }}" placeholder="ex. 10">
                    <div class="form-text">Position parmi les entités de même niveau (1, 2, 3… ou 10, 20, 30…). Vide : après les entités ordonnées, par ordre alphabétique.</div>
                    @error('ordre')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12 col-md-4">
                    <label for="statut" class="form-label">Statut</label>
                    <select name="statut" id="statut" class="form-select">
                        <option value="1" {{ old('statut', $organisation->statut) == 1 ? 'selected' : '' }}>Actif</option>
                        <option value="0" {{ old('statut', $organisation->statut) == 0 ? 'selected' : '' }}>Inactif</option>
                    </select>
                </div>

                @include('systeme.organisations._localisation')
            </div>

            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-1"></i>Mettre a jour
                </button>
                <a href="{{ route('systeme.organisations.show', $organisation) }}" class="btn btn-outline-secondary">Annuler</a>
            </div>
        </form>
    </div>
</div>
@endsection
