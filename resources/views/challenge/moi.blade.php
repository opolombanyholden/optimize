@extends('layouts.app')
@section('title', 'Mon challenge')

@section('breadcrumb')
<ol class="breadcrumb mb-0"><li class="breadcrumb-item">Réseau social</li><li class="breadcrumb-item"><a href="{{ route('challenge.index') }}">Les plus actifs</a></li><li class="breadcrumb-item active">Mon challenge</li></ol>
@endsection

@php
    use App\Models\Challenge\Challenge;
    use App\Models\Challenge\Declaration;
    $amb = (bool) $participation->ambassadeur;
    $pi = $c->plafond('interne'); $pe = $c->plafond('externe');
    $s = $semaine ?? ['interne' => 0, 'externe' => 0, 'total' => 0];
    $m = $mois ?? ['interne' => 0, 'externe' => 0, 'total' => 0, 'semaines' => []];
    $aide = [
        'connexion'    => ['Consultez au moins '.$c->regle('pages_consultation_utile').' pages dans la journée', null],
        'consultation' => ['Ouvrez des actualités, annonces, documents, événements… (chaque contenu compte une fois)', route('intranet.news.index')],
        'contribution' => ['Commentez, publiez sur le fil, partagez un document ou rédigez un compte rendu', route('social.dashboard')],
        'sondage'      => ['Répondez aux sondages et quiz internes', route('intranet.sondages.index')],
        'idee'         => ['Déposez une idée : elle compte dès qu\'un responsable la retient', route('intranet.idees.create')],
        'service'      => ['Faites vos démarches dans la plateforme : salle, absence, approvisionnement, signalement, tâche terminée…', route('intranet.salles.index')],
    ];
    $joursFr = ['Mon' => 'lun.', 'Tue' => 'mar.', 'Wed' => 'mer.', 'Thu' => 'jeu.', 'Fri' => 'ven.', 'Sat' => 'sam.', 'Sun' => 'dim.'];
@endphp

@section('content')
@include('challenge._nav')

@if(\App\Support\Ineligibles::contient(auth()->id()))
    <div class="alert alert-info small"><i class="fas fa-circle-info me-1"></i>Votre compte ne participe pas aux classements ni aux récompenses du challenge. Vos actions restent comptées ci-dessous, à titre indicatif.</div>
@endif

