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
</style>
@endpush

@section('content')
@php $palette = ['#7C3AED','#059669','#D97706','#0891B2','#0D9488','#4F46E5','#DC2626','#16A34A']; @endphp
<div class="page-intranet" style="--accent: #7C3AED;">

    <div class="page-header-intranet d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h1 class="page-title">
                <span class="page-title-icon" style="background: linear-gradient(135deg,#7C3AED,#5B21B6);"><i class="fas fa-people-group"></i></span>
                Annuaire — Équipes
            </h1>
            <p class="page-subtitle">{{ $equipes->count() }} équipe(s) · comités, taskforces, communautés transverses</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('intranet.annuaire.collaborateurs.index') }}" class="btn btn-light"><i class="fas fa-users me-1"></i> Collaborateurs</a>
            <a href="{{ route('intranet.annuaire.services.index') }}" class="btn btn-light"><i class="fas fa-sitemap me-1"></i> Entités</a>
            <a href="{{ route('intranet.annuaire.equipes.create') }}" class="btn btn-intranet" style="background:linear-gradient(135deg,#7C3AED,#5B21B6);">
                <i class="fas fa-plus me-2"></i> Nouvelle équipe
            </a>
        </div>
    </div>

    @if($equipes->count())
    <div class="row g-3">
        @foreach($equipes as $e)
        <div class="col-sm-6 col-lg-4">
            <div class="eqc" style="--c: {{ $e->couleur_affichage }};">
                <div class="eqc-couv">
                    @if($e->couverture)<img src="{{ $e->couvertureUrl() }}" alt="">@endif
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
                    <p class="eqc-desc">{{ $e->description ? Str::limit($e->description, 110) : 'Créée par '.trim(($e->auteur?->prenoms ?? '').' '.($e->auteur?->name ?? '')).' le '.$e->created_at->format('d/m/Y') }}</p>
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
        <h3>Aucune équipe</h3>
        <p>Créez des équipes transverses pour réunir des collaborateurs : comité, taskforce, communauté de pratique…</p>
        <a href="{{ route('intranet.annuaire.equipes.create') }}" class="btn btn-intranet" style="background:linear-gradient(135deg,#7C3AED,#5B21B6);">
            <i class="fas fa-plus me-2"></i> Créer la première équipe
        </a>
    </div>
    @endif
</div>
@endsection
