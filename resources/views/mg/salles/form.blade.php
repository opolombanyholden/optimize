@extends('layouts.app')
@section('title', $salle->exists ? 'Modifier la salle' : 'Nouvelle salle')

@section('breadcrumb')
<ol class="breadcrumb mb-0"><li class="breadcrumb-item">Moyens généraux</li><li class="breadcrumb-item"><a href="{{ route('mg.salles.index') }}">Salles de réunion</a></li><li class="breadcrumb-item active">{{ $salle->exists ? $salle->nom : 'Nouvelle salle' }}</li></ol>
@endsection

@section('content')
<form action="{{ $salle->exists ? route('mg.salles.update', $salle) : route('mg.salles.store') }}" method="POST" class="card data-card" style="max-width:820px;">@csrf
    @if($salle->exists) @method('PUT') @endif
    <div class="card-header"><h5 class="mb-0"><i class="fas fa-door-open me-2 text-muted"></i>{{ $salle->exists ? 'Modifier « '.$salle->nom.' »' : 'Nouvelle salle de réunion' }}</h5></div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-8"><label class="form-label">Nom <span class="text-danger">*</span></label><input type="text" name="nom" class="form-control @error('nom') is-invalid @enderror" maxlength="150" required value="{{ old('nom', $salle->nom) }}" placeholder="Salle Okoumé">@error('nom')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-4"><label class="form-label">Capacité (personnes)</label><input type="number" name="capacite" class="form-control" min="1" value="{{ old('capacite', $salle->capacite) }}"></div>
            <div class="col-md-4"><label class="form-label">Bâtiment</label><input type="text" name="batiment" class="form-control" maxlength="100" value="{{ old('batiment', $salle->batiment) }}"></div>
            <div class="col-md-3"><label class="form-label">Étage</label><input type="text" name="etage" class="form-control" maxlength="50" value="{{ old('etage', $salle->etage) }}" placeholder="2"></div>
            <div class="col-md-5"><label class="form-label">Précision</label><input type="text" name="localisation" class="form-control" maxlength="255" value="{{ old('localisation', $salle->localisation) }}" placeholder="Aile nord, porte 204"></div>
            <div class="col-12"><label class="form-label">Équipements</label>
                <div class="d-flex flex-wrap gap-3">
                    @foreach(\App\Models\Salle::EQUIPEMENTS as $cle => [$lib, $ic])
                        <div class="form-check"><input class="form-check-input" type="checkbox" name="equipements[]" value="{{ $cle }}" id="eq-{{ $cle }}" @checked(in_array($cle, old('equipements', $salle->equipements ?? []), true))>
                            <label class="form-check-label" for="eq-{{ $cle }}"><i class="fas {{ $ic }} me-1 text-muted"></i>{{ $lib }}</label></div>
                    @endforeach
                </div>
            </div>
            <div class="col-12"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="2" maxlength="2000" placeholder="Consignes d'utilisation, accès, contact…">{{ old('description', $salle->description) }}</textarea></div>
            <div class="col-md-4"><label class="form-label">Couleur (planning)</label><input type="color" name="couleur" class="form-control form-control-color" value="{{ old('couleur', $salle->couleur ?: '#0D9488') }}"></div>
            <div class="col-md-8 d-flex align-items-end"><div class="form-check form-switch mb-2">
                <input type="hidden" name="actif" value="0"><input class="form-check-input" type="checkbox" role="switch" name="actif" value="1" id="actif" @checked(old('actif', $salle->actif))>
                <label class="form-check-label" for="actif">Proposée aux collaborateurs (décocher pour une salle en travaux ou indisponible)</label></div></div>
        </div>
    </div>
    <div class="card-footer d-flex justify-content-end gap-2" style="background:#F8FAFC;">
        <a href="{{ route('mg.salles.index') }}" class="btn btn-outline-secondary">Annuler</a>
        <button class="btn btn-primary"><i class="fas fa-save me-1"></i>Enregistrer</button>
    </div>
</form>
@endsection
