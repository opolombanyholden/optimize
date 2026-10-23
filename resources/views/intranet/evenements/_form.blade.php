@php
    $isEdit      = isset($evenement) && $evenement->exists;
    $publication = $isEdit ? $evenement->publication : null;
@endphp

<div class="form-grid">

    <div class="form-main">

        <div class="form-card">
            <div class="form-card-header"><i class="fas fa-pen-to-square"></i> Informations</div>
            <div class="form-card-body">

                <div class="mb-3">
                    <label class="form-label">Titre <span class="text-danger">*</span></label>
                    <input type="text" name="titre" class="form-control"
                           value="{{ old('titre', $evenement->titre) }}" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Type d'événement <span class="text-danger">*</span></label>
                    <select name="type_evenement_id" class="form-select" required>
                        <option value="">— Choisir —</option>
                        @foreach($types as $t)
                            <option value="{{ $t->id }}" @selected(old('type_evenement_id', $evenement->type_evenement_id) == $t->id)>
                                {{ $t->nom }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Chapeau / Résumé</label>
                    <textarea name="extrait" rows="2" class="form-control" maxlength="500">{{ old('extrait', $evenement->extrait) }}</textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">Description détaillée</label>
                    <div id="evt-editor">{!! old('description', $evenement->description) !!}</div>
                    <input type="hidden" name="description" id="evt-description"
                           value="{{ old('description', $evenement->description) }}">
                </div>
            </div>
        </div>

        {{-- Dates --}}
        <div class="form-card">
            <div class="form-card-header"><i class="fas fa-clock"></i> Date & heure</div>
            <div class="form-card-body">

                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" name="journee_entiere" value="1"
                        @checked(old('journee_entiere', $evenement->journee_entiere)) id="journeeEntiere">
                    <label class="form-check-label">Journée entière</label>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Date de début <span class="text-danger">*</span></label>
                        <input type="datetime-local" name="date_debut" class="form-control" required
                               value="{{ old('date_debut', $evenement->date_debut?->format('Y-m-d\TH:i')) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Date de fin <span class="text-danger">*</span></label>
                        <input type="datetime-local" name="date_fin" class="form-control" required
                               value="{{ old('date_fin', $evenement->date_fin?->format('Y-m-d\TH:i')) }}">
                    </div>
                </div>

                @if(!$isEdit)
                <div class="row g-3 mt-2">
                    <div class="col-md-6">
                        <label class="form-label">Récurrence</label>
                        <select name="recurrence" class="form-select" id="recurrenceSelect">
                            <option value="aucune">Aucune</option>
                            <option value="quotidienne">Quotidienne</option>
                            <option value="hebdomadaire">Hebdomadaire</option>
                            <option value="mensuelle">Mensuelle</option>
                            <option value="annuelle">Annuelle</option>
                        </select>
                    </div>
                    <div class="col-md-6" id="recurrenceJusquauWrap" style="display:none;">
                        <label class="form-label">Jusqu'au</label>
                        <input type="date" name="recurrence_jusqu_au" class="form-control">
                    </div>
                </div>
                @endif
            </div>
        </div>

        {{-- Lieu / Visio --}}
        <div class="form-card">
            <div class="form-card-header"><i class="fas fa-location-dot"></i> Lieu & accès</div>
            <div class="form-card-body">
                @php
                    $sallesDispo = \App\Models\Salle::actives()->get(['id', 'nom', 'capacite', 'batiment', 'etage', 'localisation']);
                    $resaSalle = $evenement->exists ? $evenement->reservationSalle : null;
                    $portee = old('portee', $evenement->portee ?? 'interne');
                    $lieuType = old('lieu_type', $evenement->lieu_type ?? ($resaSalle ? 'salle' : null));
                @endphp

                {{-- Portée : interne ou externe --}}
                <label class="form-label">Interne ou externe ? <span class="text-danger">*</span></label>
                <div class="evl-choix mb-3" role="radiogroup" aria-label="Interne ou externe">
                    <input type="radio" class="btn-check" name="portee" id="porteeInterne" value="interne" @checked($portee === 'interne')>
                    <label class="evl-opt" for="porteeInterne"><i class="fas fa-building"></i><span><strong>Interne</strong><small>Dans nos locaux</small></span></label>
                    <input type="radio" class="btn-check" name="portee" id="porteeExterne" value="externe" @checked($portee === 'externe')>
                    <label class="evl-opt" for="porteeExterne"><i class="fas fa-map-location-dot"></i><span><strong>Externe</strong><small>Hors de nos locaux</small></span></label>
                </div>
                @error('portee')<div class="text-danger small mb-2">{{ $message }}</div>@enderror

                {{-- Interne : bureau privé ou salle des Moyens généraux --}}
                <div id="evlInterne" class="{{ $portee === 'interne' ? '' : 'd-none' }}">
                    <label class="form-label">Où se tient-il ? <span class="text-danger">*</span></label>
                    <div class="evl-choix mb-3" role="radiogroup" aria-label="Bureau ou salle">
                        <input type="radio" class="btn-check" name="lieu_type" id="lieuBureau" value="bureau" @checked($lieuType === 'bureau')>
                        <label class="evl-opt" for="lieuBureau"><i class="fas fa-door-closed"></i><span><strong>Bureau privé</strong><small>Le bureau d'un collaborateur</small></span></label>
                        <input type="radio" class="btn-check" name="lieu_type" id="lieuSalle" value="salle" @checked($lieuType === 'salle') @disabled($sallesDispo->isEmpty())>
                        <label class="evl-opt" for="lieuSalle"><i class="fas fa-door-open"></i><span><strong>Salle de réunion</strong><small>{{ $sallesDispo->isEmpty() ? 'Aucune salle gérée pour l\'instant' : 'Gérée par les Moyens généraux' }}</small></span></label>
                    </div>
                    @error('lieu_type')<div class="text-danger small mb-2">{{ $message }}</div>@enderror

                    <div id="evlSalle" class="mb-3 {{ $lieuType === 'salle' ? '' : 'd-none' }}">
                        <label class="form-label">Salle <span class="text-danger">*</span></label>
                        <select name="salle_id" id="evtSalle" class="form-select @error('salle_id') is-invalid @enderror" data-exclure="{{ $resaSalle?->id }}" data-url="{{ route('intranet.salles.disponibilite') }}">
                            <option value="">Choisir une salle disponible…</option>
                            @foreach($sallesDispo as $s)
                                @php $libSalle = $s->nom.($s->capacite ? ' ('.$s->capacite.' pers.)' : '').($s->emplacement ? ' — '.$s->emplacement : ''); @endphp
                                <option value="{{ $s->id }}" data-nom="{{ $libSalle }}" @selected((string) old('salle_id', $resaSalle?->salle_id) === (string) $s->id)>{{ $libSalle }}</option>
                            @endforeach
                        </select>
                        @error('salle_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        <div class="form-text" id="evtSalleEtat">
                            @if($resaSalle)<span style="color:{{ $resaSalle->statut_couleur }};"><i class="fas {{ $resaSalle->statut_icone }} me-1"></i>Réservation {{ mb_strtolower($resaSalle->statut_libelle) }}</span> · @endif
                            Seules les salles libres sur ce créneau peuvent être choisies. L'enregistrement réserve la salle, sous réserve de validation par les Moyens généraux.
                            <a href="#" id="evtPlanningLien" data-url="{{ route('intranet.salles.planning') }}"><i class="fas fa-calendar-day me-1"></i>Voir le planning des salles</a>
                        </div>
                    </div>
                </div>

                {{-- Bureau (interne) ou adresse (externe) --}}
                <div id="evlLieu" class="mb-3 {{ ($portee === 'externe' || $lieuType === 'bureau') ? '' : 'd-none' }}">
                    <label class="form-label" id="evlLieuLabel">{{ $portee === 'externe' ? 'Adresse / lieu' : 'Bureau' }} <span class="text-danger" id="evlLieuOblig">*</span></label>
                    <input type="text" name="lieu" id="evlLieuChamp" class="form-control @error('lieu') is-invalid @enderror" maxlength="255"
                           placeholder="{{ $portee === 'externe' ? 'Hôtel, ministère, adresse…' : 'Bureau du Directeur général, porte 204…' }}"
                           value="{{ old('lieu', $lieuType === 'salle' ? '' : $evenement->lieu) }}">
                    @error('lieu')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3 {{ $portee === 'externe' ? '' : 'd-none' }}" id="evlPlan">
                    <label class="form-label">Lien vers carte (Google Maps, Plan…)</label>
                    <input type="url" name="lieu_url" class="form-control"
                           placeholder="https://…"
                           value="{{ old('lieu_url', $evenement->lieu_url) }}">
                </div>

                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" name="est_visio" value="1"
                        @checked(old('est_visio', $evenement->est_visio)) id="estVisio">
                    <label class="form-check-label">Événement en visioconférence</label>
                </div>

                <div class="mb-0" id="lienVisioWrap">
                    <label class="form-label">Lien visio (Zoom, Meet, Teams…)</label>
                    <input type="url" name="lien_visio" class="form-control"
                           placeholder="https://meet.google.com/…"
                           value="{{ old('lien_visio', $evenement->lien_visio) }}">
                </div>
            </div>
        </div>

        {{-- Média principal --}}
        <div class="form-card">
            <div class="form-card-header"><i class="fas fa-image"></i> Bannière</div>
            <div class="form-card-body">
                @if($isEdit && $evenement->media_url)
                    <div class="current-media mb-3">
                        @if($evenement->media_principal_type === 'image')
                            <img src="{{ $evenement->media_url }}" alt="" class="current-media-img">
                        @elseif($evenement->media_principal_type === 'video')
                            <video src="{{ $evenement->media_url }}" controls class="current-media-img"></video>
                        @endif
                    </div>
                @endif
                <input type="file" name="media_principal" class="form-control" accept="{{ \App\Support\Fichiers::accept('image', 'video', 'pdf') }}">
                <small class="form-hint">Image, vidéo ou PDF. Maximum 50 Mo.</small>
            </div>
        </div>

        {{-- Pièces jointes --}}
        <div class="form-card">
            <div class="form-card-header"><i class="fas fa-paperclip"></i> Pièces jointes</div>
            <div class="form-card-body">
                @if($isEdit && $evenement->piecesJointes->count())
                    <div class="pieces-jointes-list mb-3">
                        @foreach($evenement->piecesJointes as $pj)
                        <div class="pj-item">
                            <i class="fas {{ $pj->icone }}"></i>
                            <a href="{{ $pj->url }}" target="_blank" class="pj-name">{{ $pj->nom_original }}</a>
                            <span class="pj-size">{{ $pj->taille_humaine }}</span>
                            <form action="{{ route('intranet.evenements.pieces-jointes.destroy', [$evenement, $pj]) }}"
                                  method="POST" class="pj-delete-form"
                                  onsubmit="return confirm('Supprimer cette pièce jointe ?');">
                                @csrf @method('DELETE')
                                <button type="submit" class="pj-delete-btn"><i class="fas fa-trash"></i></button>
                            </form>
                        </div>
                        @endforeach
                    </div>
                @endif
                <input type="file" accept="{{ \App\Support\Fichiers::accept('ged') }}" name="pieces_jointes[]" class="form-control" multiple>
            </div>
        </div>
    </div>

    <div class="form-side">

        {{-- Publication --}}
        <div class="form-card">
            <div class="form-card-header"><i class="fas fa-paper-plane"></i> Publication</div>
            <div class="form-card-body">
                <div class="mb-3">
                    <label class="form-label">Visibilité</label>
                    <select name="visibilite" class="form-select" id="visibiliteSelect">
                        @php $vis = old('visibilite', $publication->visibilite ?? 'public'); @endphp
                        <option value="public"    @selected($vis === 'public')>🌐 Public</option>
                        <option value="prive"     @selected($vis === 'prive')>🔒 Privé</option>
                        <option value="brouillon" @selected($vis === 'brouillon')>📝 Brouillon</option>
                    </select>
                </div>

                {{-- Le déroulement (a eu lieu, reporté, annulé) se renseigne depuis la fiche de l'événement --}}
            </div>
        </div>

        {{-- Cibles --}}
        <div class="form-card" id="ciblesCard">
            <div class="form-card-header"><i class="fas fa-bullseye"></i> Cibles (mode privé)</div>
            <div class="form-card-body">
                <div class="mb-3">
                    <label class="form-label">Utilisateurs ciblés</label>
                    <select name="cibles_users[]" id="select-cibles-users" multiple placeholder="Rechercher…">
                        @foreach($users as $u)
                            <option value="{{ $u->id }}"
                                data-initials="{{ strtoupper(substr($u->prenoms ?? $u->name, 0, 1) . substr($u->name, 0, 1)) }}"
                                data-subtitle="{{ $u->email_interne ?? $u->email ?? '' }}"
                                @selected(in_array($u->id, old('cibles_users', $ciblesUsers ?? [])))>
                                {{ $u->prenoms }} {{ $u->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-0">
                    <label class="form-label">Groupes ciblés</label>
                    <select name="cibles_groupes[]" id="select-cibles-groupes" multiple placeholder="Rechercher…">
                        @include('intranet._partials.groupes-cibles-options')
                    </select>
                </div>
            </div>
        </div>

        {{-- Participants invités --}}
        <div class="form-card">
            <div class="form-card-header"><i class="fas fa-users"></i> Participants invités</div>
            <div class="form-card-body">
                <label class="form-label">Collaborateurs internes</label>
                <select name="participants[]" id="select-participants" multiple placeholder="Inviter des collaborateurs…">
                    @foreach($users as $u)
                        <option value="{{ $u->id }}"
                            data-initials="{{ strtoupper(substr($u->prenoms ?? $u->name, 0, 1) . substr($u->name, 0, 1)) }}"
                            data-subtitle="{{ $u->email_interne ?? $u->email ?? '' }}"
                            @selected(in_array($u->id, old('participants', $participantsIds ?? [])))>
                            {{ $u->prenoms }} {{ $u->name }}
                        </option>
                    @endforeach
                </select>

                <label class="form-label mt-3">
                    <i class="fas fa-envelope" style="color:#7C3AED;"></i> Invités externes
                </label>
                <select name="invites_externes[]" id="select-invites-externes" multiple
                        placeholder="Email ou nom d'un contact CRM…">
                    @foreach(old('invites_externes', $invitesExternesEmails ?? []) as $email)
                        <option value="{{ $email }}" selected>{{ $email }}</option>
                    @endforeach
                </select>
                <small class="form-hint">
                    Tapez un email puis <kbd>Entrée</kbd>, ou recherchez un contact existant du CRM.
                </small>
            </div>
        </div>

        {{-- Options --}}
        <div class="form-card">
            <div class="form-card-header"><i class="fas fa-sliders"></i> Options</div>
            <div class="form-card-body">
                <div class="mb-3">
                    <label class="form-label">Capacité maximum</label>
                    <input type="number" name="capacite_max" class="form-control" min="1"
                           placeholder="Illimité"
                           value="{{ old('capacite_max', $evenement->capacite_max) }}">
                </div>
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" name="inscription_requise" value="1"
                        @checked(old('inscription_requise', $evenement->inscription_requise))>
                    <label class="form-check-label">Inscription obligatoire</label>
                </div>
                <div class="mb-3">
                    <label class="form-label">Rappel (minutes avant)</label>
                    <select name="rappel_minutes" class="form-select">
                        <option value="">Aucun</option>
                        @foreach([5,10,15,30,60,120,1440] as $m)
                            <option value="{{ $m }}" @selected(old('rappel_minutes', $evenement->rappel_minutes) == $m)>
                                @if($m < 60) {{ $m }} min avant
                                @elseif($m == 60) 1 heure avant
                                @elseif($m < 1440) {{ $m / 60 }} heures avant
                                @else 1 jour avant @endif
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" name="likes_actifs" value="1"
                        @checked(old('likes_actifs', $publication->likes_actifs ?? false))>
                    <label class="form-check-label">Autoriser les likes</label>
                </div>
                <div class="form-check form-switch mb-0">
                    <input class="form-check-input" type="checkbox" name="commentaires_actifs" value="1"
                        @checked(session()->hasOldInput() ? old('commentaires_actifs') : ($publication->commentaires_actifs ?? true))>
                    <label class="form-check-label">Autoriser les commentaires</label>
                </div>
            </div>
        </div>

        {{-- Apparence --}}
        <div class="form-card">
            <div class="form-card-header"><i class="fas fa-palette"></i> Apparence</div>
            <div class="form-card-body">
                <label class="form-label">Couleur (override du type)</label>
                <input type="color" name="couleur" class="form-control form-control-color"
                       value="{{ old('couleur', $evenement->couleur ?? '#7C3AED') }}">
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-intranet w-100">
                <i class="fas fa-{{ $isEdit ? 'save' : 'paper-plane' }} me-2"></i>
                {{ $isEdit ? 'Mettre à jour' : 'Créer l\'événement' }}
            </button>
            <a href="{{ route('intranet.evenements.index') }}" class="btn btn-light w-100 mt-2">Annuler</a>
        </div>
    </div>
</div>

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.snow.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.min.css" rel="stylesheet">
@endpush

@push('scripts')
<div class="modal fade" id="evtPlanningModale" tabindex="-1" aria-labelledby="evtPlanningTitre" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="evtPlanningTitre" style="font-size:1rem;"><i class="fas fa-door-open me-2 text-muted"></i>Planning des salles</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="evtPlanningPrec" aria-label="Jour précédent"><i class="fas fa-chevron-left"></i></button>
                    <strong id="evtPlanningJour" style="font-size:.9rem;"></strong>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="evtPlanningSuiv" aria-label="Jour suivant"><i class="fas fa-chevron-right"></i></button>
                    <small class="text-muted" id="evtPlanningCreneau"></small>
                </div>
                <div id="evtPlanningCorps"></div>
            </div>
            <div class="modal-footer justify-content-between">
                <a href="{{ route('intranet.salles.index') }}" target="_blank" class="small">Ouvrir la page Salles de réunion <i class="fas fa-arrow-up-right-from-square ms-1"></i></a>
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.js"></script>
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // ── Tom Select pour multi-sélecteurs ──
    const palette = ['#7C3AED','#059669','#D97706','#DC2626','#0891B2','#0D9488','#4F46E5','#BE185D'];
    const colorOf = (s) => {
        let h = 0;
        for (let i = 0; i < s.length; i++) h = (h * 31 + s.charCodeAt(i)) & 0xffffffff;
        return palette[Math.abs(h) % palette.length];
    };
    const userRender = {
        option: (data, escape) => {
            const initials = data.initials || (data.text || '?').substring(0, 2).toUpperCase();
            const sub = data.subtitle ? `<div class="ts-opt-sub">${escape(data.subtitle)}</div>` : '';
            return `<div class="ts-opt">
                <span class="ts-opt-avatar" style="background:${colorOf(data.text)};">${escape(initials)}</span>
                <div class="ts-opt-body"><div class="ts-opt-name">${escape(data.text)}</div>${sub}</div>
            </div>`;
        },
        item: (data, escape) => {
            const initials = data.initials || (data.text || '?').substring(0, 2).toUpperCase();
            return `<div class="ts-item-user">
                <span class="ts-item-avatar" style="background:${colorOf(data.text)};">${escape(initials)}</span>
                ${escape(data.text)}
            </div>`;
        },
        no_results: () => '<div class="no-results">Aucun résultat</div>',
    };
    const userOnInit = function () {
        Array.from(this.input.options).forEach(opt => {
            if (this.options[opt.value]) {
                this.options[opt.value].initials = opt.dataset.initials || '';
                this.options[opt.value].subtitle = opt.dataset.subtitle || '';
            }
        });
    };

    ['select-cibles-users', 'select-participants'].forEach(id => {
        const el = document.getElementById(id);
        if (el) new TomSelect(el, {
            plugins: ['remove_button', 'checkbox_options'],
            maxOptions: 500,
            searchField: ['text', 'subtitle'],
            dropdownParent: 'body',
            render: userRender,
            onInitialize: userOnInit,
        });
    });

    // ── Invités externes (email + recherche contacts CRM) ──
    const externesEl = document.getElementById('select-invites-externes');
    if (externesEl) {
        const isEmail = (s) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(s);
        new TomSelect(externesEl, {
            plugins: ['remove_button'],
            persist: false,
            createOnBlur: true,
            create: function (input) {
                if (!isEmail(input)) return false;
                return { value: input, text: input };
            },
            createFilter: isEmail,
            valueField: 'value',
            labelField: 'text',
            searchField: ['text', 'email'],
            maxOptions: 30,
            dropdownParent: 'body',
            load: function (query, callback) {
                if (!query.length) return callback();
                fetch('{{ route("intranet.evenements.search-contacts") }}?q=' + encodeURIComponent(query))
                    .then(r => r.json())
                    .then(data => callback(data))
                    .catch(() => callback());
            },
            render: {
                option: (data, escape) => {
                    if (data.email && data.text && data.text !== data.email) {
                        return `<div class="ts-opt">
                            <span class="ts-opt-avatar" style="background:${colorOf(data.text)};">
                                <i class="fas fa-address-card" style="font-size:.7rem;"></i>
                            </span>
                            <div class="ts-opt-body">
                                <div class="ts-opt-name">${escape(data.text)}</div>
                                <div class="ts-opt-sub">${escape(data.email)} · contact CRM</div>
                            </div>
                        </div>`;
                    }
                    return `<div class="ts-opt">
                        <span class="ts-opt-avatar" style="background:#94A3B8;">
                            <i class="fas fa-envelope" style="font-size:.65rem;"></i>
                        </span>
                        <div class="ts-opt-body"><div class="ts-opt-name">${escape(data.text)}</div></div>
                    </div>`;
                },
                option_create: (data, escape) => `<div class="create">
                    <i class="fas fa-plus" style="color:#7C3AED;"></i>
                    Ajouter <strong>${escape(data.input)}</strong>
                </div>`,
                item: (data, escape) => `<div class="ts-item-user">
                    <span class="ts-item-avatar" style="background:#7C3AED;">
                        <i class="fas fa-envelope" style="font-size:.55rem;"></i>
                    </span>
                    ${escape(data.text)}
                </div>`,
                no_results: () => '<div class="no-results">Tapez un email puis Entrée</div>',
            },
        });
    }

    const groupesEl = document.getElementById('select-cibles-groupes');
    if (groupesEl) new TomSelect(groupesEl, {
        plugins: ['remove_button', 'checkbox_options'],
        maxOptions: 500,
        dropdownParent: 'body',
        render: {
            option: (d, e) => `<div class="ts-opt"><span class="ts-opt-color" style="background:${e(d.color || '#7C3AED')};"></span><div class="ts-opt-body"><div class="ts-opt-name">${e(d.text)}</div></div></div>`,
            item: (d, e) => `<div class="ts-item-group"><span class="ts-item-dot" style="background:${e(d.color || '#7C3AED')};"></span>${e(d.text)}</div>`,
            no_results: () => '<div class="no-results">Aucun résultat</div>',
        },
        onInitialize: function () {
            Array.from(groupesEl.options).forEach(opt => {
                if (this.options[opt.value]) this.options[opt.value].color = opt.dataset.color || '#7C3AED';
            });
        },
    });

    // ── Quill ──
    const editorEl = document.getElementById('evt-editor');
    const hidden   = document.getElementById('evt-description');
    if (editorEl) {
        const quill = new Quill('#evt-editor', {
            theme: 'snow',
            placeholder: "Décrivez l'événement…",
            modules: {
                toolbar: [
                    [{ header: [1, 2, 3, false] }],
                    ['bold', 'italic', 'underline'],
                    [{ list: 'ordered' }, { list: 'bullet' }],
                    [{ color: [] }],
                    ['link', 'blockquote'],
                    ['clean'],
                ],
            },
        });
        quill.on('text-change', () => { hidden.value = quill.root.innerHTML; });
        const form = editorEl.closest('form');
        if (form) form.addEventListener('submit', () => { hidden.value = quill.root.innerHTML; });
    }

    // ── Cibles cachées si non privé ──
    const visSelect  = document.getElementById('visibiliteSelect');
    const ciblesCard = document.getElementById('ciblesCard');
    function update() {
        if (!visSelect || !ciblesCard) return;
        ciblesCard.style.opacity = visSelect.value === 'prive' ? '1' : '.5';
        ciblesCard.style.pointerEvents = visSelect.value === 'prive' ? 'auto' : 'none';
    }
    if (visSelect) { visSelect.addEventListener('change', update); update(); }

    // ── Récurrence : afficher date jusqu'au ──
    const recSelect = document.getElementById('recurrenceSelect');
    const recWrap   = document.getElementById('recurrenceJusquauWrap');
    if (recSelect && recWrap) {
        recSelect.addEventListener('change', () => {
            recWrap.style.display = recSelect.value === 'aucune' ? 'none' : 'block';
        });
    }

    // ── Visio : afficher lien si activé ──
    const visioCb   = document.getElementById('estVisio');
    const visioWrap = document.getElementById('lienVisioWrap');
    if (visioCb && visioWrap) {
        const upd = () => visioWrap.style.display = visioCb.checked ? 'block' : 'none';
        visioCb.addEventListener('change', upd);
        upd();
    }
});
</script>
<style>
.evl-choix { display:grid; grid-template-columns:1fr 1fr; gap:.5rem; }
.evl-opt { display:flex; align-items:center; gap:.65rem; border:1.5px solid #E2E8F0; border-radius:10px; padding:.6rem .75rem; cursor:pointer; margin:0; background:#fff; }
.evl-opt i { font-size:1.1rem; color:#64748B; width:22px; text-align:center; }
.evl-opt span { display:flex; flex-direction:column; line-height:1.2; }
.evl-opt small { color:#94A3B8; font-size:.72rem; }
.btn-check:checked + .evl-opt { border-color:#4F46E5; background:#EEF2FF; }
.btn-check:checked + .evl-opt i { color:#4F46E5; }
.btn-check:focus-visible + .evl-opt { outline:2px solid #4F46E5; outline-offset:2px; }
.btn-check:disabled + .evl-opt { opacity:.5; cursor:not-allowed; }
</style>
<script>
// Lieu : interne (bureau / salle des Moyens généraux) ou externe (adresse) ; salles libres sur le créneau
document.addEventListener('DOMContentLoaded', function () {
    const $ = id => document.getElementById(id);
    const champ = n => document.querySelector('[name="' + n + '"]');
    const valeur = n => (document.querySelector('[name="' + n + '"]:checked') || {}).value;
    const sel = $('evtSalle');

    function afficher() {
        const portee = valeur('portee'), type = valeur('lieu_type');
        const interne = portee === 'interne', salle = interne && type === 'salle', bureau = interne && type === 'bureau';
        $('evlInterne').classList.toggle('d-none', !interne);
        $('evlSalle')?.classList.toggle('d-none', !salle);
        $('evlLieu').classList.toggle('d-none', !(bureau || portee === 'externe'));
        $('evlPlan').classList.toggle('d-none', portee !== 'externe');
        $('evlLieuLabel').firstChild.textContent = portee === 'externe' ? 'Adresse / lieu ' : 'Bureau ';
        $('evlLieuChamp').placeholder = portee === 'externe' ? 'Hôtel, ministère, adresse…' : 'Bureau du Directeur général, porte 204…';
        if (sel) sel.required = salle;
        if (salle) dispo();
    }
    document.querySelectorAll('[name="portee"], [name="lieu_type"]').forEach(r => r.addEventListener('change', afficher));

    const etats = { libre: ' — libre', provisoire: ' — déjà demandée', occupee: ' — occupée' };
    let minuteur = null;
    function dispo() {
        if (!sel) return;
        const debut = champ('date_debut')?.value, fin = champ('date_fin')?.value;
        if (!debut || !fin || fin <= debut) return;
        const p = new URLSearchParams({ debut, fin }); if (sel.dataset.exclure) p.set('exclure', sel.dataset.exclure);
        fetch(sel.dataset.url + '?' + p, { headers: { Accept: 'application/json' }, credentials: 'same-origin' }).then(r => r.ok ? r.json() : []).then(function (liste) {
            const ts = sel.tomselect;   // liste avec recherche (js/listes-auto.js) si elle existe
            liste.forEach(function (s) {
                const opt = sel.querySelector('option[value="' + s.id + '"]'); if (!opt) return;
                const texte = opt.dataset.nom + (etats[s.etat] || ''), prise = s.etat !== 'libre';
                opt.textContent = texte;
                opt.disabled = prise;   // seules les salles libres peuvent être choisies
                if (ts) ts.updateOption(String(s.id), { value: String(s.id), text: texte, disabled: prise });
                if (prise && String(sel.value) === String(s.id)) { if (ts) ts.clear(true); sel.value = ''; }
            });
            const libres = liste.filter(s => s.etat === 'libre').length;
            const invite = libres ? 'Choisir une salle disponible… (' + libres + ' libre' + (libres > 1 ? 's' : '') + ')' : 'Aucune salle libre sur ce créneau — changez l\'horaire';
            sel.options[0].textContent = invite;
            if (ts) ts.settings.placeholder = invite, ts.inputState && ts.inputState();
            if (ts && ts.control_input) ts.control_input.placeholder = invite;
        }).catch(function () {});
    }
    ['date_debut', 'date_fin', 'journee_entiere'].forEach(n => champ(n)?.addEventListener('change', () => { clearTimeout(minuteur); minuteur = setTimeout(dispo, 200); }));
    afficher();

    // Planning des salles en modale : journée du début de l'événement, créneau saisi, choix d'une salle libre
    const lien = $('evtPlanningLien'), modale = $('evtPlanningModale');
    if (lien && modale && sel) {
        document.body.appendChild(modale);   // hors du formulaire et des cartes (empilement)
        const bm = bootstrap.Modal.getOrCreateInstance(modale), corps = $('evtPlanningCorps');
        let jour = null, de = '09:00', a = '10:00';
        const decaler = (d, n) => { const x = new Date(d + 'T12:00:00'); x.setDate(x.getDate() + n); return x.toISOString().slice(0, 10); };
        function charger() {
            const libJour = new Date(jour + 'T12:00:00').toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
            $('evtPlanningJour').textContent = libJour.charAt(0).toUpperCase() + libJour.slice(1);
            corps.innerHTML = '<div class="text-center text-muted py-4"><span class="spinner-border spinner-border-sm me-2"></span>Chargement du planning…</div>';
            const p = new URLSearchParams({ date: jour, de, a, choisir: 1 }); if (sel.dataset.exclure) p.set('exclure', sel.dataset.exclure);
            fetch(lien.dataset.url + '?' + p, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(r => { if (!r.ok) throw r; return r.text(); })
                .then(html => { corps.innerHTML = html; })
                .catch(() => { corps.innerHTML = '<div class="alert alert-warning mb-0">Le planning n\'a pas pu être chargé. Réessayez dans un instant.</div>'; });
        }
        lien.addEventListener('click', function (e) {
            e.preventDefault();
            const debut = champ('date_debut')?.value || '', fin = champ('date_fin')?.value || '';
            jour = debut.slice(0, 10) || new Date().toISOString().slice(0, 10);
            de = debut.slice(11, 16) || '09:00';
            a = fin.slice(0, 10) === jour ? (fin.slice(11, 16) || '10:00') : '20:00';   // sur plusieurs jours : jusqu'au soir
            $('evtPlanningCreneau').textContent = debut ? '' : ' (indiquez la date de l\'événement pour vérifier votre créneau)';
            charger(); bm.show();
        });
        $('evtPlanningPrec').addEventListener('click', () => { jour = decaler(jour, -1); charger(); });
        $('evtPlanningSuiv').addEventListener('click', () => { jour = decaler(jour, 1); charger(); });
        corps.addEventListener('click', function (e) {
            const b = e.target.closest('[data-choisir-salle]'); if (!b) return;
            const id = b.dataset.choisirSalle, debut = champ('date_debut')?.value || '';
            if (debut.slice(0, 10) !== jour) {   // salle libre un autre jour : on n'y touche pas sans changer la date
                corps.insertAdjacentHTML('afterbegin', '<div class="alert alert-info py-2 small">Cette salle est libre le ' + $('evtPlanningJour').textContent + ' : modifiez d\'abord la date de l\'événement.</div>');
                return;
            }
            if (sel.tomselect) sel.tomselect.setValue(id); else sel.value = id;
            sel.dispatchEvent(new Event('change', { bubbles: true }));
            bm.hide();
        });
    }
});
</script>
@endpush
