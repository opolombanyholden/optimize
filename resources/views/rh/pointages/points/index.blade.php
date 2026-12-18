@extends('layouts.app')
@section('title', 'Points de pointage')
@section('breadcrumb')
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Accueil</a></li>
        <li class="breadcrumb-item">RH</li>
        <li class="breadcrumb-item active">Points de pointage</li>
    </ol>
@endsection
@section('content')
<div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h3 mb-1"><i class="fas fa-qrcode me-2 text-muted"></i>Points de pointage</h1>
        <p class="text-muted mb-0">Un QR code par lieu, à imprimer ou à afficher sur un écran.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        @if($points->where('actif', true)->where('qr_imprime_actif', true)->count() > 1)
            <div class="dropdown">
                <button class="btn btn-outline-primary dropdown-toggle" data-bs-toggle="dropdown"><i class="fas fa-print me-1"></i>Imprimer tous les QR</button>
                <ul class="dropdown-menu dropdown-menu-end">
                    @foreach(\App\Http\Controllers\RH\PointPointageController::FORMATS as $f => $l)<li><a class="dropdown-item" target="_blank" rel="noopener" href="{{ route('rh.pointages.points.imprimer-tous', ['format' => $f]) }}">{{ $l }}</a></li>@endforeach
                </ul>
            </div>
        @endif
        <a href="{{ route('rh.pointages.points.create') }}" class="btn btn-primary"><i class="fas fa-plus me-1"></i>Nouveau point</a>
    </div>
</div>

@if($sansFiche || $sansPin || $sansSuperieur)
<div class="alert alert-warning">
    <strong>À compléter pour que tout le monde puisse pointer :</strong>
    <ul class="mb-0">
        @if($sansFiche)<li><strong>{{ $sansFiche }}</strong> compte(s) actif(s) sans fiche employé active : ces personnes ne peuvent pas pointer. <a href="{{ route('rh.employees.index') }}">Ouvrir les employés</a></li>@endif
        @if($sansPin)<li><strong>{{ $sansPin }}</strong> employé(s) sans PIN : ils ne peuvent pointer qu'en étant connectés. Chacun choisit son PIN dans Mon compte › Sécurité.</li>@endif
        @if($sansSuperieur)<li><strong>{{ $sansSuperieur }}</strong> employé(s) sans supérieur : leurs pointages à distance devront être validés par la RH dans « Pointages ».</li>@endif
    </ul>
</div>
@endif

