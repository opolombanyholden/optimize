@extends('layouts.app')
@section('title', 'Les plus actifs')

@section('breadcrumb')
<ol class="breadcrumb mb-0"><li class="breadcrumb-item">Réseau social</li><li class="breadcrumb-item active">Les plus actifs</li></ol>
@endsection

@php
    use App\Services\Challenge\Palmares as SP;
    $nomU = fn($u) => trim(($u->prenoms ?? '').' '.($u->name ?? '')) ?: 'Utilisateur';
    $fin = $periode === \App\Models\Challenge\Challenge::periodeDe(today()) ? 'en cours' : '';
    $parcoursLib = ['interne' => \App\Models\Challenge\Challenge::libelleParcours('interne'), 'externe' => \App\Models\Challenge\Challenge::libelleParcours('externe')];
@endphp

@section('content')
@include('challenge._nav')

<div class="ch-hero mb-3">
    <div class="d-flex flex-wrap justify-content-between gap-3">
        <div>
            <div class="small fw-semibold text-uppercase" style="letter-spacing:.08em;opacity:.85;">Les plus actifs</div>
            <h1>{{ $c->nom }}</h1>
            @if($c->signature)<p class="sig">« {{ $c->signature }} »</p>@endif
        </div>
        <div class="text-end">
            <div style="font-size:1.9rem;font-weight:800;line-height:1;">{{ number_format($c->cagnotte, 0, ',', ' ') }} <small style="font-size:.9rem;">FCFA</small></div>
            <div class="small" style="opacity:.85;">de récompenses chaque mois</div>
        </div>
    </div>
    <div class="ch-chips">
        <span class="ch-chip"><i class="far fa-calendar me-1"></i>Du {{ $c->debut->translatedFormat('j F') }} au {{ $c->fin->translatedFormat('j F Y') }}</span>
        <span class="ch-chip"><i class="fas fa-users me-1"></i>{{ $participants }} participant{{ $participants > 1 ? 's' : '' }}</span>
        <span class="ch-chip"><i class="fas fa-bullseye me-1"></i>{{ $c->plafond('interne') + $c->plafond('externe') }} pts max. par semaine ({{ $c->plafond('interne') }} interne + {{ $c->plafond('externe') }} ambassadeur)</span>
        <span class="ch-chip"><i class="fas fa-calendar-week me-1"></i>Semaine du {{ $lundi->translatedFormat('j F') }}</span>
    </div>
</div>

