@extends('layouts.app')
@section('title', 'Palmarès du challenge')
@section('breadcrumb')
<ol class="breadcrumb mb-0"><li class="breadcrumb-item"><a href="{{ route('challenge.index') }}">Les plus actifs</a></li><li class="breadcrumb-item"><a href="{{ route('challenge.gestion.index') }}">Pilotage</a></li><li class="breadcrumb-item active">Palmarès</li></ol>
@endsection

@php
    use App\Services\Challenge\Palmares as SP;
    use App\Models\Challenge\Contestation;
    $nomU = fn($id) => $id && isset($users[$id]) ? trim($users[$id]->prenoms.' '.$users[$id]->name) : null;
@endphp

@section('content')
@include('challenge._nav')
@include('challenge.gestion._nav')

<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <form method="GET"><select name="mois" class="form-select form-select-sm" data-natif onchange="this.form.submit()" aria-label="Mois">
        @foreach($periodes as $pe)<option value="{{ $pe }}" @selected($pe === $periode)>{{ SP::nomMois($pe) }}</option>@endforeach
    </select></form>
    @if($p)
        <span class="badge {{ $p->statut === 'definitif' ? 'bg-success' : 'bg-warning text-dark' }}">{{ $p->statut === 'definitif' ? 'Définitif' : 'Provisoire' }}</span>
        @if($p->statut === 'provisoire')<span class="small text-muted">Contestations jusqu'au {{ $p->contestation_jusqu_au?->translatedFormat('l j F à H\hi') }}</span>@endif
        @if($p->statut === 'definitif')<span class="small text-muted">Validé le {{ $p->valide_le?->translatedFormat('j F') }}</span>@endif
    @else
        <span class="badge bg-light text-muted">Aperçu (non publié)</span>
    @endif
    <div class="ms-auto d-flex gap-2">
        @if(!$p || $p->statut === 'provisoire')
            <form method="POST" action="{{ route('challenge.gestion.palmares.publier') }}" onsubmit="return {{ $termine ? 'true' : "confirm('Le mois n\\'est pas terminé : publier quand même un palmarès provisoire ?')" }}">@csrf <input type="hidden" name="periode" value="{{ $periode }}">
                <button class="btn btn-sm btn-primary"><i class="fas fa-bullhorn me-1"></i>{{ $p ? 'Recalculer' : 'Publier le palmarès provisoire' }}</button></form>
        @endif
        @if($p && $p->statut === 'provisoire')
            <form method="POST" action="{{ route('challenge.gestion.palmares.valider', $p) }}" onsubmit="return confirm('Valider définitivement ? Les lauréats seront prévenus et les dotations enregistrées.')">@csrf
                <button class="btn btn-sm btn-success" @disabled($p->contestable() || $p->contestations->where('statut', 'ouverte')->isNotEmpty())><i class="fas fa-stamp me-1"></i>Valider définitivement</button></form>
        @endif
        <a href="{{ route('challenge.gestion.export', ['mois' => $periode]) }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-file-csv me-1"></i>Export</a>
    </div>
</div>

<div class="row g-3">
    <div class="col-12 col-xl-7">
        <div class="card data-card">
            <div class="card-header"><h5 class="mb-0"><i class="fas fa-gift me-2" style="color:#D97706;"></i>Prix de {{ SP::nomMois($periode) }}</h5></div>
            <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                <thead><tr class="small text-muted"><th class="ps-3">Prix</th><th>Lauréat</th><th class="text-end">Score</th><th class="text-end pe-3">Montant</th></tr></thead>
                <tbody>
                @foreach($apercu as $l)
                    <tr><td class="ps-3">{{ $l['libelle'] }}</td>
                        <td>{!! $nomU($l['user_id']) ? e($nomU($l['user_id'])) : '<span class="text-muted">Non attribué</span>' !!}</td>
                        <td class="text-end small">@if($l['user_id']){{ $l['total'] }} pts @if($l['classement'] === 'progression' && $l['progression'] !== null)<span class="text-success">(+{{ round($l['progression'] * 100) }} pts de %)</span>@endif @endif</td>
                        <td class="text-end pe-3 fw-semibold text-nowrap">{{ number_format($l['montant'], 0, ',', ' ') }} F</td></tr>
                @endforeach
                <tr class="table-light"><td class="ps-3 fw-bold" colspan="3">Total attribué</td><td class="text-end pe-3 fw-bold text-nowrap">{{ number_format(collect($apercu)->whereNotNull('user_id')->sum('montant'), 0, ',', ' ') }} F</td></tr>
                </tbody>
            </table></div>
            <div class="card-footer small text-muted">Tirage au sort parmi {{ count($tirage['eligibles'] ?? []) }} agent(s) éligible(s) ({{ $c->regle('tirage_points_internes') }} pts internes sur {{ $c->regle('tirage_semaines') }} semaines), hors lauréats des autres prix. Le tirage est conservé lors d'un recalcul.</div>
        </div>
    </div>
    <div class="col-12 col-xl-5">
        <div class="card data-card">
            <div class="card-header"><h5 class="mb-0"><i class="fas fa-scale-balanced me-2 text-muted"></i>Contestations</h5></div>
            <div class="list-group list-group-flush">
                @forelse($p?->contestations ?? [] as $ct)
                    @php [$lib, $coul] = Contestation::STATUTS[$ct->statut]; @endphp
                    <div class="list-group-item">
                        <div class="d-flex justify-content-between"><b>{{ trim(($ct->user->prenoms ?? '').' '.($ct->user->name ?? '')) }}</b><span class="small fw-semibold" style="color:{{ $coul }};">{{ $lib }}</span></div>
                        <div class="small my-1">{{ $ct->message }}</div>
                        @if($ct->statut === 'ouverte')
                            <form method="POST" action="{{ route('challenge.gestion.contestations.traiter', $ct) }}">@csrf
                                <textarea name="reponse" class="form-control form-control-sm mb-1" rows="2" required maxlength="2000" placeholder="Réponse à l'agent"></textarea>
                                <div class="d-flex gap-1"><button name="decision" value="acceptee" class="btn btn-sm btn-outline-success">Accepter</button><button name="decision" value="rejetee" class="btn btn-sm btn-outline-danger">Rejeter</button>
                                    <a href="{{ route('challenge.gestion.corrections') }}" class="btn btn-sm btn-link">Corriger des points</a></div>
                            </form>
                        @elseif($ct->reponse)<div class="small text-muted">Réponse : {{ $ct->reponse }}</div>@endif
                    </div>
                @empty
                    <div class="list-group-item small text-muted">Aucune contestation.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
