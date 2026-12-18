@extends('rh.pointages.lieu._page')
@section('titre', 'Pointage')
@section('contenu')
    <div class="rond {{ !$nouveau ? 'gris' : ($a_valider ? 'jaune' : '') }}" aria-hidden="true">{{ $nouveau ? '✓' : 'i' }}</div>
    <h1 role="status">{{ $message }}</h1>
    <p class="sous">{{ $nom }} · {{ $lieu }}</p>
    <div class="horaires">
        <div><span>Arrivée</span><strong>{{ $entree ? substr($entree, 0, 5) : '—' }}</strong></div>
        <div><span>Départ</span><strong>{{ $sortie ? substr($sortie, 0, 5) : '—' }}</strong></div>
    </div>
    @if($a_valider)
        <div class="alerte jaune">
            <strong>À valider par votre supérieur.</strong>
            @if($etat === 'loin') Votre téléphone se trouvait à {{ $distance >= 1000 ? number_format($distance / 1000, 1, ',', ' ').' km' : $distance.' m' }} du lieu de pointage.
            @elseif($etat === 'absente') La position de votre téléphone n'a pas été communiquée ou était trop imprécise.
            @elseif(!$entree) Aucune arrivée n'a été pointée aujourd'hui. @endif
        </div>
    @endif
    @auth<a class="bouton clair" href="{{ route('pointage.self') }}">Voir mon pointage</a>@else<p class="note centre">Vous pouvez fermer cette page.</p>@endauth
@endsection
