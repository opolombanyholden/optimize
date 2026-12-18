@extends('rh.pointages.lieu._page')
@section('titre', $titre)
@section('contenu')
    <div class="rond gris" aria-hidden="true">!</div>
    <h1>{{ $titre }}</h1>
    <p class="sous" style="margin:8px 0 0;">{{ $texte }}</p>
    @auth<p style="margin:18px 0 0;"><a class="bouton clair" href="{{ route('dashboard') }}">Ouvrir {{ config('branding.name') }}</a></p>@endauth
@endsection
