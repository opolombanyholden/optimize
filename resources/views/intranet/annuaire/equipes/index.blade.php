@extends('layouts.app')
@section('title', 'Annuaire — Équipes')

@section('breadcrumb')
<ol class="breadcrumb mb-0" style="font-size:.78rem;">
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Intranet</a></li>
    <li class="breadcrumb-item">Annuaire</li>
    <li class="breadcrumb-item active">Équipes</li>
</ol>
@endsection

@push('styles')
<style>
.eqc { background:#fff; border:1px solid #E2E8F0; border-radius:16px; overflow:hidden; height:100%; display:flex; flex-direction:column; transition:box-shadow .15s, transform .15s; }
.eqc:hover { box-shadow:0 14px 30px -20px rgba(15,23,42,.55); transform:translateY(-2px); }
.eqc-couv { height:86px; background:var(--c); background-image:linear-gradient(135deg, rgba(255,255,255,.2), rgba(0,0,0,.15)); position:relative; }
.eqc-couv img { width:100%; height:100%; object-fit:cover; display:block; }
.eqc-av { width:58px; height:58px; border-radius:15px; border:4px solid #fff; background:var(--c); color:#fff; display:grid; place-items:center; font-weight:800; overflow:hidden; margin:-30px 0 0 1rem; position:relative; box-shadow:0 6px 16px -10px rgba(15,23,42,.6); }
.eqc-av img { width:100%; height:100%; object-fit:cover; }
.eqc-corps { padding:.55rem 1rem 1rem; flex:1; display:flex; flex-direction:column; }
.eqc-nom { font-weight:700; color:#0F172A; text-decoration:none; font-size:.95rem; }
.eqc-nom:hover { color:#7C3AED; }
.eqc-desc { font-size:.78rem; color:#64748B; margin:.3rem 0 .7rem; }
.eqc-pied { margin-top:auto; display:flex; align-items:center; justify-content:space-between; gap:.5rem; }
.eqc-pile { display:flex; }
.eqc-pile span { width:28px; height:28px; border-radius:50%; border:2px solid #fff; color:#fff; font-size:.6rem; font-weight:700; display:grid; place-items:center; margin-left:-8px; }
.eqc-pile span:first-child { margin-left:0; }
.eqc-menu { position:absolute; top:.5rem; right:.5rem; }
.eqc-menu .ged-action-btn { background:rgba(255,255,255,.9); border-radius:8px; }
.eqc-nature { position:absolute; left:.6rem; top:.6rem; font-size:.62rem; font-weight:700; letter-spacing:.03em; background:rgba(255,255,255,.92); color:#334155; border-radius:999px; padding:.15rem .5rem; }
.eqc.terminee { opacity:.7; }
.eq-filtres { display:flex; flex-wrap:wrap; gap:.4rem; margin-bottom:1rem; }
.eq-filtres button { border:1px solid #E2E8F0; background:#fff; border-radius:999px; font-size:.8rem; padding:.3rem .8rem; color:#334155; }
.eq-filtres button[aria-pressed="true"] { background:#0F172A; border-color:#0F172A; color:#fff; }
.eq-section { margin-bottom:1.6rem; }
.eq-section > h2 { font-size:1rem; font-weight:700; margin:0 0 .2rem; display:flex; align-items:center; gap:.5rem; }
.eq-section > p { font-size:.8rem; color:#64748B; margin:0 0 .8rem; }
.eqf { display:flex; align-items:center; gap:.7rem; background:#fff; border:1px solid #E2E8F0; border-radius:14px; padding:.65rem .8rem; text-decoration:none; color:inherit; height:100%; transition:border-color .15s; }
.eqf:hover { border-color:#99F6E4; }
.eqf .ic { width:40px; height:40px; border-radius:11px; background:#0D9488; color:#fff; display:grid; place-items:center; flex-shrink:0; }
.eqf .nom { font-weight:600; font-size:.86rem; color:#0F172A; }
.eqf .sous { font-size:.72rem; color:#64748B; }
</style>
@endpush

@section('content')
@php
    $palette = ['#7C3AED','#059669','#D97706','#0891B2','#0D9488','#4F46E5','#DC2626','#16A34A'];
    [$terminees, $enCours] = $equipes->partition(fn($e) => $e->est_terminee);
@endphp
<div class="page-intranet" style="--accent: #7C3AED;">

    <div class="page-header-intranet d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
        <div>
            <h1 class="page-title">
                <span class="page-title-icon" style="background: linear-gradient(135deg,#7C3AED,#5B21B6);"><i class="fas fa-people-group"></i></span>
                Annuaire — Équipes
            </h1>
            <p class="page-subtitle">{{ $formelles->count() }} équipe(s) formelle(s) de l'organigramme · {{ $equipes->count() }} équipe(s) de travail</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('intranet.annuaire.collaborateurs.index') }}" class="btn btn-light"><i class="fas fa-users me-1"></i> Collaborateurs</a>
            <a href="{{ route('intranet.annuaire.services.index') }}" class="btn btn-light"><i class="fas fa-sitemap me-1"></i> Entités</a>
            <div class="btn-group">
                <a href="{{ route('intranet.annuaire.equipes.create') }}" class="btn btn-intranet" style="background:linear-gradient(135deg,#7C3AED,#5B21B6);"><i class="fas fa-plus me-2"></i> Nouvelle équipe de travail</a>
                <button type="button" class="btn btn-intranet dropdown-toggle dropdown-toggle-split" style="background:#5B21B6;" data-bs-toggle="dropdown" aria-label="Choisir le type d'équipe"></button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="{{ route('intranet.annuaire.equipes.create', ['nature' => 'perenne']) }}"><i class="fas fa-infinity me-2"></i>Équipe pérenne</a></li>
                    <li><a class="dropdown-item" href="{{ route('intranet.annuaire.equipes.create', ['nature' => 'ponctuelle']) }}"><i class="fas fa-hourglass-half me-2"></i>Équipe ponctuelle</a></li>
                </ul>
            </div>
        </div>
    </div>

    <div class="eq-filtres" role="group" aria-label="Filtrer les équipes">
        @foreach(['tout' => 'Toutes', 'formelle' => 'Formelles ('.$formelles->count().')', 'travail' => 'De travail ('.$equipes->count().')', 'perenne' => 'Pérennes', 'ponctuelle' => 'Ponctuelles', 'terminee' => 'Terminées ('.$terminees->count().')'] as $f => $lib)
            <button type="button" data-filtre="{{ $f }}" aria-pressed="{{ $f === 'tout' ? 'true' : 'false' }}">{{ $lib }}</button>
        @endforeach
    </div>

    {{-- Équipes de travail --}}
    <section class="eq-section" data-section="travail">
        <h2><i class="fas fa-people-group" style="color:#7C3AED;"></i> Équipes de travail</h2>
        <p>Créées pour une circonstance (ponctuelles) ou pour durer (pérennes) : comités, taskforces, communautés…</p>
        @if($equipes->count())
        <div class="row g-3">
            @foreach($enCours->concat($terminees) as $e)
            <div class="col-sm-6 col-lg-4 eq-item" data-type="travail {{ $e->nature }} {{ $e->est_terminee ? 'terminee' : 'active' }}">
                <div class="eqc {{ $e->est_terminee ? 'terminee' : '' }}" style="--c: {{ $e->couleur_affichage }};">
                    <div class="eqc-couv">
                        @if($e->couverture)<img src="{{ $e->couvertureUrl() }}" alt="">@endif
                        <span class="eqc-nature"><i class="fas {{ $e->nature === 'ponctuelle' ? 'fa-hourglass-half' : 'fa-infinity' }} me-1"></i>{{ $e->nature_libelle }}</span>
                        <div class="dropdown eqc-menu">
                            <button class="ged-action-btn" data-bs-toggle="dropdown" aria-label="Actions sur l'équipe {{ $e->nom }}"><i class="fas fa-ellipsis-vertical"></i></button>
                            <ul class="dropdown-menu dropdown-menu-end ged-dropdown">
                                <li><a class="dropdown-item" href="{{ route('intranet.annuaire.equipes.show', $e) }}"><i class="fas fa-eye"></i> Voir</a></li>
                                <li><a class="dropdown-item" href="{{ route('intranet.annuaire.equipes.edit', $e) }}"><i class="fas fa-pen-to-square"></i> Modifier</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><form action="{{ route('intranet.annuaire.equipes.destroy', $e) }}" method="POST" onsubmit="return confirm('Supprimer l\'équipe « {{ addslashes($e->nom) }} » ?');">
                                    @csrf @method('DELETE')
                                    <button class="dropdown-item text-danger"><i class="fas fa-trash"></i> Supprimer</button>
                                </form></li>
                            </ul>
                        </div>
                    </div>
                    <div class="eqc-av">@if($e->avatar)<img src="{{ $e->avatarUrl() }}" alt="">@else{{ $e->initiales }}@endif</div>
                    <div class="eqc-corps">
                        <a href="{{ route('intranet.annuaire.equipes.show', $e) }}" class="eqc-nom">{{ $e->nom }}</a>
                        <p class="eqc-desc">{{ $e->description ? \App\Support\TexteRiche::texte($e->description, 110) : 'Créée par '.trim(($e->auteur?->prenoms ?? '').' '.($e->auteur?->name ?? '')).' le '.$e->created_at->format('d/m/Y') }}</p>
                        <div class="eqc-pied">
                            <div class="eqc-pile" aria-hidden="true">
                                @foreach($e->membres->take(5) as $m)
                                    <span style="background:{{ $palette[$m->id % 8] }}" title="{{ $m->prenoms }} {{ $m->name }}">{{ strtoupper(mb_substr($m->prenoms ?: $m->name, 0, 1).mb_substr($m->name, 0, 1)) }}</span>
                                @endforeach
                            </div>
                            <span style="font-size:.75rem;color:#475569;"><i class="fas fa-users me-1"></i>{{ $e->membres_count }} membre{{ $e->membres_count > 1 ? 's' : '' }}</span>
                        </div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
        @else
        <div class="empty-state">
            <div class="empty-state-icon" style="background:#F5F3FF;"><i class="fas fa-people-group" style="color:#7C3AED;"></i></div>
            <h3>Aucune équipe de travail</h3>
            <p>Réunissez des collaborateurs de plusieurs entités autour d'un comité, d'une taskforce ou d'un projet.</p>
            <a href="{{ route('intranet.annuaire.equipes.create') }}" class="btn btn-intranet" style="background:linear-gradient(135deg,#7C3AED,#5B21B6);"><i class="fas fa-plus me-2"></i> Créer une équipe de travail</a>
        </div>
        @endif
    </section>

    {{-- Équipes formelles : l'organigramme --}}
    <section class="eq-section" data-section="formelle">
        <h2><i class="fas fa-sitemap" style="color:#0D9488;"></i> Équipes formelles — organigramme</h2>
        <p>Chaque entité de l'organisation est une équipe formelle. Elles se gèrent dans Système → Organisations ; leurs membres sont les collaborateurs rattachés (Annuaire → Entités).</p>
        <div class="row g-2">
            @foreach($formelles as $o)
            <div class="col-sm-6 col-lg-4 eq-item" data-type="formelle">
                <a href="{{ route('intranet.annuaire.services.show', $o) }}" class="eqf">
                    <span class="ic"><i class="fas fa-sitemap"></i></span>
                    <span class="flex-grow-1" style="min-width:0;">
                        <span class="nom d-block text-truncate">{{ $o->label }}</span>
                        <span class="sous d-block text-truncate">{{ collect([$o->type ? \Illuminate\Support\Str::ucfirst(mb_strtolower($o->type->label)) : null, $o->parent?->label])->filter()->implode(' · ') }}</span>
                    </span>
                    <span class="sous text-nowrap"><i class="fas fa-users me-1"></i>{{ $o->membres_count }}</span>
                </a>
            </div>
            @endforeach
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const boutons = document.querySelectorAll('.eq-filtres button');
    boutons.forEach(b => b.addEventListener('click', function () {
        boutons.forEach(x => x.setAttribute('aria-pressed', x === b));
        const f = b.dataset.filtre;
        document.querySelectorAll('.eq-item').forEach(el => { el.hidden = f !== 'tout' && !el.dataset.type.split(' ').includes(f); });
        document.querySelectorAll('.eq-section').forEach(s => {
            s.hidden = f !== 'tout' && !s.querySelector('.eq-item:not([hidden])') && !(s.dataset.section === 'travail' && f === 'travail');
        });
    }));
})();
</script>
@endpush
