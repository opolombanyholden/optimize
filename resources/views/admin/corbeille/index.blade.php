@extends('layouts.app')

@section('title', 'Corbeille')

@section('breadcrumb')
<ol class="breadcrumb mb-0">
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item">Administration</li>
    <li class="breadcrumb-item active">Corbeille</li>
</ol>
@endsection

@push('styles')
<style>
.cb-types { background:#fff; border:1px solid #E2E8F0; border-radius:12px; padding:.5rem; position:sticky; top:76px; max-height:calc(100vh - 100px); overflow:auto; }
.cb-types a { display:flex; justify-content:space-between; align-items:center; gap:.5rem; padding:.45rem .6rem; border-radius:8px; color:#334155; text-decoration:none; font-size:.84rem; }
.cb-types a:hover { background:#F1F5F9; }
.cb-types a.active { background:#EEF2FF; color:#3730A3; font-weight:600; }
.cb-types .n { font-size:.72rem; background:#F1F5F9; color:#475569; border-radius:999px; padding:.05rem .5rem; font-weight:600; }
.cb-types a.active .n { background:#C7D2FE; color:#3730A3; }
.cb-table td, .cb-table th { font-size:.84rem; vertical-align:middle; }
.cb-type { font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.04em; color:#64748B; }
.cb-barre { display:none; }
.cb-barre.visible { display:flex; }
#cbDetail dl { display:grid; grid-template-columns:minmax(120px, 30%) 1fr; gap:.3rem .8rem; font-size:.82rem; margin:0; }
#cbDetail dt { color:#64748B; font-weight:600; word-break:break-word; }
#cbDetail dd { margin:0; word-break:break-word; }
@media (max-width: 991.98px) { .cb-types { position:static; max-height:none; } }
</style>
@endpush

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h4 mb-1"><i class="fas fa-trash-can me-2 text-danger"></i>Corbeille</h1>
        <p class="text-muted mb-0" style="font-size:.85rem;">Tout ce que les utilisateurs suppriment arrive ici. Restaurez un élément ou supprimez-le définitivement. Réservé aux super-administrateurs.</p>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-3">
        <nav class="cb-types" aria-label="Types d'éléments">
            <a href="{{ route('admin.corbeille.index') }}" class="{{ $type ? '' : 'active' }}"><span><i class="fas fa-clock-rotate-left me-1"></i>Dernières suppressions</span><span class="n">{{ $total }}</span></a>
            @forelse($comptes as $cle => $c)
                <a href="{{ route('admin.corbeille.index', ['type' => $cle]) }}" class="{{ $type === $cle ? 'active' : '' }}"><span>{{ $c['nom'] }}</span><span class="n">{{ $c['nombre'] }}</span></a>
            @empty
                <div class="text-muted p-2" style="font-size:.8rem;">La corbeille est vide.</div>
            @endforelse
        </nav>
    </div>

    <div class="col-lg-9">
        <div class="card">
            <div class="card-body pb-2">
                <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
                    @if($type)<input type="hidden" name="type" value="{{ $type }}">@endif
                    <input type="search" name="q" value="{{ $q }}" class="form-control" style="max-width:320px;" placeholder="Rechercher un nom, un titre…" aria-label="Rechercher dans la corbeille">
                    <button class="btn btn-outline-primary"><i class="fas fa-magnifying-glass"></i><span class="visually-hidden">Rechercher</span></button>
                    <span class="ms-auto text-muted" style="font-size:.8rem;">
                        {{ $type ? $nomType : 'Toutes catégories' }} · {{ $elements->total() }} élément(s)
                    </span>
                    @if($type && $elements->total())
                        <button type="submit" form="cbFormVider" class="btn btn-sm btn-outline-danger"><i class="fas fa-broom me-1"></i>Vider « {{ $nomType }} »</button>
                    @endif
                </form>
                @unless($type)
                    <div class="form-text">Cette vue montre les suppressions enregistrées depuis la mise en service de la corbeille. Les éléments supprimés auparavant sont visibles dans leur catégorie, à gauche.</div>
                @endunless
            </div>

            <form method="POST" id="cbForm">
                @csrf
                <input type="hidden" name="_method" id="cbMethode" value="POST">
                <input type="hidden" name="type" id="cbType" value="{{ $type }}">
                <div class="cb-barre align-items-center gap-2 px-3 py-2 border-top bg-light" id="cbBarre">
                    <span id="cbCompte" style="font-size:.82rem;"></span>
                    <button type="button" class="btn btn-sm btn-success" data-action="restaurer"><i class="fas fa-rotate-left me-1"></i>Restaurer</button>
                    <button type="button" class="btn btn-sm btn-danger" data-action="supprimer"><i class="fas fa-trash me-1"></i>Supprimer définitivement</button>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0 cb-table">
                        <thead class="table-light">
                            <tr>
                                <th style="width:36px;">@if($type)<input type="checkbox" class="form-check-input" id="cbTout" aria-label="Tout sélectionner">@endif</th>
                                <th>Élément</th>
                                <th>Supprimé par</th>
                                <th>Le</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($elements as $e)
                            <tr>
                                <td>@if($type)<input type="checkbox" class="form-check-input cb-choix" name="ids[]" value="{{ $e['id'] }}" aria-label="Sélectionner {{ $e['libelle'] }}">@endif</td>
                                <td>
                                    <div class="cb-type">{{ $e['nomType'] }}</div>
                                    <div class="fw-semibold">{{ $e['libelle'] }}</div>
                                </td>
                                <td>{{ $e['par'] ?? '—' }}</td>
                                <td class="text-nowrap" title="{{ $e['date']?->format('d/m/Y H:i') }}">{{ $e['date']?->diffForHumans() ?? '—' }}</td>
                                <td class="text-end text-nowrap">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-detail="{{ route('admin.corbeille.show', [$e['type'], $e['id']]) }}" aria-label="Voir le détail de {{ $e['libelle'] }}"><i class="fas fa-eye"></i></button>
                                    <button type="button" class="btn btn-sm btn-outline-success" data-un="restaurer" data-type="{{ $e['type'] }}" data-id="{{ $e['id'] }}" title="Restaurer" aria-label="Restaurer {{ $e['libelle'] }}"><i class="fas fa-rotate-left"></i></button>
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-un="supprimer" data-type="{{ $e['type'] }}" data-id="{{ $e['id'] }}" data-libelle="{{ $e['libelle'] }}" title="Supprimer définitivement" aria-label="Supprimer définitivement {{ $e['libelle'] }}"><i class="fas fa-trash"></i></button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-5">{{ $q !== '' ? 'Aucun élément ne correspond à cette recherche.' : 'Rien dans la corbeille.' }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </form>
            @if($elements->hasPages())<div class="card-body py-2">{{ $elements->links() }}</div>@endif
        </div>
    </div>
</div>

@if($type)
<form method="POST" action="{{ route('admin.corbeille.vider') }}" id="cbFormVider" onsubmit="return confirm('Supprimer définitivement TOUS les éléments « {{ addslashes($nomType) }} » de la corbeille ? Cette action est irréversible.');">
    @csrf @method('DELETE')<input type="hidden" name="type" value="{{ $type }}">
</form>
@endif

<div class="modal fade" id="cbDetailModal" tabindex="-1" aria-labelledby="cbDetailTitre">
    <div class="modal-dialog modal-lg modal-dialog-scrollable modal-fullscreen-sm-down"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title" id="cbDetailTitre">Détail</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
        <div class="modal-body" id="cbDetail"></div>
    </div></div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const form = document.getElementById('cbForm');
    const URLS = { restaurer: @json(route('admin.corbeille.restaurer')), supprimer: @json(route('admin.corbeille.supprimer')) };
    const barre = document.getElementById('cbBarre');
    const choix = () => [...document.querySelectorAll('.cb-choix:checked')];
    function maj() { const n = choix().length; barre.classList.toggle('visible', n > 0); document.getElementById('cbCompte').textContent = n + ' sélectionné(s)'; }
    document.querySelectorAll('.cb-choix').forEach(c => c.addEventListener('change', maj));
    document.getElementById('cbTout')?.addEventListener('change', function () { document.querySelectorAll('.cb-choix').forEach(c => c.checked = this.checked); maj(); });

    function envoyer(action, type, ids) {
        if (action === 'supprimer' && !confirm('Supprimer définitivement ' + (ids.length > 1 ? ids.length + ' éléments' : 'cet élément') + ' ? Cette action est irréversible.')) return;
        form.action = URLS[action];
        document.getElementById('cbMethode').value = action === 'supprimer' ? 'DELETE' : 'POST';
        document.getElementById('cbType').value = type;
        form.querySelectorAll('input[name="ids[]"][type=hidden]').forEach(i => i.remove());
        if (ids) {
            document.querySelectorAll('.cb-choix').forEach(c => c.disabled = true);
            ids.forEach(id => { const i = document.createElement('input'); i.type = 'hidden'; i.name = 'ids[]'; i.value = id; form.appendChild(i); });
        }
        form.submit();
    }
    barre.querySelectorAll('[data-action]').forEach(b => b.addEventListener('click', () => envoyer(b.dataset.action, document.getElementById('cbType').value, choix().map(c => c.value))));
    document.querySelectorAll('[data-un]').forEach(b => b.addEventListener('click', () => envoyer(b.dataset.un, b.dataset.type, [b.dataset.id])));

    // Détail
    const modal = new bootstrap.Modal(document.getElementById('cbDetailModal'));
    const zone = document.getElementById('cbDetail');
    document.querySelectorAll('[data-detail]').forEach(b => b.addEventListener('click', function () {
        zone.textContent = 'Chargement…'; modal.show();
        fetch(b.dataset.detail, { headers: { Accept: 'application/json' } }).then(r => r.json()).then(function (d) {
            document.getElementById('cbDetailTitre').textContent = d.type + ' — ' + d.libelle;
            const dl = document.createElement('dl');
            Object.entries(d.champs).forEach(([k, v]) => { const dt = document.createElement('dt'); dt.textContent = k; const dd = document.createElement('dd'); dd.textContent = v; dl.append(dt, dd); });
            zone.textContent = ''; zone.appendChild(dl);
        }).catch(() => zone.textContent = 'Détail indisponible.');
    }));
})();
</script>
@endpush
