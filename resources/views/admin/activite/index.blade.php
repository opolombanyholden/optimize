@extends('layouts.app')
@section('title', 'Activité des utilisateurs')

@section('breadcrumb')
<ol class="breadcrumb mb-0"><li class="breadcrumb-item">Administration</li><li class="breadcrumb-item active">Activité des utilisateurs</li></ol>
@endsection

@php
    $maxJ = max(1, $serie->max('actifs'), $serie->max('connexions'));
    $maxH = max(1, $parHeure->max() ?? 0);
    $ago = fn($d) => $d ? $d->diffForHumans() : 'jamais';
@endphp

@section('content')
<div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h4 mb-1"><i class="fas fa-chart-line me-2 text-muted"></i>Activité des utilisateurs</h1>
        <p class="text-muted mb-0" style="font-size:.85rem;">Adoption de la plateforme, connexions et implication. Le classement public est dans <a href="{{ route('social.classement') }}">Réseau social › Les plus actifs</a>.</p>
    </div>
    <div class="d-flex gap-2">
        <div class="btn-group btn-group-sm">@foreach([7, 30, 90] as $n)<a href="{{ request()->fullUrlWithQuery(['jours' => $n]) }}" class="btn {{ $jours === $n ? 'btn-primary' : 'btn-outline-secondary' }}">{{ $n }} jours</a>@endforeach</div>
        <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#gift"><i class="fas fa-gift me-1"></i>Décerner un gift</button>
    </div>
</div>

{{-- ══ Indicateurs ══ --}}
<div class="ac-kpis mb-3">
    <div class="ac-kpi"><span>Actifs aujourd'hui</span><strong>{{ $kpi['aujourdhui'] }}</strong><em>sur {{ $kpi['comptes'] }} comptes</em></div>
    <div class="ac-kpi"><span>Actifs sur 7 jours</span><strong>{{ $kpi['semaine'] }}</strong></div>
    <div class="ac-kpi accent"><span>Adoption (30 jours)</span><strong>{{ $kpi['adoption'] }} %</strong><em>{{ $kpi['mois'] }} utilisateurs actifs</em></div>
    <div class="ac-kpi"><span>Connexions ({{ $jours }} j)</span><strong>{{ number_format($kpi['connexions'], 0, ',', ' ') }}</strong></div>
    <div class="ac-kpi"><span>Temps moyen / jour actif</span><strong>{{ $kpi['minutes'] }} min</strong></div>
    <div class="ac-kpi alerte"><span>Inactifs depuis 30 j</span><strong>{{ $inactifs }}</strong><em>ou jamais connectés</em></div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-8"><div class="card data-card h-100">
        <div class="card-header d-flex align-items-center"><h6 class="mb-0">Utilisateurs actifs et connexions par jour</h6>
            <span class="ms-auto small text-muted"><span class="ac-leg actifs"></span>Utilisateurs actifs <span class="ac-leg cnx ms-2"></span>Connexions</span></div>
        <div class="card-body"><div class="ac-graphe">
            @foreach($serie as $j)
                <div class="ac-col" title="{{ \Carbon\Carbon::parse($j['jour'])->translatedFormat('D j M') }} : {{ $j['actifs'] }} actif(s), {{ $j['connexions'] }} connexion(s)">
                    <div class="ac-barres"><span class="actifs" style="height:{{ $j['actifs'] / $maxJ * 100 }}%"></span><span class="cnx" style="height:{{ $j['connexions'] / $maxJ * 100 }}%"></span></div>
                    @if($loop->first || $loop->last || \Carbon\Carbon::parse($j['jour'])->isMonday())<small>{{ \Carbon\Carbon::parse($j['jour'])->format('d/m') }}</small>@endif
                </div>
            @endforeach
        </div></div>
    </div></div>
    <div class="col-lg-4"><div class="card data-card h-100">
        <div class="card-header"><h6 class="mb-0">Heures de connexion</h6></div>
        <div class="card-body">
            <div class="ac-heures">@for($h = 6; $h <= 21; $h++)<div title="{{ $h }}h : {{ $parHeure[$h] ?? 0 }} connexion(s)"><span style="height:{{ ($parHeure[$h] ?? 0) / $maxH * 100 }}%"></span><small>{{ $h % 3 === 0 ? $h.'h' : '' }}</small></div>@endfor</div>
            <h6 class="mt-3 mb-2" style="font-size:.8rem;">Appareils</h6>
            @forelse($appareils as $a)<div class="d-flex justify-content-between small"><span>{{ $a->appareil }}</span><strong>{{ $a->n }}</strong></div>@empty<p class="small text-muted mb-0">Pas encore de données.</p>@endforelse
        </div>
    </div></div>
