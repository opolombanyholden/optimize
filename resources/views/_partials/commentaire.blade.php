{{-- Un commentaire et ses réponses (voir _partials/commentaires) --}}
@php $cmAuteur = $c->auteur; $cmNom = trim(($cmAuteur->prenoms ?? '').' '.($cmAuteur->name ?? 'Ancien collaborateur')); @endphp
<div class="comment-item" id="commentaire-{{ $c->id }}">
    @php $cmPhoto = $cmAuteur?->photoUrl(); @endphp
    <div class="comment-avatar">@if($cmPhoto && !$c->trashed())<img src="{{ $cmPhoto }}" alt="" data-i="{{ mb_strtoupper(mb_substr($cmNom, 0, 1)) }}" onerror="this.replaceWith(this.dataset.i)">@else{{ mb_strtoupper(mb_substr($cmNom, 0, 1)) }}@endif</div>
    <div class="comment-body">
        @if($c->trashed())
        <div class="comment-text fst-italic text-muted">Commentaire supprimé</div>
        @else
        <div class="comment-header">
            <strong>{{ $cmNom }}</strong>
            <span class="comment-date" title="{{ $c->created_at->format('d/m/Y H:i') }}">{{ $c->created_at->diffForHumans() }}{{ $c->modifie_le ? ' · modifié' : '' }}</span>
        </div>
        <div class="comment-text">{{ $c->contenu }}</div>
        @if($c->piecesJointes->count())
        <div class="d-flex flex-wrap gap-2 mt-1">
            @foreach($c->piecesJointes as $pj)
            <a href="{{ $pj->url }}" target="_blank" rel="noopener" class="badge-soft" style="text-decoration:none;"><i class="fas fa-paperclip me-1"></i>{{ $pj->nom_original }}</a>
            @endforeach
        </div>
        @endif
        <div class="cm-actions">
            @if($racine && $cmPeut)
            <details @if($cmErreurs->any() && (int) old('parent_id') === $c->id) open @endif>
                <summary>Répondre</summary>
                <form method="POST" action="{{ route('commentaires.store', [$cmType, $modele->getKey()]) }}" class="mt-2" data-cm-form>
                    @csrf <input type="hidden" name="parent_id" value="{{ $c->id }}">
                    <textarea name="contenu" class="form-control mb-2" rows="2" required maxlength="5000" aria-label="Votre réponse" placeholder="Votre réponse…">{{ (int) old('parent_id') === $c->id ? old('contenu') : '' }}</textarea>
                    <div class="d-flex gap-2 align-items-center"><button class="btn btn-intranet btn-sm">Répondre</button>@include('_partials.emoticones')</div>
                </form>
            </details>
            @endif
            @if(\App\Support\Commentaires::peutModifier($cmMoi, $c, $modele))
            <details>
                <summary>Modifier</summary>
                <form method="POST" action="{{ route('commentaires.update', $c) }}" class="mt-2" data-cm-form>
                    @csrf @method('PUT')
                    <textarea name="contenu" class="form-control mb-2" rows="3" required maxlength="5000" aria-label="Modifier le commentaire">{{ $c->contenu }}</textarea>
                    <div class="d-flex gap-2 align-items-center"><button class="btn btn-intranet btn-sm">Enregistrer</button>@include('_partials.emoticones')</div>
                </form>
            </details>
            @endif
            @if(\App\Support\Commentaires::peutSupprimer($cmMoi, $c, $modele))
            <form method="POST" action="{{ route('commentaires.destroy', $c) }}" onsubmit="return confirm('Supprimer ce commentaire ?');">
                @csrf @method('DELETE') <button class="cm-lien">Supprimer</button>
            </form>
            @endif
        </div>
        @endif
        @if($racine && $c->reponses->count())
        <div class="cm-reponses mt-2">
            @foreach($c->reponses as $r)
                @include('_partials.commentaire', ['c' => $r, 'racine' => false])
            @endforeach
        </div>
        @endif
    </div>
</div>
