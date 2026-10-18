{{-- Dossier GED (Intranet › Ressources) d'une entité ou d'une équipe : l'ouvrir, ou le créer s'il n'existe pas --}}
@if($dossier)
    <a href="{{ route('intranet.ressources.index', ['dossier' => $dossier->id]) }}" class="btn btn-light"><i class="fas fa-folder-open me-1"></i> Ouvrir le dossier</a>
@elseif($peut)
    <form method="POST" action="{{ $action }}" class="d-inline">@csrf
        <button class="btn btn-light" title="Créer le dossier dans Intranet › Ressources"><i class="fas fa-folder-plus me-1"></i> Créer le dossier</button>
    </form>
@endif
