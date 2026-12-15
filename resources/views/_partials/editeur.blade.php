{{-- Éditeur de texte enrichi (Jodit, public/js/editeur.js). Le champ envoyé est le <textarea>.
     Paramètres : $nom, $valeur ; facultatifs : $id, $type (document | standard | compact), $aide (texte indicatif), $requis.
     À l'enregistrement : cast HtmlNettoye sur le modèle. À l'affichage : App\Support\TexteRiche. --}}
@php
    $edId = $id ?? 'ed-'.$nom;
    $edCle = str_replace(['[', ']'], ['.', ''], $nom);
@endphp
<textarea name="{{ $nom }}" id="{{ $edId }}" class="form-control @error($edCle) is-invalid @enderror" rows="{{ ($type ?? 'standard') === 'compact' ? 3 : 8 }}"
          data-editeur="{{ $type ?? 'standard' }}" placeholder="{{ $aide ?? '' }}" @if($requis ?? false) required @endif>{{ old($edCle, $valeur ?? '') }}</textarea>
@include('_partials.editeur-scripts')
