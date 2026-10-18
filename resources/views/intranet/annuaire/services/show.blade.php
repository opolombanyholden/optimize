@extends('layouts.app')
@section('title', $service->label . ' — Annuaire')

@section('breadcrumb')
<ol class="breadcrumb mb-0" style="font-size:.78rem;">
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Intranet</a></li>
    <li class="breadcrumb-item">Annuaire</li>
    <li class="breadcrumb-item"><a href="{{ route('intranet.annuaire.services.index') }}">Entités</a></li>
    @if($service->parent)<li class="breadcrumb-item"><a href="{{ route('intranet.annuaire.services.show', $service->parent) }}">{{ $service->parent->label }}</a></li>@endif
    <li class="breadcrumb-item active">{{ $service->label }}</li>
</ol>
@endsection

@section('content')
@php
    $color = '#0D9488';
    $peutRattacher = auth()->user()->can('assign:organisation');
    $peutModifier = auth()->user()->can('update:organisation');
@endphp
<div class="page-intranet" style="--accent: {{ $color }};">

    <div class="contact-detail-header" style="border-top-color: {{ $color }};">
        <div class="contact-detail-photo" style="background: {{ $color }}; display:flex;align-items:center;justify-content:center;">
            <i class="fas fa-sitemap" style="color:#fff;font-size:1.5rem;"></i>
        </div>
        <div class="contact-detail-identity">
            <div class="contact-detail-badges">
                <span class="opp-stage-badge" style="background:#0F766E;" title="Chaque entité de l'organigramme est une équipe formelle"><i class="fas fa-sitemap me-1"></i>Équipe formelle</span>
                @if($service->code)<code class="opp-ref">{{ $service->code }}</code>@endif
                @if($service->type)<span class="opp-stage-badge" style="background:#475569;">{{ $service->type->label }}</span>@endif
                <span class="opp-stage-badge" style="background:{{ $color }};">{{ $service->membres->count() }} collaborateur(s)</span>
                @if((int) $service->statut !== 1)<span class="opp-stage-badge" style="background:#94A3B8;">Inactive</span>@endif
            </div>
            <h1 class="contact-detail-name">{{ $service->label }}</h1>
            @if($service->parent)
            <a href="{{ route('intranet.annuaire.services.show', $service->parent) }}" class="contact-detail-orga"><i class="fas fa-arrow-up-from-bracket"></i> {{ $service->parent->label }}</a>
            @endif
        </div>
        <div class="contact-detail-actions">
            <a href="{{ route('intranet.annuaire.services.index') }}" class="btn btn-light"><i class="fas fa-arrow-left me-1"></i> Toutes les entités</a>
            @include('intranet.annuaire._bouton-dossier', ['dossier' => $service->dossier, 'peut' => \App\Http\Controllers\Intranet\Annuaire\ServiceController::peutCreerDossier($service), 'action' => route('intranet.annuaire.services.dossier', $service)])
            @if($peutModifier)
                <a href="{{ route('systeme.organisations.edit', $service->id) }}" class="btn btn-light"><i class="fas fa-pen-to-square me-1"></i> Modifier</a>
            @endif
            @if($peutRattacher)
            <button class="btn btn-intranet" style="background:{{ $color }};" data-bs-toggle="modal" data-bs-target="#modalAddMember">
                <i class="fas fa-user-plus me-1"></i> Rattacher un collaborateur
            </button>
            @endif
        </div>
    </div>

    @if($service->introduction || $service->description)
    <div class="contact-detail-card mt-3">
        <h4 class="contact-detail-card-title"><i class="fas fa-align-left"></i> Présentation</h4>
        @if($service->introduction)<p style="font-size:.88rem;color:#334155;font-weight:500;">{{ $service->introduction }}</p>@endif
        @if($service->description)<p style="font-size:.85rem;color:#475569;white-space:pre-line;" class="mb-0">{{ $service->description }}</p>@endif
    </div>
    @endif

    <div class="row g-4 mt-1">
        <div class="col-lg-8">
            {{-- Collaborateurs rattachés --}}
            <div class="contact-detail-card">
                <h4 class="contact-detail-card-title"><i class="fas fa-users"></i> Collaborateurs ({{ $service->membres->count() }})</h4>
                @if($service->membres->count())
                <div class="row g-2">
                    @foreach($service->membres as $m)
                    @php
                        $palette = ['#7C3AED','#059669','#D97706','#0891B2','#0D9488','#4F46E5','#DC2626','#16A34A'];
                        $col = $palette[$m->id % 8];
                        $initials = strtoupper(substr($m->prenoms ?? $m->name, 0, 1)) . strtoupper(substr($m->name, 0, 1));
                    @endphp
                    <div class="col-md-6">
                        <div class="d-flex align-items-center gap-2 p-2" style="background:#F8FAFC;border-radius:8px;">
                            <div class="contact-avatar-letters" style="width:36px;height:36px;background:{{ $col }};font-size:.7rem;font-weight:700;color:#fff;display:flex;align-items:center;justify-content:center;border-radius:50%;flex-shrink:0;">{{ $initials }}</div>
                            <div style="flex:1;min-width:0;">
                                <a href="{{ route('intranet.annuaire.collaborateurs.show', $m) }}" style="text-decoration:none;color:inherit;">
                                    <strong style="font-size:.8rem;">{{ $m->prenoms }} {{ $m->name }}</strong>
                                </a>
                                <div style="font-size:.65rem;color:#64748B;">{{ $m->pivot->poste ?: $m->poste }}</div>
                            </div>
                            @if($m->pivot->est_principal)<span class="opp-stage-badge" style="background:#16A34A;font-size:.55rem;">Principale</span>@endif
                            @if($peutRattacher)
                            <form action="{{ route('intranet.annuaire.services.membres.detach', [$service, $m]) }}" method="POST" onsubmit="return confirm('Retirer ce collaborateur de l\'entité ?');">
                                @csrf @method('DELETE')
                                <button class="ged-action-btn" title="Retirer de l'entité" aria-label="Retirer {{ $m->prenoms }} {{ $m->name }} de l'entité"><i class="fas fa-xmark text-danger" style="font-size:.7rem;"></i></button>
                            </form>
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>
                @else
                <p class="text-muted small mb-0">Aucun collaborateur rattaché à cette entité.@if($peutRattacher) Utilisez « Rattacher un collaborateur ».@endif</p>
                @endif
            </div>

            {{-- Sous-entités --}}
            @if($service->enfants->count())
            <div class="contact-detail-card mt-3">
                <h4 class="contact-detail-card-title"><i class="fas fa-sitemap"></i> Sous-entités ({{ $service->enfants->count() }})</h4>
                <div class="d-flex flex-column gap-2">
                    @foreach($service->enfants as $sub)
                    <a href="{{ route('intranet.annuaire.services.show', $sub) }}" class="d-flex align-items-center gap-2 p-2" style="background:#F8FAFC;border-radius:8px;text-decoration:none;color:inherit;">
                        <i class="fas fa-sitemap" style="color:{{ $color }};"></i>
                        <strong style="flex:1;font-size:.85rem;">{{ $sub->label }}</strong>
                        <span style="font-size:.7rem;color:#64748B;">{{ $sub->membres_count }} collaborateur(s)</span>
                        @if($sub->chef)<span style="font-size:.7rem;color:#64748B;">Responsable : {{ $sub->chef->prenoms }} {{ $sub->chef->name }}</span>@endif
                    </a>
                    @endforeach
                </div>
            </div>
            @endif
        </div>

        <div class="col-lg-4">
            <div class="contact-detail-card">
                <h4 class="contact-detail-card-title"><i class="fas fa-circle-info"></i> Informations</h4>
                <ul class="contact-info-list">
                    @if($service->chef)
                    <li><strong>Responsable :</strong> <a href="{{ route('intranet.annuaire.collaborateurs.show', $service->chef) }}">{{ $service->chef->prenoms }} {{ $service->chef->name }}</a></li>
                    @endif
                    @if($service->type)<li><strong>Nature :</strong> {{ $service->type->label }}</li>@endif
                    @if($service->email)<li><i class="fas fa-envelope"></i> <a href="mailto:{{ $service->email }}">{{ $service->email }}</a></li>@endif
                    @if($service->adresse_interne)<li><i class="fas fa-door-closed"></i> {{ $service->adresse_interne }}</li>@endif
                    @if($service->tel_interne)<li><i class="fas fa-phone-volume"></i> Poste {{ $service->tel_interne }}</li>@endif
                    @if($service->telephone)<li><i class="fas fa-phone"></i> {{ $service->telephone }}</li>@endif
                    @if($service->localisation)<li><i class="fas fa-location-dot"></i> {{ $service->localisation }}</li>@endif
                    <li><strong>Effectif :</strong> {{ $service->membres->count() }}</li>
                </ul>
                <p class="text-muted mb-0 mt-2" style="font-size:.72rem;"><i class="fas fa-circle-info me-1"></i>Informations issues de Système → Organisations.</p>
            </div>
            @include('systeme.organisations._carte', ['org' => $service])
        </div>
    </div>
</div>

@if($peutRattacher)
{{-- Modale : rattacher un collaborateur --}}
<div class="modal fade" id="modalAddMember" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content" action="{{ route('intranet.annuaire.services.membres.attach', $service) }}">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Rattacher un collaborateur à « {{ $service->label }} »</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label" for="amUser">Collaborateur <span class="text-danger">*</span></label>
                    <select name="user_id" id="amUser" class="form-select" required>
                        <option value="">— Choisir —</option>
                        @foreach($candidats as $u)
                            <option value="{{ $u->id }}">{{ $u->prenoms }} {{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="amPoste">Fonction dans l'entité</label>
                    <input type="text" name="poste" id="amPoste" class="form-control" placeholder="Laissez vide pour reprendre le poste du collaborateur">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="amDate">Date d'arrivée</label>
                    <input type="date" name="date_arrivee" id="amDate" class="form-control" value="{{ now()->toDateString() }}">
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="est_principal" id="estPrincipal" value="1" checked>
                    <label class="form-check-label" for="estPrincipal">Entité principale du collaborateur</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-intranet" style="background:{{ $color }};"><i class="fas fa-user-plus me-2"></i>Rattacher</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection
