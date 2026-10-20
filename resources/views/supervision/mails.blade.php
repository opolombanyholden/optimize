@extends('layouts.app')

@section('title', 'Mails de '.\App\Http\Controllers\FiltreCollaborateurController::nom($cible))

@section('content')
@include('supervision._entete', ['titre' => 'Mails'])

@if($comptes->isEmpty())
    <div class="sv-carte"><div class="sv-vide"><i class="fas fa-envelope fa-2x mb-2 d-block"></i>Ce collaborateur n'a configuré aucun compte mail.</div></div>
@else
    <form method="GET" class="sv-filtres">
        @if($comptes->count() > 1)
            <select name="compte" class="form-select form-select-sm" data-natif onchange="this.form.submit()">
                @foreach($comptes as $c)<option value="{{ $c->id }}" @selected($c->id === $compte->id)>{{ $c->email }}</option>@endforeach
            </select>
        @else
            <input type="hidden" name="compte" value="{{ $compte->id }}"><span class="sv-compte"><i class="fas fa-at me-1"></i>{{ $compte->email }}</span>
        @endif
        @if($dossiers)
            <select name="dossier" class="form-select form-select-sm" onchange="this.form.submit()">
                @foreach($dossiers as $d)<option value="{{ $d['nom'] }}" @selected($d['nom'] === $dossier)>{{ $d['libelle'] }}</option>@endforeach
            </select>
        @endif
        <input type="search" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Rechercher dans ce dossier">
        <button class="btn btn-sm btn-outline-secondary"><i class="fas fa-magnifying-glass"></i></button>
    </form>

    @if($erreur)<div class="alert alert-warning py-2">{{ $erreur }}</div>@endif

    <div class="sv-carte">
        @forelse($liste['messages'] as $m)
            <a href="{{ route('supervision.mail', [$cible->id, $compte->id, $m['uid'], 'dossier' => $dossier]) }}" class="sv-mail {{ $m['vu'] ? '' : 'non-lu' }}">
                <span class="sv-de">{{ $m['de']['nom'] ?: $m['de']['email'] }}</span>
                <span class="sv-sujet">{{ $m['sujet'] }}@if($m['pieces'])<i class="fas fa-paperclip ms-1"></i>@endif</span>
                <span class="sv-quand">{{ $m['date']?->format('d/m/Y H:i') }}</span>
            </a>
        @empty
            <div class="sv-vide">Aucun mail dans ce dossier.</div>
        @endforelse
    </div>

    @if($pages > 1)
        <nav class="d-flex justify-content-between align-items-center mt-2 small text-muted">
            <span>Page {{ $page }} / {{ $pages }} · {{ $liste['total'] }} mail(s)</span>
            <span class="d-flex gap-1">
                @if($page > 1)<a class="btn btn-sm btn-outline-secondary" href="{{ request()->fullUrlWithQuery(['page' => $page - 1]) }}">Précédents</a>@endif
                @if($page < $pages)<a class="btn btn-sm btn-outline-secondary" href="{{ request()->fullUrlWithQuery(['page' => $page + 1]) }}">Suivants</a>@endif
            </span>
        </nav>
    @endif
@endif
@endsection

@push('styles')
<style>
.sv-filtres { display:flex; flex-wrap:wrap; gap:.4rem; align-items:center; margin-bottom:.75rem; }
.sv-filtres .form-select, .sv-filtres .form-control { width:auto; min-width:180px; }
.sv-compte { font-weight:600; color:#334155; font-size:.88rem; margin-right:.5rem; }
.sv-mail { display:grid; grid-template-columns:200px minmax(0, 1fr) 120px; gap:.75rem; padding:.6rem 1rem; border-bottom:1px solid #F1F5F9; color:#334155; text-decoration:none; font-size:.86rem; }
.sv-mail:hover { background:#F8FAFC; }
.sv-mail.non-lu { font-weight:700; color:#0F172A; }
.sv-de, .sv-sujet { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.sv-quand { text-align:right; color:#94A3B8; font-size:.78rem; font-variant-numeric:tabular-nums; }
@media (max-width: 767.98px) { .sv-mail { grid-template-columns:1fr auto; } .sv-sujet { grid-column:1 / -1; grid-row:2; } }
</style>
@endpush
