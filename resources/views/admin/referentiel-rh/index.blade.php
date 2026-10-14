@extends('layouts.app')

@section('title', $meta['libelle'])

@php
    $groupe   = $meta['group'] ?? 'Référentiels RH';
    $estRh    = in_array($groupe, ['Référentiels RH', 'Localisation administrative'], true);
    $filtres  = request()->only('q', 'statut');
    $aFiltre  = request()->filled('q') || request()->filled('statut');
    // Champs supplémentaires affichés en colonne (couleur et drapeau sont montrés à côté du libellé)
    $colsListe = array_values(array_filter($meta['extras'], fn($e) => !in_array($e['champ'], ['couleur', 'drapeau_emoji', 'icone'], true)));
    $colsFichier = array_merge(['code', 'libelle'], array_keys(array_filter(['description' => $meta['col']['description'], 'ordre' => $meta['col']['ordre'], 'statut' => $meta['col']['statut']])), array_column($meta['extras'], 'champ'));
    if (!$meta['col']['code']) $colsFichier = array_values(array_diff($colsFichier, ['code']));
@endphp

@section('breadcrumb')
<ol class="breadcrumb mb-0" style="font-size:.78rem;">
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item">{{ $estRh ? 'RH & Paiement' : 'Administration' }}</li>
    <li class="breadcrumb-item">{{ $groupe }}</li>
    <li class="breadcrumb-item active">{{ $meta['libelle'] }}</li>
</ol>
@endsection

