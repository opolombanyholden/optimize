{{-- Entité de l'arbre de l'annuaire, avec ses sous-entités (récursif). Variables : $e, $niveau, $parEnfant, $couleurs --}}
@php $enfants = $parEnfant[$e->id] ?? collect(); $c = $couleurs[min($niveau, count($couleurs) - 1)]; @endphp
<li class="org-noeud" data-texte="{{ $e->label }} {{ $e->code }} {{ $e->type?->label }} {{ $e->chef?->prenoms }} {{ $e->chef?->name }}">
    <div class="org-carte">
        @if($enfants->isNotEmpty())
            <button type="button" class="org-plier" aria-expanded="true" aria-label="Replier ou déplier {{ $e->label }}"><i class="fas fa-chevron-down"></i></button>
        @else
            <span class="org-plier" aria-hidden="true"></span>
        @endif
        <span class="org-ic" style="background:{{ $c }};"><i class="fas {{ $niveau === 0 ? 'fa-building' : ($enfants->isNotEmpty() ? 'fa-sitemap' : 'fa-users-rectangle') }}"></i></span>
        <div class="flex-grow-1" style="min-width:0;">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="{{ route('intranet.annuaire.services.show', $e) }}" class="org-nom">{{ $e->label }}</a>
                @if($e->type)<span class="org-type">{{ $e->type->label }}</span>@endif
                @if($e->code)<code style="font-size:.65rem;">{{ $e->code }}</code>@endif
            </div>
            <div class="org-meta mt-1">
                @if($e->chef)<span><i class="fas fa-user-tie me-1"></i>{{ trim($e->chef->prenoms.' '.$e->chef->name) }}</span>@endif
                <span><i class="fas fa-users me-1"></i>{{ $e->membres_count }} collaborateur{{ $e->membres_count > 1 ? 's' : '' }}</span>
                @if($e->enfants_count)<span><i class="fas fa-sitemap me-1"></i>{{ $e->enfants_count }} sous-entité{{ $e->enfants_count > 1 ? 's' : '' }}</span>@endif
            </div>
        </div>
    </div>
    @if($enfants->isNotEmpty() && $niveau < 15){{-- garde-fou contre une hiérarchie circulaire --}}
        <ul>
            @foreach($enfants as $sous)
                @include('intranet.annuaire.services._noeud', ['e' => $sous, 'niveau' => $niveau + 1])
            @endforeach
        </ul>
    @endif
</li>
