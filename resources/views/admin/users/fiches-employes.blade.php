@extends('layouts.app')
@section('title', 'Fiches employés à créer')

@section('breadcrumb')
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item">Administration</li>
        <li class="breadcrumb-item"><a href="{{ route('admin.users.index') }}">Utilisateurs</a></li>
        <li class="breadcrumb-item active">Fiches employés</li>
    </ol>
@endsection

@section('content')
@php $aRattacher = $comptes->filter(fn($u) => $u->fiche_libre)->count(); @endphp
<div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h4 mb-1"><i class="fas fa-id-card me-2" style="color:#475569;"></i>Comptes sans fiche employé</h1>
        <p class="text-muted mb-0" style="font-size:.85rem;">
            {{ $stats['sans_fiche'] }} compte(s) sur {{ $stats['comptes'] }} n'ont pas de fiche RH : ils n'apparaissent pas dans les listes RH
            (absences, missions, compétences…) et ne peuvent pas y consulter leurs propres données.
        </p>
    </div>
    <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i> Utilisateurs</a>
</div>

<form method="GET" class="card data-card mb-3"><div class="card-body py-2">
    <div class="row g-2 align-items-center">
        <div class="col-md-6"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Nom, email, matricule…"></div>
        <div class="col-md-3">
            <select name="statut" class="form-select" data-natif>
                <option value="">Tous les comptes</option>
                <option value="1" @selected(request('statut') === '1')>Actifs</option>
                <option value="0" @selected(request('statut') === '0')>Désactivés</option>
            </select>
        </div>
        <div class="col-md-1"><button class="btn btn-outline-primary w-100" title="Filtrer"><i class="fas fa-search"></i></button></div>
    </div>
</div></form>

@if($comptes->isEmpty())
    <div class="card data-card"><div class="card-body text-center text-muted py-5">
        <i class="fas fa-circle-check fa-2x mb-2 d-block text-success"></i>
        {{ request()->hasAny(['q', 'statut']) ? 'Aucun compte sans fiche ne correspond à ces filtres.' : 'Tous les comptes ont leur fiche employé.' }}
    </div></div>
@else
<form action="{{ route('admin.users.fiches-employes.store') }}" method="POST" id="feForm">
    @csrf
    <div class="card data-card">
        <div class="fe-barre">
            <label class="form-check mb-0 d-flex align-items-center gap-2">
                <input type="checkbox" class="form-check-input mt-0" id="feTout">
                <span>Tout sélectionner ({{ $comptes->count() }})</span>
            </label>
            <span class="text-muted ms-2" style="font-size:.8rem;">
                {{ $comptes->count() - $aRattacher }} fiche(s) à créer · {{ $aRattacher }} compte(s) à rattacher à une fiche existante
            </span>
            <button class="btn btn-primary ms-auto" id="feValider" disabled>
                <i class="fas fa-id-card me-1"></i><span id="feLibelle">Créer les fiches</span>
            </button>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size:.85rem;">
                <thead style="background:#F8FAFC;"><tr>
                    <th class="ps-3" style="width:36px;"></th><th>Compte</th><th>Email</th><th>Matricule</th><th>Statut</th><th>Ce qui sera fait</th>
                </tr></thead>
                <tbody>
                @foreach($comptes as $u)
                    <tr>
                        <td class="ps-3"><input type="checkbox" class="form-check-input fe-choix" name="users[]" value="{{ $u->id }}" id="fe-{{ $u->id }}"></td>
                        <td><label for="fe-{{ $u->id }}" class="mb-0"><strong>{{ $u->prenoms }} {{ $u->name }}</strong>
                            @if($u->poste)<div class="text-muted" style="font-size:.72rem;">{{ $u->poste }}</div>@endif</label></td>
                        <td><code style="background:#F1F5F9; padding:.1rem .35rem; border-radius:3px;">{{ $u->email }}</code></td>
                        <td>{{ $u->matricule ?: '—' }}</td>
                        <td>@if($u->statut)<span class="badge bg-success">Actif</span>@else<span class="badge bg-secondary">Désactivé</span>@endif</td>
                        <td>
                            @if($u->fiche_libre)
                                <span class="fe-action fe-rattacher"><i class="fas fa-link me-1"></i>Rattacher à la fiche de {{ trim($u->fiche_libre->prenoms.' '.$u->fiche_libre->noms) }}</span>
                                <div class="text-muted" style="font-size:.7rem;">même {{ $u->fiche_libre->email && mb_strtolower($u->fiche_libre->email) === mb_strtolower($u->email) ? 'email' : 'matricule' }}</div>
                            @else
                                <span class="fe-action fe-creer"><i class="fas fa-plus me-1"></i>Nouvelle fiche</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <p class="text-muted mt-2" style="font-size:.78rem;">
        La fiche reprend le nom, les prénoms, l'email, le contact, le matricule et le poste du compte ; les RH la complètent ensuite dans RH › Employés.
    </p>
</form>
@endif
@endsection

@push('styles')
<style>
.fe-barre { display:flex; flex-wrap:wrap; align-items:center; gap:.5rem; padding:.75rem 1rem; border-bottom:1px solid #F1F5F9; position:sticky; top:0; background:#fff; z-index:2; }
.fe-action { display:inline-flex; white-space:nowrap; align-items:center; border-radius:999px; padding:.15rem .6rem; font-size:.75rem; font-weight:600; }
.fe-creer { background:#ECFDF5; color:#047857; }
.fe-rattacher { background:#EFF6FF; color:#1D4ED8; }
</style>
@endpush

@push('scripts')
<script>
(function () {
    const tout = document.getElementById('feTout');
    if (!tout) return;
    const choix = [...document.querySelectorAll('.fe-choix')];
    const btn = document.getElementById('feValider'), lib = document.getElementById('feLibelle');
    function maj() {
        const n = choix.filter(c => c.checked).length;
        btn.disabled = !n;
        lib.textContent = n ? 'Créer les fiches (' + n + ')' : 'Créer les fiches';
        tout.checked = n === choix.length; tout.indeterminate = n > 0 && n < choix.length;
    }
    tout.addEventListener('change', () => { choix.forEach(c => c.checked = tout.checked); maj(); });
    choix.forEach(c => c.addEventListener('change', maj));
    document.getElementById('feForm').addEventListener('submit', function (e) {
        const n = choix.filter(c => c.checked).length;
        if (!confirm('Créer ou rattacher la fiche employé de ' + n + ' compte(s) ?')) { e.preventDefault(); return; }
        btn.disabled = true; lib.textContent = 'Traitement…';
    });
    maj();
})();
</script>
@endpush
