@extends('layouts.app')
@section('title', $projet->nom . ' — Commissions')

@section('breadcrumb')
<ol class="breadcrumb mb-0" style="font-size:.78rem;">
    <li class="breadcrumb-item"><a href="{{ route('projet.dashboard') }}">Projets</a></li>
    <li class="breadcrumb-item"><a href="{{ route('projet.overview', $projet) }}">{{ $projet->nom }}</a></li>
    <li class="breadcrumb-item active">Commissions</li>
</ol>
@endsection

@php
    $nomComplet = fn($u) => trim($u->prenoms.' '.$u->name);
    $initiales = fn($u) => mb_strtoupper(mb_substr($u->prenoms ?: $u->name, 0, 1).mb_substr($u->name, 0, 1));
@endphp

@section('content')
<div class="page-intranet" style="--accent: #0D9488;">

    @include('projet._partials.projet-header', ['projet' => $projet, 'currentPage' => 'commissions'])

    <div class="page-header-intranet d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h1 class="page-title">
                <span class="page-title-icon" style="background: linear-gradient(135deg,#0D9488,#0F766E);"><i class="fas fa-people-group"></i></span>
                Commissions — {{ $projet->nom }}
            </h1>
            <p class="page-subtitle">Groupes de travail du projet et éléments qui leur sont confiés</p>
        </div>
        @if($gestion)
        <button class="btn btn-intranet" style="background:linear-gradient(135deg,#0D9488,#0F766E);" onclick="ouvrirCommission(null)">
            <i class="fas fa-plus me-2"></i> Nouvelle commission
        </button>
        @endif
    </div>

    @if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    @if($commissions->isEmpty())
    <div class="empty-state">
        <div class="empty-state-icon" style="background:#F0FDFA;"><i class="fas fa-people-group" style="color:#0D9488;"></i></div>
        <h3>Aucune commission</h3>
        <p>Une commission réunit un responsable, un adjoint et des membres autour d'une partie du projet.</p>
    </div>
    @endif

    <div class="row g-4">
        @foreach($commissions as $c)
        @php
            $dirige = $c->estDirigeePar(auth()->user());
            $donnees = ['url' => route('projet.commissions.update', [$projet, $c]), 'nom' => $c->nom, 'mission' => $c->mission,
                'responsable' => $c->responsable?->id, 'adjoint' => $c->adjoint?->id, 'membres' => $c->membres->pluck('id'),
                'phases' => $c->phases->pluck('id'), 'jalons' => $c->jalons->pluck('id'), 'taches' => $c->taches->pluck('id')];
        @endphp
        <div class="col-lg-6" id="commission-{{ $c->id }}" style="scroll-margin-top:90px;">
            <div class="contact-detail-card h-100">
                <div class="d-flex align-items-start gap-2 mb-2">
                    <h4 class="contact-detail-card-title mb-0 flex-grow-1"><i class="fas fa-people-group"></i> {{ $c->nom }}</h4>
                    @if($gestion || $dirige)
                    <button class="btn btn-light btn-sm" title="Modifier" aria-label="Modifier" data-commission="{{ json_encode($donnees) }}" onclick="ouvrirCommission(JSON.parse(this.dataset.commission))"><i class="fas fa-pen-to-square"></i></button>
                    @endif
                    @if($gestion)
                    <form action="{{ route('projet.commissions.destroy', [$projet, $c]) }}" method="POST" onsubmit="return confirm('Supprimer cette commission ? Ses phases, jalons et tâches restent dans le projet.');">
                        @csrf @method('DELETE')
                        <button class="btn btn-light btn-sm text-danger" title="Supprimer" aria-label="Supprimer"><i class="fas fa-trash"></i></button>
                    </form>
                    @endif
                </div>
                @if($c->mission)<p style="font-size:.82rem;color:#475569;white-space:pre-line;">{{ $c->mission }}</p>@endif

                @foreach([['Responsable', $c->responsable, '#7C3AED'], ['Responsable adjoint', $c->adjoint, '#0891B2']] as [$titre, $u, $couleur])
                <div class="contact-mini mb-2">
                    <div class="contact-mini-avatar contact-avatar-letters" style="background:{{ $u ? $couleur : '#CBD5E1' }};">{{ $u ? $initiales($u) : '—' }}</div>
                    <div><div class="contact-mini-name">{{ $u ? $nomComplet($u) : 'Non désigné' }}</div><div class="contact-mini-poste">{{ $titre }}</div></div>
                </div>
                @endforeach

                <div class="form-hint fw-bold mt-3">Membres ({{ $c->membres->count() }})</div>
                <div class="d-flex flex-wrap gap-1 mt-1">
                    @forelse($c->membres as $m)<span class="badge-soft">{{ $nomComplet($m) }}</span>@empty <small class="text-muted">Aucun membre</small>@endforelse
                </div>

                <div class="form-hint fw-bold mt-3">Éléments confiés</div>
                <ul class="list-unstyled mb-0" style="font-size:.82rem;">
                    @foreach($c->phases as $p)
                    <li class="py-1"><i class="fas fa-sitemap fa-fw text-muted"></i> <a href="{{ route('projet.wbs.show', [$projet, $p]) }}">{{ $p->nom }}</a> <small class="text-muted">Phase · {{ $p->avancement_real }} %</small></li>
                    @endforeach
                    @foreach($c->jalons as $j)
                    <li class="py-1"><i class="fas fa-flag-checkered fa-fw text-muted"></i> <a href="{{ route('projet.jalons.show', [$projet, $j]) }}">{{ $j->titre }}</a> <small class="text-muted">Jalon · {{ $j->date_prevue?->format('d/m/Y') }}</small></li>
                    @endforeach
                    @foreach($c->taches as $t)
                    <li class="py-1"><i class="fas fa-list-check fa-fw text-muted"></i> <a href="{{ route('intranet.taches.show', $t) }}">{{ $t->titre }}</a> <small class="text-muted">Tâche · {{ $t->avancement }} %</small></li>
                    @endforeach
                    @if($c->phases->isEmpty() && $c->jalons->isEmpty() && $c->taches->isEmpty())<li class="text-muted">Rien pour le moment</li>@endif
                </ul>
            </div>
        </div>
        @endforeach
    </div>
