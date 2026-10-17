@extends('layouts.app')
@section('title', 'Annuaire — Entités')

@section('breadcrumb')
<ol class="breadcrumb mb-0" style="font-size:.78rem;">
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Intranet</a></li>
    <li class="breadcrumb-item">Annuaire</li>
    <li class="breadcrumb-item active">Entités</li>
</ol>
@endsection

@push('styles')
<style>
.org-arbre, .org-arbre ul { list-style:none; margin:0; padding:0; }
.org-arbre ul { margin-left:1.35rem; padding-left:1rem; border-left:2px solid #E2E8F0; }
.org-noeud { margin:.45rem 0; }
.org-carte { display:flex; align-items:center; gap:.75rem; background:#fff; border:1px solid #E2E8F0; border-radius:12px; padding:.6rem .8rem; transition:border-color .15s, box-shadow .15s; }
.org-carte:hover { border-color:#99F6E4; box-shadow:0 6px 18px -12px rgba(13,148,136,.6); }
.org-ic { width:36px; height:36px; border-radius:10px; display:grid; place-items:center; color:#fff; flex-shrink:0; font-size:.85rem; }
.org-nom { font-weight:600; color:#0F172A; text-decoration:none; font-size:.9rem; }
.org-nom:hover { color:#0D9488; }
.org-meta { font-size:.72rem; color:#64748B; display:flex; flex-wrap:wrap; gap:.25rem .8rem; }
.org-type { font-size:.6rem; font-weight:700; letter-spacing:.04em; text-transform:uppercase; color:#475569; background:#F1F5F9; border-radius:6px; padding:.1rem .4rem; }
.org-plier { border:0; background:none; color:#94A3B8; width:24px; flex-shrink:0; }
.org-plier[aria-expanded="false"] i { transform:rotate(-90deg); }
.org-noeud.cache { display:none; }
.org-source { font-size:.78rem; background:#F0FDFA; border:1px solid #CCFBF1; color:#115E59; border-radius:10px; padding:.5rem .8rem; }
</style>
@endpush

@section('content')
@php
    $couleurs = ['#0F766E', '#0D9488', '#0891B2', '#4F46E5', '#7C3AED', '#DB2777'];
    $peutGerer = auth()->user()->can('update:organisation') || auth()->user()->can('create:organisation');
@endphp
<div class="page-intranet" style="--accent: #0D9488;">

    <div class="page-header-intranet d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
        <div>
            <h1 class="page-title">
                <span class="page-title-icon" style="background: linear-gradient(135deg,#0D9488,#0F766E);"><i class="fas fa-sitemap"></i></span>
                Annuaire — Entités
            </h1>
            <p class="page-subtitle">{{ $entites->count() }} entité(s) · {{ $entites->sum('membres_count') }} rattachement(s) @if($sansEntite) · {{ $sansEntite }} collaborateur(s) sans entité @endif</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('intranet.annuaire.collaborateurs.index') }}" class="btn btn-light"><i class="fas fa-users me-1"></i> Collaborateurs</a>
            <a href="{{ route('intranet.annuaire.equipes.index') }}" class="btn btn-light"><i class="fas fa-people-group me-1"></i> Équipes</a>
            @if($peutGerer)
                <a href="{{ route('systeme.organisations.index') }}" class="btn btn-intranet" style="background:linear-gradient(135deg,#0D9488,#0F766E);"><i class="fas fa-pen-to-square me-1"></i> Gérer la structure</a>
            @endif
        </div>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
        <div class="input-group" style="max-width:360px;">
            <span class="input-group-text bg-white"><i class="fas fa-magnifying-glass text-muted"></i></span>
            <input type="search" id="orgFiltre" class="form-control" placeholder="Rechercher une entité…" aria-label="Rechercher une entité">
        </div>
        <div class="org-source"><i class="fas fa-circle-info me-1"></i>Structure issue de <strong>Système → Organisations</strong>@if(!$peutGerer) ; pour la modifier, adressez-vous à un administrateur @endif</div>
    </div>

    @if($entites->isNotEmpty())
        <ul class="org-arbre" id="orgArbre">
            @foreach($parEnfant[0] ?? [] as $e)
                @include('intranet.annuaire.services._noeud', ['e' => $e, 'niveau' => 0])
            @endforeach
        </ul>
        <p id="orgAucun" class="text-muted small mt-3" hidden>Aucune entité ne correspond à cette recherche.</p>
    @else
        <div class="empty-state">
            <div class="empty-state-icon" style="background:#F0FDFA;"><i class="fas fa-sitemap" style="color:#0D9488;"></i></div>
            <h3>Aucune entité définie</h3>
            <p class="text-muted">La structure de l'organisation se crée dans Système → Organisations.</p>
            @if($peutGerer)
                <a href="{{ route('systeme.organisations.create') }}" class="btn btn-intranet" style="background:linear-gradient(135deg,#0D9488,#0F766E);"><i class="fas fa-plus me-2"></i> Créer la première entité</a>
            @endif
        </div>
    @endif
</div>

@push('scripts')
<script>
(function () {
    // Replier / déplier une branche
    document.querySelectorAll('.org-plier').forEach(b => b.addEventListener('click', function () {
        const ouvert = b.getAttribute('aria-expanded') !== 'false';
        b.setAttribute('aria-expanded', ouvert ? 'false' : 'true');
        const ul = b.closest('.org-noeud').querySelector(':scope > ul'); if (ul) ul.hidden = ouvert;
    }));
    // Recherche : garde les entités qui correspondent et leurs parents
    const champ = document.getElementById('orgFiltre'); if (!champ) return;
    const norm = t => t.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
    champ.addEventListener('input', function () {
        const q = norm(champ.value.trim()); let n = 0;
        document.querySelectorAll('.org-noeud').forEach(li => li.classList.toggle('cache', !!q));
        document.querySelectorAll('.org-noeud').forEach(function (li) {
            if (q && !norm(li.dataset.texte).includes(q)) return;
            n++;
            for (let p = li; p && p.classList.contains('org-noeud'); p = p.parentElement.closest('.org-noeud')) {
                p.classList.remove('cache'); const ul = p.querySelector(':scope > ul'); if (ul && q) ul.hidden = false;
            }
        });
        document.getElementById('orgAucun').hidden = !q || n > 0;
    });
})();
</script>
@endpush
@endsection
