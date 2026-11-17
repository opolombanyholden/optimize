@extends('layouts.app')
@section('title', 'Tableau de bord — Stock')
@push('styles')
<style>
a.stock-carte-lien { color: inherit; text-decoration: none; cursor: pointer; transition: box-shadow .15s, transform .15s; }
a.stock-carte-lien:hover { box-shadow: 0 4px 14px rgba(15,23,42,.08); transform: translateY(-1px); }
a.stock-carte-lien:focus-visible, .stock-ligne-lien a:focus-visible { outline: 2px solid #4F46E5; outline-offset: 2px; }
tr.stock-ligne-lien { position: relative; cursor: pointer; }
tr.stock-ligne-lien:hover > td { background: #F8FAFC; }
</style>
@endpush
@section('content')
<div class="page-header d-flex justify-content-between align-items-start mb-4">
    <div><h1 class="h3 mb-1"><i class="fas fa-boxes-stacked text-muted me-2"></i> Gestion des stocks</h1>
        <p class="text-muted mb-0">Vue d'ensemble : alertes, mouvements, inventaires.</p></div>
    <div class="d-flex gap-2">
        <a href="{{ route('appro.stock.emplacements') }}" class="btn btn-outline-secondary"><i class="fas fa-warehouse me-1"></i> Par emplacement</a>
        <a href="{{ route('appro.stock.mouvements') }}" class="btn btn-outline-secondary"><i class="fas fa-arrow-right-arrow-left me-1"></i> Mouvements</a>
        <a href="{{ route('appro.inventaires.index') }}" class="btn btn-primary"><i class="fas fa-clipboard-check me-1"></i> Inventaires</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3"><a href="{{ route('referentiel.catalogue.index', ['stock' => 'rupture']) }}" class="card data-card p-3 stock-carte-lien"><small class="text-muted">Ruptures</small>
        <h3 class="mb-0 text-danger">{{ $nbRuptures }}</h3></a></div>
    <div class="col-md-3"><a href="{{ route('referentiel.catalogue.index', ['alerte' => 'oui']) }}" class="card data-card p-3 stock-carte-lien"><small class="text-muted">Alertes</small>
        <h3 class="mb-0 text-warning">{{ $nbAlertes }}</h3></a></div>
    <div class="col-md-3"><a href="{{ route('referentiel.catalogue.index', ['type' => \App\Models\Produit::TYPE_BIEN]) }}" class="card data-card p-3 stock-carte-lien"><small class="text-muted">Valeur du stock (XAF)</small>
        <h3 class="mb-0">{{ number_format((float) $valeurStock, 0, ',', ' ') }}</h3></a></div>
    <div class="col-md-3"><a href="{{ route('appro.stock.emplacements') }}" class="card data-card p-3 stock-carte-lien"><small class="text-muted">Emplacements actifs</small>
        <h3 class="mb-0">{{ $nbEmplacements }}</h3></a></div>
</div>

<div class="row g-3">
    <div class="col-md-6">
        <div class="card data-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><i class="fas fa-triangle-exclamation text-danger me-2"></i> Ruptures & alertes</h6>
            </div>
            <div class="table-responsive"><table class="table table-sm mb-0">
                <thead class="table-light"><tr><th>Article</th><th>Famille</th><th class="text-end">Stock</th><th>État</th></tr></thead>
                <tbody>
                    @foreach($ruptures as $p)
                        <tr class="stock-ligne-lien">
                            <td><a href="{{ route('referentiel.catalogue.show', $p) }}" class="stretched-link text-reset text-decoration-none"><code class="small">{{ $p->code }}</code> {{ $p->designation }}</a></td>
                            <td><small>{{ $p->famille?->libelle ?? '—' }}</small></td>
                            <td class="text-end fw-bold text-danger">{{ number_format((float) $p->stock_actuel, 2, ',', ' ') }}</td>
                            <td><span class="badge bg-danger">Rupture</span></td>
                        </tr>
                    @endforeach
                    @foreach($alertes->reject(fn($a) => $a->etat_stock === 'rupture')->take(10) as $p)
                        <tr class="stock-ligne-lien">
                            <td><a href="{{ route('referentiel.catalogue.show', $p) }}" class="stretched-link text-reset text-decoration-none"><code class="small">{{ $p->code }}</code> {{ $p->designation }}</a></td>
                            <td><small>{{ $p->famille?->libelle ?? '—' }}</small></td>
                            <td class="text-end fw-bold text-warning">{{ number_format((float) $p->stock_actuel, 2, ',', ' ') }}</td>
                            <td><span class="badge bg-warning text-dark">Alerte</span></td>
                        </tr>
                    @endforeach
                    @if($ruptures->isEmpty() && $alertes->isEmpty())
                        <tr><td colspan="4" class="text-center text-muted py-3">Aucune alerte 🎉</td></tr>
                    @endif
                </tbody>
            </table></div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card data-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><i class="fas fa-history me-2"></i> Derniers mouvements</h6>
                <a href="{{ route('appro.stock.mouvements') }}" class="small">Tout voir →</a>
            </div>
            <div class="table-responsive"><table class="table table-sm mb-0">
                <thead class="table-light"><tr><th>Date</th><th>Article</th><th>Type</th><th class="text-end">Qté</th><th>Emplacement</th></tr></thead>
                <tbody>
                    @foreach($derniers as $m)
                        <tr class="{{ $m->produit_id ? 'stock-ligne-lien' : '' }}">
                            <td><small>{{ $m->created_at?->format('d/m H:i') }}</small></td>
                            <td><small>@if($m->produit_id)<a href="{{ route('appro.stock.mouvements', ['produit' => $m->produit_id]) }}" class="stretched-link text-reset text-decoration-none" title="Mouvements de cet article">{{ $m->produit?->designation }}</a>@else{{ $m->produit?->designation }}@endif</small></td>
                            <td><span class="badge bg-{{ $m->type_couleur }}">{{ \App\Models\ProduitMouvement::TYPES[$m->type] ?? $m->type }}</span></td>
                            <td class="text-end fw-semibold">{{ $m->type === 'sortie' ? '-' : '+' }}{{ number_format((float) $m->quantite, 2, ',', ' ') }}</td>
                            <td><small>{{ $m->emplacement?->libelle ?? '—' }}</small></td>
                        </tr>
                    @endforeach
                    @if($derniers->isEmpty())
                        <tr><td colspan="5" class="text-center text-muted py-3">Aucun mouvement.</td></tr>
                    @endif
                </tbody>
            </table></div>
        </div>
    </div>
</div>
@endsection
