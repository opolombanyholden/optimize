@extends('layouts.app')

@section('title', 'Listes de diffusion — Mails')

@section('breadcrumb')
<ol class="breadcrumb mb-0">
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Intranet</a></li>
    <li class="breadcrumb-item"><a href="{{ route('intranet.mails.index') }}">Mails professionnels</a></li>
    <li class="breadcrumb-item active">Listes de diffusion</li>
</ol>
@endsection

@push('styles')
<style>
.ld-carte { border:1px solid #E2E8F0; border-radius:12px; background:#fff; padding:.9rem 1rem; height:100%; display:flex; flex-direction:column; gap:.35rem; }
.ld-carte h3 { font-size:.95rem; font-weight:700; margin:0; }
.ld-meta { font-size:.76rem; color:#64748B; }
.ld-vis { font-size:.65rem; font-weight:700; text-transform:uppercase; letter-spacing:.04em; padding:.1rem .45rem; border-radius:999px; }
.ld-vis-privee { background:#F1F5F9; color:#475569; }
.ld-vis-partagee { background:#EEF2FF; color:#4338CA; }
.ld-vis-publique { background:#ECFDF5; color:#047857; }
.ld-groupe { display:flex; align-items:center; justify-content:space-between; gap:.5rem; padding:.45rem 0; border-bottom:1px solid #F1F5F9; font-size:.84rem; }
.ld-groupe:last-child { border-bottom:0; }
</style>
@endpush

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h4 mb-1"><i class="fas fa-people-group me-2 text-primary"></i>Listes de diffusion</h1>
        <p class="text-muted mb-0" style="font-size:.85rem;">Écrivez à plusieurs personnes en une fois : vos listes, celles partagées avec vous, les entités et les équipes de l'annuaire.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('intranet.mails.index') }}" class="btn btn-outline-secondary"><i class="fas fa-inbox me-1"></i>Boîte de réception</a>
        <a href="{{ route('intranet.mails.listes.create') }}" class="btn btn-primary"><i class="fas fa-plus me-1"></i>Nouvelle liste</a>
    </div>
</div>

@php $ecrire = fn(string $jeton) => route('intranet.mails.create', ['a' => $jeton]); @endphp

<h2 class="h6 text-uppercase text-muted mb-2" style="letter-spacing:.05em;">Mes listes</h2>
<div class="row g-3 mb-4">
    @forelse($miennes as $l)
        <div class="col-md-6 col-xl-4">
            <div class="ld-carte">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <h3>{{ $l->nom }}</h3>
                    <span class="ld-vis ld-vis-{{ $l->visibilite }}">{{ ['privee' => 'Privée', 'partagee' => 'Partagée', 'publique' => 'Publique'][$l->visibilite] }}</span>
                </div>
                @if($l->description)<div class="ld-meta">{{ $l->description }}</div>@endif
                <div class="ld-meta"><i class="fas fa-user me-1"></i>{{ $l->membres_count }} membre(s)</div>
                <div class="d-flex gap-2 mt-auto pt-2">
                    <a href="{{ $ecrire('liste:'.$l->id) }}" class="btn btn-sm btn-primary"><i class="fas fa-paper-plane me-1"></i>Écrire</a>
                    <a href="{{ route('intranet.mails.listes.edit', $l) }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-pen me-1"></i>Modifier</a>
                    <form method="POST" action="{{ route('intranet.mails.listes.destroy', $l) }}" class="ms-auto" onsubmit="return confirm('Supprimer la liste « {{ addslashes($l->nom) }} » ?');">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger" title="Supprimer" aria-label="Supprimer la liste {{ $l->nom }}"><i class="fas fa-trash"></i></button>
                    </form>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12"><div class="ld-carte text-center text-muted py-4">
            Vous n'avez pas encore de liste. <a href="{{ route('intranet.mails.listes.create') }}">Créer une liste</a> pour écrire à un groupe en une fois.
        </div></div>
    @endforelse
</div>

@if($accessibles->isNotEmpty())
<h2 class="h6 text-uppercase text-muted mb-2" style="letter-spacing:.05em;">Partagées avec moi et publiques</h2>
<div class="row g-3 mb-4">
    @foreach($accessibles as $l)
        <div class="col-md-6 col-xl-4">
            <div class="ld-carte">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <h3>{{ $l->nom }}</h3>
                    <span class="ld-vis ld-vis-{{ $l->visibilite }}">{{ ['privee' => 'Privée', 'partagee' => 'Partagée', 'publique' => 'Publique'][$l->visibilite] }}</span>
                </div>
                @if($l->description)<div class="ld-meta">{{ $l->description }}</div>@endif
                <div class="ld-meta"><i class="fas fa-user me-1"></i>{{ $l->membres_count }} membre(s) · de {{ trim($l->proprietaire?->prenoms.' '.$l->proprietaire?->name) }}</div>
                <div class="d-flex gap-2 mt-auto pt-2">
                    <a href="{{ $ecrire('liste:'.$l->id) }}" class="btn btn-sm btn-primary"><i class="fas fa-paper-plane me-1"></i>Écrire</a>
                    <a href="{{ route('intranet.mails.listes.edit', $l) }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-eye me-1"></i>Membres</a>
                </div>
            </div>
        </div>
    @endforeach
</div>
@endif

<div class="row g-3">
    <div class="col-md-6">
        <div class="ld-carte">
            <h3><i class="fas fa-sitemap me-1 text-muted"></i>Entités</h3>
            <div class="ld-meta mb-1">Membres de l'entité et de ses sous-entités (Annuaire → Services).</div>
            @forelse($entites as $g)
                <div class="ld-groupe"><span><strong>{{ $g['nom'] }}</strong> <span class="ld-meta">· {{ $g['info'] }}</span></span>
                    <a href="{{ $ecrire($g['valeur']) }}" class="btn btn-sm btn-outline-primary text-nowrap"><i class="fas fa-paper-plane me-1"></i>Écrire</a></div>
            @empty
                <div class="ld-meta">Aucune entité dans l'annuaire. <a href="{{ route('intranet.annuaire.services.index') }}">Créer les entités et y rattacher les collaborateurs</a>.</div>
            @endforelse
        </div>
    </div>
    <div class="col-md-6">
        <div class="ld-carte">
            <h3><i class="fas fa-users me-1 text-muted"></i>Équipes</h3>
            <div class="ld-meta mb-1">Membres de l'équipe (Annuaire → Équipes).</div>
            @forelse($equipes as $g)
                <div class="ld-groupe"><span><strong>{{ $g['nom'] }}</strong> <span class="ld-meta">· {{ $g['info'] }}</span></span>
                    <a href="{{ $ecrire($g['valeur']) }}" class="btn btn-sm btn-outline-primary text-nowrap"><i class="fas fa-paper-plane me-1"></i>Écrire</a></div>
            @empty
                <div class="ld-meta">Aucune équipe dans l'annuaire. <a href="{{ route('intranet.annuaire.equipes.index') }}">Créer une équipe</a>.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
