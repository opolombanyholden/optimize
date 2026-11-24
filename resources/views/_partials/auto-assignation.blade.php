{{-- Bouton de l'auteur non assigné : @include('_partials.auto-assignation', ['modele' => $x]) --}}
@if(\App\Support\AutoAssignation::possible(auth()->user(), $modele))
@php $typeAuto = \App\Support\AutoAssignation::type($modele); @endphp
<form action="{{ route('auto-assignation', [$typeAuto, $modele->getKey()]) }}" method="POST" class="d-inline">@csrf
    <button class="btn btn-outline-primary" title="Vous avez créé ce contenu sans vous y assigner"><i class="fas fa-user-plus me-2"></i>{{ \App\Support\AutoAssignation::TYPES[$typeAuto][3] }}</button>
</form>
@endif