<div class="row g-3">
    @forelse($points as $p)
    <div class="col-12 col-md-6 col-xxl-4">
        <div class="card data-card h-100 {{ $p->actif ? '' : 'opacity-75' }}">
            <div class="card-body d-flex gap-3">
                @if($p->actif && $p->qr_imprime_actif)
                    <img src="{{ route('rh.pointages.points.image', $p) }}" alt="QR code de {{ $p->nom }}" width="120" height="120" loading="lazy" class="border rounded flex-shrink-0" style="background:#fff;">
                @else
                    <div class="border rounded flex-shrink-0 d-flex align-items-center justify-content-center text-muted text-center small p-2" style="width:120px;height:120px;background:#F8FAFC;">{{ $p->actif ? 'Écran seulement' : 'Fermé' }}</div>
                @endif
                <div style="min-width:0;">
                    <h2 class="h5 mb-1" style="overflow-wrap:anywhere;">{{ $p->nom }}</h2>
                    @if($p->emplacement)<div class="text-muted small">{{ $p->emplacement }}</div>@endif
                    @if($p->organisation)<div class="text-muted small"><i class="fas fa-sitemap me-1"></i>{{ $p->organisation->label }}</div>@endif
                    <div class="mt-2 d-flex flex-wrap gap-1">
                        <span class="badge bg-{{ $p->actif ? 'success' : 'secondary' }}">{{ $p->actif ? 'Ouvert' : 'Fermé' }}</span>
                        @if($p->controle_position)<span class="badge bg-info text-dark"><i class="fas fa-location-dot me-1"></i>Position vérifiée à {{ $p->rayon }} m</span>@else<span class="badge bg-warning text-dark">Position non vérifiée</span>@endif
                    </div>
                </div>
            </div>
            <div class="card-footer d-flex flex-wrap gap-2">
                @if($p->actif)
                    @if($p->qr_imprime_actif)
                    <div class="dropdown">
                        <button class="btn btn-sm btn-primary dropdown-toggle" data-bs-toggle="dropdown"><i class="fas fa-print me-1"></i>Imprimer</button>
                        <ul class="dropdown-menu">
                            @foreach(\App\Http\Controllers\RH\PointPointageController::FORMATS as $f => $l)<li><a class="dropdown-item" target="_blank" rel="noopener" href="{{ route('rh.pointages.points.imprimer', ['point' => $p, 'format' => $f]) }}">{{ $l }}</a></li>@endforeach
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="{{ route('rh.pointages.points.imprimer', ['point' => $p, 'format' => 'a4', 'telecharger' => 1]) }}">Télécharger l'affiche (PDF)</a></li>
                            <li><a class="dropdown-item" href="{{ route('rh.pointages.points.image', ['point' => $p, 'telecharger' => 1]) }}">Télécharger le QR (image PNG)</a></li>
                        </ul>
                    </div>
                    @endif
                    <a href="{{ $p->urlEcran() }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary"><i class="fas fa-tv me-1"></i>Afficher</a>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-copier="{{ $p->urlEcran() }}"><i class="fas fa-link me-1"></i><span>Copier l'adresse d'écran</span></button>
                @endif
                <div class="dropdown ms-auto">
                    <button class="btn btn-sm btn-light" data-bs-toggle="dropdown" aria-label="Autres actions pour {{ $p->nom }}"><i class="fas fa-ellipsis-vertical"></i></button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="{{ route('rh.pointages.points.edit', $p) }}"><i class="fas fa-pen fa-fw me-1"></i>Modifier</a></li>
                        <li><form method="POST" action="{{ route('rh.pointages.points.remplacer-qr', $p) }}" onsubmit="return confirm('Remplacer le QR imprimé ? Les affiches déjà posées ne fonctionneront plus.');">@csrf<button class="dropdown-item"><i class="fas fa-rotate fa-fw me-1"></i>Remplacer le QR imprimé</button></form></li>
                        <li><form method="POST" action="{{ route('rh.pointages.points.remplacer-ecran', $p) }}" onsubmit="return confirm('Changer l\'adresse d\'écran ? Les écrans ouverts sur l\'ancienne adresse s\'arrêteront.');">@csrf<button class="dropdown-item"><i class="fas fa-tv fa-fw me-1"></i>Changer l'adresse d'écran</button></form></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><form method="POST" action="{{ route('rh.pointages.points.destroy', $p) }}" onsubmit="return confirm('Supprimer ce point ? Ses QR ne fonctionneront plus. Les pointages déjà enregistrés sont conservés.');">@csrf @method('DELETE')<button class="dropdown-item text-danger"><i class="fas fa-trash fa-fw me-1"></i>Supprimer</button></form></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    @empty
    <div class="col-12"><div class="card data-card"><div class="card-body text-center py-5">
        <i class="fas fa-qrcode fa-3x text-muted opacity-50 mb-3 d-block"></i>
        <p class="mb-3">Aucun point de pointage. Créez le premier, par exemple « Siège, hall d'entrée ».</p>
        <a href="{{ route('rh.pointages.points.create') }}" class="btn btn-primary"><i class="fas fa-plus me-1"></i>Nouveau point</a>
    </div></div></div>
    @endforelse
</div>

<p class="text-muted small mt-3 mb-0"><i class="fas fa-circle-info me-1"></i>L'adresse d'écran s'ouvre sans connexion sur une télévision, une tablette ou un ordinateur d'accueil. Ne la diffusez pas aux agents : elle donne accès au QR à distance.</p>
@endsection
@push('scripts')
<script>
document.querySelectorAll('[data-copier]').forEach(function (b) {
    b.addEventListener('click', async function () {
        const s = b.querySelector('span'), avant = s.textContent;
        try { await navigator.clipboard.writeText(b.dataset.copier); s.textContent = 'Adresse copiée'; setTimeout(() => s.textContent = avant, 2000); }
        catch (e) { prompt('Copiez cette adresse :', b.dataset.copier); }
    });
});
</script>
@endpush
