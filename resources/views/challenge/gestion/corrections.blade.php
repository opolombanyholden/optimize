@extends('layouts.app')
@section('title', 'Corrections de points')
@section('breadcrumb')
<ol class="breadcrumb mb-0"><li class="breadcrumb-item"><a href="{{ route('challenge.index') }}">Les plus actifs</a></li><li class="breadcrumb-item"><a href="{{ route('challenge.gestion.index') }}">Pilotage</a></li><li class="breadcrumb-item active">Corrections</li></ol>
@endsection

@section('content')
@include('challenge._nav')
@include('challenge.gestion._nav')

<div class="row g-3">
    <div class="col-12 col-xl-5">
        <form method="POST" action="{{ route('challenge.gestion.corrections.enregistrer') }}" class="card data-card">@csrf
            <div class="card-header"><h5 class="mb-0"><i class="fas fa-pen-ruler me-2 text-muted"></i>Corriger un score</h5></div>
            <div class="card-body"><div class="row g-2">
                <div class="col-12"><label class="form-label">Agent</label><select name="user_id" class="form-select" required><option value="">Choisir…</option>@foreach($agents as $a)<option value="{{ $a->id }}" @selected((string) old('user_id') === (string) $a->id)>{{ $a->prenoms }} {{ $a->name }}</option>@endforeach</select></div>
                <div class="col-md-6"><label class="form-label">Parcours</label><select name="parcours" class="form-select" data-natif><option value="interne">Interne</option><option value="externe" @selected(old('parcours') === 'externe')>Ambassadeur</option></select></div>
                <div class="col-md-6"><label class="form-label">Points (+ ou −)</label><input type="number" name="points" class="form-control" required min="-200" max="200" value="{{ old('points') }}" placeholder="-5"></div>
                <div class="col-md-6"><label class="form-label">Semaine concernée (un jour)</label><input type="date" name="jour" class="form-control" required value="{{ old('jour', today()->toDateString()) }}" min="{{ $c->debut->toDateString() }}" max="{{ min($c->fin, today())->toDateString() }}"></div>
                <div class="col-12"><label class="form-label">Motif <span class="text-danger">*</span></label><textarea name="motif" class="form-control" rows="2" required maxlength="500" placeholder="Contestation acceptée du 3 mars : quiz non comptabilisé à cause d'un incident d'accès.">{{ old('motif') }}</textarea></div>
            </div>@if($errors->any())<div class="text-danger small mt-2">{{ $errors->first() }}</div>@endif</div>
            <div class="card-footer text-end"><button class="btn btn-primary btn-sm">Enregistrer la correction</button></div>
        </form>
        <p class="small text-muted mt-2">Les corrections s'appliquent hors plafonds, sont notifiées à l'agent et visibles dans son historique. Recalculez ensuite le palmarès s'il est déjà publié.</p>
    </div>
    <div class="col-12 col-xl-7">
        <div class="card data-card">
            <div class="card-header"><h5 class="mb-0">Journal des corrections</h5></div>
            <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                <thead><tr class="small text-muted"><th class="ps-3">Date</th><th>Agent</th><th>Motif</th><th class="text-end pe-3">Points</th></tr></thead>
                <tbody>
                @forelse($corrections as $p)
                    <tr><td class="ps-3 small text-nowrap">{{ $p->created_at->translatedFormat('j M H\hi') }}</td>
                        <td class="small">{{ trim(($p->user->prenoms ?? '').' '.($p->user->name ?? '')) }}<div class="text-muted">{{ $p->parcours === 'externe' ? 'Ambassadeur' : 'Interne' }} · semaine du {{ $p->semaine->translatedFormat('j M') }}</div></td>
                        <td class="small">{{ $p->motif }}<div class="text-muted">par {{ trim(($p->auteurCorrection->prenoms ?? '').' '.($p->auteurCorrection->name ?? '')) }}</div></td>
                        <td class="text-end pe-3 fw-bold" style="color:{{ $p->points < 0 ? '#DC2626' : '#059669' }};">{{ $p->points > 0 ? '+' : '' }}{{ $p->points }}</td></tr>
                @empty
                    <tr><td colspan="4" class="ps-3 small text-muted">Aucune correction.</td></tr>
                @endforelse
                </tbody>
            </table></div>
            @if($corrections->hasPages())<div class="card-footer">{{ $corrections->links() }}</div>@endif
        </div>
    </div>
</div>
@endsection
