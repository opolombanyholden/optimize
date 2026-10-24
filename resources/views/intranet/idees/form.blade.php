@extends('layouts.app')
@section('title', $idee->exists ? 'Modifier mon idée' : 'Proposer une idée')
@section('breadcrumb')
<ol class="breadcrumb mb-0"><li class="breadcrumb-item"><a href="{{ route('intranet.idees.index') }}">Boîte à idées</a></li><li class="breadcrumb-item active">{{ $idee->exists ? 'Modifier' : 'Proposer' }}</li></ol>
@endsection
@section('content')
<form method="POST" action="{{ $idee->exists ? route('intranet.idees.update', $idee) : route('intranet.idees.store') }}" class="card data-card" style="max-width:820px;">@csrf
    @if($idee->exists) @method('PUT') @endif
    <div class="card-header"><h5 class="mb-0"><i class="fas fa-lightbulb me-2" style="color:#D97706;"></i>{{ $idee->exists ? 'Modifier mon idée' : 'Proposer une idée d\'amélioration' }}</h5></div>
    <div class="card-body"><div class="row g-3">
        <div class="col-md-8"><label class="form-label">Titre <span class="text-danger">*</span></label><input name="titre" class="form-control @error('titre') is-invalid @enderror" required maxlength="200" value="{{ old('titre', $idee->titre) }}" placeholder="Numériser les demandes de matériel">@error('titre')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="col-md-4"><label class="form-label">Thème</label><select name="categorie" class="form-select" data-natif><option value="">—</option>@foreach(\App\Models\Intranet\Idee::CATEGORIES as $k => $v)<option value="{{ $k }}" @selected(old('categorie', $idee->categorie) === $k)>{{ $v }}</option>@endforeach</select></div>
        <div class="col-12"><label class="form-label">Votre idée <span class="text-danger">*</span></label><textarea name="description" class="form-control @error('description') is-invalid @enderror" rows="7" required maxlength="5000" placeholder="Le constat : ce qui pourrait mieux fonctionner.&#10;La proposition : ce que vous suggérez.&#10;Le bénéfice attendu : pour les agents, les usagers, l'Agence.">{{ old('description', $idee->description) }}</textarea>@error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    </div></div>
    <div class="card-footer d-flex justify-content-end gap-2" style="background:#F8FAFC;"><a href="{{ route('intranet.idees.index') }}" class="btn btn-outline-secondary">Annuler</a><button class="btn btn-primary"><i class="fas fa-paper-plane me-1"></i>{{ $idee->exists ? 'Enregistrer' : 'Déposer mon idée' }}</button></div>
</form>
@endsection
