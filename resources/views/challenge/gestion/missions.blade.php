@extends('layouts.app')
@section('title', 'Missions du challenge')
@section('breadcrumb')
<ol class="breadcrumb mb-0"><li class="breadcrumb-item"><a href="{{ route('challenge.index') }}">Les plus actifs</a></li><li class="breadcrumb-item"><a href="{{ route('challenge.gestion.index') }}">Pilotage</a></li><li class="breadcrumb-item active">Missions</li></ol>
@endsection

@php $lundi = \App\Models\Challenge\Challenge::semaine(today()); @endphp

@section('content')
@include('challenge._nav')
@include('challenge.gestion._nav')

<div class="row g-3">
    <div class="col-12 col-xl-5">
        <form method="POST" action="{{ route('challenge.gestion.missions.enregistrer') }}" class="card data-card">@csrf
            <div class="card-header"><h5 class="mb-0"><i class="fas fa-plus me-2 text-muted"></i>Nouvelle mission</h5></div>
            <div class="card-body"><div class="row g-2">
                <div class="col-12"><label class="form-label">Titre <span class="text-danger">*</span></label><input name="titre" class="form-control" required maxlength="255" value="{{ old('titre') }}" placeholder="Répondez au quiz « Découvrir ANPI Connect »"></div>
                <div class="col-md-6"><label class="form-label">Parcours</label><select name="parcours" class="form-select" data-natif><option value="interne">Interne</option><option value="externe" @selected(old('parcours') === 'externe')>Ambassadeur (campagne)</option></select></div>
                <div class="col-md-6"><label class="form-label">Action du barème</label><select name="action" class="form-select" data-natif><option value="">—</option>@foreach($c->bareme as $code => $a)<option value="{{ $code }}" @selected(old('action') === $code)>{{ $a['libelle'] }}</option>@endforeach</select></div>
                <div class="col-12"><label class="form-label">Lien</label><input name="lien" class="form-control" maxlength="500" value="{{ old('lien') }}" placeholder="/intranet/sondages/3 ou https://www.linkedin.com/… (publication officielle)"></div>
                <div class="col-12"><label class="form-label">Consigne</label><textarea name="description" class="form-control" rows="3" maxlength="3000" placeholder="Brève, concrète, orientée vers le bénéfice pour l'agent.">{{ old('description') }}</textarea></div>
                <div class="col-md-6"><label class="form-label">Du</label><input type="date" name="debut" class="form-control" required value="{{ old('debut', $lundi->toDateString()) }}"></div>
                <div class="col-md-6"><label class="form-label">Au</label><input type="date" name="fin" class="form-control" required value="{{ old('fin', $lundi->copy()->addDays(6)->toDateString()) }}"></div>
            </div>
            @if($errors->any())<div class="text-danger small mt-2">{{ $errors->first() }}</div>@endif</div>
            <div class="card-footer text-end"><button class="btn btn-primary btn-sm"><i class="fas fa-save me-1"></i>Enregistrer (brouillon)</button></div>
        </form>
        <div class="small text-muted mt-2 px-1">Rythme conseillé : missions publiées le lundi, point d'étape le mercredi, classement le vendredi. Une mission « Ambassadeur » devient une campagne que les agents choisissent en déclarant leur action.</div>
    </div>
    <div class="col-12 col-xl-7">
        <div class="card data-card">
            <div class="card-header"><h5 class="mb-0"><i class="fas fa-flag-checkered me-2 text-muted"></i>Missions</h5></div>
            <div class="list-group list-group-flush">
                @forelse($missions as $m)
                    <div class="list-group-item">
                        <div class="d-flex gap-2 align-items-start">
                            <div class="flex-grow-1 min-w-0">
                                <div class="fw-semibold">{{ $m->titre }} <span class="ch-badge-parcours {{ $m->parcours === 'externe' ? 'ch-ext' : 'ch-int' }}">{{ $m->parcours === 'externe' ? 'Ambassadeur' : 'Interne' }}</span></div>
                                <div class="small text-muted">Du {{ $m->debut->translatedFormat('j M') }} au {{ $m->fin->translatedFormat('j M') }}@if($m->action) · {{ $c->action($m->action)['libelle'] ?? $m->action }}@endif @if($m->lien) · <a href="{{ $m->lien }}" target="_blank" rel="noopener">lien</a>@endif</div>
                                @if($m->description)<div class="small mt-1">{{ $m->description }}</div>@endif
                            </div>
                            <div class="d-flex gap-1">
                                @if($m->publiee_le)<span class="badge bg-success-subtle text-success align-self-center">Publiée</span>
                                @else<form method="POST" action="{{ route('challenge.gestion.missions.publier', $m) }}">@csrf<button class="btn btn-sm btn-success" title="Publier et prévenir le personnel"><i class="fas fa-paper-plane me-1"></i>Publier</button></form>@endif
                                <form method="POST" action="{{ route('challenge.gestion.missions.supprimer', $m) }}" onsubmit="return confirm('Supprimer cette mission ?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" title="Supprimer"><i class="fas fa-trash"></i></button></form>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="list-group-item text-muted small">Aucune mission. Proposez la première : découverte, quiz, boîte à idées…</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
