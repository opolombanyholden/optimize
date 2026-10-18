@extends('layouts.app')

@section('title', 'Photos de profil')

@section('breadcrumb')
<ol class="breadcrumb mb-0">
    <li class="breadcrumb-item"><a href="{{ route('rh.dashboard') }}">RH</a></li>
    <li class="breadcrumb-item active">Photos de profil</li>
</ol>
@endsection

@push('styles')
<style>
.pp-grille { display:grid; grid-template-columns:repeat(auto-fill, minmax(220px, 1fr)); gap:1rem; }
.pp-carte { background:#fff; border:1px solid #E2E8F0; border-radius:14px; overflow:hidden; display:flex; flex-direction:column; }
.pp-carte img { width:100%; aspect-ratio:1; object-fit:cover; background:#F1F5F9; cursor:zoom-in; }
.pp-carte .corps { padding:.7rem .8rem; flex:1; }
.pp-carte .nom { font-weight:600; font-size:.9rem; color:#0F172A; }
.pp-carte .meta { font-size:.75rem; color:#64748B; }
.pp-carte .actions { display:flex; gap:.4rem; padding:0 .8rem .8rem; }
</style>
@endpush

@section('content')
<div class="page-intranet">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h4 mb-0">Photos de profil</h1>
            <div class="text-muted" style="font-size:.85rem;">Vérifiez que chaque photo est professionnelle et que le visage est bien visible avant qu'elle soit montrée à tous.</div>
        </div>
        @if($sansPhoto)<span class="badge text-bg-light border" style="font-size:.78rem;"><i class="fas fa-user-slash me-1"></i>{{ $sansPhoto }} collaborateur(s) actif(s) sans photo valable</span>@endif
    </div>

    @if($errors->any())<div class="alert alert-danger">@foreach($errors->all() as $err)<div>{{ $err }}</div>@endforeach</div>@endif

    <ul class="nav nav-pills mb-3">
        @foreach(['en_attente' => 'À valider', 'validee' => 'Validées', 'refusee' => 'Refusées'] as $k => $lib)
            <li class="nav-item"><a class="nav-link {{ $filtre === $k ? 'active' : '' }}" href="{{ route('rh.photos-profil.index', ['statut' => $k]) }}">{{ $lib }} <span class="badge {{ $filtre === $k ? 'text-bg-light' : 'text-bg-secondary' }}">{{ $compteurs[$k] ?? 0 }}</span></a></li>
        @endforeach
    </ul>

    @if($photos->isEmpty())
        <div class="text-center text-muted py-5 border rounded-3 bg-white">
            <i class="fas fa-camera fa-2x mb-2 d-block opacity-50"></i>
            {{ $filtre === 'en_attente' ? 'Aucune photo à valider.' : 'Aucune photo dans cette catégorie.' }}
        </div>
    @else
        <div class="pp-grille">
            @foreach($photos as $p)
                @php $url = asset('storage/'.$p->profile_photo_path); $nom = trim($p->prenoms.' '.$p->name); @endphp
                <div class="pp-carte">
                    <a href="{{ $url }}" target="_blank" rel="noopener" title="Voir en grand"><img src="{{ $url }}" alt="Photo de {{ $nom }}" loading="lazy"></a>
                    <div class="corps">
                        <div class="nom">{{ $nom }}</div>
                        <div class="meta">{{ $p->poste ?: $p->email }}</div>
                        <div class="meta">Déposée le {{ $p->updated_at?->format('d/m/Y à H:i') }}</div>
                        @if($p->photo_statut === 'refusee')<div class="meta text-danger mt-1">{{ $p->photo_motif }}</div>@endif
                    </div>
                    <div class="actions">
                        @if($p->photo_statut !== 'validee')
                            <form method="POST" action="{{ route('rh.photos-profil.valider', $p) }}" class="flex-fill">@csrf
                                <button class="btn btn-sm btn-success w-100"><i class="fas fa-check me-1"></i>Valider</button></form>
                        @endif
                        @if($p->photo_statut !== 'refusee')
                            <button type="button" class="btn btn-sm btn-outline-danger flex-fill" data-refuser="{{ route('rh.photos-profil.refuser', $p) }}" data-nom="{{ $nom }}"><i class="fas fa-xmark me-1"></i>Refuser</button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
        @if($photos->hasPages())<div class="mt-3">{{ $photos->links() }}</div>@endif
    @endif
</div>

<div class="modal fade" id="modalRefus" tabindex="-1" aria-labelledby="modalRefusTitre">
    <div class="modal-dialog">
        <form class="modal-content" method="POST" id="formRefus">
            @csrf
            <div class="modal-header"><h5 class="modal-title" id="modalRefusTitre">Refuser la photo</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
            <div class="modal-body">
                <p class="text-muted" style="font-size:.85rem;">La raison est montrée à <strong id="refusNom"></strong>, qui sera invité(e) à déposer une autre photo.</p>
                @foreach($motifs as $i => $m)
                    <div class="form-check mb-1"><input class="form-check-input" type="radio" name="choix" id="motif{{ $i }}" value="{{ $m }}"><label class="form-check-label" for="motif{{ $i }}" style="font-size:.88rem;">{{ $m }}</label></div>
                @endforeach
                <div class="form-check mb-1"><input class="form-check-input" type="radio" name="choix" id="motifAutre" value=""><label class="form-check-label" for="motifAutre" style="font-size:.88rem;">Autre raison</label></div>
                <input type="hidden" name="motif" id="refusMotif">
                <textarea class="form-control mt-2" id="refusLibre" rows="2" maxlength="255" placeholder="Précisez la raison" hidden></textarea>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button><button class="btn btn-danger">Refuser la photo</button></div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const mod = new bootstrap.Modal(document.getElementById('modalRefus')), form = document.getElementById('formRefus'), libre = document.getElementById('refusLibre');
    document.querySelectorAll('[data-refuser]').forEach(b => b.addEventListener('click', function () {
        form.action = b.dataset.refuser; document.getElementById('refusNom').textContent = b.dataset.nom;
        form.reset(); libre.hidden = true; mod.show();
    }));
    form.querySelectorAll('input[name="choix"]').forEach(r => r.addEventListener('change', function () { libre.hidden = this.value !== ''; if (!libre.hidden) libre.focus(); }));
    form.addEventListener('submit', function (e) {
        const choix = form.querySelector('input[name="choix"]:checked');
        const motif = choix ? (choix.value || libre.value.trim()) : '';
        if (!motif) { e.preventDefault(); alert('Indiquez la raison du refus.'); return; }
        document.getElementById('refusMotif').value = motif;
    });
})();
</script>
@endpush