@push('styles')
<style>
.empty-state .btn i { font-size: inherit; display: inline; margin-bottom: 0; opacity: 1; color: inherit; }
    .ref-icon { width:44px; height:44px; border-radius:10px; display:flex; align-items:center; justify-content:center; background:#EEF2FF; color:#4F46E5; font-size:1.1rem; flex-shrink:0; }
    .ref-stat { background:#fff; border-radius:12px; box-shadow:0 1px 3px rgba(0,0,0,.06); padding:.85rem 1rem; display:flex; align-items:center; gap:.75rem; }
    .ref-stat .val { font-size:1.35rem; font-weight:700; color:#1E293B; line-height:1; }
    .ref-stat .lbl { font-size:.75rem; color:#64748B; }
    @media (max-width: 575.98px) { .ref-stat { padding:.65rem .75rem; } .ref-stat .stats-icon { display:none; } .ref-stat .val { font-size:1.15rem; } }
    .ref-code { font-family:ui-monospace, SFMono-Regular, Menlo, monospace; font-size:.78rem; background:#F1F5F9; color:#334155; padding:.15rem .5rem; border-radius:4px; }
    .ref-table td { padding-top:.7rem; padding-bottom:.7rem; }
    .ref-table .desc { font-size:.75rem; color:#94A3B8; max-width:520px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    @media (max-width: 767.98px) { .ref-table .desc { max-width:45vw; } .ref-table .ps-3 { padding-left:.75rem !important; } }
    .ref-actions { white-space:nowrap; }
.ref-pastille { width:12px; height:12px; border-radius:4px; flex-shrink:0; box-shadow:inset 0 0 0 1px rgba(0,0,0,.08); }
    .ref-actions .btn { width:30px; height:30px; padding:0; display:inline-flex; align-items:center; justify-content:center; }
</style>
@endpush

@section('content')
{{-- ══ En-tête ══ --}}
<div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div class="d-flex align-items-center gap-3">
        <div class="ref-icon"><i class="fas {{ $meta['icon'] }}"></i></div>
        <div>
            <h1>{{ $meta['libelle'] }}</h1>
            <p class="text-muted mb-0" style="font-size:.85rem;">{{ $groupe }} · liste de valeurs proposée dans les formulaires</p>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <div class="btn-group">
            <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown"><i class="fas fa-file-export me-1"></i> Exporter</button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="{{ route('admin.referentiel-rh.export', [$meta['type']] + $filtres + ['format' => 'xlsx']) }}"><i class="fas fa-file-excel me-2 text-success"></i>Excel (XLSX)</a></li>
                <li><a class="dropdown-item" href="{{ route('admin.referentiel-rh.export', [$meta['type']] + $filtres + ['format' => 'csv']) }}"><i class="fas fa-file-csv me-2 text-primary"></i>CSV</a></li>
                @if($aFiltre)
                <li><hr class="dropdown-divider"></li>
                <li><span class="dropdown-item-text text-muted" style="font-size:.72rem;">Les filtres actifs sont appliqués</span></li>
                @endif
            </ul>
        </div>
        <button class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#refImportModal"><i class="fas fa-file-import me-1"></i> Importer</button>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#refModal" onclick="refOpenCreate()"><i class="fas fa-plus me-1"></i> Ajouter</button>
    </div>
</div>

{{-- ══ Erreurs de saisie (ajout / modification) ══ --}}
@if($errors->any())
<div class="alert alert-danger" style="font-size:.85rem;">
    <i class="fas fa-circle-exclamation me-1"></i>@foreach($errors->all() as $e){{ $e }} @endforeach
</div>
@endif

{{-- ══ Erreurs d'import ══ --}}
@if(session('import_erreurs'))
<div class="alert alert-warning" style="font-size:.85rem;">
    <strong><i class="fas fa-triangle-exclamation me-1"></i>Lignes en erreur dans le fichier importé</strong>
    <ul class="mb-0 mt-2" style="font-size:.82rem;">
        @foreach(session('import_erreurs') as $err)
            <li>Ligne <strong>{{ $err['ligne'] }}</strong> : {{ implode(' · ', $err['motifs']) }}</li>
        @endforeach
    </ul>
</div>
@endif

{{-- ══ Indicateurs ══ --}}
<div class="row g-2 g-sm-3 mb-3">
    <div class="col-4"><div class="ref-stat"><div class="stats-icon bg-primary-soft"><i class="fas fa-list-ul"></i></div><div><div class="val">{{ $stats['total'] }}</div><div class="lbl">Entrées</div></div></div></div>
    <div class="col-4"><div class="ref-stat"><div class="stats-icon bg-success-soft"><i class="fas fa-circle-check"></i></div><div><div class="val">{{ $stats['actifs'] }}</div><div class="lbl">Actives</div></div></div></div>
    <div class="col-4"><div class="ref-stat"><div class="stats-icon bg-danger-soft"><i class="fas fa-circle-pause"></i></div><div><div class="val">{{ $stats['inactifs'] }}</div><div class="lbl">Inactives</div></div></div></div>
</div>

{{-- ══ Liste ══ --}}
<div class="card data-card">
    <div class="card-header">
        <form method="GET" class="d-flex flex-wrap align-items-center gap-2">
            <div class="input-group" style="max-width:340px;">
                <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                <input type="text" name="q" value="{{ request('q') }}" class="form-control border-start-0" placeholder="Rechercher un code ou un libellé…">
            </div>
            <select name="statut" class="form-select" style="width:auto; min-width:175px;" onchange="this.form.submit()">
                <option value="">Tous les statuts</option>
                <option value="1" @selected(request('statut') === '1')>Actifs</option>
                <option value="0" @selected(request('statut') === '0')>Inactifs</option>
            </select>
            <button class="btn btn-outline-primary"><i class="fas fa-filter me-1"></i>Filtrer</button>
            @if($aFiltre)
                <a href="{{ route('admin.referentiel-rh.index', $meta['type']) }}" class="btn btn-link text-muted text-decoration-none"><i class="fas fa-xmark me-1"></i>Réinitialiser</a>
            @endif
            <span class="ms-auto text-muted small">{{ $items->total() }} résultat(s)</span>
        </form>
    </div>

    @if($items->isEmpty())
        <div class="empty-state">
            <i class="fas {{ $aFiltre ? 'fa-magnifying-glass' : $meta['icon'] }}"></i>
            @if($aFiltre)
                <p class="mb-3">Aucune entrée ne correspond à ces filtres.</p>
                <a href="{{ route('admin.referentiel-rh.index', $meta['type']) }}" class="btn btn-sm btn-outline-secondary">Réinitialiser les filtres</a>
            @else
                <p class="mb-3">Ce référentiel est vide.</p>
                <div class="d-flex justify-content-center gap-2">
                    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#refModal" onclick="refOpenCreate()"><i class="fas fa-plus me-1"></i>Ajouter une entrée</button>
                    <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#refImportModal"><i class="fas fa-file-import me-1"></i>Importer un fichier</button>
                </div>
            @endif
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 ref-table">
                <thead style="background:#F8FAFC;">
                    <tr>
                        @if($meta['col']['code'])<th class="ps-3" style="width:130px;">Code</th>@endif
                        <th class="{{ $meta['col']['code'] ? '' : 'ps-3' }}">Libellé</th>
                        @foreach($colsListe as $e)<th class="d-none d-md-table-cell" style="width:110px;">{{ $e['label'] }}</th>@endforeach
                        @if($meta['col']['ordre'])<th class="text-center d-none d-md-table-cell" style="width:80px;">Ordre</th>@endif
                        <th style="width:90px;">Statut</th>
                        <th class="text-end pe-3" style="width:100px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                @foreach($lignes as $l)
                    <tr>
                        @if($meta['col']['code'])<td class="ps-3"><span class="ref-code">{{ $l['code'] }}</span></td>@endif
                        <td class="{{ $meta['col']['code'] ? '' : 'ps-3' }}">
                            <div class="fw-semibold d-flex align-items-center gap-2" style="color:#1E293B;">
                                @if(!empty($l['extras']['couleur']))<span class="ref-pastille" style="background:{{ $l['extras']['couleur'] }};"></span>@endif
                                @if(!empty($l['extras']['drapeau_emoji']))<span>{{ $l['extras']['drapeau_emoji'] }}</span>@endif
                                {{ $l['libelle'] }}
                            </div>
                            @if($l['description'])<div class="desc" title="{{ $l['description'] }}">{{ $l['description'] }}</div>@endif
                        </td>
                        @foreach($colsListe as $e)
                            <td class="d-none d-md-table-cell text-muted" style="font-size:.8rem;">
                                @php $v = $l['extras'][$e['champ']] ?? null; @endphp
                                @if($e['type'] === 'bool'){!! $v ? '<i class="fas fa-check text-success"></i>' : '<span class="text-muted">—</span>' !!}
                                @elseif($e['type'] === 'number'){{ $v !== null ? $v : '—' }}
                                @else{{ $v ?: '—' }}@endif
                            </td>
                        @endforeach
                        @if($meta['col']['ordre'])<td class="text-center text-muted d-none d-md-table-cell">{{ $l['ordre'] }}</td>@endif
                        <td>
                            @if($l['statut'] == 1)
                                <span class="badge-status badge-actif">Actif</span>
                            @else
                                <span class="badge-status badge-brouillon">Inactif</span>
                            @endif
                        </td>
                        <td class="text-end pe-3 ref-actions">
                            <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#refModal"
                                    onclick='refOpenEdit(@json($l))' title="Modifier"><i class="fas fa-pen" style="font-size:.75rem;"></i></button>
                            <form action="{{ route('admin.referentiel-rh.destroy', [$meta['type'], $l['id']]) }}" method="POST" class="d-inline" onsubmit="return confirm(@json('Supprimer « '.$l['libelle'].' » ?'));">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Supprimer"><i class="fas fa-trash" style="font-size:.75rem;"></i></button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @if($items->hasPages())
            <div class="card-footer bg-white d-flex justify-content-center">{{ $items->links() }}</div>
        @endif
    @endif
</div>

{{-- ══ Modale ajout / édition ══ --}}
<div class="modal fade" id="refModal" tabindex="-1">
    <div class="modal-dialog">
        <form id="refForm" method="POST">
            @csrf
            <input type="hidden" name="_method" id="refMethod" value="POST">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="refTitle">Ajouter</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        @if($meta['col']['code'])
                        <div class="col-md-5">
                            <label class="form-label">Code @if($meta['code_requis'])<span class="text-danger">*</span>@endif</label>
                            <input type="text" name="code" id="refCode" class="form-control {{ $meta['code_format'] !== 'slug' ? 'text-uppercase' : '' }}" maxlength="{{ $meta['code_format'] === 'iso2' ? 2 : 50 }}" @if($meta['code_requis']) required @endif placeholder="{{ $meta['code_requis'] ? '' : 'Généré si vide' }}">
                        </div>
                        @endif
                        <div class="{{ $meta['col']['code'] ? 'col-md-7' : 'col-12' }}">
                            <label class="form-label">Libellé <span class="text-danger">*</span></label>
                            <input type="text" name="libelle" id="refLibelle" class="form-control" required maxlength="255">
                        </div>
                        @if($meta['col']['code'])
                        <div class="col-12" style="margin-top:.25rem;">
                            <small class="form-text text-muted">
                                @if($meta['code_format'] === 'iso2') Code pays ISO à 2 lettres (ex : GA, CM).
                                @elseif($meta['code_format'] === 'slug') Identifiant unique en minuscules (ex : contrats-cadres) ; généré depuis le libellé s'il est vide.
                                @else Code unique (ex : CDI, DEV_BACK), espaces convertis en underscores{{ $meta['code_requis'] ? '' : ' ; généré depuis le libellé s\'il est vide' }}.
                                @endif
                            </small>
                        </div>
                        @endif
                        @if($meta['col']['description'])
                        <div class="col-12">
                            <label class="form-label">Description</label>
                            <textarea name="description" id="refDescription" class="form-control" rows="2" maxlength="2000"></textarea>
                        </div>
                        @endif
                        @foreach($meta['extras'] as $e)
                            <div class="{{ $e['type'] === 'bool' ? 'col-sm-4' : 'col-sm-6' }}">
                                @if($e['type'] === 'bool')
                                    <input type="hidden" name="extras[{{ $e['champ'] }}]" value="0">
                                    <div class="form-check form-switch mt-sm-4">
                                        <input class="form-check-input" type="checkbox" name="extras[{{ $e['champ'] }}]" value="1" id="refX-{{ $e['champ'] }}" data-extra="{{ $e['champ'] }}" data-type="bool">
                                        <label class="form-check-label" for="refX-{{ $e['champ'] }}">{{ $e['label'] }}</label>
                                    </div>
                                @else
                                    <label class="form-label" for="refX-{{ $e['champ'] }}">{{ $e['label'] }}</label>
                                    @if($e['type'] === 'color')
                                        <input type="color" name="extras[{{ $e['champ'] }}]" id="refX-{{ $e['champ'] }}" class="form-control form-control-color w-100" value="#4F46E5" data-extra="{{ $e['champ'] }}" data-type="color">
                                    @elseif($e['type'] === 'number')
                                        <input type="number" name="extras[{{ $e['champ'] }}]" id="refX-{{ $e['champ'] }}" class="form-control" min="{{ $e['min'] ?? 0 }}" max="{{ $e['max'] ?? '' }}" data-extra="{{ $e['champ'] }}" data-type="number">
                                    @else
                                        <input type="text" name="extras[{{ $e['champ'] }}]" id="refX-{{ $e['champ'] }}" class="form-control" maxlength="{{ $e['max'] ?? 255 }}" data-extra="{{ $e['champ'] }}" data-type="text">
                                    @endif
                                @endif
                            </div>
                        @endforeach
                        @if($meta['col']['ordre'])
                        <div class="col-6">
                            <label class="form-label">Ordre d'affichage</label>
                            <input type="number" name="ordre" id="refOrdre" class="form-control" min="0" value="0">
                        </div>
                        @endif
                        <div class="col-6">
                            <label class="form-label">Statut</label>
                            <select name="statut" id="refStatut" class="form-select">
                                <option value="1">Actif (proposé dans les formulaires)</option>
                                <option value="0">Inactif</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Enregistrer</button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- ══ Modale import ══ --}}
<div class="modal fade" id="refImportModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form action="{{ route('admin.referentiel-rh.import', $meta['type']) }}" method="POST" enctype="multipart/form-data" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-file-import me-2"></i>Importer — {{ $meta['libelle'] }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info d-flex justify-content-between align-items-start gap-2" style="font-size:.82rem;">
                    <div>
                        Colonnes : @foreach($colsFichier as $c)<code>{{ $c }}</code>{{ ($c === 'libelle' || ($c === 'code' && $meta['code_requis'])) ? '*' : '' }}{{ $loop->last ? '' : ', ' }}@endforeach
                        <span class="text-muted">(statut : actif / inactif ; cases à cocher : oui / non)</span>.
                        <div class="mt-1">Les entrées sont identifiées par leur <strong>code</strong>{{ $meta['code_requis'] ? '' : ' (généré depuis le libellé s\'il est vide)' }}. Un fichier exporté depuis cette page peut être réimporté tel quel ; les cellules vides ne modifient pas les valeurs existantes.</div>
                    </div>
                    <a href="{{ route('admin.referentiel-rh.import.template', $meta['type']) }}" class="btn btn-sm btn-outline-primary text-nowrap"><i class="fas fa-download me-1"></i>Modèle CSV</a>
                </div>
                <div class="mb-3">
                    <label class="form-label">Fichier <span class="text-danger">*</span></label>
                    <input type="file" name="fichier" class="form-control" required accept=".csv,.xlsx,text/csv,text/plain,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet">
                    <div class="form-text"><strong>CSV</strong> (séparateur <code>;</code> ou <code>,</code>, UTF-8) ou <strong>Excel XLSX</strong> (1<sup>re</sup> feuille). Max 5 Mo.</div>
                </div>
                <div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" name="mettre_a_jour" value="1" id="refImportMaj"><label class="form-check-label" for="refImportMaj">Mettre à jour les entrées existantes (même code)</label></div>
                <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="ignore_erreurs" value="1" id="refImportIgnore"><label class="form-check-label" for="refImportIgnore">Ignorer les lignes en erreur (importer uniquement les lignes valides)</label></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
                <button class="btn btn-primary"><i class="fas fa-upload me-1"></i>Importer</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
const REF_STORE_URL  = "{{ route('admin.referentiel-rh.store', $meta['type']) }}";
const REF_UPDATE_TPL = "{{ route('admin.referentiel-rh.update', [$meta['type'], '__ID__']) }}";
const REF_SINGULIER  = @json($meta['singulier']);

function refChamp(id) { return document.getElementById(id); }
function refRemplir(item) {
    if (refChamp('refCode')) refChamp('refCode').value = item.code || '';
    refChamp('refLibelle').value = item.libelle || '';
    if (refChamp('refDescription')) refChamp('refDescription').value = item.description || '';
    if (refChamp('refOrdre')) refChamp('refOrdre').value = item.ordre ?? 0;
    refChamp('refStatut').value = item.statut ?? 1;
    document.querySelectorAll('#refForm [data-extra]').forEach(function (el) {
        const v = (item.extras || {})[el.dataset.extra];
        if (el.dataset.type === 'bool') el.checked = !!v;
        else if (el.dataset.type === 'color') el.value = v || '#4F46E5';
        else el.value = v ?? '';
    });
}
function refOpenCreate() {
    refChamp('refTitle').textContent = 'Ajouter — ' + REF_SINGULIER;
    refChamp('refForm').action = REF_STORE_URL;
    refChamp('refMethod').value = 'POST';
    refRemplir({ statut: 1, ordre: 0, extras: {} });
}
function refOpenEdit(item) {
    refChamp('refTitle').textContent = 'Modifier — ' + item.libelle;
    refChamp('refForm').action = REF_UPDATE_TPL.replace('__ID__', item.id);
    refChamp('refMethod').value = 'PUT';
    refRemplir(item);
}
</script>
@endpush
@endsection
