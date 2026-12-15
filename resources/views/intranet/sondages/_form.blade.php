@php
    use App\Models\Intranet\Sondage;
    use App\Models\Intranet\SondageQuestion;
    $type = old('type', $sondage->type);
    $questionsInit = old('questions', $sondage->exists ? $sondage->questions->map(fn($q) => [
        'libelle' => $q->libelle, 'type' => $q->type, 'obligatoire' => $q->obligatoire,
        'options' => $q->options->map(fn($o) => ['libelle' => $o->libelle, 'correcte' => $o->correcte])->values()->all(),
    ])->values()->all() : [['libelle' => '', 'type' => 'unique', 'obligatoire' => true, 'options' => [['libelle' => ''], ['libelle' => '']]]]);
@endphp
<div class="page-header d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0"><i class="fas {{ Sondage::TYPES[$type][1] }} me-2 text-muted"></i>{{ $sondage->exists ? 'Modifier' : ($type === 'quiz' ? 'Nouveau quiz' : 'Nouveau sondage') }}</h1>
    <div class="d-flex gap-2"><a href="{{ $sondage->exists ? route('intranet.sondages.show', $sondage) : route('intranet.sondages.index') }}" class="btn btn-outline-secondary btn-sm">Annuler</a><button class="btn btn-primary btn-sm"><i class="fas fa-paper-plane me-1"></i>Enregistrer et publier</button></div>
</div>
@if($errors->any())<div class="alert alert-danger small">{{ $errors->first() }}</div>@endif

<div class="row g-3">
    <div class="col-12 col-xl-8">
        <div class="form-card mb-3"><div class="form-card-header"><i class="fas fa-pen"></i> Présentation</div><div class="form-card-body"><div class="row g-3">
            <div class="col-md-8"><label class="form-label">Titre <span class="text-danger">*</span></label><input name="titre" class="form-control" required maxlength="255" value="{{ old('titre', $sondage->titre) }}" placeholder="{{ $type === 'quiz' ? 'Quiz : connaissez-vous ANPI Connect ?' : 'Votre avis sur la nouvelle plateforme' }}"></div>
            <div class="col-md-4"><label class="form-label">Type</label><select name="type" id="sdType" class="form-select" data-natif @disabled($verrouille)>@foreach(Sondage::TYPES as $k => [$lib])<option value="{{ $k }}" @selected($type === $k)>{{ $lib }}</option>@endforeach</select>@if($verrouille)<input type="hidden" name="type" value="{{ $type }}">@endif</div>
            <div class="col-12"><label class="form-label">Description</label> @include('_partials.editeur', ['nom' => 'description', 'id' => 'sondage-description', 'valeur' => $sondage->description, 'type' => 'compact', 'aide' => 'Objectif, durée estimée, ce que deviendront les réponses…']) </div>
        </div></div></div>

        <div class="form-card mb-3"><div class="form-card-header"><i class="fas fa-list-ol"></i> Questions</div><div class="form-card-body">
            @if($verrouille)
                <div class="alert alert-info small mb-0"><i class="fas fa-lock me-1"></i>Des personnes ont déjà répondu : les questions ne sont plus modifiables (seuls la présentation, les dates et la visibilité le sont).</div>
                <ol class="mt-3 mb-0">@foreach($sondage->questions as $q)<li>{{ $q->libelle }}</li>@endforeach</ol>
            @else
                <div id="sdQuestions" class="d-grid gap-3"></div>
                <button type="button" class="btn btn-outline-primary btn-sm mt-3" id="sdAjouterQ"><i class="fas fa-plus me-1"></i>Ajouter une question</button>
                <div class="small text-muted mt-2 sd-quiz-seul">Quiz : cochez la ou les bonnes réponses de chaque question ; le score s'affiche au participant dès qu'il a répondu.</div>
            @endif
        </div></div>
    </div>
    <div class="col-12 col-xl-4">
        <div class="form-card mb-3"><div class="form-card-header"><i class="fas fa-sliders"></i> Réglages</div><div class="form-card-body"><div class="row g-3">
            <div class="col-6"><label class="form-label">Ouverture</label><input type="datetime-local" name="ouvert_du" class="form-control" value="{{ old('ouvert_du', $sondage->ouvert_du?->format('Y-m-d\TH:i')) }}"></div>
            <div class="col-6"><label class="form-label">Clôture</label><input type="datetime-local" name="ouvert_au" class="form-control" value="{{ old('ouvert_au', $sondage->ouvert_au?->format('Y-m-d\TH:i')) }}"></div>
            <div class="col-12"><label class="form-label">Résultats</label><select name="resultats" class="form-select" data-natif>@foreach(Sondage::RESULTATS as $k => $lib)<option value="{{ $k }}" @selected(old('resultats', $sondage->resultats) === $k)>{{ $lib }}</option>@endforeach</select></div>
            <div class="col-12"><div class="form-check form-switch"><input type="hidden" name="anonyme" value="0"><input class="form-check-input" type="checkbox" name="anonyme" value="1" id="anonyme" @checked(old('anonyme', $sondage->anonyme))><label class="form-check-label" for="anonyme">Réponses anonymes (l'export n'indique pas les noms)</label></div></div>
        </div></div></div>
        @include('intranet._partials.publication-section', ['defaultVisibilite' => 'public'])
    </div>