</div>

{{-- ══ Par utilisateur ══ --}}
<div class="card data-card mb-3">
    <div class="card-header d-flex flex-wrap align-items-center gap-2">
        <h6 class="mb-0">Par utilisateur ({{ $jours }} derniers jours)</h6>
        <form method="GET" class="ms-auto d-flex gap-2"><input type="hidden" name="jours" value="{{ $jours }}"><input type="hidden" name="tri" value="{{ $tri }}">
            <input type="search" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Nom, email…"><button class="btn btn-sm btn-outline-secondary"><i class="fas fa-search"></i></button></form>
    </div>
    <div class="table-responsive" style="max-height:560px;">
        <table class="table table-hover table-sm align-middle mb-0" style="font-size:.84rem;">
            <thead style="background:#F8FAFC;position:sticky;top:0;z-index:1;"><tr>
                @php $th = fn($cle, $lib, $cls = '') => '<th class="'.$cls.'"><a class="text-decoration-none '.($tri === $cle ? 'fw-bold' : 'text-muted').'" href="'.e(request()->fullUrlWithQuery(['tri' => $cle])).'">'.$lib.($tri === $cle ? ' ↓' : '').'</a></th>'; @endphp
                {!! $th('nom', 'Utilisateur', 'ps-3') !!}{!! $th('derniere', 'Dernière activité') !!}<th class="text-end">Connexions</th>{!! $th('jours', 'Jours actifs', 'text-end') !!}<th class="text-end">Pages</th>{!! $th('minutes', 'Minutes', 'text-end') !!}{!! $th('points', 'Points du mois', 'text-end pe-3') !!}
            </tr></thead>
            <tbody>
            @foreach($utilisateurs as $u)
                <tr class="{{ !$u->derniere || $u->derniere->lt(now()->subDays(30)) ? 'ac-inactif' : '' }}">
                    <td class="ps-3"><strong>{{ $u->prenoms }} {{ $u->name }}</strong>@if($u->poste)<div class="small text-muted">{{ $u->poste }}</div>@endif</td>
                    <td>{{ $ago($u->derniere) }}</td>
                    <td class="text-end">{{ $u->connexions }}</td>
                    <td class="text-end">{{ $u->jours }}</td>
                    <td class="text-end">{{ number_format($u->pages, 0, ',', ' ') }}</td>
                    <td class="text-end">{{ number_format($u->minutes, 0, ',', ' ') }}</td>
                    <td class="text-end pe-3"><strong>{{ $u->points }}</strong></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- ══ Gifts décernés ══ --}}
<div class="card data-card">
    <div class="card-header"><h6 class="mb-0"><i class="fas fa-gift me-2 text-muted"></i>Gifts décernés</h6></div>
    <div class="card-body">
        @forelse($gifts as $g)
            <div class="d-flex align-items-center gap-2 mb-2" style="font-size:.86rem;">
                <i class="fas {{ $g->icone }}" style="color:#DB2777;width:18px;"></i>
                <div class="flex-grow-1"><strong>{{ trim($g->prenoms.' '.$g->name) }}</strong> — {{ $g->titre }} <span class="text-muted">· {{ \App\Services\Engagement::nomMois($g->periode) }}</span>@if($g->motif)<div class="small text-muted">{{ $g->motif }}</div>@endif</div>
                <form action="{{ route('admin.activite.gifts.destroy', $g->id) }}" method="POST" onsubmit="return confirm('Retirer ce gift (et son annonce dans le fil) ?');">@csrf @method('DELETE')<button class="btn btn-sm btn-link text-danger p-0" title="Retirer"><i class="fas fa-trash"></i></button></form>
            </div>
        @empty
            <p class="text-muted mb-0">Aucun gift pour l'instant. Consultez le classement et récompensez les plus impliqués.</p>
        @endforelse
    </div>
</div>

