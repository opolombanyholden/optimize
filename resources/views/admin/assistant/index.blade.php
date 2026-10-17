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
.as-var { background:#EDE9FE; color:#5B21B6; border-radius:5px; padding:0 .3rem; font-family:ui-monospace, SFMono-Regular, Menlo, monospace; font-size:.8em; }
.as-param { display:inline-block; font-size:.72rem; background:#F1F5F9; color:#334155; border-radius:6px; padding:.05rem .4rem; margin:.1rem .15rem 0 0; }
</style>
@endpush

@section('content')
@php $total = max(1, $stats['local'] + $stats['claude'] + $stats['aucun']); @endphp
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
        <h1 class="h4 mb-1 d-flex align-items-center gap-2"><img src="{{ asset('images/okula/okula-visage-96.jpg') }}" alt="" style="width:34px;height:34px;border-radius:50%;box-shadow:0 0 0 2px #D4A24C;">OKULA — apprentissage</h1>
        <p class="text-muted mb-0" style="font-size:.86rem;">Le moteur local apprend des questions des utilisateurs : une question résolue {{ \App\Services\Assistant\Apprentissage::SEUIL_VALIDATION }} fois de la même façon par Claude, sans avis négatif, est validée automatiquement. Vous pouvez aussi valider, corriger ou rejeter les expressions, et associer à un outil les questions non comprises.</p>
    </div>
    <button type="button" class="btn btn-primary" data-associer=""><i class="fas fa-plus me-1"></i>Ajouter une expression</button>
</div>

@if($errors->rattacher->any())
    <div class="alert alert-danger py-2">{{ $errors->rattacher->first() }}</div>
@endif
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
                                <div class="as-expr">{!! preg_replace('/\{([a-z0-9_]+)\}/', '<span class="as-var">{$1}</span>', e($e->expression)) !!}</div>
                                @if($e->declinaisons)
                                    <details class="as-ex mt-1"><summary>+ {{ count($e->declinaisons) }} déclinaison{{ count($e->declinaisons) > 1 ? 's' : '' }}</summary>
                                        <ul class="mb-1 ps-3">@foreach($e->declinaisons as $f)<li>{!! preg_replace('/\{([a-z0-9_]+)\}/', '<span class="as-var">{$1}</span>', e($f)) !!}</li>@endforeach</ul>
                                    </details>
                                @endif
                                @if($e->exemple && \App\Services\Assistant\Comprehension::normaliser($e->exemple) !== $e->exemple)<div class="as-ex">« {{ \Illuminate\Support\Str::limit($e->exemple, 90) }} »</div>@endif
                                <div class="as-ex">{{ $e->source === 'admin' ? 'Ajoutée par un administrateur' : 'Apprise de Claude' }}@if($e->validateur) · {{ trim($e->validateur->prenoms.' '.$e->validateur->name) }}@endif · {{ $e->updated_at->diffForHumans() }}</div>
                            </td>
                            <td>
                                <strong>{{ $outils[$e->outil]['libelle'] ?? $e->outil }}</strong><br>
                                @foreach($e->parametres ?? [] as $k => $v)
                                    @if($k === 'champs')<span class="as-param">chercher dans : {{ collect(explode(',', $v))->map(fn($c) => $outils[$e->outil]['champs'][$c] ?? $c)->implode(', ') }}</span>
                                    @else<span class="as-param">{{ ['recherche' => 'recherche', 'projet' => 'projet'][$k] ?? $k }} : {{ $v }}</span>@endif
                                @endforeach
                                @if($e->reponse)<div class="as-ex mt-1"><i class="fas fa-quote-left me-1"></i>{{ $e->reponse }}</div>@endif
                            </td>
                            <td class="text-center">{{ $e->occurrences }}@if($e->avis_negatifs) <span class="text-danger" title="Avis négatifs">/ {{ $e->avis_negatifs }}</span>@endif</td>
                            <td class="text-end text-nowrap">
                                @if($e->statut !== 'validee')
                                    <form method="POST" action="{{ route('admin.assistant.statut', $e) }}" class="d-inline">@csrf @method('PATCH')<input type="hidden" name="statut" value="validee"><button class="btn btn-sm btn-outline-success" title="Valider" aria-label="Valider"><i class="fas fa-check"></i></button></form>
                                @endif
                                <button type="button" class="btn btn-sm btn-outline-secondary" title="Corriger" aria-label="Corriger"
                                        data-modifier="{{ route('admin.assistant.update', $e) }}" data-expression="{{ $e->expression }}" data-outil="{{ $e->outil }}" data-reponse="{{ $e->reponse }}" data-declinaisons="{{ implode("\n", $e->declinaisons ?? []) }}" data-parametres='@json((object) ($e->parametres ?? []))'><i class="fas fa-pen"></i></button>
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
                        <button type="button" class="btn btn-sm btn-outline-primary text-nowrap" data-associer="{{ $q->question }}" title="Créer une expression à partir de cette question"><i class="fas fa-link me-1"></i>Associer</button>
                        @if($cibles->isNotEmpty())
                            <button type="button" class="btn btn-sm btn-outline-primary text-nowrap" data-rattacher="{{ $q->question }}" title="Ajouter comme déclinaison d'une expression existante"><i class="fas fa-code-branch"></i></button>
                        @endif
                        <form method="POST" action="{{ route('admin.assistant.ignorer') }}" class="d-inline">@csrf<input type="hidden" name="question" value="{{ $q->question }}"><button class="btn btn-sm btn-outline-secondary" title="Ignorer cette question" aria-label="Ignorer"><i class="fas fa-eye-slash"></i></button></form>
                    </li>
                @empty
                    <li class="list-group-item text-muted text-center py-4" style="font-size:.86rem;">Toutes les questions récentes ont été comprises.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>

{{-- Modale : rattacher une question à une expression existante (déclinaison) --}}
<div class="modal fade" id="modalRattacher" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" method="POST" id="formRattacher">
            @csrf
            <input type="hidden" name="question" id="frQuestion">
            <div class="modal-header"><h5 class="modal-title">Ajouter comme déclinaison</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
            <div class="modal-body">
                <p class="mb-2" style="font-size:.88rem;">La question « <strong id="frLibelle"></strong> » recevra la même réponse que :</p>
                <select class="form-select" id="frCible" required aria-label="Expression existante">
                    @foreach($cibles as $c)<option value="{{ route('admin.assistant.declinaison', $c) }}">{{ $c->expression }} — {{ $outils[$c->outil]['libelle'] ?? $c->outil }}</option>@endforeach
                </select>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-primary">Ajouter la déclinaison</button>
            </div>
        </form>
    </div>
</div>

{{-- Modale : ajouter / associer / corriger une expression --}}
<div class="modal fade" id="modalExpression" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" method="POST" id="formExpression" action="{{ old('_cible', route('admin.assistant.store')) }}">
            @csrf
            <input type="hidden" name="_method" id="feMethode" value="{{ old('_method', 'POST') }}">
            <input type="hidden" name="_cible" id="feCible" value="{{ old('_cible', route('admin.assistant.store')) }}">
            <div class="modal-header"><h5 class="modal-title" id="feTitre">Ajouter une expression</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
            <div class="modal-body">
                @if($errors->any())
                    <div class="alert alert-danger py-2" style="font-size:.85rem;">@foreach($errors->all() as $err)<div>{{ $err }}</div>@endforeach</div>
                @endif
                <div class="mb-3">
                    <label class="form-label" for="feExpression">Question</label>
                    <div class="input-group">
                        <input type="text" class="form-control" name="expression" id="feExpression" maxlength="300" required value="{{ old('expression') }}" placeholder="ex. quel est le numero de {nom}">
                        <button type="button" class="btn btn-outline-secondary" id="feVariable" title="Remplacer le texte sélectionné par une variable"><i class="fas fa-code me-1"></i>Variable</button>
                    </div>
                    <div class="form-text">Une <strong>variable</strong> entre accolades, par ex. <code>{nom}</code> ou <code>{projet}</code>, remplace la partie qui change d'une question à l'autre : « quel est le numero de {nom} » comprend aussi « quel est le numéro de Paul Ndong ». Sélectionnez un mot de la question puis « Variable » pour le transformer.</div>
                    <div id="feVars" class="mt-2"></div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="feDeclinaisons">Déclinaisons <span class="text-muted fw-normal">(facultatif — une formulation par ligne)</span></label>
                    <textarea class="form-control" name="declinaisons" id="feDeclinaisons" rows="3" placeholder="la liste des agents&#10;donne moi la liste des collaborateurs&#10;affiche la liste des agents">{{ old('declinaisons') }}</textarea>
                    <div class="form-text">Autres façons de poser la même question : elles reçoivent toutes la même réponse. Avec des variables, chaque déclinaison doit reprendre les mêmes (ex. « téléphone de {nom} »).</div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="feOutil">Répondre avec</label>
                    <select class="form-select" name="outil" id="feOutil" required>
                        @foreach($outils as $nom => $o)<option value="{{ $nom }}" @selected(old('outil') === $nom)>{{ $o['libelle'] }}</option>@endforeach
                    </select>
                </div>
                <div id="feParametres" class="row g-2"></div>
                <div class="form-text mb-3" id="feAideVars" hidden>Pour chaque variable, indiquez l'information qu'elle désigne : écrivez-la (ou cliquez sur son nom ci-dessus) dans le champ concerné, par ex. <code>{nom}</code> dans « Mots recherchés » ou <code>{projet}</code> dans « Projet ».</div>
                <div class="mb-3">
                    <label class="form-label" for="feReponse">Formulation de la réponse <span class="text-muted fw-normal">(facultatif)</span></label>
                    <input type="text" class="form-control" name="reponse" id="feReponse" maxlength="300" value="{{ old('reponse') }}" placeholder="ex. Coordonnées de {nom}">
                    <div class="form-text">Remplace le titre standard de la réponse ; les variables y sont reprises.</div>
                </div>
                <div class="border rounded-3 p-2 bg-light">
                    <label class="form-label mb-1" for="feEssai" style="font-size:.82rem;"><i class="fas fa-flask me-1"></i>Tester avec une question</label>
                    <div class="input-group input-group-sm">
                        <input type="text" class="form-control" id="feEssai" maxlength="300" placeholder="ex. quel est le numéro de Paul Ndong ?">
                        <button type="button" class="btn btn-outline-primary" id="feTester">Tester</button>
                    </div>
                    <div id="feResultat" class="mt-2" style="font-size:.82rem;" aria-live="polite"></div>
                </div>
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
    const URL_TEST = @json(route('admin.assistant.tester'));
    const CSRF = document.querySelector('meta[name="csrf-token"]').content;
    const LIBELLES = { portee: 'Portée', statut: 'Statut', periode: 'Période', priorite: 'Priorité', projet: 'Projet', recherche: 'Mots recherchés', champs: 'Chercher dans' };
    const el = id => document.getElementById(id);
    const modale = new bootstrap.Modal(el('modalExpression'));
    const form = el('formExpression'), outil = el('feOutil'), zone = el('feParametres'), expr = el('feExpression');
    let dernierChampLibre = null;

    // Variables présentes dans la question
    const variables = () => [...new Set([...expr.value.matchAll(/\{\s*([^{}]+?)\s*\}/g)].map(m => nomVariable(m[1])).filter(Boolean))];
    function nomVariable(t) { return t.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '').replace(/^[0-9_]+/, '').slice(0, 30); }
    function afficherVariables() {
        const v = variables(), boite = el('feVars'); boite.innerHTML = '';
        el('feAideVars').hidden = !v.length;
        if (!v.length) return;
        const lib = document.createElement('span'); lib.className = 'text-muted me-1'; lib.style.fontSize = '.8rem'; lib.textContent = 'Variables :'; boite.appendChild(lib);
        v.forEach(function (n) {
            const b = document.createElement('button'); b.type = 'button'; b.className = 'btn btn-sm as-var border-0 me-1'; b.textContent = '{' + n + '}';
            b.title = 'Insérer dans le dernier champ libre utilisé'; b.addEventListener('click', () => inserer('{' + n + '}'));
            boite.appendChild(b);
        });
    }
    function inserer(t) {
        const c = dernierChampLibre || zone.querySelector('input[type=text]') || el('feReponse');
        const d = c.selectionStart ?? c.value.length, f = c.selectionEnd ?? c.value.length;
        c.value = c.value.slice(0, d) + t + c.value.slice(f); c.focus(); c.setSelectionRange(d + t.length, d + t.length);
    }
    expr.addEventListener('input', afficherVariables);
    el('feVariable').addEventListener('click', function () {
        const d = expr.selectionStart, f = expr.selectionEnd;
        const nom = nomVariable(prompt('Nom de la variable (ex. nom, projet, service) :', 'nom') || '');
        if (!nom) return;
        expr.value = d !== f ? expr.value.slice(0, d) + '{' + nom + '}' + expr.value.slice(f) : (expr.value.trim() + ' {' + nom + '}').trim();
        expr.focus(); afficherVariables();
    });

    function champs(valeurs) {
        zone.innerHTML = '';
        Object.entries(OUTILS[outil.value].parametres).forEach(function ([cle, p]) {
            if (cle === 'champs') return champsRecherche((valeurs || {}).champs || '');
            const col = document.createElement('div'); col.className = 'col-md-6';
            const lab = document.createElement('label'); lab.className = 'form-label mb-1'; lab.style.fontSize = '.8rem'; lab.textContent = LIBELLES[cle] || cle; lab.htmlFor = 'fep_' + cle;
            let ch;
            if (p.enum) {
                ch = document.createElement('select'); ch.className = 'form-select form-select-sm';
                ch.add(new Option('— par défaut —', ''));
                p.enum.forEach(v => ch.add(new Option(v.replace(/_/g, ' '), v)));
            } else {
                ch = document.createElement('input'); ch.type = 'text'; ch.className = 'form-control form-control-sm'; ch.maxLength = 120; ch.placeholder = 'texte fixe ou {variable}';
                ch.addEventListener('focus', () => { dernierChampLibre = ch; });
            }
            ch.name = 'parametres[' + cle + ']'; ch.id = 'fep_' + cle; ch.value = (valeurs || {})[cle] || ''; if (p.description) ch.title = p.description;
            col.append(lab, ch);
            // Aide visible pour les champs libres
            if (!p.enum) { const aide = document.createElement('div'); aide.className = 'form-text mt-0'; aide.style.fontSize = '.74rem';
                aide.textContent = cle === 'recherche' && Object.keys(OUTILS[outil.value].champs || {}).length ? 'Saisissez seulement la valeur cherchée, ou {variable} ; choisissez où chercher dans « Chercher dans ».' : (p.description ? p.description + '. ' : '') + 'Saisissez seulement la valeur, ou {variable}.';
                col.appendChild(aide); }
            zone.appendChild(col);
        });
    }
    // « Chercher dans » : cases à cocher (aucune cochée = tous les champs)
    function champsRecherche(valeur) {
        const dispo = OUTILS[outil.value].champs || {}, choisis = valeur.split(',').filter(Boolean);
        const col = document.createElement('div'); col.className = 'col-12';
        const lab = document.createElement('div'); lab.className = 'form-label mb-1'; lab.style.fontSize = '.8rem'; lab.textContent = 'Chercher dans';
        const cache = document.createElement('input'); cache.type = 'hidden'; cache.name = 'parametres[champs]'; cache.value = valeur;
        const boite = document.createElement('div'); boite.className = 'd-flex flex-wrap gap-3';
        Object.entries(dispo).forEach(function ([k, libelle]) {
            const d = document.createElement('div'); d.className = 'form-check mb-0';
            const c = document.createElement('input'); c.type = 'checkbox'; c.className = 'form-check-input'; c.id = 'fec_' + k; c.value = k; c.checked = choisis.includes(k);
            const l = document.createElement('label'); l.className = 'form-check-label'; l.htmlFor = c.id; l.style.fontSize = '.84rem'; l.textContent = libelle;
            c.addEventListener('change', () => { cache.value = [...boite.querySelectorAll('input:checked')].map(x => x.value).join(','); });
            d.append(c, l); boite.appendChild(d);
        });
        const aide = document.createElement('div'); aide.className = 'form-text mt-1'; aide.style.fontSize = '.74rem';
        aide.textContent = 'La valeur cherchée (ex. {nom}) doit figurer dans l\'un des champs cochés. Aucun coché : tous les champs.';
        col.append(lab, cache, boite, aide); zone.appendChild(col);
    }
    outil.addEventListener('change', () => champs({}));
    el('feReponse').addEventListener('focus', function () { dernierChampLibre = this; });

    function ouvrir(cible, methode, titre, valeurs) {
        form.action = cible; el('feCible').value = cible; el('feMethode').value = methode; el('feTitre').textContent = titre;
        expr.value = valeurs.expression || ''; el('feDeclinaisons').value = valeurs.declinaisons || ''; outil.value = valeurs.outil || outil.options[0].value; el('feReponse').value = valeurs.reponse || '';
        champs(valeurs.parametres || {}); afficherVariables(); el('feResultat').innerHTML = ''; el('feEssai').value = valeurs.essai || '';
        form.querySelector('.alert-danger')?.remove();
        modale.show();
    }
    document.querySelectorAll('[data-associer]').forEach(b => b.addEventListener('click', function () {
        ouvrir(URL_AJOUT, 'POST', b.dataset.associer ? 'Associer la question à un outil' : 'Ajouter une expression', { expression: b.dataset.associer, essai: b.dataset.associer });
    }));
    document.querySelectorAll('[data-modifier]').forEach(b => b.addEventListener('click', function () {
        ouvrir(b.dataset.modifier, 'PUT', 'Corriger l\'expression', { expression: b.dataset.expression, declinaisons: b.dataset.declinaisons, outil: b.dataset.outil, reponse: b.dataset.reponse, parametres: JSON.parse(b.dataset.parametres || '{}') });
    }));

    // Rattacher une question non comprise à une expression existante
    const modaleR = el('modalRattacher') ? new bootstrap.Modal(el('modalRattacher')) : null;
    document.querySelectorAll('[data-rattacher]').forEach(b => b.addEventListener('click', function () {
        el('frQuestion').value = b.dataset.rattacher; el('frLibelle').textContent = b.dataset.rattacher; modaleR.show();
    }));
    el('formRattacher')?.addEventListener('submit', function () { this.action = el('frCible').value; });

    // Essai du modèle en cours de saisie
    el('feTester').addEventListener('click', function () {
        const res = el('feResultat'); res.textContent = 'Test…';
        const fd = new FormData(form); fd.set('essai', el('feEssai').value); fd.delete('_method');
        fetch(URL_TEST, { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' }, body: fd })
            .then(r => r.json().then(j => ({ ok: r.ok, j })))
            .then(function ({ ok, j }) {
                res.innerHTML = '';
                if (!ok) { res.className = 'mt-2 text-danger'; res.textContent = Object.values(j.errors || { e: [j.message] }).flat().join(' '); return; }
                if (!j.correspond) { res.className = 'mt-2 text-warning-emphasis'; res.textContent = 'Cette question ne correspond pas au modèle.'; return; }
                res.className = 'mt-2 text-success-emphasis';
                const lignes = ['✓ Comprise : ' + j.outil + (j.forme ? ' (déclinaison « ' + j.forme + ' »)' : '')];
                Object.entries(j.variables).forEach(([k, v]) => lignes.push('{' + k + '} = « ' + v + ' »'));
                const noms = OUTILS[outil.value].champs || {};
                Object.entries(j.parametres).forEach(([k, v]) => lignes.push((LIBELLES[k] || k) + ' : ' + (k === 'champs' ? v.split(',').map(c => noms[c] || c).join(', ') : v)));
                if (j.reponse) lignes.push('Réponse : ' + j.reponse + ' — …');
                lignes.forEach(t => { const d = document.createElement('div'); d.textContent = t; res.appendChild(d); });
            })
            .catch(() => { res.className = 'mt-2 text-danger'; res.textContent = 'Le test a échoué.'; });
    });
    el('feEssai').addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); el('feTester').click(); } });

    // Erreur de validation : la modale se rouvre avec la saisie
    @if($errors->any())
        champs(@json((object) old('parametres', []))); afficherVariables();
        el('feTitre').textContent = el('feMethode').value === 'PUT' ? 'Corriger l\'expression' : 'Ajouter une expression';
        modale.show();
    @else
        champs({});
    @endif
})();
</script>
@endpush
