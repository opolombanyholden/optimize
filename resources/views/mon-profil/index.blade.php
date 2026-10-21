@extends('layouts.app')

@section('title', 'Mon compte')

@section('breadcrumb')
<ol class="breadcrumb mb-0">
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Intranet</a></li>
    <li class="breadcrumb-item active">Mon compte</li>
</ol>
@endsection

@php
    $pct = $completude['pourcentage'];
    $couleur = $pct >= 100 ? '#059669' : ($pct >= 60 ? '#D97706' : '#DC2626');
    $photoUrl = $u->photoUrl(true);
    $initiales = strtoupper(mb_substr($u->prenoms ?: $u->name, 0, 1).mb_substr($u->name, 0, 1));
@endphp

@push('styles')
<style>
.mp { max-width:1080px; margin:0 auto; }
.mp-tete { background:#fff; border:1px solid #E2E8F0; border-radius:18px; padding:1.3rem 1.4rem; display:flex; flex-wrap:wrap; gap:1.3rem; align-items:center; }
.mp-photo { width:104px; height:104px; border-radius:50%; flex-shrink:0; position:relative; background:linear-gradient(135deg,#4F46E5,#7C3AED); color:#fff; display:grid; place-items:center; font-size:2rem; font-weight:700; overflow:hidden; box-shadow:0 0 0 4px #fff, 0 0 0 6px #E2E8F0; }
.mp-photo img { width:100%; height:100%; object-fit:cover; }
.mp-tete h1 { font-size:1.35rem; font-weight:800; margin:0; color:#0F172A; }
.mp-tete .poste { color:#64748B; font-size:.88rem; }
.mp-progression { flex:1; min-width:260px; }
.mp-barre { height:12px; background:#F1F5F9; border-radius:999px; overflow:hidden; margin:.35rem 0 .6rem; }
.mp-barre span { display:block; height:100%; border-radius:999px; background:var(--c); transition:width .6s ease; }
.mp-puces { display:flex; flex-wrap:wrap; gap:.35rem; }
.mp-puce { font-size:.72rem; border-radius:999px; padding:.18rem .6rem; text-decoration:none; border:1px solid; }
.mp-puce.ok { color:#047857; border-color:#A7F3D0; background:#ECFDF5; }
.mp-puce.manque { color:#B91C1C; border-color:#FECACA; background:#FEF2F2; }
.mp-puce.option { color:#475569; border-color:#E2E8F0; background:#F8FAFC; }
.mp-carte { background:#fff; border:1px solid #E2E8F0; border-radius:16px; padding:1.2rem 1.3rem; margin-top:1rem; scroll-margin-top:80px; }
.mp-carte > h2 { font-size:1rem; font-weight:700; margin:0 0 .2rem; display:flex; align-items:center; gap:.5rem; }
.mp-carte > .aide { font-size:.8rem; color:#64748B; margin-bottom:1rem; }
.mp-obl { font-size:.62rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:#B91C1C; background:#FEF2F2; border-radius:6px; padding:.1rem .4rem; }
.mp-etat-ok { font-size:.75rem; color:#047857; font-weight:600; }
.mp-item { display:flex; gap:.8rem; align-items:flex-start; border:1px solid #F1F5F9; border-radius:12px; padding:.75rem .85rem; margin-bottom:.5rem; background:#FAFBFC; }
.mp-item .ic { width:38px; height:38px; border-radius:10px; background:#EEF2FF; color:#4F46E5; display:grid; place-items:center; flex-shrink:0; }
.mp-item .t { font-weight:600; font-size:.9rem; color:#0F172A; }
.mp-item .s { font-size:.78rem; color:#64748B; }
.mp-preuve { display:inline-flex; align-items:center; gap:.3rem; font-size:.72rem; background:#F1F5F9; border-radius:6px; padding:.1rem .45rem; margin:.2rem .25rem 0 0; color:#334155; text-decoration:none; }
.mp-vide { border:1px dashed #E2E8F0; border-radius:12px; padding:1rem; text-align:center; color:#64748B; font-size:.86rem; }
/* Recadrage de la photo */
.mp-cadre { position:relative; width:300px; height:300px; max-width:100%; margin:0 auto; border-radius:14px; overflow:hidden; background:#0F172A; touch-action:none; cursor:grab; }
.mp-cadre canvas { display:block; width:100%; height:100%; }
.mp-cadre::after { content:''; position:absolute; inset:0; pointer-events:none; background:radial-gradient(circle at 50% 50%, transparent 0 46%, rgba(15,23,42,.55) 46.5%); }
.mp-consignes li { font-size:.8rem; color:#475569; margin-bottom:.15rem; }
.mp-alerte-visage { font-size:.82rem; }
.mp-onglets { display:flex; gap:.35rem; margin:1rem 0 0; border-bottom:1px solid #E2E8F0; overflow-x:auto; scrollbar-width:none; }
.mp-onglets .nav-link { border:0; border-bottom:2px solid transparent; border-radius:0; color:#64748B; font-weight:600; font-size:.88rem; padding:.6rem .9rem; white-space:nowrap; background:none; }
.mp-onglets .nav-link.active { color:#4F46E5; border-bottom-color:#4F46E5; }
.mp-onglets .nav-link .badge { font-size:.65rem; }
.mp-ancre { scroll-margin-top:80px; }
</style>
@endpush

@section('content')
<div class="page-intranet mp">
    @if(session('rappel_profil'))
        <div class="alert alert-warning d-flex flex-wrap align-items-center gap-2">
            <i class="fas fa-id-card-clip"></i>
            <div class="flex-grow-1"><strong>Complétez votre profil.</strong> Il manque : {{ implode(', ', $completude['manquants']) }}. Ces informations sont obligatoires.</div>
            <form method="POST" action="{{ route('mon-profil.plus-tard') }}">@csrf<button class="btn btn-sm btn-outline-secondary">Compléter plus tard</button></form>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">@foreach($errors->all() as $err)<div>{{ $err }}</div>@endforeach</div>
    @endif

    {{-- En-tête et progression --}}
    <div class="mp-tete">
        <div class="mp-photo">@if($photoUrl)<img src="{{ $photoUrl }}" alt="Votre photo de profil">@else{{ $initiales }}@endif</div>
        <div style="min-width:200px;">
            <h1>{{ trim($u->prenoms.' '.$u->name) }}</h1>
            <div class="poste">{{ $u->poste ?: 'Poste non renseigné' }}@if($u->matricule) · {{ $u->matricule }} @endif</div>
            <div class="poste">{{ $u->email }}@if($u->roles->isNotEmpty()) · {{ $u->roles->pluck('name')->implode(', ') }}@endif</div>
            <a href="{{ route('intranet.annuaire.collaborateurs.show', $u) }}" class="btn btn-sm btn-outline-secondary mt-2"><i class="fas fa-id-card me-1"></i>Voir ma fiche annuaire</a>
        </div>
        <div class="mp-progression" style="--c:{{ $couleur }};">
            <div class="d-flex justify-content-between align-items-baseline">
                <strong style="font-size:.9rem;">Profil complété à <span style="color:{{ $couleur }};">{{ $pct }} %</span></strong>
                <span class="text-muted" style="font-size:.75rem;">{{ $completude['obligatoires_ok'] ? 'Éléments obligatoires renseignés' : count($completude['manquants']).' élément(s) obligatoire(s) manquant(s)' }}</span>
            </div>
            <div class="mp-barre" role="progressbar" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100" aria-label="Complétude du profil"><span style="width:{{ $pct }}%;"></span></div>
            <div class="mp-puces">
                @foreach($completude['elements'] as $el)
                    <a href="#{{ $el['ancre'] }}" class="mp-puce {{ $el['ok'] ? 'ok' : ($el['obligatoire'] ? 'manque' : 'option') }}" title="{{ $el['note'] ?? '' }}">
                        <i class="fas {{ $el['ok'] ? 'fa-check' : ($el['obligatoire'] ? 'fa-circle-exclamation' : 'fa-plus') }} me-1"></i>{{ $el['libelle'] }}@if($el['obligatoire'] && !$el['ok']) *@endif
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    @php $manqueProfil = collect($completude['elements'])->where('obligatoire', true)->where('ok', false)->count(); @endphp
    <ul class="nav mp-onglets" role="tablist">
        <li class="nav-item" role="presentation"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#onglet-profil" type="button" role="tab" aria-controls="onglet-profil"><i class="fas fa-id-card-clip me-1"></i>Profil @if($manqueProfil)<span class="badge rounded-pill text-bg-danger">{{ $manqueProfil }}</span>@endif</button></li>
        <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#onglet-parcours" type="button" role="tab" aria-controls="onglet-parcours"><i class="fas fa-briefcase me-1"></i>Parcours <span class="badge rounded-pill text-bg-light">{{ $experiences->count() + $qualifications->count() + $competences->count() }}</span></button></li>
        <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#onglet-messagerie" type="button" role="tab" aria-controls="onglet-messagerie"><i class="fas fa-at me-1"></i>Messagerie <span class="badge rounded-pill text-bg-light">{{ $comptes->count() }}</span></button></li>
        <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#onglet-securite" type="button" role="tab" aria-controls="onglet-securite"><i class="fas fa-shield-halved me-1"></i>Sécurité</button></li>
        <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#onglet-application" type="button" role="tab" aria-controls="onglet-application"><i class="fas fa-mobile-screen-button me-1"></i>Application</button></li>
    </ul>

    <div class="tab-content">
    <div class="tab-pane fade show active" id="onglet-profil" role="tabpanel">
    <div class="row g-3">
        <div class="col-lg-6">
            {{-- Photo --}}
            <section class="mp-carte" id="photo">
                <h2><i class="fas fa-camera text-primary"></i> Photo de profil <span class="mp-obl">Obligatoire</span></h2>
                <p class="aide">Une photo professionnelle, de face, où votre visage est bien visible. Elle est vérifiée par les RH avant d'être visible de tous.</p>
                <div class="d-flex align-items-center gap-3">
                    <div class="mp-photo" style="width:84px;height:84px;font-size:1.5rem;">@if($photoUrl)<img src="{{ $photoUrl }}" alt="">@else{{ $initiales }}@endif</div>
                    <div class="flex-grow-1">
                        @switch($u->photo_statut)
                            @case('validee') <div class="mp-etat-ok"><i class="fas fa-circle-check me-1"></i>Photo validée</div> @break
                            @case('en_attente') <div class="text-warning-emphasis" style="font-size:.8rem;"><i class="fas fa-hourglass-half me-1"></i>En attente de validation par les RH</div> @break
                            @case('refusee') <div class="text-danger" style="font-size:.8rem;"><i class="fas fa-circle-xmark me-1"></i>Photo refusée : {{ $u->photo_motif }}</div> @break
                            @default <div class="text-danger" style="font-size:.8rem;">Aucune photo pour l'instant.</div>
                        @endswitch
                        <button type="button" class="btn btn-sm btn-primary mt-2" data-bs-toggle="modal" data-bs-target="#modalPhoto"><i class="fas fa-camera me-1"></i>{{ $u->profile_photo_path ? 'Changer la photo' : 'Ajouter ma photo' }}</button>
                    </div>
                </div>
            </section>

            {{-- Coordonnées --}}
            <section class="mp-carte" id="coordonnees">
                <h2><i class="fas fa-address-book text-primary"></i> Coordonnées</h2>
                <p class="aide">Pour vous joindre, y compris quand la messagerie professionnelle est indisponible.</p>
                <form method="POST" action="{{ route('mon-profil.coordonnees') }}">
                    @csrf @method('PUT')
                    <div class="row g-2">
                        <div class="col-md-6"><label class="form-label" for="mpTel">Téléphone <span class="text-danger">*</span></label>
                            <input type="tel" class="form-control" id="mpTel" name="contact" value="{{ old('contact', $u->contact) }}" maxlength="30" required placeholder="+241 …"></div>
                        <div class="col-md-6"><label class="form-label" for="mpEmailPro">Email professionnel</label>
                            <input type="email" class="form-control" id="mpEmailPro" value="{{ $u->email }}" disabled></div>
                        <div class="col-12"><label class="form-label" for="mpEmail2">Email secondaire <span class="mp-obl">Obligatoire</span></label>
                            <input type="email" class="form-control" id="mpEmail2" name="email_secondaire" value="{{ old('email_secondaire', $u->email_secondaire) }}" required placeholder="votre.adresse@gmail.com">
                            <div class="form-text">Une adresse personnelle, différente de l'adresse professionnelle.</div></div>
                        <div class="col-12"><label class="form-label" for="mpAdresse">Adresse</label>
                            <textarea class="form-control" id="mpAdresse" name="adresse" rows="2" maxlength="500" placeholder="Quartier, rue, ville">{{ old('adresse', $e?->adresse) }}</textarea></div>
                    </div>
                    <div class="text-end mt-2"><button class="btn btn-sm btn-primary"><i class="fas fa-check me-1"></i>Enregistrer</button></div>
                </form>
            </section>
        </div>

        <div class="col-lg-6">
            {{-- Contact en cas d'urgence --}}
            <section class="mp-carte" id="urgence">
                <h2><i class="fas fa-truck-medical text-danger"></i> Contact en cas d'urgence <span class="mp-obl">Obligatoire</span></h2>
                <p class="aide">La personne que les RH préviendront en cas d'urgence. Elle est enregistrée parmi vos affiliés (module RH) et n'est visible que de vous et des RH.</p>
                @forelse($urgences as $a)
                    <div class="mp-item">
                        <span class="ic" style="background:#FEF2F2;color:#DC2626;"><i class="fas fa-user-shield"></i></span>
                        <div class="flex-grow-1">
                            <div class="t">{{ trim($a->prenoms.' '.$a->noms) }} <span class="badge text-bg-light">{{ $a->liens }}</span></div>
                            <div class="s"><i class="fas fa-phone me-1"></i>{{ $a->contact1 }}@if($a->contact2) · {{ $a->contact2 }}@endif @if($a->email) · {{ $a->email }}@endif</div>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-urgence="{{ json_encode($a->only(['id', 'noms', 'prenoms', 'liens', 'contact1', 'contact2', 'email'])) }}" aria-label="Modifier"><i class="fas fa-pen"></i></button>
                        <form method="POST" action="{{ route('mon-profil.urgence.retirer', $a) }}" onsubmit="return confirm('Retirer cette personne de vos contacts d\'urgence ?');">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" aria-label="Retirer"><i class="fas fa-xmark"></i></button></form>
                    </div>
                @empty
                    <div class="mp-vide mb-2">Aucun contact d'urgence pour l'instant.</div>
                @endforelse
                @if($urgences->count() < 3)
                    <button type="button" class="btn btn-sm btn-primary" data-urgence=""><i class="fas fa-plus me-1"></i>Ajouter un contact d'urgence</button>
                @endif
                @if($autresAffilies->isNotEmpty())
                    <div class="mt-3" style="font-size:.8rem;">
                        <div class="text-muted mb-1">Ou désignez une personne déjà enregistrée par les RH :</div>
                        @foreach($autresAffilies as $a)
                            <form method="POST" action="{{ route('mon-profil.urgence.designer', $a) }}" class="d-inline">@csrf
                                <button class="btn btn-sm btn-outline-secondary mb-1"><i class="fas fa-user-plus me-1"></i>{{ trim($a->prenoms.' '.$a->noms) }} ({{ $a->liens }})</button>
                            </form>
                        @endforeach
                    </div>
                @endif
            </section>

            {{-- Identité --}}
            <section class="mp-carte" id="identite">
                <h2><i class="fas fa-id-card text-primary"></i> Informations personnelles</h2>
                <p class="aide">Transmises à votre dossier RH. Seule votre présentation est visible dans l'annuaire.</p>
                <form method="POST" action="{{ route('mon-profil.identite') }}">
                    @csrf @method('PUT')
                    <div class="row g-2">
                        <div class="col-md-4"><label class="form-label" for="mpSexe">Sexe</label>
                            <select class="form-select" id="mpSexe" name="sexe"><option value="">—</option>
                                <option value="F" @selected(old('sexe', $e?->sexe) === 'F')>Femme</option><option value="M" @selected(old('sexe', $e?->sexe) === 'M')>Homme</option></select></div>
                        <div class="col-md-4"><label class="form-label" for="mpNaiss">Date de naissance</label>
                            <input type="date" class="form-control" id="mpNaiss" name="date_naissance" value="{{ old('date_naissance', ($e?->date_naissance ?? $u->date_naissance)?->format('Y-m-d')) }}"></div>
                        <div class="col-md-4"><label class="form-label" for="mpLieu">Lieu de naissance</label>
                            <input type="text" class="form-control" id="mpLieu" name="lieu_naissance" maxlength="150" value="{{ old('lieu_naissance', $e?->lieu_naissance) }}"></div>
                        <div class="col-md-5"><label class="form-label" for="mpNat">Nationalité</label>
                            <input type="text" class="form-control" id="mpNat" name="nationalite" list="mpNationalites" maxlength="100" value="{{ old('nationalite', $e?->nationalite) }}">
                            <datalist id="mpNationalites">@foreach($nationalites as $n)<option value="{{ $n }}">@endforeach</datalist></div>
                        <div class="col-md-4"><label class="form-label" for="mpSit">Situation familiale</label>
                            <select class="form-select" id="mpSit" name="situation_matrimoniale"><option value="">—</option>
                                @foreach($situations as $sit)<option value="{{ $sit }}" @selected(old('situation_matrimoniale', $e?->situation_matrimoniale) === $sit)>{{ $sit }}</option>@endforeach</select></div>
                        <div class="col-md-3"><label class="form-label" for="mpEnf">Enfants</label>
                            <input type="number" class="form-control" id="mpEnf" name="nombre_enfants" min="0" max="30" value="{{ old('nombre_enfants', $e?->nombre_enfants) }}"></div>
                        <div class="col-12"><label class="form-label" for="mpBio">Présentation <span class="text-muted fw-normal">(visible dans l'annuaire)</span></label>
                            <textarea class="form-control" id="mpBio" name="bio" rows="3" maxlength="1500" placeholder="Votre rôle, vos sujets, comment vous pouvez aider vos collègues…">{{ old('bio', $u->bio) }}</textarea></div>
                        <div class="col-12"><label class="form-label" for="mpIn">Profil LinkedIn</label>
                            <input type="url" class="form-control" id="mpIn" name="linkedin" maxlength="255" value="{{ old('linkedin', $u->linkedin) }}" placeholder="https://www.linkedin.com/in/…"></div>
                    </div>
                    <div class="text-end mt-2"><button class="btn btn-sm btn-primary"><i class="fas fa-check me-1"></i>Enregistrer</button></div>
                </form>
            </section>
        </div>
    </div>

    </div>{{-- /onglet-profil --}}

    <div class="tab-pane fade" id="onglet-parcours" role="tabpanel">
    {{-- Parcours : enregistré dans la GRH (expériences professionnelles, qualifications, compétences) --}}
    @php
        $niveauxComp = \App\Models\Competence::NIVEAUX_COMPETENCE;
        $blocs = [
            'experiences' => ['experience', $experiences, 'fa-briefcase', 'Expérience professionnelle', 'Vos postes actuels et précédents. Ajoutez une preuve si possible : attestation, contrat, ou un référent à contacter.', 'Ajouter une expérience'],
            'qualifications' => ['qualification', $qualifications, 'fa-graduation-cap', 'Qualifications', 'Vos diplômes, certifications et habilitations. Joignez une copie du diplôme ou du certificat.', 'Ajouter une qualification'],
            'competences' => ['competence', $competences, 'fa-award', 'Compétences et expertises', 'Vos domaines de compétence et votre niveau. Une preuve (certificat, réalisation, référent) renforce leur crédibilité.', 'Ajouter une compétence'],
        ];
    @endphp
    @foreach($blocs as $ancre => [$type, $liste, $ic, $titre, $aide, $bouton])
        <section class="mp-carte" id="{{ $ancre }}">
            <h2><i class="fas {{ $ic }} text-primary"></i> {{ $titre }}</h2>
            <p class="aide">{{ $aide }} Ces informations alimentent votre dossier RH.</p>
            @forelse($liste as $x)
                @php
                    [$intitule, $sous] = match ($type) {
                        'experience' => [$x->poste, collect([$x->employeur, $x->lieu, $x->periode])->filter()->implode(' · ')],
                        'qualification' => [$x->label, collect([$x->organisme, $x->fin ? 'obtenu en '.$x->fin->locale('fr')->translatedFormat('F Y') : $x->periode])->filter()->implode(' · ')],
                        'competence' => [$x->label, $x->debut ? 'pratiquée depuis '.$x->debut->locale('fr')->translatedFormat('F Y') : ''],
                    };
                    $niveau = $type === 'competence' ? ($niveauxComp[$x->niveau] ?? $x->niveau) : ($type === 'qualification' ? $x->niveau : null);
                @endphp
                <div class="mp-item">
                    <span class="ic"><i class="fas {{ $ic }}"></i></span>
                    <div class="flex-grow-1" style="min-width:0;">
                        <div class="t">{{ $intitule }}@if($niveau) <span class="badge text-bg-light">{{ $niveau }}</span>@endif
                            @unless($x->declare_par_employe)<span class="badge text-bg-success-subtle text-success-emphasis" title="Enregistré par les RH : contactez-les pour le modifier"><i class="fas fa-building-user me-1"></i>Saisi par les RH</span>@endunless</div>
                        @if($sous)<div class="s">{{ $sous }}</div>@endif
                        @if($x->description)<div class="s mt-1" style="white-space:pre-line;">{{ \Illuminate\Support\Str::limit($x->description, 300) }}</div>@endif
                        <div class="mt-1">
                            @if($x->preuve_contact)<span class="mp-preuve"><i class="fas fa-user-check"></i>Référent : {{ $x->preuve_nom }}@if($x->preuve_fonction), {{ $x->preuve_fonction }}@endif · {{ $x->preuve_contact }}</span>@endif
                            @foreach($x->piecesJointes as $pj)
                                <span class="mp-preuve"><a href="{{ $pj->url }}" target="_blank" rel="noopener" class="text-reset text-decoration-none"><i class="fas fa-paperclip me-1"></i>{{ \Illuminate\Support\Str::limit($pj->nom_original, 40) }}</a>
                                    @if($x->declare_par_employe)<form method="POST" action="{{ route('mon-profil.parcours.preuve.destroy', [$type, $x->id, $pj->id]) }}" class="d-inline" onsubmit="return confirm('Retirer cette pièce ?');">@csrf @method('DELETE')<button class="btn btn-link p-0 text-danger" style="font-size:.7rem;" aria-label="Retirer la pièce"><i class="fas fa-xmark"></i></button></form>@endif
                                </span>
                            @endforeach
                            @if(!$x->aDesPreuves())<span class="text-muted" style="font-size:.72rem;">Sans preuve</span>@endif
                        </div>
                    </div>
                    @if($x->declare_par_employe)
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-parcours="{{ json_encode(['type' => $type, 'id' => $x->id] + $x->only(['poste', 'employeur', 'lieu', 'label', 'organisme', 'niveau', 'description', 'preuve_nom', 'preuve_fonction', 'preuve_contact', 'en_cours']) + ['debut' => $x->debut?->format('Y-m-d'), 'fin' => $x->fin?->format('Y-m-d')]) }}" aria-label="Modifier"><i class="fas fa-pen"></i></button>
                        <form method="POST" action="{{ route('mon-profil.parcours.destroy', [$type, $x->id]) }}" onsubmit="return confirm('Supprimer ?');">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" aria-label="Supprimer"><i class="fas fa-trash"></i></button></form>
                    @endif
                </div>
            @empty
                <div class="mp-vide mb-2">Rien pour l'instant.</div>
            @endforelse
            <button type="button" class="btn btn-sm btn-primary" data-nouveau="{{ $type }}"><i class="fas fa-plus me-1"></i>{{ $bouton }}</button>
        </section>
    @endforeach
    </div>{{-- /onglet-parcours --}}

    <div class="tab-pane fade pt-3" id="onglet-messagerie" role="tabpanel">
        @include('mon-profil._messagerie')
    </div>

    <div class="tab-pane fade" id="onglet-securite" role="tabpanel">
        @include('mon-profil._securite')
    </div>

    <div class="tab-pane fade" id="onglet-application" role="tabpanel">
        @include('mon-profil._application')
    </div>
    </div>{{-- /tab-content --}}
</div>

@include('mon-profil._messagerie-modales', ['comptes' => $comptes, 'signatures' => $signatures])

{{-- Modale : photo (recadrage, détection du visage) --}}
<div class="modal fade" id="modalPhoto" tabindex="-1" aria-labelledby="modalPhotoTitre">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title" id="modalPhotoTitre">Ma photo de profil</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-7">
                        <div class="mp-cadre" id="mpCadre"><canvas id="mpCanvas" width="600" height="600"></canvas></div>
                        <div class="d-flex align-items-center gap-2 mt-2" style="max-width:300px;margin:auto;">
                            <i class="fas fa-image text-muted" style="font-size:.8rem;"></i>
                            <input type="range" class="form-range" id="mpZoom" min="1" max="4" step="0.01" value="1" aria-label="Zoom">
                            <i class="fas fa-image text-muted"></i>
                        </div>
                        <div class="text-center mt-1"><label class="btn btn-sm btn-outline-primary mb-0"><i class="fas fa-folder-open me-1"></i>Choisir une photo<input type="file" id="mpFichier" accept="image/jpeg,image/png,image/webp" hidden></label></div>
                    </div>
                    <div class="col-md-5">
                        <div class="fw-semibold mb-1" style="font-size:.88rem;">Une bonne photo professionnelle :</div>
                        <ul class="mp-consignes ps-3">
                            <li>de face, le visage bien visible et centré dans le cercle ;</li>
                            <li>bien éclairée, nette, sur un fond neutre ;</li>
                            <li>tenue professionnelle, seul(e) sur la photo ;</li>
                            <li>sans lunettes de soleil, filtre ni couvre-chef masquant le visage.</li>
                        </ul>
                        <div class="text-muted" style="font-size:.78rem;">Faites glisser la photo pour la centrer et utilisez le curseur pour zoomer.</div>
                        <div id="mpVisage" class="mp-alerte-visage mt-2" role="status" aria-live="polite"></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button>
                <button type="button" class="btn btn-primary" id="mpEnvoyerPhoto" disabled><i class="fas fa-check me-1"></i>Enregistrer la photo</button>
            </div>
        </div>
    </div>
</div>

{{-- Modale : contact d'urgence --}}
<div class="modal fade" id="modalUrgence" tabindex="-1" aria-labelledby="modalUrgenceTitre">
    <div class="modal-dialog">
        <form class="modal-content" method="POST" id="formUrgence" action="{{ route('mon-profil.urgence.store') }}">
            @csrf <input type="hidden" name="_method" id="muMethode" value="POST">
            <div class="modal-header"><h5 class="modal-title" id="modalUrgenceTitre">Contact en cas d'urgence</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
            <div class="modal-body">
                <div class="row g-2">
                    <div class="col-md-6"><label class="form-label" for="muNoms">Nom <span class="text-danger">*</span></label><input class="form-control" id="muNoms" name="noms" required maxlength="120"></div>
                    <div class="col-md-6"><label class="form-label" for="muPrenoms">Prénoms</label><input class="form-control" id="muPrenoms" name="prenoms" maxlength="150"></div>
                    <div class="col-md-6"><label class="form-label" for="muLiens">Lien avec vous <span class="text-danger">*</span></label>
                        <select class="form-select" id="muLiens" name="liens" required><option value="">—</option>@foreach(\App\Models\Affilie::LIENS as $l)<option value="{{ $l }}">{{ $l }}</option>@endforeach</select></div>
                    <div class="col-md-6"><label class="form-label" for="muTel1">Téléphone <span class="text-danger">*</span></label><input type="tel" class="form-control" id="muTel1" name="contact1" required maxlength="30"></div>
                    <div class="col-md-6"><label class="form-label" for="muTel2">Autre téléphone</label><input type="tel" class="form-control" id="muTel2" name="contact2" maxlength="30"></div>
                    <div class="col-md-6"><label class="form-label" for="muEmail">Email</label><input type="email" class="form-control" id="muEmail" name="email" maxlength="255"></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button><button class="btn btn-primary">Enregistrer</button></div>
        </form>
    </div>
</div>

{{-- Modale : expérience / qualification / compétence --}}
<div class="modal fade" id="modalParcours" tabindex="-1" aria-labelledby="modalParcoursTitre">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" method="POST" id="formParcours" action="#" enctype="multipart/form-data">
            @csrf <input type="hidden" name="_method" id="mpaMethode" value="POST">
            <div class="modal-header"><h5 class="modal-title" id="modalParcoursTitre">Expérience professionnelle</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
            <div class="modal-body">
                <div class="row g-2">
                    <div class="col-md-7"><label class="form-label" for="mpaIntitule" id="mpaIntituleLib">Poste occupé</label> <span class="text-danger">*</span><input class="form-control" id="mpaIntitule" name="poste" required maxlength="255"></div>
                    <div class="col-md-5" data-pour="experience qualification"><label class="form-label" for="mpaOrganisme" id="mpaOrganismeLib">Employeur</label><input class="form-control" id="mpaOrganisme" name="employeur" maxlength="200"></div>
                    <div class="col-md-5" data-pour="experience"><label class="form-label" for="mpaLieu">Lieu</label><input class="form-control" id="mpaLieu" name="lieu" maxlength="150" placeholder="Ville, pays"></div>
                    <div class="col-md-5" data-pour="qualification"><label class="form-label" for="mpaNiveauQ">Niveau</label>
                        <input class="form-control" id="mpaNiveauQ" name="niveau" list="mpaNiveaux" maxlength="50" placeholder="ex. Master (Bac+5)">
                        <datalist id="mpaNiveaux">@foreach($niveauxQualification as $n)<option value="{{ $n }}">@endforeach</datalist></div>
                    <div class="col-md-5" data-pour="competence"><label class="form-label" for="mpaNiveauC">Niveau</label>
                        <select class="form-select" id="mpaNiveauC" name="niveau"><option value="">—</option>@foreach(\App\Models\Competence::NIVEAUX_COMPETENCE as $k => $lib)<option value="{{ $k }}">{{ $lib }}</option>@endforeach</select></div>
                    <div class="col-md-4"><label class="form-label" for="mpaDebut" id="mpaDebutLib">Début</label><input type="date" class="form-control" id="mpaDebut" name="debut"></div>
                    <div class="col-md-4" data-pour="experience qualification"><label class="form-label" for="mpaFin" id="mpaFinLib">Fin</label><input type="date" class="form-control" id="mpaFin" name="fin"></div>
                    <div class="col-md-4 d-flex align-items-end" data-pour="experience"><div class="form-check mb-2"><input class="form-check-input" type="checkbox" id="mpaEnCours" name="en_cours" value="1"><label class="form-check-label" for="mpaEnCours">Poste actuel</label></div></div>
                    <div class="col-12"><label class="form-label" for="mpaDesc">Description</label><textarea class="form-control" id="mpaDesc" name="description" rows="3" maxlength="3000"></textarea></div>
                </div>
                <hr>
                <div class="fw-semibold mb-1" style="font-size:.88rem;"><i class="fas fa-shield-halved text-primary me-1"></i>Preuves <span class="text-muted fw-normal">(facultatif, consultables par les RH)</span></div>
                <div class="row g-2">
                    <div class="col-12"><label class="form-label" for="mpaPreuves">Pièces justificatives</label><input type="file" class="form-control" id="mpaPreuves" name="preuves[]" multiple accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx">
                        <div class="form-text">Attestation, contrat, diplôme, certificat… PDF, image ou Word, 10 Mo maximum par fichier, 5 fichiers.</div></div>
                    <div class="col-md-4"><label class="form-label" for="mpaPrNom">Référent à contacter</label><input class="form-control" id="mpaPrNom" name="preuve_nom" maxlength="150" placeholder="Nom"></div>
                    <div class="col-md-4"><label class="form-label" for="mpaPrFonction">Fonction</label><input class="form-control" id="mpaPrFonction" name="preuve_fonction" maxlength="150" placeholder="ex. ancien responsable"></div>
                    <div class="col-md-4"><label class="form-label" for="mpaPrContact">Téléphone ou email</label><input class="form-control" id="mpaPrContact" name="preuve_contact" maxlength="150"></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button><button class="btn btn-primary">Enregistrer</button></div>
        </form>
    </div>
</div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const $ = id => document.getElementById(id);
    const CSRF = document.querySelector('meta[name="csrf-token"]').content;

    // ── Onglets : l'ancre de l'adresse (#photo, #competences, #signatures…) ouvre le bon onglet ──
    function ouvrirAncre() {
        const cible = location.hash && document.getElementById(location.hash.slice(1));
        const pane = cible && cible.closest('.tab-pane');
        if (!pane) return;
        const bouton = document.querySelector('[data-bs-target="#' + pane.id + '"]');
        if (!pane.classList.contains('active')) {
            bouton.addEventListener('shown.bs.tab', () => cible.scrollIntoView({ block: 'start' }), { once: true });
            bootstrap.Tab.getOrCreateInstance(bouton).show();
        } else cible.scrollIntoView({ block: 'start' });
    }
    // Erreur sur le mot de passe : on revient sur l'onglet Sécurité
    if (@json($errors->hasAny(['current_password', 'password'])) && !location.hash) history.replaceState(null, '', '#securite');
    ouvrirAncre(); window.addEventListener('hashchange', ouvrirAncre);

    // ── Sécurité : règles du mot de passe vérifiées pendant la saisie ──
    const mdp = $('mdpNouveau'), conf = $('mdpConfirmation');
    function verifierMdp() {
        const v = mdp.value, regles = { longueur: v.length >= 8, casse: /[a-z]/.test(v) && /[A-Z]/.test(v), chiffre: /\d/.test(v) };
        Object.entries(regles).forEach(([k, ok]) => {
            const li = document.querySelector('[data-regle="' + k + '"]');
            li.style.color = ok ? '#047857' : (v ? '#B91C1C' : '#64748B');
            li.querySelector('i').className = 'fas ' + (ok ? 'fa-circle-check' : 'fa-circle') + ' me-1';
        });
        const egal = conf.value && conf.value === v;
        $('mdpEgal').textContent = conf.value ? (egal ? 'Les deux saisies correspondent.' : 'Les deux saisies ne correspondent pas.') : '';
        $('mdpEgal').style.color = egal ? '#047857' : '#B91C1C';
        $('mdpEnvoyer').disabled = !(Object.values(regles).every(Boolean) && egal && $('mdpActuel').value);
    }
    [mdp, conf, $('mdpActuel')].forEach(i => i.addEventListener('input', verifierMdp));
    document.querySelectorAll('[data-voir]').forEach(b => b.addEventListener('click', function () {
        const i = $(b.dataset.voir), voir = i.type === 'password';
        i.type = voir ? 'text' : 'password'; b.querySelector('i').className = 'fas ' + (voir ? 'fa-eye-slash' : 'fa-eye');
        b.setAttribute('aria-label', voir ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
    }));

    // ── Contact d'urgence ──
    const modU = new bootstrap.Modal($('modalUrgence'));
    document.querySelectorAll('[data-urgence]').forEach(b => b.addEventListener('click', function () {
        const a = b.dataset.urgence ? JSON.parse(b.dataset.urgence) : {};
        $('formUrgence').action = a.id ? @json(url('mon-profil/urgence')) + '/' + a.id : @json(route('mon-profil.urgence.store'));
        $('muMethode').value = a.id ? 'PUT' : 'POST';
        ['Noms', 'Prenoms', 'Liens', 'Tel1', 'Tel2', 'Email'].forEach(k => { $('mu' + k).value = a[{ Noms: 'noms', Prenoms: 'prenoms', Liens: 'liens', Tel1: 'contact1', Tel2: 'contact2', Email: 'email' }[k]] || ''; });
        modU.show();
    }));

    // ── Parcours : expérience, qualification, compétence ──
    const modP = new bootstrap.Modal($('modalParcours'));
    const TYPES = {
        experience:    { titre: 'Expérience professionnelle', intitule: ['poste', 'Poste occupé'], organisme: ['employeur', 'Employeur', true], debut: 'Début', fin: 'Fin', desc: 'Missions, réalisations, résultats…' },
        qualification: { titre: 'Qualification', intitule: ['label', 'Diplôme ou certification'], organisme: ['organisme', 'Établissement ou organisme', false], debut: 'Début de la formation', fin: "Date d'obtention", desc: 'Spécialité, mention…' },
        competence:    { titre: 'Compétence', intitule: ['label', 'Compétence ou domaine d\u2019expertise'], debut: 'Pratiquée depuis', desc: 'Contextes, outils, réalisations…' },
    };
    function ouvrirParcours(x) {
        const c = TYPES[x.type];
        $('modalParcoursTitre').textContent = (x.id ? 'Modifier — ' : '') + c.titre;
        $('formParcours').action = @json(url('mon-profil/parcours')) + '/' + x.type + (x.id ? '/' + x.id : '');
        $('mpaMethode').value = x.id ? 'PUT' : 'POST';
        document.querySelectorAll('#formParcours [data-pour]').forEach(el => {
            const actif = el.dataset.pour.split(' ').includes(x.type);
            el.classList.toggle('d-none', !actif); el.querySelectorAll('input, select, textarea').forEach(i => { i.disabled = !actif; });
        });
        $('mpaIntitule').name = c.intitule[0]; $('mpaIntituleLib').textContent = c.intitule[1];
        if (c.organisme) { $('mpaOrganisme').name = c.organisme[0]; $('mpaOrganismeLib').textContent = c.organisme[1]; $('mpaOrganisme').required = c.organisme[2]; }
        $('mpaDebutLib').textContent = c.debut; if (c.fin) $('mpaFinLib').textContent = c.fin; $('mpaDesc').placeholder = c.desc;
        $('mpaIntitule').value = x.poste || x.label || ''; $('mpaOrganisme').value = x.employeur || x.organisme || '';
        $('mpaNiveauQ').value = x.type === 'qualification' ? (x.niveau || '') : ''; $('mpaNiveauC').value = x.type === 'competence' ? (x.niveau || '') : '';
        const champs = { mpaLieu: 'lieu', mpaDebut: 'debut', mpaFin: 'fin', mpaDesc: 'description', mpaPrNom: 'preuve_nom', mpaPrFonction: 'preuve_fonction', mpaPrContact: 'preuve_contact' };
        Object.entries(champs).forEach(([id, k]) => { $(id).value = x[k] || ''; });
        $('mpaEnCours').checked = !!x.en_cours; if (x.type === 'experience') $('mpaFin').disabled = !!x.en_cours; $('mpaPreuves').value = '';
        modP.show();
    }
    document.querySelectorAll('[data-nouveau]').forEach(b => b.addEventListener('click', () => ouvrirParcours({ type: b.dataset.nouveau })));
    document.querySelectorAll('[data-parcours]').forEach(b => b.addEventListener('click', () => ouvrirParcours(JSON.parse(b.dataset.parcours))));
    $('mpaEnCours').addEventListener('change', function () { $('mpaFin').disabled = this.checked; if (this.checked) $('mpaFin').value = ''; });

    // ── Photo : recadrage carré, détection du visage si le navigateur le permet ──
    const canvas = $('mpCanvas'), ctx = canvas.getContext('2d'), cadre = $('mpCadre'), info = $('mpVisage');
    let img = null, zoom = 1, x = 0, y = 0, glisse = null, verif = null;
    function base() { return img ? Math.max(canvas.width / img.width, canvas.height / img.height) : 1; }
    function borner() {
        const s = base() * zoom, w = img.width * s, h = img.height * s;
        x = Math.min(0, Math.max(canvas.width - w, x)); y = Math.min(0, Math.max(canvas.height - h, y));
    }
    function dessiner() {
        ctx.fillStyle = '#0F172A'; ctx.fillRect(0, 0, canvas.width, canvas.height);
        if (!img) { ctx.fillStyle = '#94A3B8'; ctx.font = '28px Inter, sans-serif'; ctx.textAlign = 'center'; ctx.fillText('Choisissez une photo', 300, 300); return; }
        borner(); const s = base() * zoom; ctx.drawImage(img, x, y, img.width * s, img.height * s);
        clearTimeout(verif); verif = setTimeout(verifierVisage, 350);
    }
    async function verifierVisage() {
        if (!('FaceDetector' in window)) { info.className = 'mp-alerte-visage mt-2 text-muted'; info.textContent = 'Vérifiez que votre visage est bien visible et centré : les RH valideront la photo.'; return; }
        try {
            const visages = await new FaceDetector({ fastMode: true, maxDetectedFaces: 3 }).detect(canvas);
            if (visages.length === 0) { info.className = 'mp-alerte-visage mt-2 text-danger'; info.textContent = 'Aucun visage détecté : rapprochez-vous ou recentrez la photo.'; }
            else if (visages.length > 1) { info.className = 'mp-alerte-visage mt-2 text-danger'; info.textContent = 'Plusieurs visages détectés : la photo doit vous montrer seul(e).'; }
            else {
                const b = visages[0].boundingBox, part = (b.width * b.height) / (canvas.width * canvas.height);
                info.className = 'mp-alerte-visage mt-2 ' + (part < 0.06 ? 'text-warning-emphasis' : 'text-success');
                info.textContent = part < 0.06 ? 'Visage détecté mais trop petit : zoomez davantage.' : 'Visage bien détecté.';
            }
        } catch (e) { info.textContent = ''; }
    }
    function charger(fichier) {
        if (!fichier || !/^image\/(jpeg|png|webp)$/.test(fichier.type)) return alert('Choisissez une image JPG, PNG ou WebP.');
        if (fichier.size > 15 * 1024 * 1024) return alert('Image trop lourde (15 Mo au maximum).');
        const i = new Image();
        i.onload = function () {
            if (i.width < 200 || i.height < 200) return alert('Photo trop petite : 200 × 200 pixels au minimum.');
            img = i; zoom = 1; $('mpZoom').value = 1; const s = base(); x = (canvas.width - i.width * s) / 2; y = (canvas.height - i.height * s) / 2;
            dessiner(); $('mpEnvoyerPhoto').disabled = false;
        };
        i.src = URL.createObjectURL(fichier);
    }
    $('mpFichier').addEventListener('change', function () { charger(this.files[0]); });
    cadre.addEventListener('dragover', e => e.preventDefault());
    cadre.addEventListener('drop', e => { e.preventDefault(); charger(e.dataTransfer.files[0]); });
    $('mpZoom').addEventListener('input', function () {
        if (!img) return; const ancien = base() * zoom; zoom = +this.value; const s = base() * zoom;
        x = 300 - (300 - x) * s / ancien; y = 300 - (300 - y) * s / ancien; dessiner();
    });
    const echelle = () => canvas.width / cadre.getBoundingClientRect().width;
    cadre.addEventListener('pointerdown', e => { if (!img) return; glisse = { px: e.clientX, py: e.clientY, x, y }; cadre.setPointerCapture(e.pointerId); cadre.style.cursor = 'grabbing'; });
    cadre.addEventListener('pointermove', e => { if (!glisse) return; x = glisse.x + (e.clientX - glisse.px) * echelle(); y = glisse.y + (e.clientY - glisse.py) * echelle(); dessiner(); });
    cadre.addEventListener('pointerup', () => { glisse = null; cadre.style.cursor = 'grab'; });
    $('mpEnvoyerPhoto').addEventListener('click', function () {
        const b = this; b.disabled = true;
        canvas.toBlob(function (blob) {
            const fd = new FormData(); fd.append('_token', CSRF); fd.append('photo', blob, 'photo.jpg');
            fetch(@json(route('mon-profil.photo')), { method: 'POST', body: fd, headers: { Accept: 'application/json' }, credentials: 'same-origin' })
                .then(async function (r) {
                    if (r.ok) { location.hash = 'photo'; location.reload(); return; }
                    // Cause précise plutôt qu'un message générique
                    let d = {}; try { d = await r.json(); } catch (e) {}
                    const erreurs = d.errors ? Object.values(d.errors).flat().join(' ') : '';
                    throw new Error({
                        419: 'Votre session a expiré : rechargez la page (F5), puis recommencez.',
                        413: 'Photo trop lourde pour le serveur : choisissez une image plus légère.',
                        429: 'Trop d\'essais en peu de temps : patientez une minute, puis recommencez.',
                        422: erreurs || 'La photo a été refusée.',
                    }[r.status] || ('Erreur du serveur (code ' + r.status + ')' + (d.message ? ' : ' + d.message : '') + '. Prévenez l\'administrateur si elle persiste.'));
                })
                .catch(function (e) { b.disabled = false; alert("La photo n'a pas pu être enregistrée.\n\n" + (e && e.message && !/fetch|network/i.test(e.message) ? e.message : 'Connexion au serveur impossible : vérifiez votre réseau, puis réessayez.')); });
        }, 'image/jpeg', 0.9);
    });
    dessiner();
})();
</script>
@endpush
