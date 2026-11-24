{{-- Bouton « émoticônes » (public/js/emoticones.js) : @include('_partials.emoticones') dans le formulaire, ou ['cible' => '#id'] --}}
<button type="button" class="em-btn" data-emoticones="{{ $cible ?? '' }}" title="Insérer une émoticône" aria-label="Insérer une émoticône" aria-haspopup="dialog" aria-expanded="false"><i class="far fa-face-smile"></i></button>