<div class="row g-3">
    <div class="col-12 col-xl-8">
        {{-- Mois et classements --}}
        <div class="card data-card mb-3">
            <div class="card-header d-flex flex-wrap align-items-center gap-2">
                <h5 class="mb-0 me-auto"><i class="fas fa-ranking-star me-2 text-muted"></i>{{ \App\Http\Controllers\Challenge\ChallengeController::VUES[$vue] }}
                    @if($vue !== 'semaine')<small class="text-muted fw-normal">· {{ SP::nomMois($periode) }}</small>@endif</h5>
                <form method="GET" class="d-flex gap-2">
                    <input type="hidden" name="vue" value="{{ $vue }}">
                    <select name="mois" class="form-select form-select-sm" data-natif onchange="this.form.submit()" aria-label="Mois">
                        @foreach($periodes as $p)<option value="{{ $p }}" @selected($p === $periode)>{{ SP::nomMois($p) }}</option>@endforeach
                    </select>
                </form>
            </div>
            <div class="px-3 pt-3">
                <ul class="nav nav-pills gap-1 small">
                    @foreach(\App\Http\Controllers\Challenge\ChallengeController::VUES as $v => $lib)
                        <li class="nav-item"><a class="nav-link py-1 px-2 {{ $vue === $v ? 'active' : '' }}" href="{{ route('challenge.index', ['vue' => $v, 'mois' => $periode]) }}">{{ $lib }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div class="card-body">
                @if($vue === 'services')
                    <p class="small text-muted">Moyenne des scores rapportée à l'effectif de chaque entité (comptes actifs rattachés), pour ne pas avantager les grandes équipes.</p>
                    <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                        <thead><tr class="small text-muted"><th>#</th><th>Entité</th><th class="text-end">Effectif</th><th class="text-end">Participation</th><th class="text-end">Moyenne</th></tr></thead>
                        <tbody>
                        @forelse($services as $e)
                            <tr><td class="fw-bold text-muted">{{ $e['rang'] }}</td><td class="fw-semibold">{{ $e['nom'] }}</td><td class="text-end">{{ $e['effectif'] }}</td>
                                <td class="text-end" style="min-width:140px;"><div class="d-flex align-items-center gap-2 justify-content-end"><div class="ch-jauge flex-grow-1" style="max-width:80px;"><i style="width:{{ $e['taux_participation'] }}%"></i></div>{{ $e['taux_participation'] }} %</div></td>
                                <td class="text-end ch-pts">{{ $e['moyenne'] }}</td></tr>
                        @empty
                            <tr><td colspan="5" class="text-muted">Aucune entité avec des agents rattachés.</td></tr>
                        @endforelse
                        </tbody>
                    </table></div>
                @elseif($liste->isEmpty())
                    <div class="text-center text-muted py-4"><i class="fas fa-flag-checkered fa-2x mb-2 d-block" style="color:#C7D2FE;"></i>Le classement est à prendre : chaque connexion active, chaque contribution et chaque mission rapporte des points.</div>
                @else
                    {{-- Podium --}}
                    @php $podium = collect([1, 0, 2])->map(fn($i) => $liste->get($i))->filter(); @endphp
                    <div class="pd-podium mb-3" style="max-width:520px;margin:0 auto;">
                        @foreach($podium as $l)
                            @php $u = $users[$l['user_id']] ?? null; $r = $l[$rang]; @endphp
                            <div class="pd-marche pd-m{{ min(max($r, 1), 3) }}">
                                @if($r === 1)<span class="pd-couronne"><i class="fas fa-crown"></i></span>@endif
                                @include('social._avatar-actif', ['u' => $u, 't' => $r === 1 ? 60 : 50])
                                <span class="pd-nom">{{ $nomU($u) }}</span>
                                <span class="pd-pts">{{ $l[$champ] }} pts</span>
                                <span class="pd-socle">{{ $r }}</span>
                            </div>
                        @endforeach
                    </div>
                    <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                        <thead><tr class="small text-muted"><th style="width:44px;">#</th><th>Agent</th><th class="text-end">Interne</th><th class="text-end">Ambassadeur</th><th class="text-end">Total</th>@if($vue !== 'semaine')<th class="text-end d-none d-md-table-cell">Progression</th>@endif</tr></thead>
                        <tbody>
                        @foreach($top as $l)
                            @php $u = $users[$l['user_id']] ?? null; $moiLigne = $l['user_id'] === auth()->id(); @endphp
                            <tr @class(['table-active' => $moiLigne])>
                                <td class="fw-bold text-muted">{{ $l[$rang] }}</td>
                                <td><div class="d-flex align-items-center gap-2">@include('social._avatar-actif', ['u' => $u, 't' => 28])<div class="min-w-0"><div class="fw-semibold text-truncate">{{ $nomU($u) }} @if($moiLigne)<span class="badge bg-primary-subtle text-primary">vous</span>@endif</div>@if($u?->poste)<div class="small text-muted text-truncate">{{ $u->poste }}</div>@endif</div></div></td>
                                <td class="text-end">{{ $l['interne'] }}</td>
                                <td class="text-end">{!! $l['ambassadeur'] ? $l['externe'] : '<span class="text-muted">—</span>' !!}</td>
                                <td class="text-end ch-pts">{{ $vue === 'actif' ? $l['interne'] : ($vue === 'ambassadeur' ? $l['externe'] : $l['total']) }}</td>
                                @if($vue !== 'semaine')<td class="text-end d-none d-md-table-cell small">@if($l['progression'] !== null)<span style="color:{{ $l['progression'] >= 0 ? '#059669' : '#DC2626' }};">{{ $l['progression'] >= 0 ? '+' : '' }}{{ round($l['progression'] * 100) }} pts de %</span>@else<span class="text-muted">—</span>@endif</td>@endif
                            </tr>
                        @endforeach
                        </tbody>
                    </table></div>
                    @if($moi && !$top->contains('user_id', auth()->id()))
                        <div class="mt-2 small p-2 rounded" style="background:#F5F3FF;color:#4C1D95;">Vous êtes <b>{{ $moi[$rang] }}<sup>e</sup></b> avec <b>{{ $moi[$champ] }} points</b>.</div>
                    @endif
                @endif
            </div>
        </div>

        {{-- Palmarès du mois --}}
        @if($palmares)
        <div class="card data-card mb-3">
            <div class="card-header d-flex align-items-center gap-2"><h5 class="mb-0 me-auto"><i class="fas fa-gift me-2" style="color:#D97706;"></i>Palmarès de {{ SP::nomMois($palmares->periode) }}</h5>
                <span class="badge {{ $palmares->statut === 'definitif' ? 'bg-success' : 'bg-warning text-dark' }}">{{ $palmares->statut === 'definitif' ? 'Définitif' : 'Provisoire' }}</span></div>
            <div class="card-body">
                <div class="row g-2">
                    @foreach($palmares->lignes as $l)
                        @php $u = $l['user_id'] ? ($laureats[$l['user_id']] ?? null) : null; @endphp
                        <div class="col-md-6"><div class="d-flex align-items-center gap-2 p-2 rounded border">
                            @if($u)@include('social._avatar-actif', ['u' => $u, 't' => 34])@else<span class="cl-av" style="width:34px;height:34px;background:#E2E8F0;color:#94A3B8;">?</span>@endif
                            <div class="min-w-0 flex-grow-1"><div class="small text-muted">{{ $l['libelle'] }}</div><div class="fw-semibold text-truncate">{{ $u ? $nomU($u) : 'Non attribué' }}</div></div>
                            <div class="fw-bold text-nowrap" style="color:#B45309;">{{ number_format($l['montant'], 0, ',', ' ') }} F</div>
                        </div></div>
                    @endforeach
                </div>
                @if($palmares->statut === 'provisoire')
                    <div class="mt-3 small text-muted">Palmarès provisoire, contestable jusqu'au <b>{{ $palmares->contestation_jusqu_au?->translatedFormat('l j F à H\hi') }}</b>. La commission de validation examine les contestations avant de le rendre définitif.</div>
                    @if($maContestation)
                        @php [$libCt, $coulCt] = \App\Models\Challenge\Contestation::STATUTS[$maContestation->statut]; @endphp
                        <div class="mt-2 p-2 rounded small" style="background:#F8FAFC;">Votre contestation : <b style="color:{{ $coulCt }};">{{ $libCt }}</b>@if($maContestation->reponse) — {{ $maContestation->reponse }}@endif</div>
                    @endif
                    @if($palmares->contestable() && (!$maContestation || $maContestation->statut !== 'ouverte'))
                        <form method="POST" action="{{ route('challenge.contestations.store', $palmares) }}" class="mt-2">@csrf
                            <details><summary class="small fw-semibold" style="cursor:pointer;color:#4F46E5;">Contester mon score ou le palmarès</summary>
                                <textarea name="message" class="form-control form-control-sm mt-2 @error('message') is-invalid @enderror" rows="3" maxlength="2000" required placeholder="Ce qui vous paraît inexact (action non comptée, erreur de calcul…)">{{ old('message') }}</textarea>
                                @error('message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <button class="btn btn-sm btn-outline-primary mt-2">Envoyer à la commission</button>
                            </details>
                        </form>
                    @endif
                @endif
            </div>
        </div>
        @endif
    </div>

    <div class="col-12 col-xl-4">
        {{-- Ma position --}}
        <div class="card data-card mb-3"><div class="card-body">
            <div class="d-flex align-items-center gap-3">
                @include('social._avatar-actif', ['u' => auth()->user(), 't' => 46])
                <div class="flex-grow-1"><div class="small text-muted">Mon score · {{ $vue === 'semaine' ? 'cette semaine' : SP::nomMois($periode) }}</div>
                    <div class="fs-4 fw-bold ch-pts">{{ $moi['total'] ?? 0 }} <small class="fs-6 text-muted fw-normal">pts</small></div></div>
                <div class="text-end small"><div class="text-muted">Rang</div><div class="fw-bold fs-5">{{ $moi['rang'] ?? '—' }}</div></div>
            </div>
            <a href="{{ route('challenge.moi') }}" class="btn btn-sm btn-primary w-100 mt-3"><i class="fas fa-user-astronaut me-1"></i>Mon challenge : détail et missions</a>
        </div></div>

        {{-- Missions --}}
        <div class="card data-card mb-3">
            <div class="card-header"><h5 class="mb-0"><i class="fas fa-flag-checkered me-2 text-muted"></i>Missions en cours</h5></div>
            <div class="card-body d-grid gap-2">
                @forelse($missions as $m)
                    <div class="ch-mission">
                        <span class="ic" style="background:{{ $m->parcours === 'externe' ? 'linear-gradient(135deg,#DB2777,#F59E0B)' : 'linear-gradient(135deg,#4F46E5,#7C3AED)' }};"><i class="fas {{ $m->parcours === 'externe' ? 'fa-bullhorn' : 'fa-compass' }}"></i></span>
                        <div class="min-w-0"><div class="fw-semibold">{{ $m->titre }}</div>
                            <div class="small text-muted"><span class="ch-badge-parcours {{ $m->parcours === 'externe' ? 'ch-ext' : 'ch-int' }}">{{ $parcoursLib[$m->parcours] }}</span> · jusqu'au {{ $m->fin->translatedFormat('j F') }}</div>
                            @if($m->lien)<a href="{{ $m->lien }}" class="small" @if(str_starts_with($m->lien, 'http')) target="_blank" rel="noopener" @endif>Y aller <i class="fas fa-arrow-right"></i></a>@endif
                        </div>
                    </div>
                @empty
                    <p class="text-muted small mb-0">Pas de mission en cours. Les missions sont publiées chaque lundi.</p>
                @endforelse
            </div>
        </div>

        <div class="card data-card"><div class="card-body small">
            <div class="fw-semibold mb-1"><i class="fas fa-calendar-check me-1 text-muted"></i>Rythme du challenge</div>
            <ul class="mb-2 ps-3 text-muted"><li>Lundi : publication des missions</li><li>Mercredi : point d'étape</li><li>Vendredi : classement et mise à l'honneur</li><li>Fin de mois : palmarès provisoire, contestation sous {{ $c->regle('contestation_jours_ouvres') }} jours ouvrés</li></ul>
            <a href="{{ route('challenge.reglement') }}">Lire le règlement et le barème <i class="fas fa-arrow-right"></i></a>
        </div></div>
    </div>
</div>

@include('social._podium-styles')
@endsection
