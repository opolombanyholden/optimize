@extends('layouts.app')

@section('title', 'Newsletters')

@section('breadcrumb')
<ol class="breadcrumb mb-0">
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Intranet</a></li>
    <li class="breadcrumb-item active">Newsletters</li>
</ol>
@endsection

@push('styles')
<style>
.nl-une { border:1px solid #E2E8F0; border-radius:14px; background:#fff; overflow:hidden; height:100%; display:flex; flex-direction:column; text-decoration:none; color:inherit; transition:box-shadow .15s, transform .15s; }
.nl-une:hover { box-shadow:0 12px 28px -18px rgba(15,23,42,.45); transform:translateY(-2px); color:inherit; }
.nl-une:focus-visible { outline:3px solid color-mix(in srgb, {{ config('branding.color') }} 45%, transparent); outline-offset:2px; }
.nl-une-tete { background:{{ config('branding.color') }}; color:#fff; padding:1rem 1.1rem; }
.nl-une-tete .num { font-size:.7rem; letter-spacing:.12em; text-transform:uppercase; opacity:.85; }
.nl-une-tete h3 { font-size:1.05rem; font-weight:700; margin:.35rem 0 0; line-height:1.3; }
.nl-une-corps { padding:.9rem 1.1rem; font-size:.84rem; color:#475569; flex-grow:1; }
.nl-une-pied { padding:.6rem 1.1rem; border-top:1px solid #F1F5F9; font-size:.75rem; color:#64748B; display:flex; justify-content:space-between; }
.nl-brouillon { display:flex; align-items:center; gap:.75rem; padding:.6rem .8rem; border:1px dashed #CBD5E1; border-radius:10px; background:#fff; margin-bottom:.5rem; }
</style>
@endpush

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h4 mb-1"><i class="fas fa-envelope-open-text me-2 text-primary"></i>Newsletters</h1>
        <p class="text-muted mb-0" style="font-size:.85rem;">Les lettres d'information de {{ config('branding.name') }} : toutes les éditions publiées.</p>
    </div>
    @if($peutCreer)
        <a href="{{ route('intranet.newsletters.create') }}" class="btn btn-primary"><i class="fas fa-plus me-1"></i>Nouvelle newsletter</a>
    @endif
</div>

@if($brouillons->isNotEmpty())
    <h2 class="h6 text-uppercase text-muted mb-2" style="letter-spacing:.05em;">Brouillons</h2>
    <div class="mb-4">
        @foreach($brouillons as $n)
            <div class="nl-brouillon">
                <i class="fas fa-pen-ruler text-muted"></i>
                <div class="flex-grow-1" style="min-width:0;">
                    <div class="fw-semibold text-truncate">{{ $n->titre }}</div>
                    <div class="text-muted" style="font-size:.75rem;">{{ count($n->blocs ?? []) }} bloc(s) · modifié {{ $n->updated_at->diffForHumans() }} · {{ trim($n->auteur?->prenoms.' '.$n->auteur?->name) }}</div>
                </div>
                <a href="{{ route('intranet.newsletters.edit', $n) }}" class="btn btn-sm btn-outline-primary">Reprendre</a>
            </div>
        @endforeach
    </div>
@endif

<h2 class="h6 text-uppercase text-muted mb-2" style="letter-spacing:.05em;">Éditions publiées</h2>
@include('_partials.filtres', ['liste' => 'newsletter'])
<div class="row g-3">
    @forelse($publiees as $n)
        <div class="col-sm-6 col-xl-4">
            <a href="{{ route('intranet.newsletters.show', $n) }}" class="nl-une">
                <div class="nl-une-tete">
                    <div class="num">N° {{ $n->numero }} · {{ ($n->envoyee_le ?? $n->publiee_le)?->translatedFormat('j F Y') }}</div>
                    <h3>{{ $n->titre }}</h3>
                </div>
                <div class="nl-une-corps">{{ $n->chapo ?: count($n->blocs ?? []).' rubrique(s)' }}</div>
                <div class="nl-une-pied">
                    <span>{{ trim($n->auteur?->prenoms.' '.$n->auteur?->name) }}</span>
                    <span>
                        @if($n->statut === 'envoyee')
                            <i class="fas fa-paper-plane me-1"></i>{{ $n->nb_destinataires }} destinataire(s)
                        @else
                            <i class="fas fa-globe me-1"></i>Intranet
                        @endif
                    </span>
                </div>
            </a>
        </div>
    @empty
        <div class="col-12"><div class="text-center text-muted py-5 border rounded-3 bg-white">
            Aucune newsletter publiée pour le moment.
            @if($peutCreer)<div class="mt-2"><a href="{{ route('intranet.newsletters.create') }}">Composer la première newsletter</a></div>@endif
        </div></div>
    @endforelse
</div>
<div class="mt-3">{{ $publiees->links() }}</div>
@endsection