<div class="modal fade" id="gift" tabindex="-1" aria-labelledby="giftTitre" aria-hidden="true">
    <div class="modal-dialog"><form class="modal-content" action="{{ route('admin.activite.gifts.store') }}" method="POST">@csrf
        <div class="modal-header"><h5 class="modal-title" id="giftTitre"><i class="fas fa-gift me-2"></i>Décerner un gift</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
        <div class="modal-body">
            <div class="mb-2"><label class="form-label">Lauréat <span class="text-danger">*</span></label>
                <select name="user_id" class="form-select" required><option value="">Choisir…</option>
                    @foreach($utilisateurs->sortByDesc('points') as $u)<option value="{{ $u->id }}">{{ $u->prenoms }} {{ $u->name }}{{ $u->points ? ' — '.$u->points.' pts' : '' }}</option>@endforeach</select></div>
            <div class="mb-2"><label class="form-label">Gift <span class="text-danger">*</span></label><input type="text" name="titre" class="form-control" maxlength="150" required placeholder="Bon d'achat, déjeuner offert, journée de récupération…"></div>
            <div class="mb-2"><label class="form-label">Motif</label><textarea name="motif" class="form-control" rows="2" maxlength="1000" placeholder="Premier du classement d'octobre, 12 comptes rendus rédigés…"></textarea></div>
            <div class="row g-2 mb-2">
                <div class="col-6"><label class="form-label">Symbole</label><select name="icone" class="form-select" data-natif>@foreach(\App\Http\Controllers\Admin\ActiviteController::ICONES_GIFT as $ic => $lib)<option value="{{ $ic }}">{{ $lib }}</option>@endforeach</select></div>
                <div class="col-6"><label class="form-label">Mois concerné</label><input type="month" name="periode" class="form-control" value="{{ now()->subMonthNoOverflow()->format('Y-m') }}"></div>
            </div>
            <div class="form-check"><input type="hidden" name="annoncer" value="0"><input class="form-check-input" type="checkbox" name="annoncer" value="1" id="annoncer" checked><label class="form-check-label" for="annoncer">Annoncer dans le fil du Réseau social</label></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button><button class="btn btn-success"><i class="fas fa-gift me-1"></i>Décerner</button></div>
    </form></div>
</div>
@endsection

@push('styles')
<style>
.ac-kpis { display:grid; grid-template-columns:repeat(auto-fit, minmax(160px, 1fr)); gap:.75rem; }
.ac-kpi { background:#fff; border:1px solid #E2E8F0; border-radius:12px; padding:.8rem 1rem; display:flex; flex-direction:column; }
.ac-kpi span { font-size:.72rem; text-transform:uppercase; letter-spacing:.04em; color:#64748B; font-weight:700; }
.ac-kpi strong { font-size:1.6rem; color:#0F172A; font-variant-numeric:tabular-nums; }
.ac-kpi em { font-style:normal; font-size:.75rem; color:#94A3B8; }
.ac-kpi.accent { background:linear-gradient(135deg,#4F46E5,#7C3AED); border:0; } .ac-kpi.accent * { color:#fff !important; }
.ac-kpi.alerte strong { color:#B45309; }
.ac-graphe { display:flex; align-items:flex-end; gap:2px; height:180px; }
.ac-col { flex:1; display:flex; flex-direction:column; align-items:center; height:100%; min-width:0; }
.ac-barres { flex:1; width:100%; display:flex; align-items:flex-end; gap:1px; }
.ac-barres span { flex:1; border-radius:3px 3px 0 0; min-height:1px; }
.ac-barres .actifs, .ac-leg.actifs { background:#4F46E5; } .ac-barres .cnx, .ac-leg.cnx { background:#C4B5FD; }
.ac-col small { font-size:.62rem; color:#94A3B8; white-space:nowrap; }
.ac-leg { display:inline-block; width:10px; height:10px; border-radius:2px; vertical-align:middle; margin-right:.25rem; }
.ac-heures { display:flex; align-items:flex-end; gap:3px; height:110px; }
.ac-heures div { flex:1; height:100%; display:flex; flex-direction:column; justify-content:flex-end; align-items:center; }
.ac-heures span { width:100%; background:#0D9488; border-radius:3px 3px 0 0; min-height:1px; }
.ac-heures small { font-size:.6rem; color:#94A3B8; height:12px; }
.ac-inactif td { color:#94A3B8; }
</style>
@endpush
