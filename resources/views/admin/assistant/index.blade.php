@extends('layouts.app')

@section('title', 'Assistant — apprentissage')

@section('breadcrumb')
<ol class="breadcrumb mb-0">
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item">Administration</li>
    <li class="breadcrumb-item active">Assistant</li>
</ol>
@endsection

@push('styles')
<style>
.as-stat { background:#fff; border:1px solid #E2E8F0; border-radius:12px; padding:.8rem 1rem; height:100%; }
.as-stat .v { font-size:1.5rem; font-weight:700; line-height:1.2; }
.as-stat .l { font-size:.76rem; color:#64748B; }
.as-barre { display:flex; height:8px; border-radius:999px; overflow:hidden; background:#F1F5F9; margin-top:.5rem; }
.as-table td, .as-table th { font-size:.84rem; vertical-align:middle; }
.as-expr { font-weight:600; }
.as-ex { font-size:.76rem; color:#64748B; }
.as-param { display:inline-block; font-size:.72rem; background:#F1F5F9; color:#334155; border-radius:6px; padding:.05rem .4rem; margin:.1rem .15rem 0 0; }
</style>
@endpush

@section('content')
@php $total = max(1, $stats['local'] + $stats['claude'] + $stats['aucun']); @endphp
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
        <h1 class="h4 mb-1"><i class="fas fa-wand-magic-sparkles me-2 text-primary"></i>Assistant OptimiZe — apprentissage</h1>
        <p class="text-muted mb-0" style="font-size:.86rem;">Le moteur local apprend des questions des utilisateurs : une question résolue {{ \App\Services\Assistant\Apprentissage::SEUIL_VALIDATION }} fois de la même façon par Claude, sans avis négatif, est validée automatiquement. Vous pouvez aussi valider, corriger ou rejeter les expressions, et associer à un outil les questions non comprises.</p>
    </div>
    <button type="button" class="btn btn-primary" data-associer=""><i class="fas fa-plus me-1"></i>Ajouter une expression</button>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3"><div class="as-stat"><div class="v">{{ $stats['questions'] }}</div><div class="l">questions posées (30 jours)</div></div></div>
    <div class="col-6 col-lg-3"><div class="as-stat">
        <div class="v">{{ round($stats['local'] * 100 / $total) }} %</div><div class="l">répondues par le moteur local</div>
        <div class="as-barre" title="Local {{ $stats['local'] }} · Claude {{ $stats['claude'] }} · Non comprises {{ $stats['aucun'] }}">
            <span style="width:{{ $stats['local'] * 100 / $total }}%; background:#10B981;"></span>
            <span style="width:{{ $stats['claude'] * 100 / $total }}%; background:#6366F1;"></span>
            <span style="width:{{ $stats['aucun'] * 100 / $total }}%; background:#F59E0B;"></span>
        </div>
    </div></div>
    <div class="col-6 col-lg-3"><div class="as-stat"><div class="v">{{ $stats['claude'] }} <span class="text-muted" style="font-size:.9rem;">/ {{ $stats['aucun'] }}</span></div><div class="l">réponses de Claude / non comprises</div></div></div>
    <div class="col-6 col-lg-3"><div class="as-stat"><div class="v"><span class="text-success">{{ $stats['utiles'] }}</span> <span class="text-muted" style="font-size:.9rem;">/</span> <span class="text-danger">{{ $stats['inutiles'] }}</span></div><div class="l">avis utiles / incorrects</div></div></div>
</div>

<div class="row g-4">
    <div class="col-xl-7">
        <div class="card">
            <div class="card-header bg-white">
                <ul class="nav nav-tabs card-header-tabs">
                    @foreach(['proposee' => 'Proposées', 'validee' => 'Validées', 'rejetee' => 'Rejetées'] as $s => $lib)
                        <li class="nav-item"><a class="nav-link {{ $statut === $s ? 'active' : '' }}" href="{{ route('admin.assistant.index', ['statut' => $s]) }}">{{ $lib }} <span class="badge text-bg-light">{{ $compteurs[$s] ?? 0 }}</span></a></li>
                    @endforeach
                </ul>
            </div>
            <div class="table-responsive">
                <table class="table as-table mb-0">
                    <thead><tr><th>Expression</th><th>Résolution</th><th class="text-center" title="Résolutions identiques / avis négatifs">Occ.</th><th></th></tr></thead>
                    <tbody>
                    @forelse($expressions as $e)
                        <tr>
                            <td>
                                <div class="as-expr">{{ $e->expression }}</div>
                                @if($e->exemple && \App\Services\Assistant\Comprehension::normaliser($e->exemple) !== $e->exemple)<div class="as-ex">« {{ \Illuminate\Support\Str::limit($e->exemple, 90) }} »</div>@endif
                                <div class="as-ex">{{ $e->source === 'admin' ? 'Ajoutée par un administrateur' : 'Apprise de Claude' }}@if($e->validateur) · {{ trim($e->validateur->prenoms.' '.$e->validateur->name) }}@endif · {{ $e->updated_at->diffForHumans() }}</div>
                            </td>
                            <td>
                                <strong>{{ $outils[$e->outil]['libelle'] ?? $e->outil }}</strong><br>
                                @foreach($e->parametres ?? [] as $k => $v)<span class="as-param">{{ $k }} : {{ $v }}</span>@endforeach
                            </td>
                            <td class="text-center">{{ $e->occurrences }}@if($e->avis_negatifs) <span class="text-danger" title="Avis négatifs">/ {{ $e->avis_negatifs }}</span>@endif</td>
                            <td class="text-end text-nowrap">
                                @if($e->statut !== 'validee')
                                    <form method="POST" action="{{ route('admin.assistant.statut', $e) }}" class="d-inline">@csrf @method('PATCH')<input type="hidden" name="statut" value="validee"><button class="btn btn-sm btn-outline-success" title="Valider" aria-label="Valider"><i class="fas fa-check"></i></button></form>
                                @endif
                                <button type="button" class="btn btn-sm btn-outline-secondary" title="Corriger" aria-label="Corriger"
                                        data-modifier="{{ route('admin.assistant.update', $e) }}" data-expression="{{ $e->expression }}" data-outil="{{ $e->outil }}" data-parametres='@json((object) ($e->parametres ?? []))'><i class="fas fa-pen"></i></button>
                                @if($e->statut !== 'rejetee')
                                    <form method="POST" action="{{ route('admin.assistant.statut', $e) }}" class="d-inline">@csrf @method('PATCH')<input type="hidden" name="statut" value="rejetee"><button class="btn btn-sm btn-outline-warning" title="Rejeter" aria-label="Rejeter"><i class="fas fa-ban"></i></button></form>
                                @endif
                                <form method="POST" action="{{ route('admin.assistant.destroy', $e) }}" class="d-inline" onsubmit="return confirm('Supprimer cette expression ?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" title="Supprimer" aria-label="Supprimer"><i class="fas fa-trash"></i></button></form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">
                            @switch($statut)
                                @case('proposee') Aucune expression en attente. Les questions résolues par Claude apparaîtront ici. @break
                                @case('validee') Aucune expression validée pour l'instant. @break
                                @default Aucune expression rejetée.
                            @endswitch
                        </td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if($expressions->hasPages())<div class="card-footer bg-white">{{ $expressions->links() }}</div>@endif
        </div>
    </div>

    <div class="col-xl-5">
        <div class="card">
            <div class="card-header bg-white"><strong>Questions fréquentes non comprises</strong> <span class="text-muted" style="font-size:.78rem;">(90 jours)</span></div>
            <ul class="list-group list-group-flush">
                @forelse($nonComprises as $q)
                    <li class="list-group-item d-flex align-items-center gap-2">
                        <div class="flex-grow-1" style="min-width:0;">
                            <div style="font-size:.86rem;">{{ $q->question }}</div>
                            <div class="as-ex">{{ $q->n }} fois · {{ $q->conversations }} conversation(s) · {{ \Carbon\Carbon::parse($q->derniere)->diffForHumans() }}</div>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-primary text-nowrap" data-associer="{{ $q->question }}"><i class="fas fa-link me-1"></i>Associer</button>
                        <form method="POST" action="{{ route('admin.assistant.ignorer') }}" class="d-inline">@csrf<input type="hidden" name="question" value="{{ $q->question }}"><button class="btn btn-sm btn-outline-secondary" title="Ignorer cette question" aria-label="Ignorer"><i class="fas fa-eye-slash"></i></button></form>
                    </li>
                @empty
                    <li class="list-group-item text-muted text-center py-4" style="font-size:.86rem;">Toutes les questions récentes ont été comprises.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>

{{-- Modale : ajouter / associer / corriger une expression --}}
<div class="modal fade" id="modalExpression" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" method="POST" id="formExpression">
            @csrf
            <input type="hidden" name="_method" id="feMethode" value="POST">
            <div class="modal-header"><h5 class="modal-title" id="feTitre">Ajouter une expression</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label" for="feExpression">Question</label>
                    <input type="text" class="form-control" name="expression" id="feExpression" maxlength="300" required placeholder="ex. quels dossiers dois-je valider">
                    <div class="form-text">Comprise aussi quand la question posée est très proche (mêmes mots).</div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="feOutil">Répondre avec</label>
                    <select class="form-select" name="outil" id="feOutil" required>
                        @foreach($outils as $nom => $o)<option value="{{ $nom }}">{{ $o['libelle'] }}</option>@endforeach
                    </select>
                </div>
                <div id="feParametres" class="row g-2"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-primary">Valider l'expression</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const OUTILS = @json($outils);
    const URL_AJOUT = @json(route('admin.assistant.store'));
    const LIBELLES = { portee: 'Portée', statut: 'Statut', periode: 'Période', priorite: 'Priorité', projet: 'Projet', recherche: 'Mots recherchés' };
    const modale = new bootstrap.Modal(document.getElementById('modalExpression'));
    const form = document.getElementById('formExpression'), outil = document.getElementById('feOutil'), zone = document.getElementById('feParametres'), expr = document.getElementById('feExpression');

    function champs(valeurs) {
        zone.innerHTML = '';
        Object.entries(OUTILS[outil.value].parametres).forEach(function ([cle, p]) {
            const col = document.createElement('div'); col.className = 'col-6';
            const lab = document.createElement('label'); lab.className = 'form-label mb-1'; lab.style.fontSize = '.8rem'; lab.textContent = LIBELLES[cle] || cle; lab.htmlFor = 'fep_' + cle;
            let ch;
            if (p.enum) {
                ch = document.createElement('select'); ch.className = 'form-select form-select-sm';
                ch.add(new Option('— par défaut —', ''));
                p.enum.forEach(v => ch.add(new Option(v.replace(/_/g, ' '), v)));
            } else { ch = document.createElement('input'); ch.type = 'text'; ch.className = 'form-control form-control-sm'; ch.maxLength = 120; }
            ch.name = 'parametres[' + cle + ']'; ch.id = 'fep_' + cle; ch.value = (valeurs || {})[cle] || ''; if (p.description) ch.title = p.description;
            col.append(lab, ch); zone.appendChild(col);
        });
    }
    outil.addEventListener('change', () => champs({}));

    document.querySelectorAll('[data-associer]').forEach(b => b.addEventListener('click', function () {
        form.action = URL_AJOUT; document.getElementById('feMethode').value = 'POST';
        document.getElementById('feTitre').textContent = b.dataset.associer ? 'Associer la question à un outil' : 'Ajouter une expression';
        expr.value = b.dataset.associer; expr.readOnly = false; outil.selectedIndex = 0; champs({});
        modale.show();
    }));
    document.querySelectorAll('[data-modifier]').forEach(b => b.addEventListener('click', function () {
        form.action = b.dataset.modifier; document.getElementById('feMethode').value = 'PUT';
        document.getElementById('feTitre').textContent = 'Corriger l\'expression';
        expr.value = b.dataset.expression; expr.readOnly = true; outil.value = b.dataset.outil; champs(JSON.parse(b.dataset.parametres || '{}'));
        modale.show();
    }));
})();
</script>
@endpush
