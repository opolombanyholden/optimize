@extends('layouts.app')
@section('title', 'Salles de réunion')

@section('breadcrumb')
<ol class="breadcrumb mb-0"><li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Intranet</a></li><li class="breadcrumb-item">Agenda</li><li class="breadcrumb-item active">Salles de réunion</li></ol>
@endsection

@php
    use App\Http\Controllers\Intranet\SalleController as SC;
    $etats = ['libre' => ['Libre', '#059669', 'fa-circle-check'], 'provisoire' => ['Demande en cours', '#D97706', 'fa-hourglass-half'], 'occupee' => ['Occupée', '#DC2626', 'fa-circle-xmark']];
    $amplitude = (SC::HEURE_FIN - SC::HEURE_DEBUT) * 60;
    $pos = fn($d) => max(0, min(100, (($d->hour - SC::HEURE_DEBUT) * 60 + $d->minute) / $amplitude * 100));
@endphp

@section('content')
<div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h4 mb-1"><i class="fas fa-door-open me-2 text-muted"></i>Salles de réunion</h1>
        <p class="text-muted mb-0" style="font-size:.85rem;">Vérifiez les disponibilités et demandez une salle : le service des Moyens généraux valide la demande, le créneau vous est réservé en attendant.</p>
    </div>
    @can('read:salle')<a href="{{ route('mg.reservations-salles.index') }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-clipboard-check me-1"></i>Traiter les demandes</a>@endcan
</div>

{{-- ══ Créneau recherché ══ --}}
<form method="GET" class="card data-card mb-3"><div class="card-body py-2">
    <div class="row g-2 align-items-end">
        <div class="col-6 col-md-3"><label class="form-label small mb-1">Date</label><input type="date" name="date" class="form-control" value="{{ $jour->toDateString() }}"></div>
        <div class="col-3 col-md-2"><label class="form-label small mb-1">De</label><input type="time" name="de" class="form-control" value="{{ $debut->format('H:i') }}" step="900"></div>
        <div class="col-3 col-md-2"><label class="form-label small mb-1">À</label><input type="time" name="a" class="form-control" value="{{ $fin->format('H:i') }}" step="900"></div>
        <div class="col-6 col-md-2"><label class="form-label small mb-1">Personnes</label><input type="number" name="capacite" class="form-control" min="1" value="{{ $capacite }}" placeholder="—"></div>
        <div class="col-6 col-md-3"><button class="btn btn-primary w-100"><i class="fas fa-magnifying-glass me-1"></i>Vérifier les disponibilités</button></div>
    </div>
</div></form>

<h2 class="h6 text-muted mb-2">{{ ucfirst($jour->translatedFormat('l j F Y')) }}, de {{ $debut->format('H\hi') }} à {{ $fin->format('H\hi') }}{{ $capacite ? ' · '.$capacite.' personnes' : '' }}</h2>
<div class="sl-grille mb-4">
    @forelse($dispos as $x)
        @php [$lib, $coul, $ic] = $etats[$x['etat']]; $s = $x['salle']; @endphp
        <div class="sl-carte {{ $x['etat'] }}">
            <div class="d-flex align-items-start gap-2">
                <span class="sl-pastille" style="background:{{ $s->couleur }};"></span>
                <div class="flex-grow-1" style="min-width:0;">
                    <div class="sl-nom">{{ $s->nom }}</div>
                    <div class="sl-meta">@if($s->capacite)<i class="fas fa-users me-1"></i>{{ $s->capacite }} pers.@endif @if($s->emplacement) · {{ $s->emplacement }}@endif</div>
                </div>
                <span class="sl-etat" style="color:{{ $coul }};background:{{ $coul }}14;"><i class="fas {{ $ic }} me-1"></i>{{ $lib }}</span>
            </div>
            @if($s->equipements)<div class="sl-equip">@foreach($s->equipements as $e)@if(isset(\App\Models\Salle::EQUIPEMENTS[$e]))<span title="{{ \App\Models\Salle::EQUIPEMENTS[$e][0] }}"><i class="fas {{ \App\Models\Salle::EQUIPEMENTS[$e][1] }}"></i></span>@endif @endforeach</div>@endif
            @foreach($x['conflits'] as $c)
                <div class="sl-conflit"><i class="fas fa-clock me-1"></i>{{ $c->debut->format('H\hi') }}–{{ $c->fin->format('H\hi') }} · {{ $c->objet }} <span class="text-muted">({{ $c->statut === 'validee' ? 'réservée' : 'en attente' }})</span></div>
            @endforeach
            @if($x['etat'] === 'libre')
                <button type="button" class="btn btn-sm btn-success mt-2 w-100" data-bs-toggle="modal" data-bs-target="#slDemande" data-salle="{{ $s->id }}" data-nom="{{ $s->nom }}" data-capacite="{{ $s->capacite }}"><i class="fas fa-hand-pointer me-1"></i>Demander cette salle</button>
            @endif
        </div>
    @empty
        <div class="text-muted">Aucune salle ne correspond{{ $capacite ? ' à cette capacité' : '' }}. @can('create:salle')<a href="{{ route('mg.salles.create') }}">Ajouter une salle</a>@endcan</div>
    @endforelse
