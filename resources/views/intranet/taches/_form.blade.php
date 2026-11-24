@php
    $isEdit = isset($tache) && $tache->exists;
    $publication = $isEdit ? $tache->publication : null;
@endphp

<div class="form-grid">
    <div class="form-main">
        <div class="form-card">
            <div class="form-card-header"><i class="fas fa-list-check"></i> Tâche</div>
            <div class="form-card-body">
                <div class="mb-3"><label class="form-label">Titre <span class="text-danger">*</span></label>
                    <input type="text" name="titre" class="form-control" required value="{{ old('titre', $tache->titre) }}"></div>

                <div class="mb-3"><label class="form-label">Résumé</label>
                    <textarea name="resume" rows="2" class="form-control" maxlength="500" placeholder="Courte description de la tâche">{{ old('resume', $tache->resume) }}</textarea></div>

                <div class="mb-3"><label class="form-label">Description détaillée</label>
                    <div id="tache-editor">{!! old('description', $tache->description) !!}</div>
                    <input type="hidden" name="description" id="tache-description" value="{{ old('description', $tache->description) }}"></div>

                <div class="mb-3"><label class="form-label">Besoins de réalisation</label>
                    <div id="besoins-editor">{!! old('besoins', $tache->besoins) !!}</div>
                    <input type="hidden" name="besoins" id="tache-besoins" value="{{ old('besoins', $tache->besoins) }}">
                    <small class="form-hint">Ressources, compétences, outils nécessaires pour réaliser cette tâche.</small></div>

                <div class="row g-3">
                    <div class="col-md-4"><label class="form-label">Projet</label>
                        <select name="projet_id" id="select-projet" class="form-select">
                            <option value="">— Aucun —</option>
                            @foreach($projets as $p)
                                <option value="{{ $p->id }}" @selected(old('projet_id', $tache->projet_id) == $p->id)>{{ $p->nom }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4"><label class="form-label">Phase WBS</label>
                        <select name="phase_id" id="select-phase" class="form-select" @if(! $tache->projet_id) disabled @endif>
                            <option value="">— Aucune —</option>
                            @foreach(($phases ?? []) as $ph)
                                <option value="{{ $ph->id }}" @selected(old('phase_id', $tache->phase_id) == $ph->id)>
                                    @if($ph->code_wbs)[{{ $ph->code_wbs }}] @endif{{ $ph->nom }}
                                </option>
                            @endforeach
                        </select>
                        <small class="form-hint">Choisissez d'abord un projet</small>
                    </div>
                    <div class="col-md-4"><label class="form-label">Jalon associé</label>
                        <select name="jalon_id" id="select-jalon" class="form-select" @if(! $tache->projet_id) disabled @endif>
                            <option value="">— Aucun —</option>
                            @foreach(($jalons ?? []) as $j)
                                <option value="{{ $j->id }}" @selected(old('jalon_id', $tache->jalon_id) == $j->id)>{{ $j->titre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6"><label class="form-label">Commission du projet</label>
                        <select name="commission_id" id="select-commission" class="form-select @error('commission_id') is-invalid @enderror" @if(! old('projet_id', $tache->projet_id)) disabled @endif>
                            <option value="">— Aucune —</option>
                            @foreach($commissions ?? [] as $c)
                                <option value="{{ $c->id }}" @selected(old('commission_id', $tache->commission_id) == $c->id)>{{ $c->nom }}</option>
                            @endforeach
                        </select>
                        @error('commission_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6"><label class="form-label">Responsable</label>
                        <select name="responsable_id" id="select-responsable" class="form-select">
                            <option value="">— Aucun —</option>
                            @foreach($utilisateurs as $u)
                                <option value="{{ $u->id }}" @selected(old('responsable_id', $tache->responsable_id) == $u->id)>{{ $u->prenoms }} {{ $u->name }}</option>
                            @endforeach
                        </select></div>
                </div>
            </div>
        </div>

        <div class="form-card">
            <div class="form-card-header"><i class="fas fa-users"></i> Assignés</div>
            <div class="form-card-body">
                <select name="assignes[]" id="select-assignes" multiple placeholder="Assigner des collaborateurs…">
                    @foreach($utilisateurs as $u)
                        <option value="{{ $u->id }}"
                            data-initials="{{ strtoupper(substr($u->prenoms ?? $u->name, 0, 1) . substr($u->name, 0, 1)) }}"
                            data-subtitle="{{ $u->email_interne ?? $u->email ?? '' }}"
                            @selected(in_array($u->id, old('assignes', $assignesIds ?? [])))>
                            {{ $u->prenoms }} {{ $u->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="form-card">
            <div class="form-card-header"><i class="fas fa-calendar-days"></i> Planification</div>
            <div class="form-card-body">
                <div class="row g-3">
                    <div class="col-md-3"><label class="form-label">Date début estimée</label>
                        <input type="date" name="date_debut" class="form-control" value="{{ old('date_debut', $tache->date_debut?->format('Y-m-d')) }}"></div>
                    <div class="col-md-3"><label class="form-label">Date fin estimée</label>
                        <input type="date" name="date_fin" class="form-control" value="{{ old('date_fin', $tache->date_fin?->format('Y-m-d')) }}"></div>
                    <div class="col-md-3"><label class="form-label">Date début réelle</label>
                        <input type="text" class="form-control" readonly tabindex="-1" style="background:#F8FAFC;" value="{{ $tache->date_debut_reelle?->format('d/m/Y') ?? '—' }}">
                        <small class="form-hint">Automatique : passage au statut « En cours ».</small></div>
                    <div class="col-md-3"><label class="form-label">Date fin réelle</label>
                        <input type="text" class="form-control" readonly tabindex="-1" style="background:#F8FAFC;" value="{{ $tache->date_fin_reelle?->format('d/m/Y') ?? '—' }}">
                        <small class="form-hint">Automatique : clôture de la tâche.</small></div>
                </div>
                <div class="row g-3 mt-2">
                    <div class="col-md-4"><label class="form-label">Temps estimé (heures)</label>
                        <input type="text" id="tempsEstime" class="form-control" readonly tabindex="-1" style="background:#F8FAFC;" data-heures="{{ config('taches.heures_par_jour') }}" data-jours="{{ implode(',', config('taches.jours_travailles')) }}">
                        <small class="form-hint">Calculé : jours ouvrés entre début et fin estimés × {{ config('taches.heures_par_jour') }} h.</small></div>
                    <div class="col-md-4"><label class="form-label">Temps réel (heures)</label>
                        <input type="text" class="form-control" readonly tabindex="-1" style="background:#F8FAFC;" value="{{ $tache->temps_reel_heures !== null ? (float) $tache->temps_reel_heures : '—' }}">
                        <small class="form-hint">Calculé à la clôture : jours ouvrés entre début et fin réels × {{ config('taches.heures_par_jour') }} h.</small></div>
                    <div class="col-md-4"><label class="form-label">Avancement (%)</label>
                        <input type="range" name="avancement" class="form-range" min="0" max="100" step="5"
                               value="{{ old('avancement', $tache->avancement ?? 0) }}"
                               oninput="document.getElementById('avancementVal').textContent = this.value + '%'">
                        <span id="avancementVal" class="form-hint fw-bold" style="color:#7C3AED;">{{ old('avancement', $tache->avancement ?? 0) }}%</span></div>
                </div>
            </div>
        </div>

        <div class="form-card">
            <div class="form-card-header"><i class="fas fa-coins"></i> Coût & pondération</div>
            <div class="form-card-body">
                <div class="row g-3">
                    <div class="col-md-4"><label class="form-label">Coût d'exécution</label>
                        <input type="number" step="0.01" name="cout_execution" class="form-control" value="{{ old('cout_execution', $tache->cout_execution) }}"></div>
                    <div class="col-md-4"><label class="form-label">Devise</label>
                        <select name="devise_cout" class="form-select">
                            @foreach(['XAF','EUR','USD','XOF'] as $d)
                                <option value="{{ $d }}" @selected(old('devise_cout', $tache->devise_cout ?? 'XAF') === $d)>{{ $d }}</option>
                            @endforeach
                        </select></div>
                    <div class="col-md-4">@php $pondRequise = old('projet_id', $tache->projet_id) || old('phase_id', $tache->phase_id) || old('jalon_id', $tache->jalon_id); @endphp
                        <label class="form-label" for="tache-ponderation">Pondération dans le projet (%) <span class="text-danger" id="ponderationEtoile" @if(!$pondRequise) hidden @endif>*</span></label>
                        <input type="number" step="0.01" min="0.01" max="100" name="ponderation" id="tache-ponderation" class="form-control @error('ponderation') is-invalid @enderror"
                               value="{{ old('ponderation', (float) $tache->ponderation > 0 ? $tache->ponderation : null) }}"
                               placeholder="ex: 15.5" @if($pondRequise) required @else disabled @endif>
                        @error('ponderation')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <small class="form-hint" id="ponderationAide">{{ $pondRequise ? 'Obligatoire : poids de la tâche dans le projet.' : 'Sans objet : la tâche n\'est rattachée à aucun projet.' }}</small></div>
                </div>
            </div>
        </div>

        @include('intranet._partials.media-section', [
            'entity' => $tache, 'isEdit' => $isEdit,
            'deleteRouteName' => 'intranet.taches.pieces-jointes.destroy',
            'deleteRouteParam' => 'tache',
        ])
    </div>

    <div class="form-side">
        <div class="form-card">
            <div class="form-card-header"><i class="fas fa-sliders"></i> Statut & priorité</div>
            <div class="form-card-body">
                <div class="mb-3"><label class="form-label">Statut</label>
                    <select name="statut_id" class="form-select">
                        <option value="">—</option>
                        @foreach($statuts as $s)
                            <option value="{{ $s->id }}" @selected(old('statut_id', $tache->statut_id) == $s->id) style="color:{{ $s->couleur }};">{{ $s->libelle }}</option>
                        @endforeach
                    </select></div>
                <div class="mb-3"><label class="form-label">Priorité</label>
                    <select name="priorite_id" class="form-select">
                        <option value="">—</option>
                        @foreach($priorites as $p)
                            <option value="{{ $p->id }}" @selected(old('priorite_id', $tache->priorite_id) == $p->id) style="color:{{ $p->couleur }};">{{ $p->libelle }}</option>
                        @endforeach
                    </select></div>
                <div class="form-check form-switch mb-0">
                    <input class="form-check-input" type="checkbox" name="est_jalon" value="1" @checked(old('est_jalon', $tache->est_jalon))>
                    <label class="form-check-label">🏁 Tâche jalon</label>
                </div>
            </div>
        </div>

        <div class="form-card">
            <div class="form-card-header"><i class="fas fa-user-check"></i> Valideurs</div>
            <div class="form-card-body">
                <div class="mb-3"><label class="form-label">Valideurs (personnes)</label>
                    <select name="valideurs_users[]" id="select-valideurs-users" multiple placeholder="Sélectionner les valideurs…">
                        @foreach($utilisateurs as $u)
                            <option value="{{ $u->id }}"
                                data-initials="{{ strtoupper(substr($u->prenoms ?? $u->name, 0, 1) . substr($u->name, 0, 1)) }}"
                                data-subtitle="{{ $u->email_interne ?? $u->email ?? '' }}"
                                @selected(in_array($u->id, old('valideurs_users', $validateursUsersIds ?? [])))>
                                {{ $u->prenoms }} {{ $u->name }}
                            </option>
                        @endforeach
                    </select></div>
                <div class="mb-0"><label class="form-label">Groupes valideurs</label>
                    <select name="valideurs_groupes[]" id="select-valideurs-groupes" multiple placeholder="Sélectionner les groupes…">
                        @foreach($groupes as $g)
                            <option value="{{ $g->id }}"
                                data-color="{{ $g->couleur ?? '#7C3AED' }}"
                                @selected(in_array($g->id, old('valideurs_groupes', $validateursGroupesIds ?? [])))>
                                {{ $g->nom }}
                            </option>
                        @endforeach
                    </select></div>
            </div>
        </div>

        @include('intranet._partials.publication-section')

        <div class="form-actions">
            <button type="submit" class="btn btn-intranet w-100">
                <i class="fas fa-{{ $isEdit ? 'save' : 'plus' }} me-2"></i>
                {{ $isEdit ? 'Mettre à jour' : 'Créer la tâche' }}
            </button>
            <a href="{{ route('intranet.taches.index') }}" class="btn btn-light w-100 mt-2">Annuler</a>
        </div>
    </div>
</div>

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.snow.css" rel="stylesheet">
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    ['select-projet', 'select-responsable', 'select-phase', 'select-jalon', 'select-commission'].forEach(id => {
        const el = document.getElementById(id);
        if (el) new TomSelect(el, { allowEmptyOption: true, maxOptions: 500, dropdownParent: 'body' });
    });

    // Recharger phases & jalons quand on change de projet
    const projEl = document.getElementById('select-projet');
    const phaseEl = document.getElementById('select-phase');
    const jalonEl = document.getElementById('select-jalon');
    if (projEl && phaseEl && jalonEl) {
        projEl.addEventListener('change', async function () {
            const projId = this.value;
            const tsPhase = phaseEl.tomselect;
            const tsJalon = jalonEl.tomselect;
            const tsCom = document.getElementById('select-commission').tomselect;

            tsPhase.clear(); tsPhase.clearOptions(); tsPhase.addOption({value:'', text:'— Aucune —'});
            tsJalon.clear(); tsJalon.clearOptions(); tsJalon.addOption({value:'', text:'— Aucun —'});
            tsCom.clear(); tsCom.clearOptions(); tsCom.addOption({value:'', text:'— Aucune —'});

            if (! projId) {
                tsPhase.disable(); tsJalon.disable(); tsCom.disable();
                tsPhase.refreshOptions(false); tsJalon.refreshOptions(false);
                return;
            }
            tsPhase.enable(); tsJalon.enable(); tsCom.enable();

            try {
                const res = await fetch(`/intranet/taches/projets/${projId}/phases-jalons`);
                const data = await res.json();
                (data.phases || []).forEach(p => tsPhase.addOption({
                    value: p.id, text: (p.code_wbs ? `[${p.code_wbs}] ` : '') + p.nom,
                }));
                (data.jalons || []).forEach(j => tsJalon.addOption({value: j.id, text: j.titre}));
                (data.commissions || []).forEach(c => tsCom.addOption({value: c.id, text: c.nom}));
                tsCom.refreshOptions(false);
                tsPhase.refreshOptions(false);
                tsJalon.refreshOptions(false);
            } catch (e) {
                console.error('Erreur chargement phases/jalons:', e);
            }
        });
    }

    // Pondération : obligatoire dès que la tâche est rattachée à un projet, une phase ou un jalon
    const pond = document.getElementById('tache-ponderation');
    const majPonderation = () => {
        const oui = [projEl, phaseEl, jalonEl].some(e => e && e.value);
        pond.required = oui; pond.disabled = !oui;
        document.getElementById('ponderationEtoile').hidden = !oui;
        document.getElementById('ponderationAide').textContent = oui ? 'Obligatoire : poids de la tâche dans le projet.' : "Sans objet : la tâche n'est rattachée à aucun projet.";
    };
    [projEl, phaseEl, jalonEl].forEach(e => e && e.addEventListener('change', majPonderation));
    majPonderation();

    // Temps estimé : aperçu (le serveur refait le calcul)
    const te = document.getElementById('tempsEstime'), dDeb = document.querySelector('[name=date_debut]'), dFin = document.querySelector('[name=date_fin]');
    const majTemps = () => {
        const d = new Date(dDeb.value + 'T00:00:00Z'), f = new Date(dFin.value + 'T00:00:00Z');
        if (isNaN(d) || isNaN(f) || f < d) { te.value = '—'; return; }
        const total = Math.round((f - d) / 864e5) + 1, jours = te.dataset.jours.split(',').map(Number);
        let n = Math.floor(total / 7) * jours.length;
        for (let i = 0; i < total % 7; i++) if (jours.includes(((d.getUTCDay() + i + 6) % 7) + 1)) n++;
        te.value = Math.max(1, n) * Number(te.dataset.heures);
    };
    [dDeb, dFin].forEach(x => x.addEventListener('input', majTemps));
    majTemps();

    const palette = ['#7C3AED','#059669','#D97706','#DC2626','#0891B2','#0D9488','#4F46E5','#BE185D'];
    const colorOf = (s) => { let h = 0; for (let i = 0; i < s.length; i++) h = (h * 31 + s.charCodeAt(i)) & 0xffffffff; return palette[Math.abs(h) % palette.length]; };
    const userOpts = {
        plugins: ['remove_button', 'checkbox_options'],
        maxOptions: 500, dropdownParent: 'body',
        render: {
            option: (data, escape) => {
                const ini = data.initials || (data.text || '?').substring(0, 2).toUpperCase();
                const sub = data.subtitle ? `<div class="ts-opt-sub">${escape(data.subtitle)}</div>` : '';
                return `<div class="ts-opt"><span class="ts-opt-avatar" style="background:${colorOf(data.text)};">${escape(ini)}</span><div class="ts-opt-body"><div class="ts-opt-name">${escape(data.text)}</div>${sub}</div></div>`;
            },
            item: (data, escape) => {
                const ini = data.initials || (data.text || '?').substring(0, 2).toUpperCase();
                return `<div class="ts-item-user"><span class="ts-item-avatar" style="background:${colorOf(data.text)};">${escape(ini)}</span>${escape(data.text)}</div>`;
            },
            no_results: () => '<div class="no-results">Aucun résultat</div>',
        },
        onInitialize: function () {
            Array.from(this.input.options).forEach(opt => {
                if (this.options[opt.value]) { this.options[opt.value].initials = opt.dataset.initials || ''; this.options[opt.value].subtitle = opt.dataset.subtitle || ''; }
            });
        },
    };

    ['select-assignes', 'select-valideurs-users'].forEach(id => {
        const el = document.getElementById(id);
        if (el) new TomSelect(el, userOpts);
    });

    const grpEl = document.getElementById('select-valideurs-groupes');
    if (grpEl) new TomSelect(grpEl, {
        plugins: ['remove_button', 'checkbox_options'],
        maxOptions: 500, dropdownParent: 'body',
        render: {
            option: (d, e) => `<div class="ts-opt"><span class="ts-opt-color" style="background:${e(d.color || '#7C3AED')};"></span><div class="ts-opt-body"><div class="ts-opt-name">${e(d.text)}</div></div></div>`,
            item: (d, e) => `<div class="ts-item-group"><span class="ts-item-dot" style="background:${e(d.color || '#7C3AED')};"></span>${e(d.text)}</div>`,
        },
        onInitialize: function () {
            Array.from(grpEl.options).forEach(opt => { if (this.options[opt.value]) this.options[opt.value].color = opt.dataset.color || '#7C3AED'; });
        },
    });

    // Quill pour description et besoins
    [{ el: 'tache-editor', hidden: 'tache-description', ph: 'Description détaillée…' },
     { el: 'besoins-editor', hidden: 'tache-besoins', ph: 'Ressources, compétences, outils nécessaires…' }].forEach(cfg => {
        const editorEl = document.getElementById(cfg.el);
        const hidden   = document.getElementById(cfg.hidden);
        if (editorEl) {
            const quill = new Quill('#' + cfg.el, {
                theme: 'snow', placeholder: cfg.ph,
                modules: { toolbar: [[{header:[1,2,3,false]}],['bold','italic','underline'],[{list:'ordered'},{list:'bullet'}],['link','blockquote'],['clean']] },
            });
            quill.on('text-change', () => { hidden.value = quill.root.innerHTML; });
            const form = editorEl.closest('form');
            if (form) form.addEventListener('submit', () => { hidden.value = quill.root.innerHTML; });
        }
    });
});
</script>
@include('intranet._partials.publication-scripts')
@endpush
