@extends('layouts.app')
@section('title', 'Les plus actifs')
@section('content')
@include('challenge._nav')
<div class="card data-card"><div class="card-body text-center py-5">
    <i class="fas fa-trophy fa-2x mb-3" style="color:#D97706;"></i>
    <h5>Aucun challenge en cours</h5>
    <p class="text-muted mb-3">Le classement « Les plus actifs » s'affichera dès que l'équipe d'animation aura lancé le challenge.</p>
    @can('update:challenge')<a href="{{ route('challenge.gestion.parametres') }}" class="btn btn-primary"><i class="fas fa-flag-checkered me-1"></i>Lancer le challenge</a>
        <a href="{{ route('challenge.gestion.ineligibles') }}" class="btn btn-light ms-1"><i class="fas fa-user-slash me-1"></i>Agents inéligibles</a>@endcan
</div></div>
@endsection