</div>

{{-- ══ Planning de la journée ══ --}}
@if($dispos->isNotEmpty())
<div class="card data-card mb-4">
    <div class="card-header d-flex align-items-center"><h5 class="mb-0" style="font-size:.95rem;"><i class="fas fa-calendar-day me-2 text-muted"></i>Planning du {{ $jour->translatedFormat('j F') }}</h5>
        <span class="ms-auto small text-muted"><span class="sl-leg valide"></span>Réservée <span class="sl-leg attente ms-2"></span>En attente</span></div>
    <div class="card-body">
        <div class="sl-plan">
            <div class="sl-plan-ligne sl-plan-heures"><div class="sl-plan-nom"></div><div class="sl-plan-piste">
                @for($h = SC::HEURE_DEBUT; $h <= SC::HEURE_FIN; $h += 2)<span style="left:{{ ($h - SC::HEURE_DEBUT) * 60 / $amplitude * 100 }}%">{{ $h }}h</span>@endfor
            </div></div>
            @foreach($dispos as $x)
                <div class="sl-plan-ligne">
                    <div class="sl-plan-nom" title="{{ $x['salle']->nom }}">{{ $x['salle']->nom }}</div>
                    <div class="sl-plan-piste">
                        <div class="sl-plan-cible" style="left:{{ $pos($debut) }}%;width:{{ max(0.5, $pos($fin) - $pos($debut)) }}%"></div>
                        @foreach($occupations->get($x['salle']->id, collect()) as $o)
                            @php $d0 = $o->debut->max($jour->copy()->setTime(SC::HEURE_DEBUT, 0)); $d1 = $o->fin->min($jour->copy()->setTime(SC::HEURE_FIN, 0)); @endphp
                            <div class="sl-plan-bloc {{ $o->statut === 'validee' ? 'valide' : 'attente' }}" style="left:{{ $pos($d0) }}%;width:{{ max(1, $pos($d1) - $pos($d0)) }}%" title="{{ $o->debut->format('H\hi') }}–{{ $o->fin->format('H\hi') }} · {{ $o->objet }} · {{ trim(($o->demandeur->prenoms ?? '').' '.($o->demandeur->name ?? '')) }}">{{ $o->objet }}</div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endif

{{-- ══ Mes demandes ══ --}}
<div class="card data-card">
    <div class="card-header"><h5 class="mb-0" style="font-size:.95rem;"><i class="fas fa-list me-2 text-muted"></i>Mes demandes</h5></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size:.85rem;">
            <thead style="background:#F8FAFC;"><tr><th class="ps-3">Salle</th><th>Créneau</th><th>Objet</th><th>Statut</th><th class="text-end pe-3"></th></tr></thead>
            <tbody>
            @forelse($mesDemandes as $r)
                <tr>
                    <td class="ps-3"><strong>{{ $r->salle?->nom }}</strong></td>
                    <td>{{ $r->creneau }}</td>
                    <td>{{ $r->objet }}@if($r->evenement)<div class="small"><a href="{{ route('intranet.evenements.show', $r->evenement) }}"><i class="fas fa-calendar-check me-1"></i>{{ $r->evenement->titre }}</a></div>@endif</td>
                    <td><span class="badge" style="background:{{ $r->statut_couleur }}1A;color:{{ $r->statut_couleur }};"><i class="fas {{ $r->statut_icone }} me-1"></i>{{ $r->statut_libelle }}</span>
                        @if($r->motif && in_array($r->statut, ['refusee', 'validee']))<div class="small text-muted">{{ $r->motif }}</div>@endif</td>
                    <td class="text-end pe-3">
                        @if(in_array($r->statut, \App\Models\ReservationSalle::OCCUPANTS, true) && $r->fin->isFuture())
                            <form action="{{ route('intranet.salles.demandes.annuler', $r) }}" method="POST" onsubmit="return confirm('Annuler cette demande et libérer la salle ?');">@csrf
                                <button class="btn btn-sm btn-outline-danger"><i class="fas fa-ban me-1"></i>Annuler</button></form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-4">Aucune demande récente.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- ══ Demande d'occupation ══ --}}
