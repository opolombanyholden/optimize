@extends('layouts.app')
@section('title', $user->prenoms . ' ' . $user->name . ' — Annuaire')

@section('breadcrumb')
<ol class="breadcrumb mb-0" style="font-size:.78rem;">
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Intranet</a></li>
    <li class="breadcrumb-item">Annuaire</li>
    <li class="breadcrumb-item"><a href="{{ route('intranet.annuaire.collaborateurs.index') }}">Collaborateurs</a></li>
    <li class="breadcrumb-item active">{{ $user->prenoms }} {{ $user->name }}</li>
</ol>
@endsection

@push('styles')
<style>
.sd-grille { display:grid; grid-template-columns:repeat(auto-fill, minmax(165px, 1fr)); gap:.5rem; }
.sd-module { width:100%; display:flex; align-items:center; gap:.55rem; padding:.55rem .7rem; border:1px solid #E2E8F0; border-radius:9px; background:#fff; text-align:left; font-size:.82rem; color:#0F172A; }
.sd-module:hover { border-color:#0D9488; background:#F0FDFA; }
.sd-module i { color:#0D9488; width:16px; text-align:center; }
.sd-libelle { flex:1; }
.sd-nombre { font-weight:700; color:#0F766E; font-variant-numeric:tabular-nums; }
.sd-module.vide { color:#94A3B8; }
.sd-module.vide .sd-nombre, .sd-module.vide i { color:#CBD5E1; }
</style>
@endpush

@section('content')
@php
    $palette = ['#7C3AED','#059669','#D97706','#0891B2','#0D9488','#4F46E5','#DC2626','#16A34A'];
    $color = $palette[$user->id % 8];
    $initials = strtoupper(substr($user->prenoms ?? $user->name, 0, 1)) . strtoupper(substr($user->name, 0, 1));
@endphp
<div class="page-intranet" style="--accent: {{ $color }};">

    <article class="contact-detail">
        <div class="contact-detail-header" style="border-top-color: {{ $color }};">
            @if($user->photoUrl())
            <img src="{{ $user->photoUrl() }}" alt="" class="contact-detail-photo" style="object-fit:cover;">
            @else
            <div class="contact-detail-photo contact-avatar-letters" style="background: {{ $color }}; font-size: 1.5rem;">{{ $initials }}</div>
            @endif
            <div class="contact-detail-identity">
                <div class="contact-detail-badges">
                    @if($user->matricule)<code class="opp-ref">{{ $user->matricule }}</code>@endif
                    @foreach($user->roles as $role)
                    <span class="opp-stage-badge" style="background:#7C3AED;">{{ $role->name }}</span>
                    @endforeach
                    @if($user->statut == 1)
                    <span class="opp-stage-badge" style="background:#16A34A;">Actif</span>
                    @else
                    <span class="opp-stage-badge" style="background:#94A3B8;">Inactif</span>
                    @endif
                </div>
                <h1 class="contact-detail-name">{{ $user->prenoms }} {{ $user->name }}</h1>
                {{-- Badges et gifts (Réseau social › Les plus actifs) --}}
                @php $recs = \Illuminate\Support\Facades\DB::table('recompenses')->where('user_id', $user->id)->orderByDesc('created_at')->limit(12)->get(); @endphp
                @if($recs->isNotEmpty())
                    <div class="d-flex flex-wrap gap-1 mt-1 mb-1">
                        @foreach($recs as $r)
                            <a href="{{ route('social.classement', ['mois' => $r->periode]) }}" class="badge text-decoration-none" style="background:{{ $r->type === 'gift' ? '#FCE7F3' : '#FEF3C7' }};color:{{ $r->type === 'gift' ? '#9D174D' : '#92400E' }};font-weight:600;" title="{{ $r->motif }}"><i class="fas {{ $r->icone }} me-1"></i>{{ $r->titre }}@if($r->periode) · {{ \App\Services\Engagement::nomMois($r->periode) }}@endif</a>
                        @endforeach
                    </div>
                @endif
                @if($user->poste)<p class="contact-detail-poste">{{ $user->poste }}</p>@endif
            </div>
            <div class="contact-detail-actions">
                @if($user->email)
                <a href="mailto:{{ $user->email }}" class="btn btn-light"><i class="fas fa-envelope me-1"></i> Email</a>
                @endif
                @if($user->contact)
                <a href="tel:{{ $user->contact }}" class="btn btn-light"><i class="fas fa-phone me-1"></i> Appeler</a>
                @endif
            </div>
        </div>

        <div class="row g-4 mt-3">
            <div class="col-lg-8">
                {{-- Ses données : super-admin et responsables de ses entités, selon leurs droits --}}
                @if($sesDonnees !== null)
                <div class="contact-detail-card mb-4">
                    <h4 class="contact-detail-card-title"><i class="fas fa-user-check"></i> Ses données</h4>
                    <p class="text-muted mb-2" style="font-size:.78rem;">Ce que {{ $user->prenoms ?: $user->name }} a créé ou qui concerne cette personne, dans les modules auxquels vous avez accès. Un clic ouvre la liste filtrée.</p>
                    @if($sesDonnees)
                        <div class="sd-grille">
                            @foreach($sesDonnees as $m)
                                <form action="{{ route('filtre-collaborateur.definir') }}" method="POST">@csrf
                                    <input type="hidden" name="collaborateur" value="{{ $user->id }}">
                                    <input type="hidden" name="vers" value="{{ $m['route'] }}">
                                    <button class="sd-module {{ $m['nombre'] ? '' : 'vide' }}">
                                        <i class="fas {{ $m['icone'] }}"></i>
                                        <span class="sd-libelle">{{ $m['libelle'] }}</span>
                                        <span class="sd-nombre">{{ $m['nombre'] }}</span>
                                    </button>
                                </form>
                            @endforeach
                        </div>
                    @else
                        <div class="text-muted" style="font-size:.82rem;">Vos droits ne donnent accès à aucun module consultable pour ce collaborateur.</div>
                    @endif
                </div>
                @endif
                {{-- Bio --}}
                @if($user->bio)
                <div class="contact-detail-card mb-4">
                    <h4 class="contact-detail-card-title"><i class="fas fa-id-card"></i> À propos</h4>
                    <p style="font-size:.85rem;color:#475569;">{{ $user->bio }}</p>
                </div>
                @endif

                {{-- Parcours (GRH) : expériences, qualifications, compétences --}}
                @php
                    $emp = $user->employee;
                    $niveauxComp = \App\Models\Competence::NIVEAUX_COMPETENCE;
                    $parcours = [
                        ['fa-briefcase', 'Expérience professionnelle', $emp?->experiencesProfessionnelles ?? collect(), fn($x) => [$x->poste, null, collect([$x->employeur, $x->lieu, $x->periode])->filter()->implode(' · ')]],
                        ['fa-graduation-cap', 'Qualifications', $emp?->qualifications ?? collect(), fn($x) => [$x->label, $x->niveau, collect([$x->organisme, $x->fin ? 'obtenu en '.$x->fin->locale('fr')->translatedFormat('F Y') : null])->filter()->implode(' · ')]],
                        ['fa-award', 'Compétences et expertises', $emp?->competences ?? collect(), fn($x) => [$x->label, $niveauxComp[$x->niveau] ?? $x->niveau, $x->debut ? 'depuis '.$x->debut->locale('fr')->translatedFormat('F Y') : null]],
                    ];
                @endphp
                @foreach($parcours as [$ic, $titre, $liste, $champs])
                    @if($liste->where('statut', 1)->isNotEmpty())
                    <div class="contact-detail-card mb-4">
                        <h4 class="contact-detail-card-title"><i class="fas {{ $ic }}"></i> {{ $titre }}</h4>
                        <div class="d-flex flex-column gap-2">
                            @foreach($liste->where('statut', 1) as $x)
                            @php [$intitule, $niveau, $sous] = $champs($x); @endphp
                            <div class="p-2" style="background:#F8FAFC;border-radius:8px;">
                                <div style="font-size:.88rem;font-weight:600;">{{ $intitule }}
                                    @if($niveau)<span class="badge text-bg-light">{{ $niveau }}</span>@endif
                                    @if($x->aDesPreuves())<span class="badge text-bg-success-subtle text-success-emphasis" title="Justifié par une pièce ou un référent"><i class="fas fa-shield-halved me-1"></i>Justifié</span>@endif
                                </div>
                                @if($sous)<div style="font-size:.75rem;color:#64748B;">{{ $sous }}</div>@endif
                                @if($x->description)<div style="font-size:.8rem;color:#475569;white-space:pre-line;" class="mt-1">{{ $x->description }}</div>@endif
                                @if($prive && $x->aDesPreuves())
                                    <div class="mt-1" style="font-size:.72rem;">
                                        @if($x->preuve_contact)<span class="me-2"><i class="fas fa-user-check me-1"></i>Référent : {{ $x->preuve_nom }}@if($x->preuve_fonction), {{ $x->preuve_fonction }}@endif · {{ $x->preuve_contact }}</span>@endif
                                        @foreach($x->piecesJointes as $pj)<a href="{{ $pj->url }}" target="_blank" rel="noopener" class="me-2"><i class="fas fa-paperclip me-1"></i>{{ \Illuminate\Support\Str::limit($pj->nom_original, 40) }}</a>@endforeach
                                    </div>
                                @endif
                            </div>
                            @endforeach
                        </div>
                    </div>
                    @endif
                @endforeach

                {{-- Entités de l'organisation --}}
                <div class="contact-detail-card mb-4">
                    <h4 class="contact-detail-card-title"><i class="fas fa-sitemap"></i> Entités ({{ $user->entites->count() }})</h4>
                    @if($user->entites->count())
                    <div class="d-flex flex-column gap-2">
                        @foreach($user->entites as $s)
                        <a href="{{ route('intranet.annuaire.services.show', $s) }}" class="d-flex align-items-center gap-2 p-2" style="background:#F8FAFC;border-radius:8px;text-decoration:none;color:inherit;border-left:3px solid {{ $s->couleur ?? '#0D9488' }};">
                            <i class="fas {{ $s->icone ?? 'fa-building' }}" style="color:{{ $s->couleur ?? '#0D9488' }};"></i>
                            <div style="flex:1;">
                                <strong style="font-size:.85rem;">{{ $s->nom }}</strong> <span style="font-size:.68rem;color:#64748B;">{{ $s->type_entite_libelle }}</span>
                                @if($s->pivot->poste)<div style="font-size:.7rem;color:#64748B;">{{ $s->pivot->poste }}</div>@endif
                            </div>
                            @if($s->pivot->est_principal)<span class="opp-stage-badge" style="background:#16A34A;font-size:.6rem;">Principal</span>@endif
                            @if($s->pivot->date_arrivee)<span style="font-size:.65rem;color:#64748B;">depuis {{ \Carbon\Carbon::parse($s->pivot->date_arrivee)->format('m/Y') }}</span>@endif
                        </a>
                        @endforeach
                    </div>
                    @else
                    <p class="text-muted small mb-0">Pas encore rattaché à une entité.</p>
                    @endif
                </div>

                {{-- Lien Employee si existe --}}
                @if($user->employee)
                <div class="contact-detail-card mb-4">
                    <h4 class="contact-detail-card-title"><i class="fas fa-briefcase"></i> Dossier RH</h4>
                    <p style="font-size:.85rem;">Dossier RH lié — voir module RH pour le détail (carrière, paie, formations).</p>
                </div>
                @endif
            </div>

            <div class="col-lg-4">
                <div class="contact-detail-card mb-4">
                    <h4 class="contact-detail-card-title"><i class="fas fa-address-card"></i> Coordonnées</h4>
                    <ul class="contact-info-list">
                        @if($user->email)<li><i class="fas fa-envelope"></i> <a href="mailto:{{ $user->email }}">{{ $user->email }}</a></li>@endif
                        @if($prive && $user->email_secondaire)<li><i class="fas fa-envelope-open"></i> {{ $user->email_secondaire }} <span class="text-muted" style="font-size:.68rem;">(secondaire)</span></li>@endif
                        @if($user->email_interne)<li><i class="fas fa-at"></i> {{ $user->email_interne }}</li>@endif
                        @if($user->contact)<li><i class="fas fa-phone"></i> {{ $user->contact }}</li>@endif
                        @if($user->bureau)<li><i class="fas fa-door-open"></i> Bureau {{ $user->bureau }}</li>@endif
                        @if($user->linkedin)<li><i class="fab fa-linkedin"></i> <a href="{{ $user->linkedin }}" target="_blank" rel="noopener">LinkedIn</a></li>@endif
                    </ul>
                </div>

                @if($prive)
                <div class="contact-detail-card mb-4" style="border-left:3px solid #DC2626;">
                    <h4 class="contact-detail-card-title"><i class="fas fa-truck-medical"></i> En cas d'urgence</h4>
                    @forelse($urgences as $a)
                        <div style="font-size:.82rem;" class="mb-2"><strong>{{ trim($a->prenoms.' '.$a->noms) }}</strong> <span class="text-muted">({{ $a->liens }})</span><br>
                            <i class="fas fa-phone me-1 text-muted"></i><a href="tel:{{ $a->contact1 }}">{{ $a->contact1 }}</a>@if($a->contact2) · {{ $a->contact2 }}@endif</div>
                    @empty
                        <p class="small text-danger mb-0">Aucun contact d'urgence renseigné.</p>
                    @endforelse
                    <div class="text-muted" style="font-size:.68rem;">Visible uniquement de {{ auth()->id() === $user->id ? 'vous' : 'l\'intéressé(e)' }} et des RH.</div>
                </div>
                @endif

                <div class="contact-detail-card">
                    <h4 class="contact-detail-card-title"><i class="far fa-calendar"></i> Carrière</h4>
                    <ul class="contact-info-list">
                        @if($user->date_embauche)<li><strong>Embauche :</strong> {{ $user->date_embauche->format('d/m/Y') }} ({{ $user->date_embauche->diffForHumans(['parts' => 1]) }})</li>@endif
                        @if($user->date_naissance)<li><strong>Date de naissance :</strong> {{ $user->date_naissance->format('d/m/Y') }} ({{ $user->date_naissance->age }} ans)</li>@endif
                        <li><strong>Compte créé :</strong> {{ $user->created_at->format('d/m/Y') }}</li>
                    </ul>
                </div>
            </div>
        </div>
    </article>
</div>
@endsection
