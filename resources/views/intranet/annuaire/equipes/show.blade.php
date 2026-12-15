@extends('layouts.app')
@section('title', $equipe->nom . ' — Équipe')

@section('breadcrumb')
<ol class="breadcrumb mb-0" style="font-size:.78rem;">
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Intranet</a></li>
    <li class="breadcrumb-item">Annuaire</li>
    <li class="breadcrumb-item"><a href="{{ route('intranet.annuaire.equipes.index') }}">Équipes</a></li>
    <li class="breadcrumb-item active">{{ $equipe->nom }}</li>
</ol>
@endsection

@push('styles')
<style>
.eqs-entete { border-radius:18px; overflow:hidden; background:#fff; border:1px solid #E2E8F0; }
.eqs-couv { height:200px; background:var(--c); background-image:linear-gradient(135deg, rgba(255,255,255,.2), rgba(0,0,0,.18)); }
.eqs-couv img { width:100%; height:100%; object-fit:cover; display:block; }
.eqs-corps { display:flex; flex-wrap:wrap; gap:1rem; align-items:flex-end; padding:0 1.4rem 1.2rem; margin-top:-52px; }
.eqs-av { width:108px; height:108px; border-radius:24px; border:5px solid #fff; background:var(--c); color:#fff; display:grid; place-items:center; font-size:2rem; font-weight:800; overflow:hidden; flex-shrink:0; box-shadow:0 10px 24px -14px rgba(15,23,42,.6); }
.eqs-av img { width:100%; height:100%; object-fit:cover; }
.eqs-titre { flex:1; min-width:220px; padding-bottom:.3rem; }
.eqs-titre h1 { font-size:1.5rem; font-weight:800; margin:0; color:#0F172A; }
.eqs-titre p { margin:.15rem 0 0; font-size:.8rem; color:#64748B; }
.eqs-actions { display:flex; gap:.5rem; padding-bottom:.3rem; }
.eqs-carte { background:#fff; border:1px solid #E2E8F0; border-radius:16px; padding:1.1rem 1.2rem; margin-top:1rem; }
.eqs-carte h2 { font-size:.95rem; font-weight:700; margin:0 0 .8rem; display:flex; align-items:center; gap:.5rem; }
.eqs-groupe { font-size:.68rem; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:#94A3B8; margin:.4rem 0 .4rem; }
.eqs-membre { display:flex; align-items:center; gap:.6rem; border:1px solid #F1F5F9; border-radius:12px; padding:.5rem .6rem; background:#FAFBFC; }
.eqs-membre .av { width:38px; height:38px; border-radius:50%; color:#fff; display:grid; place-items:center; font-size:.72rem; font-weight:700; flex-shrink:0; }
.eqs-membre .nom { font-weight:600; font-size:.85rem; color:#0F172A; text-decoration:none; }
.eqs-membre .sous { font-size:.72rem; color:#64748B; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.eqs-filtre { max-width:280px; }
</style>
@endpush

@section('content')
@php
    $c = $equipe->couleur_affichage;
    $palette = ['#7C3AED','#059669','#D97706','#0891B2','#0D9488','#4F46E5','#DC2626','#16A34A'];
    $groupes = ['animateur' => $equipe->membres->where('pivot.role', 'animateur'), 'membre' => $equipe->membres->where('pivot.role', '!=', 'animateur')];
@endphp
<div class="page-intranet" style="--accent: {{ $c }};">

    <div class="eqs-entete" style="--c: {{ $c }};">
        <div class="eqs-couv">@if($equipe->couverture)<img src="{{ $equipe->couvertureUrl() }}" alt="Couverture de l'équipe {{ $equipe->nom }}">@endif</div>
        <div class="eqs-corps">
            <div class="eqs-av">@if($equipe->avatar)<img src="{{ $equipe->avatarUrl() }}" alt="">@else{{ $equipe->initiales }}@endif</div>
            <div class="eqs-titre">
                <span class="badge rounded-pill {{ $equipe->est_terminee ? 'text-bg-secondary' : '' }}" style="{{ $equipe->est_terminee ? '' : 'background:#F5F3FF;color:#5B21B6;' }}font-size:.68rem;"><i class="fas {{ $equipe->nature === 'ponctuelle' ? 'fa-hourglass-half' : 'fa-infinity' }} me-1"></i>Équipe de travail · {{ $equipe->nature_libelle }}</span>
                <h1>{{ $equipe->nom }}</h1>
                <p>{{ $equipe->membres->count() }} membre{{ $equipe->membres->count() > 1 ? 's' : '' }}@if($equipe->auteur) · créée par {{ $equipe->auteur->prenoms }} {{ $equipe->auteur->name }} le {{ $equipe->created_at->format('d/m/Y') }} @endif</p>
            </div>
            <div class="eqs-actions">
                @include('intranet.annuaire._bouton-dossier', ['dossier' => $equipe->dossier, 'peut' => \App\Http\Controllers\Intranet\Annuaire\EquipeController::peutCreerDossier($equipe), 'action' => route('intranet.annuaire.equipes.dossier', $equipe)])
                <a href="{{ route('intranet.annuaire.equipes.edit', $equipe) }}" class="btn btn-light"><i class="fas fa-pen-to-square me-1"></i> Modifier</a>
                <button class="btn btn-intranet" style="background:{{ $c }};" data-bs-toggle="modal" data-bs-target="#modalAjout"><i class="fas fa-user-plus me-1"></i> Ajouter des membres</button>
            </div>
        </div>
    </div>

    @if($equipe->description)
    <div class="eqs-carte">
        <h2><i class="fas fa-align-left text-muted"></i> Présentation</h2>
        <div class="texte-riche" style="font-size:.88rem;color:#334155;">{!! \App\Support\TexteRiche::html($equipe->description) !!}</div>
    </div>
    @endif

    <div class="eqs-carte">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <h2 class="mb-0"><i class="fas fa-users text-muted"></i> Membres ({{ $equipe->membres->count() }})</h2>
            @if($equipe->membres->count() > 8)
                <input type="search" class="form-control form-control-sm eqs-filtre" id="eqsFiltre" placeholder="Filtrer les membres…" aria-label="Filtrer les membres">
            @endif
        </div>
        @forelse($groupes as $role => $membres)
            @if($membres->count())
            <div class="eqs-groupe">{{ $role === 'animateur' ? 'Animateurs' : 'Membres' }} · {{ $membres->count() }}</div>
            <div class="row g-2 mb-2">
                @foreach($membres as $m)
                @php $ent = $m->entites->first(); @endphp
                <div class="col-md-6 col-xl-4 eqs-item" data-texte="{{ $m->prenoms }} {{ $m->name }} {{ $m->poste }} {{ $ent?->label }}">
                    <div class="eqs-membre">
                        <span class="av" style="background:{{ $palette[$m->id % 8] }};">{{ strtoupper(mb_substr($m->prenoms ?: $m->name, 0, 1).mb_substr($m->name, 0, 1)) }}</span>
                        <div class="flex-grow-1" style="min-width:0;">
                            <a href="{{ route('intranet.annuaire.collaborateurs.show', $m) }}" class="nom">{{ $m->prenoms }} {{ $m->name }}</a>
                            <div class="sous">{{ collect([$m->poste, $ent?->label])->filter()->implode(' · ') ?: $m->email }}</div>
                        </div>
                        <div class="dropdown">
                            <button class="ged-action-btn" data-bs-toggle="dropdown" aria-label="Actions pour {{ $m->prenoms }} {{ $m->name }}"><i class="fas fa-ellipsis-vertical"></i></button>
                            <ul class="dropdown-menu dropdown-menu-end ged-dropdown">
                                <li><form method="POST" action="{{ route('intranet.annuaire.equipes.membres.role', [$equipe, $m]) }}">@csrf @method('PATCH')
                                    <input type="hidden" name="role" value="{{ $role === 'animateur' ? 'membre' : 'animateur' }}">
                                    <button class="dropdown-item"><i class="fas {{ $role === 'animateur' ? 'fa-user' : 'fa-star' }}"></i> {{ $role === 'animateur' ? 'Passer en membre' : 'Nommer animateur' }}</button>
                                </form></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><form method="POST" action="{{ route('intranet.annuaire.equipes.membres.detach', [$equipe, $m]) }}" onsubmit="return confirm('Retirer {{ addslashes($m->prenoms.' '.$m->name) }} de l\'équipe ?');">@csrf @method('DELETE')
                                    <button class="dropdown-item text-danger"><i class="fas fa-user-minus"></i> Retirer de l'équipe</button>
                                </form></li>
                            </ul>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
            @endif
        @empty
        @endforelse
        @if($equipe->membres->isEmpty())
            <div class="text-center text-muted py-4" style="font-size:.88rem;">
                Aucun membre pour l'instant.
                <button class="btn btn-link p-0 align-baseline" data-bs-toggle="modal" data-bs-target="#modalAjout">Ajouter des membres</button>
            </div>
        @endif
    </div>
</div>

{{-- Ajout de membres : même sélecteur que le formulaire de l'équipe --}}
<div class="modal fade" id="modalAjout" tabindex="-1" aria-labelledby="modalAjoutTitre">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form method="POST" class="modal-content" action="{{ route('intranet.annuaire.equipes.membres.attach', $equipe) }}" id="formAjout">
            @csrf
            <div class="modal-header"><h5 class="modal-title" id="modalAjoutTitre">Ajouter des membres à « {{ $equipe->nom }} »</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
            <div class="modal-body" style="min-height:360px;">
                @include('intranet.annuaire.equipes._selecteur-membres', ['sid' => 'smAjout', 'membresInitiaux' => [], 'exclus' => $equipe->membres->pluck('id')->all()])
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-intranet" style="background:{{ $c }};" id="ajoutValider" disabled><i class="fas fa-user-plus me-1"></i><span id="ajoutTexte">Ajouter</span></button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    // Bouton d'ajout : actif dès qu'au moins une personne est choisie, avec le nombre
    const sm = document.getElementById('smAjout'), btn = document.getElementById('ajoutValider');
    sm?.addEventListener('sm:change', e => { const n = e.detail.total; btn.disabled = n === 0; document.getElementById('ajoutTexte').textContent = n ? 'Ajouter ' + n + ' membre' + (n > 1 ? 's' : '') : 'Ajouter'; });
    document.getElementById('modalAjout')?.addEventListener('shown.bs.modal', () => sm.querySelector('.sm-champ').focus());
    document.getElementById('formAjout')?.addEventListener('keydown', e => { if (e.key === 'Enter' && e.target.matches('.sm-champ, .sm-filtre-entites')) e.preventDefault(); });
    // Filtre des membres affichés
    document.getElementById('eqsFiltre')?.addEventListener('input', function () {
        const norm = t => t.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
        const q = norm(this.value.trim());
        document.querySelectorAll('.eqs-item').forEach(el => { el.hidden = q && !norm(el.dataset.texte).includes(q); });
    });
})();
</script>
@endpush