<div class="modal fade" id="slDemande" tabindex="-1" aria-labelledby="slDemandeTitre" aria-hidden="true">
    <div class="modal-dialog"><form class="modal-content" action="{{ route('intranet.salles.demandes.store') }}" method="POST">@csrf
        <div class="modal-header"><h5 class="modal-title" id="slDemandeTitre"><i class="fas fa-door-open me-2"></i>Demander <span id="slNom"></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
        <div class="modal-body">
            <input type="hidden" name="salle_id" id="slSalle" value="{{ old('salle_id') }}">
            <div class="mb-2"><label class="form-label">Objet <span class="text-danger">*</span></label><input type="text" name="objet" class="form-control" maxlength="255" required value="{{ old('objet') }}" placeholder="Comité de direction, formation, réunion d'équipe…"></div>
            <div class="row g-2 mb-2">
                <div class="col-6"><label class="form-label">Date</label><input type="date" name="date" class="form-control" required min="{{ today()->toDateString() }}" value="{{ old('date', $jour->toDateString()) }}"></div>
                <div class="col-3"><label class="form-label">De</label><input type="time" name="de" class="form-control" required step="900" value="{{ old('de', $debut->format('H:i')) }}"></div>
                <div class="col-3"><label class="form-label">À</label><input type="time" name="a" class="form-control" required step="900" value="{{ old('a', $fin->format('H:i')) }}"></div>
            </div>
            <div class="row g-2 mb-2">
                <div class="col-5"><label class="form-label">Participants</label><input type="number" name="nb_participants" id="slNb" class="form-control" min="1" value="{{ old('nb_participants', $capacite) }}"></div>
                <div class="col-7"><label class="form-label">Lier à une réunion</label>
                    <select name="evenement_id" class="form-select"><option value="">— Aucune —</option>
                        @foreach($mesReunions as $e)<option value="{{ $e->id }}">{{ $e->titre }} ({{ $e->date_debut->format('d/m H\hi') }})</option>@endforeach
                    </select></div>
            </div>
            <div><label class="form-label">Besoins particuliers</label><textarea name="besoins" class="form-control" rows="2" maxlength="2000" placeholder="Vidéoprojecteur, disposition en U, pause-café…">{{ old('besoins') }}</textarea></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button><button class="btn btn-success"><i class="fas fa-paper-plane me-1"></i>Envoyer la demande</button></div>
    </form></div>
</div>
@endsection

@push('styles')
<style>
.sl-grille { display:grid; grid-template-columns:repeat(auto-fill, minmax(260px, 1fr)); gap:.75rem; }
.sl-carte { background:#fff; border:1px solid #E2E8F0; border-radius:12px; padding:.85rem; }
.sl-carte.libre { border-color:#A7F3D0; }
.sl-carte.occupee { opacity:.85; }
.sl-pastille { width:10px; height:10px; border-radius:50%; margin-top:.35rem; flex-shrink:0; }
.sl-nom { font-weight:700; color:#0F172A; }
.sl-meta { font-size:.76rem; color:#64748B; }
.sl-etat { font-size:.72rem; font-weight:700; border-radius:999px; padding:.15rem .55rem; white-space:nowrap; }
.sl-equip { display:flex; gap:.5rem; color:#64748B; font-size:.8rem; margin-top:.45rem; }
.sl-conflit { font-size:.76rem; color:#475569; margin-top:.35rem; }
.sl-plan-ligne { display:flex; align-items:center; gap:.6rem; padding:.3rem 0; border-bottom:1px dashed #F1F5F9; }
.sl-plan-nom { width:150px; flex-shrink:0; font-size:.8rem; font-weight:600; color:#334155; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.sl-plan-piste { position:relative; flex:1; height:28px; background:#F8FAFC; border-radius:6px; }
.sl-plan-heures .sl-plan-piste { background:none; height:16px; }
.sl-plan-heures span { position:absolute; transform:translateX(-50%); font-size:.68rem; color:#94A3B8; }
.sl-plan-cible { position:absolute; top:0; bottom:0; background:#4F46E512; border:1px dashed #4F46E5; border-radius:6px; }
.sl-plan-bloc { position:absolute; top:3px; bottom:3px; border-radius:5px; font-size:.68rem; color:#fff; padding:0 .35rem; overflow:hidden; white-space:nowrap; text-overflow:ellipsis; line-height:22px; }
.sl-plan-bloc.valide, .sl-leg.valide { background:#0D9488; }
.sl-plan-bloc.attente, .sl-leg.attente { background:repeating-linear-gradient(45deg, #D97706, #D97706 6px, #F59E0B 6px, #F59E0B 12px); }
.sl-leg { display:inline-block; width:12px; height:10px; border-radius:3px; vertical-align:middle; margin-right:.25rem; }
@media (max-width: 575.98px) { .sl-plan-nom { width:90px; } }
</style>
@endpush

@push('scripts')
<script>
document.getElementById('slDemande')?.addEventListener('show.bs.modal', function (e) {
    const b = e.relatedTarget; if (!b) return;
    document.getElementById('slSalle').value = b.dataset.salle;
    document.getElementById('slNom').textContent = '« ' + b.dataset.nom + ' »';
    const nb = document.getElementById('slNb'); nb.max = b.dataset.capacite || '';
});
@if($errors->any() || session('error'))
document.addEventListener('DOMContentLoaded', () => { if (document.getElementById('slSalle').value) new bootstrap.Modal(document.getElementById('slDemande')).show(); });
@endif
</script>
@endpush
