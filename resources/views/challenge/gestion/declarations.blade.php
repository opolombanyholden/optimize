@extends('layouts.app')
@section('title', 'Déclarations ambassadeur')
@section('breadcrumb')
<ol class="breadcrumb mb-0"><li class="breadcrumb-item"><a href="{{ route('challenge.index') }}">Les plus actifs</a></li><li class="breadcrumb-item"><a href="{{ route('challenge.gestion.index') }}">Pilotage</a></li><li class="breadcrumb-item active">Déclarations</li></ol>
@endsection
@php use App\Models\Challenge\Declaration; @endphp

@section('content')
@include('challenge._nav')
@include('challenge.gestion._nav')

<ul class="nav nav-pills small gap-1 mb-3">
    @foreach(Declaration::STATUTS as $k => [$lib, $coul])
        <li class="nav-item"><a class="nav-link py-1 {{ $statut === $k ? 'active' : '' }}" href="{{ route('challenge.gestion.declarations', ['statut' => $k]) }}">{{ $lib }} <span class="badge bg-light text-dark">{{ $compteurs[$k] ?? 0 }}</span></a></li>
    @endforeach
</ul>

<div class="card data-card">
    <div class="list-group list-group-flush">
        @forelse($declarations as $d)
            <div class="list-group-item">
                <div class="d-flex flex-wrap gap-3 align-items-start">
                    <div class="flex-grow-1 min-w-0" style="min-width:260px;">
                        <div class="fw-semibold">{{ trim(($d->user->prenoms ?? '').' '.($d->user->name ?? '')) }} · <span style="color:#BE185D;">{{ $c->action($d->action)['libelle'] ?? $d->action }}</span> <span class="text-muted small">({{ $c->action($d->action)['points'] ?? 0 }} pts)</span></div>
                        <div class="small text-muted">Le {{ $d->fait_le->translatedFormat('j F') }}@if($d->reseau) · {{ Declaration::RESEAUX[$d->reseau] ?? $d->reseau }}@endif @if($d->mission) · campagne « {{ $d->mission->titre }} »@endif</div>
                        @if($d->lien)<div class="small text-truncate"><a href="{{ $d->lien }}" target="_blank" rel="noopener noreferrer"><i class="fas fa-arrow-up-right-from-square me-1"></i>{{ $d->lien }}</a></div>@endif
                        @if($d->texte)<div class="small mt-1 p-2 rounded" style="background:#F8FAFC;">{{ $d->texte }}</div>@endif
                        @if($d->preuve_path)<a class="small" href="{{ route('challenge.declarations.preuve', $d) }}" target="_blank"><i class="fas fa-image me-1"></i>Voir la capture</a>@endif
                        @if($d->statut !== 'en_attente')<div class="small text-muted mt-1">{{ Declaration::STATUTS[$d->statut][0] }} par {{ trim(($d->traitePar->prenoms ?? '').' '.($d->traitePar->name ?? '')) }} le {{ $d->traite_le?->translatedFormat('j M à H\hi') }}@if($d->motif) — {{ $d->motif }}@endif</div>@endif
                    </div>
                    @if($d->statut === 'en_attente')
                        <div class="d-flex flex-column gap-1" style="min-width:240px;">
                            @if($d->user_id !== auth()->id())
                                <form method="POST" action="{{ route('challenge.gestion.declarations.valider', $d) }}">@csrf<button class="btn btn-sm btn-success w-100"><i class="fas fa-check me-1"></i>Valider</button></form>
                            @else<span class="small text-muted">Votre déclaration : un autre membre de la commission la vérifie.</span>@endif
                            <form method="POST" action="{{ route('challenge.gestion.declarations.refuser', $d) }}" class="d-flex gap-1">@csrf
                                <input name="motif" class="form-control form-control-sm" placeholder="Motif du refus" required maxlength="500">
                                <button class="btn btn-sm btn-outline-danger">Refuser</button></form>
                        </div>
                    @elseif($d->statut === 'validee')
                        <form method="POST" action="{{ route('challenge.gestion.declarations.refuser', $d) }}" class="d-flex gap-1">@csrf
                            <input name="motif" class="form-control form-control-sm" placeholder="Motif (retire les points)" required maxlength="500">
                            <button class="btn btn-sm btn-outline-danger">Annuler</button></form>
                    @endif
                </div>
            </div>
        @empty
            <div class="list-group-item text-muted small">Aucune déclaration dans cet état.</div>
        @endforelse
    </div>
    @if($declarations->hasPages())<div class="card-footer">{{ $declarations->links() }}</div>@endif
</div>
<p class="small text-muted mt-2">Vérifiez que la publication relaie un contenu officiel de l'Agence, que la contribution est authentique et conforme aux règles des plateformes. Aucun mot de passe n'est jamais demandé aux agents.</p>
@endsection
