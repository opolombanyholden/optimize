@php
    $__u = auth()->user();
    $__ch = \App\Models\Challenge\Challenge::affiche() !== null;   // sans challenge : seuls Paramètres et Inéligibles ont un sens
    $__liens = collect([
        ['challenge.gestion.index', 'Tableau de bord', 'fa-gauge-high', $__ch && ($__u->can('update:challenge') || $__u->can('validate:challenge') || $__u->can('export:challenge'))],
        ['challenge.gestion.missions', 'Missions', 'fa-flag-checkered', $__ch && ($__u->can('update:challenge'))],
        ['challenge.gestion.declarations', 'Déclarations', 'fa-bullhorn', $__ch && ($__u->can('validate:challenge'))],
        ['challenge.gestion.corrections', 'Corrections', 'fa-pen-ruler', $__ch && ($__u->can('validate:challenge'))],
        ['challenge.gestion.palmares', 'Palmarès', 'fa-gift', $__ch && ($__u->can('validate:challenge'))],
        ['challenge.gestion.ineligibles', 'Inéligibles', 'fa-user-slash', $__u->can('update:challenge')],
        ['challenge.gestion.parametres', 'Paramètres', 'fa-sliders', $__u->can('update:challenge')],
    ])->filter(fn($l) => $l[3]);
@endphp
<div class="d-flex flex-wrap gap-2 mb-3">
    @foreach($__liens as [$r, $lib, $ic])
        <a href="{{ route($r) }}" class="btn btn-sm {{ request()->routeIs($r.'*') && ($r !== 'challenge.gestion.index' || request()->routeIs('challenge.gestion.index')) ? 'btn-primary' : 'btn-outline-secondary' }}"><i class="fas {{ $ic }} me-1"></i>{{ $lib }}</a>
    @endforeach
</div>
