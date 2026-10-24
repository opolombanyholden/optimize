@extends('layouts.app')
@section('title', $idee->titre)
@section('breadcrumb')
<ol class="breadcrumb mb-0"><li class="breadcrumb-item"><a href="{{ route('intranet.idees.index') }}">Boîte à idées</a></li><li class="breadcrumb-item active">{{ \Illuminate\Support\Str::limit($idee->titre, 40) }}</li></ol>
@endsection
@php
    use App\Models\Intranet\Idee;
    [$lib, $coul, $ic] = $idee->statut_info;
    $moi = auth()->user(); $auteur = (int) $idee->created_by === $moi->id;
    $soutenue = $idee->estLikeParUser($moi);
@endphp

@section('content')
<div class="row g-3">
    <div class="col-12 col-xl-8">
        <div class="card data-card mb-3"><div class="card-body">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="fw-semibold" style="color:{{ $coul }};"><i class="fas {{ $ic }} me-1"></i>{{ $lib }}</span>
                @if($idee->categorie)<span class="badge bg-light text-muted">{{ Idee::CATEGORIES[$idee->categorie] ?? $idee->categorie }}</span>@endif
                <div class="ms-auto d-flex gap-1">
                    @if(($auteur && $idee->statut === 'proposee') || $moi->can('update:idee'))<a href="{{ route('intranet.idees.edit', $idee) }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-pen"></i></a>@endif
                    @if(($auteur && $idee->statut === 'proposee') || $moi->can('delete:idee'))<form method="POST" action="{{ route('intranet.idees.destroy', $idee) }}" onsubmit="return confirm('Supprimer cette idée ?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button></form>@endif
                </div>
            </div>
            <h1 class="h4 fw-bold">{{ $idee->titre }}</h1>
            <div class="d-flex align-items-center gap-2 small text-muted mb-3">@include('social._avatar-actif', ['u' => $idee->auteur, 't' => 26]) {{ trim(($idee->auteur->prenoms ?? '').' '.($idee->auteur->name ?? '')) }} · {{ $idee->created_at->translatedFormat('j F Y') }}</div>
            <div style="white-space:pre-line;">{{ $idee->description }}</div>
            <div class="d-flex align-items-center gap-2 mt-3">
                <form method="POST" action="{{ route('intranet.idees.soutenir', $idee) }}">@csrf<button class="btn btn-sm {{ $soutenue ? 'btn-warning' : 'btn-outline-warning' }}" @disabled($auteur)><i class="fas fa-thumbs-up me-1"></i>{{ $soutenue ? 'Vous soutenez' : 'Soutenir' }}</button></form>
                <span class="small text-muted">{{ $idee->totalLikes() }} soutien{{ $idee->totalLikes() > 1 ? 's' : '' }}</span>
            </div>
        </div></div>

        @if($idee->reponse || $idee->traitePar)
        <div class="card data-card mb-3" style="border-left:4px solid {{ $coul }};"><div class="card-body">
            <div class="small text-muted mb-1">Réponse de {{ trim(($idee->traitePar->prenoms ?? '').' '.($idee->traitePar->name ?? '')) }} · {{ $idee->traite_le?->translatedFormat('j F Y') }}</div>
            <div style="white-space:pre-line;">{{ $idee->reponse ?: $lib }}</div>
        </div></div>
        @endif

        <div class="card data-card" id="commentaires">
            <div class="card-header"><h5 class="mb-0"><i class="far fa-comments me-2 text-muted"></i>Échanges ({{ $idee->commentaires->count() }})</h5></div>
            <div class="card-body">
                @foreach($idee->commentaires as $cm)
                    <div class="d-flex gap-2 mb-3">@include('social._avatar-actif', ['u' => $cm->auteur, 't' => 30])
                        <div class="p-2 rounded-3 flex-grow-1" style="background:#F8FAFC;"><div class="small fw-semibold">{{ trim(($cm->auteur->prenoms ?? '').' '.($cm->auteur->name ?? '')) }} <span class="text-muted fw-normal">· {{ $cm->created_at->diffForHumans() }}</span></div><div class="small" style="white-space:pre-line;">{{ $cm->contenu }}</div></div></div>
                @endforeach
                <form method="POST" action="{{ route('intranet.idees.commenter', $idee) }}" class="d-flex gap-2">@csrf
                    <textarea name="contenu" class="form-control form-control-sm" rows="2" required maxlength="3000" placeholder="Enrichir l'idée, poser une question…"></textarea>
                    <button class="btn btn-sm btn-primary align-self-end">Envoyer</button></form>
            </div>
        </div>
    </div>
    <div class="col-12 col-xl-4">
        @can('validate:idee')
            @unless($auteur)
            <form method="POST" action="{{ route('intranet.idees.decider', $idee) }}" class="card data-card">@csrf
                <div class="card-header"><h5 class="mb-0"><i class="fas fa-gavel me-2 text-muted"></i>Décision</h5></div>
                <div class="card-body">
                    <div class="d-grid gap-1 mb-2">
                        @foreach(['en_etude', 'validee', 'realisee', 'rejetee'] as $k)
                            @php [$l, $cl, $ico] = Idee::STATUTS[$k]; @endphp
                            <label class="d-flex align-items-center gap-2 p-2 border rounded"><input type="radio" class="form-check-input mt-0" name="statut" value="{{ $k }}" @checked($idee->statut === $k) required><i class="fas {{ $ico }}" style="color:{{ $cl }};"></i>{{ $l }}</label>
                        @endforeach
                    </div>
                    <textarea name="reponse" class="form-control form-control-sm @error('reponse') is-invalid @enderror" rows="3" maxlength="3000" placeholder="Réponse à l'auteur (obligatoire si non retenue)">{{ old('reponse', $idee->reponse) }}</textarea>
                    @error('reponse')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <button class="btn btn-sm btn-primary w-100 mt-2">Enregistrer la décision</button>
                    <div class="small text-muted mt-2">« Validée » ou « Réalisée » : l'auteur reçoit les points « Idée d'amélioration validée » du challenge.</div>
                </div>
            </form>
            @endunless
        @endcan
    </div>
</div>
@endsection