</div>

@include('intranet._partials.publication-scripts')
@unless($verrouille)
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const zone = document.getElementById('sdQuestions'), typeSel = document.getElementById('sdType');
    const TYPES = @json(SondageQuestion::TYPES);
    let donnees = @json(array_values($questionsInit));
    const esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
    const quiz = () => typeSel.value === 'quiz';

    function lire() {   // état du formulaire → données (avant de redessiner)
        donnees = [...zone.querySelectorAll('.sd-q')].map(q => ({
            libelle: q.querySelector('.sd-lib').value, type: q.querySelector('.sd-type').value, obligatoire: q.querySelector('.sd-obl').checked,
            options: [...q.querySelectorAll('.sd-opt')].map(o => ({ libelle: o.querySelector('.sd-opt-lib').value, correcte: o.querySelector('.sd-opt-ok').checked })),
        }));
    }
    function dessiner() {
        zone.innerHTML = donnees.map((q, i) => `
            <div class="sd-q border rounded-3 p-3" style="background:#FAFAFF;">
                <div class="d-flex gap-2 align-items-start">
                    <span class="fw-bold text-muted pt-1">${i + 1}.</span>
                    <input class="form-control sd-lib" name="questions[${i}][libelle]" value="${esc(q.libelle)}" placeholder="Intitulé de la question" maxlength="500" required>
                    <select class="form-select sd-type" name="questions[${i}][type]" style="max-width:190px;" data-natif>${Object.entries(TYPES).filter(([k]) => !(quiz() && k === 'texte') || q.type === 'texte').map(([k, l]) => `<option value="${k}" ${q.type === k ? 'selected' : ''}>${l}</option>`).join('')}</select>
                    <button type="button" class="btn btn-sm btn-outline-danger sd-supq" title="Supprimer la question" ${donnees.length < 2 ? 'disabled' : ''}><i class="fas fa-trash"></i></button>
                </div>
                <div class="ms-4 mt-2 ${q.type === 'texte' ? 'd-none' : ''}">
                    ${(q.options || []).map((o, j) => `
                        <div class="sd-opt d-flex gap-2 align-items-center mb-1">
                            <input type="checkbox" class="form-check-input sd-opt-ok ${quiz() ? '' : 'd-none'}" name="questions[${i}][options][${j}][correcte]" value="1" ${o.correcte ? 'checked' : ''} title="Bonne réponse">
                            <input class="form-control form-control-sm sd-opt-lib" name="questions[${i}][options][${j}][libelle]" value="${esc(o.libelle)}" placeholder="Choix ${j + 1}" maxlength="255">
                            <button type="button" class="btn btn-sm btn-link text-muted sd-supo" data-j="${j}" title="Retirer"><i class="fas fa-xmark"></i></button>
                        </div>`).join('')}
                    <button type="button" class="btn btn-sm btn-link px-0 sd-ajo"><i class="fas fa-plus me-1"></i>Ajouter un choix</button>
                </div>
                <div class="form-check ms-4 mt-1"><input type="hidden" name="questions[${i}][obligatoire]" value="0"><input class="form-check-input sd-obl" type="checkbox" name="questions[${i}][obligatoire]" value="1" id="obl${i}" ${q.obligatoire ? 'checked' : ''}><label class="form-check-label small" for="obl${i}">Réponse obligatoire</label></div>
            </div>`).join('');
        document.querySelectorAll('.sd-quiz-seul').forEach(e => e.classList.toggle('d-none', !quiz()));
    }
    zone.addEventListener('click', function (e) {
        const q = e.target.closest('.sd-q'); if (!q) return;
        const i = [...zone.children].indexOf(q);
        if (e.target.closest('.sd-supq')) { lire(); donnees.splice(i, 1); dessiner(); }
        else if (e.target.closest('.sd-ajo')) { lire(); donnees[i].options.push({ libelle: '' }); dessiner(); zone.children[i].querySelectorAll('.sd-opt-lib')[donnees[i].options.length - 1]?.focus(); }
        else if (e.target.closest('.sd-supo')) { lire(); donnees[i].options.splice(+e.target.closest('.sd-supo').dataset.j, 1); dessiner(); }
    });
    zone.addEventListener('change', e => { if (e.target.classList.contains('sd-type')) { lire(); const q = donnees[[...zone.children].indexOf(e.target.closest('.sd-q'))]; if (q.type !== 'texte' && (q.options || []).length < 2) q.options = [{ libelle: '' }, { libelle: '' }]; dessiner(); } });
    document.getElementById('sdAjouterQ').addEventListener('click', () => { lire(); donnees.push({ libelle: '', type: 'unique', obligatoire: true, options: [{ libelle: '' }, { libelle: '' }] }); dessiner(); zone.lastElementChild.querySelector('.sd-lib').focus(); });
    typeSel.addEventListener('change', () => { lire(); dessiner(); });
    dessiner();
});
</script>
@endpush
@endunless
