@extends('layouts.app')
@section('title', $evenement->titre)

@section('breadcrumb')
<ol class="breadcrumb mb-0" style="font-size:.78rem;">
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Intranet</a></li>
    <li class="breadcrumb-item"><a href="{{ route('intranet.evenements.index') }}">Événements</a></li>
    <li class="breadcrumb-item active">{{ Str::limit($evenement->titre, 40) }}</li>
</ol>
@endsection

@section('content')
<article class="evt-detail" style="--accent: {{ $evenement->couleur_affichee }};">

    {{-- Bannière + en-tête --}}
    <header class="evt-detail-hero">
        @if($evenement->media_url)
            @if($evenement->media_principal_type === 'image')
                <img src="{{ $evenement->media_url }}" alt="{{ $evenement->titre }}"
                     class="evt-hero-img lightbox-trigger" data-name="{{ $evenement->titre }}">
            @elseif($evenement->media_principal_type === 'video')
                <video src="{{ $evenement->media_url }}" controls class="evt-hero-img"></video>
            @endif
        @else
            <div class="evt-hero-placeholder"><i class="fas fa-calendar-check"></i></div>
        @endif

        <div class="evt-hero-overlay">
            <div class="evt-hero-badges">
                @if($evenement->type)
                    <span class="evt-detail-type" style="background: rgba(255,255,255,.95); color: var(--accent);">{{ $evenement->type->nom }}</span>
                @endif
                @if($evenement->statut !== 'prevu')
                    @php [$sl, $sc, $si] = \App\Models\Intranet\Evenement::STATUTS[$evenement->statut]; @endphp
                    <span class="evt-badge-suivi" style="background:{{ $sc }};"><i class="fas {{ $si }} me-1"></i>{{ $sl }}</span>
                @elseif($evenement->est_en_cours)
                    <span class="evt-badge-live"><i class="fas fa-circle"></i> En cours</span>
                @elseif($evenement->est_passe)
                    <span class="evt-badge-past">Événement passé</span>
                @endif
            </div>
            <h1 class="evt-detail-title">{{ $evenement->titre }}</h1>
            @if($evenement->extrait)
            <p class="evt-detail-extrait">{{ $evenement->extrait }}</p>
            @endif
        </div>
    </header>
    @if(\App\Support\AutoAssignation::possible(auth()->user(), $evenement))
    <div class="my-3">@include('_partials.auto-assignation', ['modele' => $evenement])</div>
    @endif

    {{-- Déroulement : annulé, reporté, a eu lieu (visible de tous) --}}
    @if($evenement->statut !== 'prevu')
        @php [$sl, $sc, $si] = \App\Models\Intranet\Evenement::STATUTS[$evenement->statut]; @endphp
        <div class="evt-suivi-bandeau" style="--c:{{ $sc }};">
            <i class="fas {{ $si }}"></i>
            <div>
                <strong>{{ $evenement->statut === 'tenu' ? "L'événement a eu lieu" : ($evenement->statut === 'annule' ? 'Événement annulé' : 'Événement reporté') }}</strong>
                @if($evenement->statut === 'reporte')
                    — {{ $evenement->date_initiale ? 'initialement prévu le '.$evenement->date_initiale->translatedFormat('j F Y à H\hi').', ' : '' }}{{ $evenement->date_initiale ? 'nouvelle date : '.$evenement->date_debut->translatedFormat('l j F Y à H\hi') : 'nouvelle date à préciser' }}.
                @endif
                @if($evenement->statut_note)<div class="evt-suivi-note">{{ $evenement->statut_note }}</div>@endif
                @if($evenement->statut_le)<div class="evt-suivi-qui">Indiqué le {{ $evenement->statut_le->translatedFormat('j F Y') }}@if($evenement->statutPar) par {{ trim($evenement->statutPar->prenoms.' '.$evenement->statutPar->name) }}@endif</div>@endif
            </div>
        </div>
    @endif

    {{-- Suivi par le créateur --}}
    @if($evenement->peutSuivre(auth()->user()))
        <div class="evt-suivi {{ $evenement->attend_suivi ? 'attente' : '' }}">
            <div class="evt-suivi-texte">
                @if($evenement->attend_suivi)
                    <strong><i class="fas fa-circle-question me-1"></i>Cet événement est passé : a-t-il eu lieu ?</strong>
                    <span>Indiquez son déroulement pour les participants et l'historique.</span>
                @else
                    <strong>Suivi de l'événement</strong>
                    <span>Statut actuel : {{ $evenement->statut_libelle }}</span>
                @endif
            </div>
            <div class="evt-suivi-actions">
                @foreach(['tenu', 'reporte', 'annule', 'prevu'] as $st)
                    @continue($st === $evenement->statut && $st !== 'reporte')
                    @continue($st === 'prevu' && $evenement->statut === 'prevu')
                    @php [$l, $c, $i] = \App\Models\Intranet\Evenement::STATUTS[$st]; @endphp
                    <button type="button" class="btn btn-sm evt-suivi-btn" style="--c:{{ $c }};" data-suivi="{{ $st }}"><i class="fas {{ $i }} me-1"></i>{{ $st === 'prevu' ? 'Remettre à « prévu »' : ($st === 'reporte' && $evenement->statut === 'reporte' ? 'Modifier le report' : $l) }}</button>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Infos clés --}}
    <div class="evt-info-grid">
        <div class="evt-info-card">
            <div class="evt-info-icon"><i class="far fa-calendar"></i></div>
            <div>
                <div class="evt-info-label">Date</div>
                <div class="evt-info-value">{{ $evenement->date_debut->translatedFormat('d F Y') }}</div>
                @if($evenement->date_debut->format('Y-m-d') !== $evenement->date_fin->format('Y-m-d'))
                    <div class="evt-info-sub">→ {{ $evenement->date_fin->translatedFormat('d F Y') }}</div>
                @endif
            </div>
        </div>

        <div class="evt-info-card">
            <div class="evt-info-icon"><i class="far fa-clock"></i></div>
            <div>
                <div class="evt-info-label">Horaire</div>
                <div class="evt-info-value">
                    @if($evenement->journee_entiere)
                        Journée entière
                    @else
                        {{ $evenement->date_debut->format('H:i') }} – {{ $evenement->date_fin->format('H:i') }}
                    @endif
                </div>
                <div class="evt-info-sub">Durée : {{ $evenement->duree_humain }}</div>
            </div>
        </div>

        {{-- Lieu : toujours affiché ; « non précisé » invite le créateur à compléter --}}
        <div class="evt-info-card">
            <div class="evt-info-icon">
                <i class="fas {{ $evenement->est_visio ? 'fa-video' : 'fa-location-dot' }}"></i>
            </div>
            <div>
                <div class="evt-info-label">
                    {{ $evenement->portee === 'externe' ? 'Externe' : 'Interne' }}
                    @if($evenement->portee !== 'externe' && $evenement->lieu_type) · {{ $evenement->lieu_type === 'salle' ? 'Salle de réunion' : 'Bureau' }}@endif
                    @if($evenement->est_visio) · Visio @endif
                </div>
                @if($evenement->lieu)
                    <div class="evt-info-value">{{ $evenement->lieu }}</div>
                @endif
                @if($evenement->lieu_url)
                    <a href="{{ $evenement->lieu_url }}" target="_blank" class="evt-info-link">
                        <i class="fas fa-map-location-dot"></i> Voir le plan
                    </a>
                @endif
                @if($evenement->lien_visio)
                    <a href="{{ $evenement->lien_visio }}" target="_blank" class="evt-info-link">
                        <i class="fas fa-video"></i> Rejoindre la visio
                    </a>
                @endif
                {{-- Salle de réunion demandée aux Moyens généraux --}}
                @if($rs = $evenement->derniereReservationSalle)
                    @if($rs->statut !== 'annulee' || !$evenement->lieu)
                    <div class="evt-info-sub mt-1"><i class="fas fa-door-open me-1"></i>{{ $rs->salle?->nom }}
                        <span class="badge ms-1" style="background:{{ $rs->statut_couleur }}1A;color:{{ $rs->statut_couleur }};"><i class="fas {{ $rs->statut_icone }} me-1"></i>{{ $rs->statut === 'en_attente' ? 'Demande en attente' : $rs->statut_libelle }}</span>
                        @if($rs->statut === 'refusee' && $rs->motif)<div class="small text-muted">Motif : {{ $rs->motif }}</div>@endif</div>
                    @endif
                @endif
                @if(!$evenement->lieu && !$evenement->est_visio)
                    <div class="evt-info-value evt-non-renseigne">Non précisé</div>
                    @can('update:evenement', $evenement)<a href="{{ route('intranet.evenements.edit', $evenement) }}" class="evt-info-link"><i class="fas fa-pen"></i> Compléter</a>@endcan
                @endif
            </div>
        </div>

        <div class="evt-info-card">
            <div class="evt-info-icon"><i class="fas fa-user-tie"></i></div>
            <div>
                <div class="evt-info-label">Organisateur</div>
                <div class="evt-info-value">{{ $evenement->auteur ? trim($evenement->auteur->prenoms.' '.$evenement->auteur->name) : '—' }}</div>
                <div class="evt-info-sub">{{ $evenement->is_public ? 'Événement public' : 'Événement privé' }}@if($evenement->type) · {{ $evenement->type->nom }}@endif</div>
            </div>
        </div>

        <div class="evt-info-card">
            <div class="evt-info-icon"><i class="fas fa-users"></i></div>
            <div>
                <div class="evt-info-label">Participants</div>
                <div class="evt-info-value">
                    {{ $evenement->participants->count() }}
                    @if($evenement->capacite_max)
                        / {{ $evenement->capacite_max }}
                    @endif
                </div>
                <div class="evt-info-sub">{{ $evenement->participantsConfirmes->count() ?? 0 }} confirmés</div>
            </div>
        </div>
    </div>

    {{-- RSVP --}}
    @auth
    @if($evenement->statut !== 'annule' && ($evenement->participants->contains('id', auth()->id()) || $evenement->inscription_requise || ! $evenement->est_passe))
    <div class="evt-rsvp">
        <div class="evt-rsvp-question">
            <strong>Allez-vous participer à cet événement ?</strong>
            @if($monStatut)
                <span class="evt-rsvp-current">
                    Votre réponse :
                    @if($monStatut === 'confirme') ✅ Confirmé
                    @elseif($monStatut === 'decline') ❌ Décliné
                    @elseif($monStatut === 'peut_etre') 🤔 Peut-être
                    @else ✉️ Invité @endif
                </span>
            @endif
        </div>
        <form action="{{ route('intranet.evenements.rsvp', $evenement) }}" method="POST" class="evt-rsvp-actions">
            @csrf
            <button type="submit" name="statut" value="confirme" class="rsvp-btn confirme">
                <i class="fas fa-check"></i> Je participe
            </button>
            <button type="submit" name="statut" value="peut_etre" class="rsvp-btn peut_etre">
                <i class="fas fa-question"></i> Peut-être
            </button>
            <button type="submit" name="statut" value="decline" class="rsvp-btn decline">
                <i class="fas fa-xmark"></i> Décliner
            </button>
        </form>
    </div>
    @endif
    @endauth

    {{-- Description (toujours présente : invite le créateur à la rédiger si elle manque) --}}
    @php $sansDescription = trim(strip_tags((string) $evenement->description)) === ''; @endphp
    <section class="evt-bloc">
        <h3 class="annonce-section-title"><i class="fas fa-align-left"></i> Description</h3>
        @if(!$sansDescription)
            <div class="annonce-content evt-description">{!! $evenement->description !!}</div>
        @else
            <p class="evt-non-renseigne mb-0">Aucune description (ordre du jour, objectifs, informations pratiques).
                @can('update:evenement', $evenement)<a href="{{ route('intranet.evenements.edit', $evenement) }}" class="ms-1"><i class="fas fa-pen me-1"></i>Ajouter une description</a>@endcan</p>
        @endif
    </section>

    {{-- ══ Comptes rendus et rapports de la réunion ══ --}}
    @php $docs = $evenement->rapports()->latest('date_document')->get(['id', 'titre', 'type', 'reference', 'statut', 'date_document', 'created_by']); @endphp
    @if($docs->isNotEmpty() || auth()->user()->can('create:rapport'))
    <section class="evt-bloc">
        <h3 class="annonce-section-title"><i class="fas fa-file-signature"></i> Comptes rendus et rapports</h3>
        @foreach($docs as $d)
            <div class="d-flex align-items-center gap-2 mb-1" style="font-size:.88rem;">
                <span class="badge" style="background:{{ $d->type_couleur }}1A;color:{{ $d->type_couleur }};">{{ $d->type_libelle }}</span>
                <a href="{{ route('intranet.rapports.show', $d) }}" class="text-decoration-none">{{ $d->titre }}</a>
                <span class="text-muted" style="font-size:.75rem;">{{ $d->reference }} · {{ $d->date_document?->format('d/m/Y') }}</span>
            </div>
        @endforeach
        @if($docs->isEmpty())<p class="evt-non-renseigne mb-2">Aucun compte rendu pour le moment.</p>@endif
        @can('create:rapport')
            <div class="d-flex flex-wrap gap-2 mt-2">
                <a href="{{ route('intranet.rapports.create', ['type' => 'cr', 'evenement' => $evenement->id]) }}" class="btn btn-sm btn-intranet"><i class="fas fa-pen me-1"></i>Rédiger le compte rendu</a>
                <a href="{{ route('intranet.rapports.create', ['type' => 'reunion', 'evenement' => $evenement->id]) }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-file-lines me-1"></i>Rapport de réunion</a>
            </div>
        @endcan
    </section>
    @endif

    {{-- Pièces jointes --}}
    @if($evenement->piecesJointes->isEmpty())
    <section class="evt-bloc">
        <h3 class="annonce-section-title"><i class="fas fa-paperclip"></i> Documents</h3>
        <p class="evt-non-renseigne mb-0">Aucun document joint.
            @can('update:evenement', $evenement)<a href="{{ route('intranet.evenements.edit', $evenement) }}" class="ms-1"><i class="fas fa-plus me-1"></i>Ajouter des documents</a>@endcan</p>
    </section>
    @endif
    @if($evenement->piecesJointes->count())
    <section class="annonce-attachments">
        <h3 class="annonce-section-title"><i class="fas fa-paperclip"></i> Documents</h3>
        <div class="attachments-grid">
            @foreach($evenement->piecesJointes as $pj)
                @if($pj->categorie === 'image')
                <button type="button" class="attachment-card lightbox-trigger"
                        data-src="{{ $pj->url }}" data-name="{{ $pj->nom_original }}">
                    <img src="{{ $pj->url }}" alt="" class="attachment-thumb">
                    <div class="attachment-info">
                        <div class="attachment-name">{{ $pj->nom_original }}</div>
                        <div class="attachment-size">{{ $pj->taille_humaine }}</div>
                    </div>
                </button>
                @else
                <a href="{{ $pj->url }}" target="_blank" class="attachment-card">
                    <div class="attachment-icon"><i class="fas {{ $pj->icone }}"></i></div>
                    <div class="attachment-info">
                        <div class="attachment-name">{{ $pj->nom_original }}</div>
                        <div class="attachment-size">{{ $pj->taille_humaine }}</div>
                    </div>
                </a>
                @endif
            @endforeach
        </div>
    </section>
    @endif

    {{-- Liste des participants --}}
    @if($evenement->participants->count() || $evenement->invitesExternes->count())
    <section class="evt-participants-list">
        <h3 class="annonce-section-title">
            <i class="fas fa-users"></i> Participants
            ({{ $evenement->participants->count() + $evenement->invitesExternes->count() }})
        </h3>

        @if($evenement->participants->count())
        <div class="evt-participants-subtitle">
            <i class="fas fa-id-badge"></i> Collaborateurs internes ({{ $evenement->participants->count() }})
        </div>
        <div class="participants-grid">
            @foreach($evenement->participants as $p)
                <div class="participant-item statut-{{ $p->pivot->statut }}">
                    <div class="participant-avatar" style="background: {{ ['#7C3AED','#059669','#D97706','#0891B2','#0D9488','#4F46E5'][$loop->index % 6] }};">
                        {{ strtoupper(substr($p->prenoms ?? $p->name, 0, 1)) }}{{ strtoupper(substr($p->name, 0, 1)) }}
                    </div>
                    <div class="participant-info">
                        <div class="participant-name">{{ $p->prenoms }} {{ $p->name }}</div>
                        <div class="participant-status">
                            @if($p->pivot->statut === 'confirme') <i class="fas fa-check text-success"></i> Confirmé
                            @elseif($p->pivot->statut === 'decline') <i class="fas fa-xmark text-danger"></i> Décliné
                            @elseif($p->pivot->statut === 'peut_etre') <i class="fas fa-question text-warning"></i> Peut-être
                            @else <i class="far fa-envelope text-muted"></i> Invité @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        @endif

        @if($evenement->invitesExternes->count())
        <div class="evt-participants-subtitle mt-3">
            <i class="fas fa-envelope"></i> Invités externes ({{ $evenement->invitesExternes->count() }})
        </div>
        <div class="participants-grid">
            @foreach($evenement->invitesExternes as $inv)
                <div class="participant-item statut-{{ $inv->statut }} externe">
                    <div class="participant-avatar" style="background:#94A3B8;">
                        @if($inv->contact)
                            {{ strtoupper(substr($inv->contact->prenoms ?? $inv->contact->nom, 0, 1)) }}{{ strtoupper(substr($inv->contact->nom, 0, 1)) }}
                        @else
                            <i class="fas fa-envelope" style="font-size:.7rem;"></i>
                        @endif
                    </div>
                    <div class="participant-info">
                        <div class="participant-name">
                            {{ $inv->nom_affichage }}
                            @if($inv->contact)
                                <i class="fas fa-address-card text-info ms-1" title="Contact CRM"></i>
                            @endif
                        </div>
                        <div class="participant-status">
                            <span class="text-muted">{{ $inv->email }}</span>
                            @if($inv->statut === 'confirme') · <i class="fas fa-check text-success"></i> Confirmé
                            @elseif($inv->statut === 'decline') · <i class="fas fa-xmark text-danger"></i> Décliné
                            @elseif($inv->statut === 'peut_etre') · <i class="fas fa-question text-warning"></i> Peut-être
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        @endif
    </section>
    @endif

    {{-- Commentaires --}}
    @if($evenement->commentairesActifs())
    <section class="annonce-comments">
        <h3 class="annonce-section-title">
            <i class="fas fa-comment"></i> Commentaires ({{ $evenement->commentaires->count() }})
        </h3>
        @if($evenement->commentaires->where('parent_id', null)->count())
            @foreach($evenement->commentaires->where('parent_id', null) as $comment)
            <div class="comment-item">
                <div class="comment-avatar">{{ strtoupper(substr($comment->user->prenoms ?? $comment->user->name, 0, 1)) }}</div>
                <div class="comment-body">
                    <div class="comment-header">
                        <strong>{{ $comment->user->prenoms ?? '' }} {{ $comment->user->name }}</strong>
                        <span class="comment-date">{{ $comment->created_at->diffForHumans() }}</span>
                    </div>
                    <div class="comment-text">{{ $comment->contenu }}</div>
                </div>
            </div>
            @endforeach
        @else
            <p class="text-muted small">Aucun commentaire.</p>
        @endif
    </section>
    @endif

    {{-- Footer --}}
    <footer class="annonce-footer">
        <div class="annonce-footer-author">
            <div class="annonce-author-avatar-lg" style="background: var(--accent);">
                {{ strtoupper(substr($evenement->auteur->prenoms ?? $evenement->auteur->name, 0, 1)) }}{{ strtoupper(substr($evenement->auteur->name, 0, 1)) }}
            </div>
            <div>
                <div class="annonce-footer-label">Organisé par</div>
                <div class="annonce-author-name">{{ $evenement->auteur->prenoms ?? '' }} {{ $evenement->auteur->name }}</div>
                <div class="annonce-author-date">
                    <i class="far fa-clock"></i>
                    Créé {{ $evenement->created_at->translatedFormat('d F Y') }}
                </div>
            </div>
        </div>
        <div class="annonce-footer-stats">
            <div class="footer-stat"><i class="fas fa-eye"></i><span>{{ $evenement->vues_count }}</span><small>vues</small></div>
            @if($evenement->likesActifs())
            <div class="footer-stat"><i class="fas fa-heart"></i><span>{{ $evenement->totalLikes() }}</span><small>j'aime</small></div>
            @endif
            <div class="footer-stat"><i class="fas fa-users"></i><span>{{ $evenement->participants->count() }}</span><small>invités</small></div>
        </div>
        <div class="annonce-footer-actions">
            <a href="{{ route('intranet.evenements.index') }}" class="btn btn-light">
                <i class="fas fa-arrow-left me-2"></i> Retour
            </a>
            @can('update:evenement', $evenement)
            <a href="{{ route('intranet.evenements.edit', $evenement) }}" class="btn btn-intranet">
                <i class="fas fa-pen-to-square me-2"></i> Modifier
            </a>
            @endcan
            @can('delete:evenement', $evenement)
            <form action="{{ route('intranet.evenements.destroy', $evenement) }}" method="POST" class="d-inline"
                  onsubmit="return confirm('Supprimer cet événement ?');">
                @csrf @method('DELETE')
                <button class="btn btn-danger-soft"><i class="fas fa-trash me-2"></i> Supprimer</button>
            </form>
            @endcan
        </div>
    </footer>