</div>

<div class="modal fade" id="modalCommission" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form id="commissionForm" method="POST" class="modal-content" action="{{ route('projet.commissions.store', $projet) }}">
            @csrf
            <input type="hidden" name="_method" id="commissionMethode" value="POST">
            <div class="modal-header"><h5 class="modal-title" id="commissionTitre">Nouvelle commission</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
            <div class="modal-body">
                @if($gestion)
                <div class="mb-3"><label class="form-label" for="comNom">Nom <span class="text-danger">*</span></label>
                    <input type="text" name="nom" id="comNom" class="form-control" maxlength="150" required placeholder="ex : Commission logistique"></div>
                @endif
                <div class="mb-3"><label class="form-label" for="comMission">Mission</label>
                    <textarea name="mission" id="comMission" rows="3" maxlength="5000" class="form-control"></textarea></div>
                <div class="row g-3">
                    @if($gestion)
                    @foreach(['responsable' => 'Responsable', 'adjoint' => 'Responsable adjoint'] as $cle => $lib)
                    <div class="col-md-6"><label class="form-label">{{ $lib }}</label>
                        <select name="{{ $cle }}_id" data-com="{{ $cle }}">
                            <option value="">— Aucun —</option>
                            @foreach($utilisateurs as $u)<option value="{{ $u->id }}">{{ $nomComplet($u) }}</option>@endforeach
                        </select></div>
                    @endforeach
                    @endif
                    <div class="col-12"><label class="form-label">Membres</label>
                        <select name="membres[]" data-com="membres" multiple placeholder="Choisir les membres…">
                            @foreach($utilisateurs as $u)<option value="{{ $u->id }}">{{ $nomComplet($u) }}</option>@endforeach
                        </select>
                        <small class="form-hint">Les personnes de la commission font partie du projet : elles y ont accès comme les membres de l'équipe.</small></div>
                </div>
                @if($gestion)
                <fieldset class="mt-3" style="border:1px solid #E2E8F0;border-radius:9px;padding:.85rem;">
                    <legend style="font-size:.72rem;font-weight:700;color:#475569;text-transform:uppercase;padding:0;margin-bottom:.5rem;width:100%;">Éléments confiés</legend>
                    <input type="hidden" name="elements" value="1">
                    @foreach(['phases' => ['Phases', $projet->phases, 'nom'], 'jalons' => ['Jalons', $projet->jalons, 'titre'], 'taches' => ['Tâches', $projet->taches, 'titre']] as $cle => [$lib, $liste, $champ])
                    <div class="mb-2"><label class="form-label">{{ $lib }}</label>
                        <select name="{{ $cle }}[]" data-com="{{ $cle }}" multiple placeholder="Aucun élément choisi">
                            @foreach($liste as $e)<option value="{{ $e->id }}">{{ $e->$champ }}{{ $e->commission ? ' ('.$e->commission->nom.')' : '' }}</option>@endforeach
                        </select></div>
                    @endforeach
                    <small class="form-hint">Un élément n'appartient qu'à une commission : le choisir ici le retire de la précédente. Les tâches d'une phase ou d'un jalon confié suivent, sauf si elles ont leur propre commission.</small>
                </fieldset>
                @endif
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-intranet" style="background:linear-gradient(135deg,#0D9488,#0F766E);"><i class="fas fa-save me-2"></i> Enregistrer</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.min.css" rel="stylesheet">
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
<script>
(function () {
    const modale = document.getElementById('modalCommission'), form = document.getElementById('commissionForm');
    const creation = form.action;
    let courant = null;

    window.ouvrirCommission = function (c) {
        courant = c;
        form.action = c ? c.url : creation;
        document.getElementById('commissionMethode').value = c ? 'PUT' : 'POST';
        document.getElementById('commissionTitre').textContent = c ? 'Modifier la commission' : 'Nouvelle commission';
        const nom = document.getElementById('comNom');
        if (nom) nom.value = c ? c.nom : '';
        document.getElementById('comMission').value = c ? (c.mission || '') : '';
        new bootstrap.Modal(modale).show();
    };

    modale.addEventListener('shown.bs.modal', function () {
        form.querySelectorAll('select[data-com]').forEach(function (el) {
            const ts = el.tomselect || new TomSelect(el, el.multiple
                ? { plugins: ['remove_button', 'checkbox_options'], maxOptions: 1000, dropdownParent: 'body' }
                : { allowEmptyOption: true, maxOptions: 1000, dropdownParent: 'body' });
            const v = courant ? courant[el.dataset.com] : null;
            ts.setValue(el.multiple ? (v || []).map(String) : String(v || ''), true);
        });
    });
})();
</script>
@endpush