<div class="row g-3 mb-3">
    <div class="col-md-4"><div class="card data-card h-100"><div class="card-body">
        <div class="small text-muted mb-1">Cette semaine <span class="text-muted">(depuis le {{ $lundi->translatedFormat('l j F') }})</span></div>
        <div class="d-flex align-items-baseline gap-2"><span class="fs-2 fw-bold ch-pts">{{ $s['total'] }}</span><span class="text-muted">/ {{ $pi + ($amb ? $pe : 0) }} pts</span></div>
        <div class="small mt-2">Interne <b>{{ $s['interne'] }}</b> / {{ $pi }}</div><div class="ch-jauge mb-2"><i style="width:{{ $pi ? min(100, $s['interne'] / $pi * 100) : 0 }}%"></i></div>
        @if($amb)<div class="small">Ambassadeur <b>{{ $s['externe'] }}</b> / {{ $pe }}</div><div class="ch-jauge ext"><i style="width:{{ $pe ? min(100, $s['externe'] / $pe * 100) : 0 }}%"></i></div>@endif
    </div></div></div>
    <div class="col-md-4"><div class="card data-card h-100"><div class="card-body">
        <div class="small text-muted mb-1">{{ \App\Services\Challenge\Palmares::nomMois($periode) }}</div>
        <div class="d-flex align-items-baseline gap-2"><span class="fs-2 fw-bold ch-pts">{{ $m['total'] }}</span><span class="text-muted">pts</span></div>
        <div class="small text-muted">Rang <b class="text-dark">{{ $rangMois['rang'] ?? '—' }}</b> au classement général · interne <b class="text-dark">{{ $rangMois['rang_interne'] ?? '—' }}</b>@if($amb) · ambassadeur <b class="text-dark">{{ $rangMois['rang_externe'] ?? '—' }}</b>@endif</div>
        <div class="d-flex align-items-end gap-2 mt-3" style="height:58px;" aria-label="Points par semaine">
            @foreach($m['semaines'] as $j => $sem)
                @php $max = $pi + ($amb ? $pe : 0); $h = $max ? max(4, round($sem['total'] / $max * 52)) : 4; @endphp
                <div class="text-center flex-grow-1" title="Semaine du {{ \Carbon\Carbon::parse($j)->translatedFormat('j F') }} : {{ $sem['total'] }} pts">
                    <div style="height:{{ $h }}px;border-radius:5px 5px 0 0;background:{{ $j === $lundi->toDateString() ? 'linear-gradient(180deg,#7C3AED,#4F46E5)' : '#C7D2FE' }};"></div>
                    <div class="text-muted" style="font-size:.65rem;">S{{ \Carbon\Carbon::parse($j)->isoWeek }}</div>
                </div>
            @endforeach
        </div>
    </div></div></div>
    <div class="col-md-4"><div class="card data-card h-100"><div class="card-body">
        <div class="small text-muted mb-2">Missions en cours</div>
        @forelse($missions->take(3) as $mi)
            <div class="d-flex gap-2 mb-2 align-items-start"><span class="ch-badge-parcours text-nowrap flex-shrink-0 mt-1 {{ $mi->parcours === 'externe' ? 'ch-ext' : 'ch-int' }}">{{ $mi->parcours === 'externe' ? 'Ambassadeur' : 'Interne' }}</span>
                <div class="small"><div class="fw-semibold">{{ $mi->titre }}</div>@if($mi->lien)<a href="{{ $mi->lien }}" @if(str_starts_with($mi->lien, 'http')) target="_blank" rel="noopener" @endif>Y aller →</a>@endif</div></div>
        @empty
            <p class="small text-muted mb-0">Les missions sont publiées chaque lundi.</p>
        @endforelse
    </div></div></div>
</div>