</article>

{{-- Lightbox --}}
<div id="lightbox" class="lightbox" role="dialog" aria-hidden="true">
    <button type="button" class="lightbox-close"><i class="fas fa-xmark"></i></button>
    <button type="button" class="lightbox-zoom-in"><i class="fas fa-plus"></i></button>
    <button type="button" class="lightbox-zoom-out"><i class="fas fa-minus"></i></button>
    <button type="button" class="lightbox-zoom-reset"><i class="fas fa-rotate"></i></button>
    <button type="button" class="lightbox-prev"><i class="fas fa-chevron-left"></i></button>
    <button type="button" class="lightbox-next"><i class="fas fa-chevron-right"></i></button>
    <div class="lightbox-stage"><img src="" alt="" class="lightbox-img" id="lightboxImg"></div>
    <div class="lightbox-caption" id="lightboxCaption"></div>
</div>

@if($evenement->peutSuivre(auth()->user()))
<div class="modal fade" id="modalSuivi" tabindex="-1" aria-labelledby="modalSuiviTitre">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="POST" action="{{ route('intranet.evenements.suivi', $evenement) }}">
            @csrf
            <input type="hidden" name="statut" id="suiviStatut">
            <div class="modal-header"><h5 class="modal-title" id="modalSuiviTitre">Suivi de l'événement</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
            <div class="modal-body">
                <div data-pour="reporte" class="row g-2 mb-2">
                    <div class="col-12 text-muted" style="font-size:.82rem;">Nouvelle date (laissez vide si elle n'est pas encore connue). La date d'origine est conservée.</div>
                    <div class="col-md-6"><label class="form-label" for="suiviDebut">Nouveau début</label><input type="datetime-local" class="form-control" id="suiviDebut" name="nouvelle_date_debut"></div>
                    <div class="col-md-6"><label class="form-label" for="suiviFin">Nouvelle fin</label><input type="datetime-local" class="form-control" id="suiviFin" name="nouvelle_date_fin"></div>
                </div>
                <label class="form-label" for="suiviNote" id="suiviNoteLib">Note</label>
                <textarea class="form-control" id="suiviNote" name="note" rows="3" maxlength="3000"></textarea>
                <div class="form-text" id="suiviAide"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button><button class="btn btn-primary" id="suiviValider">Enregistrer</button></div>
        </form>
    </div>
</div>
@endif

@push('styles')
<style>
.evt-non-renseigne { color:#94A3B8 !important; font-style:italic; font-weight:400 !important; }
.evt-non-renseigne a { font-style:normal; font-weight:600; }
.evt-bloc { background:#fff; border:1px solid #E2E8F0; border-radius:14px; padding:1rem 1.2rem; margin:1rem 0; }
.evt-bloc .annonce-section-title { margin-top:0; }
.evt-bloc .evt-description { margin:0; padding:0; border:0; box-shadow:none; }
.evt-badge-suivi { color:#fff; font-size:.75rem; font-weight:700; padding:.25rem .6rem; border-radius:999px; }
.evt-suivi-bandeau { display:flex; gap:.75rem; align-items:flex-start; margin:1rem 0; padding:.85rem 1rem; border-radius:12px; border:1px solid color-mix(in srgb, var(--c) 35%, transparent); background:color-mix(in srgb, var(--c) 8%, #fff); color:#1E293B; font-size:.9rem; }
.evt-suivi-bandeau > i { color:var(--c); font-size:1.2rem; margin-top:.1rem; }
.evt-suivi-note { margin-top:.35rem; white-space:pre-line; color:#334155; }
.evt-suivi-qui { margin-top:.25rem; font-size:.75rem; color:#64748B; }
.evt-suivi { display:flex; flex-wrap:wrap; gap:.75rem; align-items:center; justify-content:space-between; margin:1rem 0; padding:.8rem 1rem; border:1px dashed #CBD5E1; border-radius:12px; background:#F8FAFC; }
.evt-suivi.attente { border:1px solid #FCD34D; background:#FFFBEB; }
.evt-suivi-texte { display:flex; flex-direction:column; font-size:.88rem; }
.evt-suivi-texte span { color:#64748B; font-size:.8rem; }
.evt-suivi-actions { display:flex; flex-wrap:wrap; gap:.4rem; }
.evt-suivi-btn { border:1px solid var(--c); color:var(--c); background:#fff; font-weight:600; }
.evt-suivi-btn:hover, .evt-suivi-btn:focus-visible { background:var(--c); color:#fff; }
</style>
@endpush

@push('scripts')
@if($evenement->peutSuivre(auth()->user()))
<script>
(function () {
    const m = document.getElementById('modalSuivi'); if (!m) return;
    const modale = new bootstrap.Modal(m), $ = id => document.getElementById(id);
    // [titre, libellé du champ, exemple dans le champ, aide sous le champ, obligatoire]
    const TEXTES = {
        tenu:    ["L'événement a eu lieu", 'Compte rendu (facultatif)', 'Participation, décisions, suites à donner…', '', false],
        reporte: ["Reporter l'événement", 'Motif du report (facultatif)', 'Ex. : salle indisponible, intervenant absent…', 'Le motif et la nouvelle date sont communiqués aux participants.', false],
        annule:  ["Annuler l'événement", "Motif de l'annulation", 'Ex. : budget non validé, report sine die…', 'Obligatoire : il est communiqué aux participants.', true],
        prevu:   ['Remettre à « prévu »', 'Note (facultative)', '', '', false],
    };
    document.querySelectorAll('[data-suivi]').forEach(b => b.addEventListener('click', function () {
        const st = b.dataset.suivi, t = TEXTES[st];
        $('suiviStatut').value = st; $('modalSuiviTitre').textContent = t[0]; $('suiviNoteLib').textContent = t[1];
        $('suiviNote').placeholder = t[2]; $('suiviAide').textContent = t[3]; $('suiviNote').required = t[4];
        $('suiviNote').value = @json($evenement->statut_note ?? '') && st === @json($evenement->statut) ? @json($evenement->statut_note ?? '') : '';
        m.querySelectorAll('[data-pour]').forEach(el => { el.hidden = el.dataset.pour !== st; el.querySelectorAll('input').forEach(i => i.disabled = el.hidden); });
        $('suiviValider').className = 'btn ' + (st === 'annule' ? 'btn-danger' : 'btn-primary');
        modale.show();
    }));
})();
</script>
@endif

<script>
document.addEventListener('DOMContentLoaded', function () {
    const lightbox = document.getElementById('lightbox');
    const lbImg    = document.getElementById('lightboxImg');
    const lbCap    = document.getElementById('lightboxCaption');
    const triggers = document.querySelectorAll('.lightbox-trigger');
    if (!lightbox || triggers.length === 0) return;

    const gallery = Array.from(triggers).map(el => ({
        src: el.dataset.src || el.getAttribute('src'),
        name: el.dataset.name || el.getAttribute('alt') || '',
    }));
    let idx = 0, scale = 1, posX = 0, posY = 0, drag = false, sX = 0, sY = 0;

    function open(i) { idx = (i + gallery.length) % gallery.length; lbImg.src = gallery[idx].src; lbCap.textContent = gallery[idx].name; reset(); lightbox.classList.add('open'); document.body.style.overflow = 'hidden'; }
    function close() { lightbox.classList.remove('open'); document.body.style.overflow = ''; reset(); }
    function reset() { scale = 1; posX = 0; posY = 0; apply(); }
    function apply() { lbImg.style.transform = `translate(${posX}px,${posY}px) scale(${scale})`; lbImg.style.cursor = scale > 1 ? (drag ? 'grabbing' : 'grab') : 'zoom-in'; }
    function zoom(d, cx, cy) { const ns = Math.min(Math.max(scale + d, 1), 5); if (ns === scale) return; if (cx !== undefined) { const r = lbImg.getBoundingClientRect(); posX -= (cx - r.left - r.width/2) * (ns/scale - 1); posY -= (cy - r.top - r.height/2) * (ns/scale - 1); } scale = ns; if (scale === 1) { posX = 0; posY = 0; } apply(); }

    triggers.forEach((el, i) => el.addEventListener('click', e => { e.preventDefault(); open(i); }));
    lightbox.querySelector('.lightbox-close').onclick = close;
    lightbox.querySelector('.lightbox-next').onclick = () => open(idx + 1);
    lightbox.querySelector('.lightbox-prev').onclick = () => open(idx - 1);
    lightbox.querySelector('.lightbox-zoom-in').onclick = () => zoom(0.4);
    lightbox.querySelector('.lightbox-zoom-out').onclick = () => zoom(-0.4);
    lightbox.querySelector('.lightbox-zoom-reset').onclick = reset;
    lbImg.onclick = e => { if (scale === 1) zoom(1, e.clientX, e.clientY); else reset(); };
    lightbox.addEventListener('click', e => { if (e.target === lightbox || e.target.classList.contains('lightbox-stage')) close(); });
    lightbox.addEventListener('wheel', e => { if (lightbox.classList.contains('open')) { e.preventDefault(); zoom(e.deltaY < 0 ? 0.2 : -0.2, e.clientX, e.clientY); } }, { passive: false });
    lbImg.addEventListener('mousedown', e => { if (scale > 1) { drag = true; sX = e.clientX - posX; sY = e.clientY - posY; e.preventDefault(); } });
    window.addEventListener('mousemove', e => { if (drag) { posX = e.clientX - sX; posY = e.clientY - sY; apply(); } });
    window.addEventListener('mouseup', () => { if (drag) { drag = false; apply(); } });
    document.addEventListener('keydown', e => { if (!lightbox.classList.contains('open')) return; if (e.key === 'Escape') close(); if (e.key === 'ArrowRight') open(idx + 1); if (e.key === 'ArrowLeft') open(idx - 1); });
});
</script>
@endpush
@endsection
