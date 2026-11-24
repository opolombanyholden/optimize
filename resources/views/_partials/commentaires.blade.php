{{-- Discussion d'un contenu : @include('_partials.commentaires', ['modele' => $x]) — droits : App\Support\Commentaires --}}
@php
    $cmType = \App\Support\Commentaires::type($modele);
    $cmMoi = auth()->user();
    $cmPeut = $cmType && \App\Support\Commentaires::peutCommenter($cmMoi, $modele);
    $cmRacines = $cmType && \App\Support\Commentaires::peutLire($cmMoi, $modele) ? $modele->discussion() : collect();
    $cmTotal = $cmRacines->sum(fn($c) => ($c->trashed() ? 0 : 1) + $c->reponses->count());
    $cmAgents = $cmPeut ? \App\Models\User::actif()->where('id', '!=', $cmMoi->id)->orderBy('prenoms')->orderBy('name')->get(['id', 'name', 'prenoms']) : collect();
    $cmErreurs = $errors->getBag('commentaire');
@endphp
@if($cmPeut || $cmTotal)
<section class="contact-detail-card mt-3 cm-bloc" id="commentaires">
    <h4 class="contact-detail-card-title"><i class="fas fa-comments"></i> Commentaires ({{ $cmTotal }})</h4>

    @if($cmPeut)
    <form method="POST" action="{{ route('commentaires.store', [$cmType, $modele->getKey()]) }}" class="cm-form mb-3" data-cm-form>
        @csrf
        @if($cmErreurs->any())<div class="alert alert-danger py-2 mb-2" style="font-size:.8rem;">{{ $cmErreurs->first() }}</div>@endif
        <label class="visually-hidden" for="cm-nouveau">Votre commentaire</label>
        <textarea name="contenu" id="cm-nouveau" class="form-control" rows="2" required maxlength="5000" placeholder="Écrire un commentaire…">{{ $cmErreurs->any() && !old('parent_id') ? old('contenu') : '' }}</textarea>
        <div class="d-flex flex-wrap gap-2 align-items-start mt-2">
            <details class="flex-grow-1">
                <summary>Signaler à des collègues, joindre des fichiers</summary>
                <div class="row g-2 mt-1">
                    <div class="col-md-6"><label class="form-label">Collègues à prévenir</label>
                        <select name="signaler[]" multiple placeholder="Choisir des collègues…" class="form-select">
                            @foreach($cmAgents as $a)<option value="{{ $a->id }}">{{ trim($a->prenoms.' '.$a->name) }}</option>@endforeach
                        </select>
                        <small class="form-hint">Seules les personnes ayant accès à ce contenu sont prévenues.</small></div>
                    <div class="col-md-6"><label class="form-label">Fichiers</label>
                        <input type="file" name="fichiers[]" multiple class="form-control" accept="{{ \App\Support\Fichiers::accept('piece') }}">
                        <small class="form-hint">Images ou documents, 20 Mo chacun.</small></div>
                </div>
            </details>
            @include('_partials.emoticones')
            <button class="btn btn-intranet btn-sm"><i class="fas fa-paper-plane me-2"></i>Publier</button>
        </div>
    </form>
    @elseif($cmType && !\App\Support\Commentaires::ouverts($modele))
    <p class="text-muted small"><i class="fas fa-lock me-1"></i> Les commentaires sont fermés sur ce contenu.</p>
    @endif

    @forelse($cmRacines as $c)
        @include('_partials.commentaire', ['c' => $c, 'racine' => true])
    @empty
        <p class="text-muted small mb-0">Aucun commentaire pour le moment.</p>
    @endforelse
</section>

@once
@push('styles')
<style>
.cm-bloc details > summary { line-height:1.5; font-size:.75rem; color:#64748B; cursor:pointer; width:fit-content; list-style:none; }
.cm-bloc details > summary::-webkit-details-marker { display:none; }
.cm-bloc details > summary:hover, .cm-bloc details[open] > summary { color:#4F46E5; }
.cm-bloc summary:focus-visible { outline:2px solid #4F46E5; outline-offset:2px; border-radius:3px; }
.cm-bloc .comment-text { white-space:pre-line; overflow-wrap:anywhere; }
.cm-bloc .comment-item { scroll-margin-top:90px; }
.cm-bloc .comment-item:target { background:#F5F3FF; border-radius:9px; }
.cm-reponses { margin-left:1rem; padding-left:.75rem; border-left:2px solid #E2E8F0; }
.cm-actions { display:flex; flex-wrap:wrap; gap:.9rem; margin-top:.3rem; align-items:flex-start; }
.cm-actions details[open] { flex-basis:100%; }
.cm-actions button.cm-lien { display:block; line-height:1.5; border:0; background:none; padding:0; font-size:.75rem; color:#64748B; }
.cm-actions button.cm-lien:hover { color:#DC2626; }
.cm-bloc .comment-avatar { background:var(--accent, #7C3AED); }
.comment-avatar img { width:100%; height:100%; object-fit:cover; border-radius:50%; }
</style>
@endpush
@push('scripts')
<script>
// Envoi « multipart » seulement si un fichier est joint ; pas de double envoi
document.querySelectorAll('[data-cm-form]').forEach(function (f) {
    f.addEventListener('submit', function () {
        const fichiers = f.querySelector('input[type=file]');
        if (fichiers) { if (fichiers.files.length) f.enctype = 'multipart/form-data'; else fichiers.disabled = true; }
        f.querySelectorAll('button').forEach(b => b.disabled = true);
    });
});
</script>
@endpush
@endonce
@endif
