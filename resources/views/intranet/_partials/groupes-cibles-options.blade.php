{{-- Options du champ « Groupes ciblés » : entités de l'organigramme (valeur « entite:id », sous-entités comprises)
     et équipes de travail (valeur = id). Variables : $groupes, $ciblesGroupes (ids d'équipes), $publication (ou null). --}}
@php
    $entitesCibles = \App\Models\Organisation::actif()->ordonne()->get(['id', 'label', 'peres']);
    $nomsEntites = $entitesCibles->pluck('label', 'id');
    $entitesChoisies = array_map('intval', (array) old('cibles_entites', isset($publication) && $publication
        ? $publication->cibles->where('cible_type', 'entite')->pluck('cible_id')->all() : []));
@endphp
@if($entitesCibles->isNotEmpty())
<optgroup label="Entités de l'organigramme">
    @foreach($entitesCibles as $o)
        <option value="entite:{{ $o->id }}" data-color="#0D9488" data-type="entite"
            data-sub="{{ $o->peres && isset($nomsEntites[$o->peres]) ? $nomsEntites[$o->peres] : '' }}"
            @selected(in_array($o->id, $entitesChoisies, true))>{{ $o->label }}</option>
    @endforeach
</optgroup>
@endif
<optgroup label="Équipes de travail">
    @foreach($groupes as $g)
        <option value="{{ $g->id }}" data-color="{{ $g->couleur ?? '#7C3AED' }}" data-type="equipe"
            @selected(in_array($g->id, old('cibles_groupes', $ciblesGroupes ?? [])))>{{ $g->nom }}</option>
    @endforeach
</optgroup>
