{{-- Bandeau « Vue filtrée sur un collaborateur » (voir App\Support\FiltreCollaborateur) --}}
@php $fcCible = \App\Support\FiltreCollaborateur::cible(); @endphp
@if($fcCible && !request()->routeIs('supervision.*'))
    @php
        $fcNom = \App\Http\Controllers\FiltreCollaborateurController::nom($fcCible);
        $fcPageFiltree = \App\Support\FiltreCollaborateur::actif() || request()->routeIs('social.dashboard');
    @endphp
    <div class="fc-bandeau" role="status">
        <span class="fc-avatar">{{ mb_strtoupper(mb_substr($fcCible->prenoms ?: $fcCible->name, 0, 1).mb_substr($fcCible->name, 0, 1)) }}</span>
        <div class="fc-texte">
            <strong>Vue filtrée : {{ $fcNom }}</strong>
            <span>
                @if($fcPageFiltree)
                    Seuls les éléments créés par {{ $fcCible->prenoms ?: $fcCible->name }} ou qui concernent cette personne (assignation, participation, dossier RH) sont affichés.
                @else
                    Le filtre s'applique aux listes (annonces, tâches, RH…) ; cette page n'est pas filtrée.
                @endif
            </span>
        </div>
        <div class="fc-actions">
            @role('super-admin')
                <a href="{{ route('supervision.messagerie', $fcCible->id) }}" class="btn btn-sm fc-btn"><i class="fas fa-comments me-1"></i>Messagerie</a>
                <a href="{{ route('supervision.mails', $fcCible->id) }}" class="btn btn-sm fc-btn"><i class="fas fa-envelope me-1"></i>Mails</a>
            @endrole
            <button type="button" class="btn btn-sm fc-btn" data-bs-toggle="modal" data-bs-target="#fcModale"><i class="fas fa-user-pen me-1"></i>Changer</button>
            <form action="{{ route('filtre-collaborateur.retirer') }}" method="POST" class="d-inline">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-sm fc-retirer"><i class="fas fa-xmark me-1"></i>Retirer le filtre</button>
            </form>
        </div>
    </div>
@endif