<div class="row g-3">
    <div class="col-12 col-xl-7">
        <div class="card data-card mb-3">
            <div class="card-header"><h5 class="mb-0"><i class="fas fa-compass me-2 text-muted"></i>{{ Challenge::libelleParcours('interne') }} — cette semaine</h5></div>
            <div class="card-body">
                @foreach($c->actionsDuParcours('interne') as $code => $a)
                    @php $brut = (int) ($parAction[$code]->pts ?? 0); $retenu = min($brut, $a['plafond']); @endphp
                    <div class="mb-3">
                        <div class="d-flex justify-content-between small"><span class="fw-semibold">{{ $a['libelle'] }} <span class="text-muted fw-normal">· {{ $a['points'] }} pt{{ $a['points'] > 1 ? 's' : '' }} / {{ ($a['unite'] ?? '') === 'jour' ? 'jour' : 'action' }}</span></span><span><b>{{ $retenu }}</b> / {{ $a['plafond'] }}</span></div>
                        <div class="ch-jauge my-1"><i style="width:{{ $a['plafond'] ? min(100, $retenu / $a['plafond'] * 100) : 0 }}%"></i></div>
                        <div class="small text-muted">@if($retenu >= $a['plafond'])<i class="fas fa-check text-success me-1"></i>Plafond de la semaine atteint.@else{{ $aide[$code][0] ?? '' }}@if(!empty($aide[$code][1])) · <a href="{{ $aide[$code][1] }}">y aller</a>@endif @endif</div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="card data-card">
            <div class="card-header"><h5 class="mb-0"><i class="fas fa-clock-rotate-left me-2 text-muted"></i>Historique de mes points</h5></div>
            <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                <thead><tr class="small text-muted"><th class="ps-3">Date</th><th>Action</th><th class="text-end pe-3">Points</th></tr></thead>
                <tbody>
                @forelse($historique as $h)
                    <tr><td class="ps-3 small text-nowrap">{{ $h->jour->translatedFormat('j M') }}</td>
                        <td class="small">{{ $h->action === 'correction' ? 'Correction de la commission' : ($c->action($h->action)['libelle'] ?? $h->action) }}
                            @if($h->libelle && $h->action !== 'correction')<div class="text-muted text-truncate" style="max-width:420px;">{{ $h->libelle }}</div>@endif
                            @if($h->motif)<div class="text-muted">{{ $h->motif }}</div>@endif</td>
                        <td class="text-end pe-3 fw-semibold" style="color:{{ $h->points < 0 ? '#DC2626' : '#4F46E5' }};">{{ $h->points > 0 ? '+' : '' }}{{ $h->points }}</td></tr>
                @empty
                    <tr><td colspan="3" class="text-muted small ps-3">Aucun point pour l'instant.</td></tr>
                @endforelse
                </tbody>
            </table></div>
            @if($historique->hasPages())<div class="card-footer">{{ $historique->links() }}</div>@endif
            <div class="card-footer small text-muted">Le journal garde chaque action ; les plafonds par action et par semaine s'appliquent au score. Une action n'est comptée qu'une fois.</div>
        </div>
    </div>

    <div class="col-12 col-xl-5">
        <div class="card data-card mb-3" id="ambassadeur">
            <div class="card-header"><h5 class="mb-0"><i class="fas fa-bullhorn me-2" style="color:#DB2777;"></i>{{ Challenge::libelleParcours('externe') }}</h5></div>
            <div class="card-body">
                @if(!$amb)
                    <p class="small">Volet <b>facultatif</b> : relayez les publications officielles de l'Agence sur vos réseaux sociaux et gagnez jusqu'à <b>{{ $pe }} points par semaine</b>. Ne pas y participer n'a aucune conséquence : vous concourez alors pour le prix « Champion {{ Challenge::libelleParcours('interne') }} ».</p>
                    <ul class="small text-muted ps-3">
                        <li>Contributions authentiques, depuis vos propres comptes, en indiquant votre lien avec l'Agence.</li>
                        <li>Jamais de faux compte, d'avis artificiel ni d'information confidentielle.</li>
                        <li>Aucune pression entre collègues ; aucun mot de passe ne vous sera demandé.</li>
                        <li>Chaque action est déclarée avec son lien (ou une capture) et vérifiée par la commission.</li>
                    </ul>
                    <form method="POST" action="{{ route('challenge.ambassadeur') }}">@csrf <input type="hidden" name="ambassadeur" value="1">
                        <div class="form-check mb-2"><input class="form-check-input @error('charte') is-invalid @enderror" type="checkbox" name="charte" value="1" id="charte"><label class="form-check-label small" for="charte">J'ai lu ces règles et je participe volontairement.</label>@error('charte')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                        <button class="btn btn-sm text-white" style="background:linear-gradient(135deg,#DB2777,#F59E0B);"><i class="fas fa-bullhorn me-1"></i>Devenir ambassadeur</button>
                    </form>
                @else
                    <div class="small mb-2"><i class="fas fa-circle-check text-success me-1"></i>Vous participez depuis le {{ $participation->ambassadeur_le?->translatedFormat('j F') }}.</div>
                    <form method="POST" action="{{ route('challenge.declarations.store') }}" enctype="multipart/form-data" class="border rounded p-2 mb-3" style="background:#FFFBFD;">@csrf
                        <div class="fw-semibold small mb-2">Déclarer une action</div>
                        <div class="row g-2">
                            <div class="col-12"><select name="action" id="declAction" class="form-select form-select-sm" data-natif required>
                                @foreach($c->actionsDuParcours('externe') as $code => $a)<option value="{{ $code }}" @selected(old('action') === $code)>{{ $a['libelle'] }} ({{ $a['points'] }} pts)</option>@endforeach
                            </select></div>
                            <div class="col-6"><select name="reseau" class="form-select form-select-sm" data-natif><option value="">Réseau…</option>@foreach(Declaration::RESEAUX as $k => $v)<option value="{{ $k }}" @selected(old('reseau') === $k)>{{ $v }}</option>@endforeach</select></div>
                            <div class="col-6"><input type="date" name="fait_le" class="form-control form-control-sm" value="{{ old('fait_le', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required aria-label="Date"></div>
                            <div class="col-12"><input type="url" name="lien" class="form-control form-control-sm" value="{{ old('lien') }}" placeholder="Lien de la publication ou de votre partage" maxlength="500"></div>
                            <div class="col-12 d-none" id="declMission"><select name="mission_id" class="form-select form-select-sm" data-natif><option value="">Campagne concernée…</option>@foreach($missionsExternes as $mi)<option value="{{ $mi->id }}" @selected((string) old('mission_id') === (string) $mi->id)>{{ $mi->titre }}</option>@endforeach</select></div>
                            <div class="col-12"><textarea name="texte" class="form-control form-control-sm" rows="2" maxlength="2000" placeholder="Votre texte personnel (partage) ou votre suggestion de contenu / témoignage">{{ old('texte') }}</textarea></div>
                            <div class="col-12"><label class="small text-muted">Capture (facultatif)</label><input type="file" name="preuve" class="form-control form-control-sm" accept="{{ \App\Support\Fichiers::accept('image') }}"></div>
                        </div>
                        @if($errors->any())<div class="text-danger small mt-2">{{ $errors->first() }}</div>@endif
                        <button class="btn btn-sm btn-primary mt-2"><i class="fas fa-paper-plane me-1"></i>Déclarer</button>
                    </form>
                    <div class="small fw-semibold mb-1">Mes déclarations</div>
                    @forelse($declarations as $d)
                        @php [$lib, $coul] = Declaration::STATUTS[$d->statut]; @endphp
                        <div class="d-flex align-items-start gap-2 py-2 border-top small">
                            <div class="flex-grow-1 min-w-0"><div class="fw-semibold">{{ $c->action($d->action)['libelle'] ?? $d->action }}</div>
                                <div class="text-muted">{{ $d->fait_le->translatedFormat('j M') }}@if($d->reseau) · {{ Declaration::RESEAUX[$d->reseau] ?? $d->reseau }}@endif @if($d->lien) · <a href="{{ $d->lien }}" target="_blank" rel="noopener noreferrer">lien</a>@endif</div>
                                @if($d->statut === 'refusee' && $d->motif)<div style="color:#DC2626;">{{ $d->motif }}</div>@endif</div>
                            <span class="fw-semibold" style="color:{{ $coul }};">{{ $lib }}</span>
                            @if($d->statut === 'en_attente')<form method="POST" action="{{ route('challenge.declarations.annuler', $d) }}">@csrf @method('DELETE')<button class="btn btn-link btn-sm p-0 text-muted" title="Retirer"><i class="fas fa-xmark"></i></button></form>@endif
                        </div>
                    @empty
                        <p class="small text-muted mb-0">Aucune déclaration pour l'instant.</p>
                    @endforelse
                    <form method="POST" action="{{ route('challenge.ambassadeur') }}" class="mt-3">@csrf <input type="hidden" name="ambassadeur" value="0">
                        <button class="btn btn-link btn-sm p-0 text-muted">Ne plus participer au volet ambassadeur</button></form>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const a = document.getElementById('declAction'), m = document.getElementById('declMission');
    if (!a || !m) return;
    const maj = () => m.classList.toggle('d-none', a.value !== 'campagne');
    a.addEventListener('change', maj); maj();
});
</script>
@endpush
