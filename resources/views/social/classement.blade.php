@extends('layouts.app')
@section('title', 'Les plus actifs')

@php
    use App\Services\Engagement;
    $P = config('engagement.points');
    $B = config('engagement.badges');
    $nom = fn($u) => trim(($u->prenoms ?? '').' '.($u->name ?? ''));
    $podium = $top->take(3)->values();
    $ordrePodium = [1, 0, 2];   // 2e, 1er, 3e
@endphp

@section('content')
<div class="cl-entete">
    <div>
        <div class="cl-sur"><i class="fas fa-trophy me-1"></i>Réseau social · Challenge du mois</div>
        <h1 class="cl-titre">Les plus actifs — {{ Engagement::nomMois($periode) }}</h1>
        <p class="cl-sous">Chaque jour de connexion et chaque contribution utile rapporte des points. Les trois premiers et les plus assidus reçoivent un badge ; l'administration peut offrir des gifts.</p>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
    @can('update:challenge')
        <a href="{{ route('challenge.gestion.ineligibles') }}" class="btn btn-sm btn-light"><i class="fas fa-user-slash me-1"></i>Agents inéligibles</a>
        <a href="{{ route('challenge.gestion.parametres') }}" class="btn btn-sm btn-light"><i class="fas fa-sliders me-1"></i>Pilotage</a>
    @endcan
    <form method="GET" class="cl-mois">
        <select name="mois" class="form-select form-select-sm" data-natif onchange="this.form.submit()" aria-label="Mois">
            @foreach($mois as $m)<option value="{{ $m }}" @selected($m === $periode)>{{ Engagement::nomMois($m) }}</option>@endforeach
        </select>
    </form>
    </div>
</div>

@if($top->isEmpty())
    <div class="cl-vide"><i class="fas fa-seedling"></i><p>Personne n'a encore marqué de points ce mois-ci. Publiez, commentez, rédigez un compte rendu : le podium est à prendre !</p></div>
@else
    {{-- ══ Podium ══ --}}
    <div class="cl-podium">
        @foreach($ordrePodium as $i)
            @if($l = $podium[$i] ?? null)
                @php $u = $users[$l['user_id']] ?? null; @endphp
                <div class="cl-marche cl-r{{ $l['rang'] }}">
                    <div class="cl-medaille">{{ $l['rang'] }}</div>
                    @include('social._avatar-actif', ['u' => $u, 't' => $l['rang'] === 1 ? 84 : 68])
                    <div class="cl-nom">{{ $nom($u) }}</div>
                    @if($u?->poste)<div class="cl-poste">{{ $u->poste }}</div>@endif
                    <div class="cl-points">{{ number_format($l['points'], 0, ',', ' ') }} <span>pts</span></div>
                    <div class="cl-bloc"></div>
                </div>
            @endif
        @endforeach
    </div>

    {{-- ══ Suite du classement ══ --}}
    @php $max = max(1, $top->max('points')); @endphp
    <div class="cl-liste">
        @foreach($top as $l)
            @php $u = $users[$l['user_id']] ?? null; $rec = $recompenses->get($l['user_id'], collect()); @endphp
            <div class="cl-ligne {{ $l['user_id'] === auth()->id() ? 'moi' : '' }}">
                <span class="cl-rang">{{ $l['rang'] }}</span>
                @include('social._avatar-actif', ['u' => $u, 't' => 38])
                <div class="cl-qui">
                    <div class="cl-qui-nom">{{ $nom($u) }} @foreach($rec as $r)<i class="fas {{ $r->icone }} cl-rec {{ $r->type }}" title="{{ $r->titre }}{{ $r->motif ? ' — '.$r->motif : '' }}"></i>@endforeach</div>
                    <div class="cl-barre"><span style="width:{{ round($l['points'] / $max * 100) }}%"></span></div>
                    <div class="cl-detail">{{ $l['jours'] }} jour(s) actif(s) · {{ number_format($l['contributions'], 0, ',', ' ') }} pts de contributions</div>
                </div>
                <div class="cl-pts">{{ number_format($l['points'], 0, ',', ' ') }}<span>pts</span></div>
            </div>
        @endforeach
    </div>
@endif

<div class="cl-bas">
    {{-- ══ Ma position ══ --}}
    <section class="cl-carte">
        <h2><i class="fas fa-user-check me-2"></i>Ma position</h2>
        @if($moi)
            <div class="cl-moi"><span class="cl-moi-rang">{{ $moi['rang'] }}<sup>{{ $moi['rang'] === 1 ? 'er' : 'e' }}</sup></span>
                <div><strong>{{ number_format($moi['points'], 0, ',', ' ') }} points</strong> sur {{ $classement->count() }} participant(s)
                    @if($moi['rang'] > 1 && ($devant = $classement->firstWhere('rang', $moi['rang'] - 1)))<div class="text-muted small">{{ $devant['points'] - $moi['points'] }} point(s) pour gagner une place</div>@endif</div></div>
            <ul class="cl-decompte">
                @foreach($moi['detail'] as $cle => $n)
                    @php $pts = match ($cle) { 'jours' => $n * $P['jour_actif'], 'consultation' => $n, default => $n * ($P[$cle] ?? 0) }; @endphp
                    <li><span>{{ Engagement::LIBELLES[$cle] ?? $cle }}{{ $cle === 'consultation' ? '' : ' × '.$n }}</span><strong>{{ $pts }} pts</strong></li>
                @endforeach
            </ul>
        @else
            <p class="text-muted mb-0">Pas encore de points ce mois-ci : chaque jour d'utilisation et chaque contribution compte.</p>
        @endif
    </section>

    {{-- ══ Gifts du mois ══ --}}
    <section class="cl-carte">
        <h2><i class="fas fa-gift me-2"></i>Gifts de {{ Engagement::nomMois($periode) }}</h2>
        @forelse($gifts as $g)
            <div class="cl-gift"><i class="fas {{ $g->icone }}"></i><div><strong>{{ trim($g->prenoms.' '.$g->name) }}</strong> — {{ $g->titre }}@if($g->motif)<div class="small text-muted">{{ $g->motif }}</div>@endif</div></div>
        @empty
            <p class="text-muted mb-0">Aucun gift décerné pour l'instant.</p>
        @endforelse
        @can('read:user')<a href="{{ route('admin.activite.index') }}" class="btn btn-sm btn-outline-secondary mt-2"><i class="fas fa-gift me-1"></i>Décerner un gift</a>@endcan
    </section>

    {{-- ══ Règles ══ --}}
    <section class="cl-carte">
        <h2><i class="fas fa-circle-info me-2"></i>Comment gagner des points</h2>
        <ul class="cl-regles">
            <li><span>Chaque jour d'utilisation</span><strong>{{ $P['jour_actif'] }} pts</strong></li>
            <li><span>Compte rendu, rapport</span><strong>{{ $P['rapport'] }} pts</strong></li>
            <li><span>Annonce, actualité, article wiki</span><strong>{{ $P['annonce'] }} pts</strong></li>
            <li><span>Tâche terminée</span><strong>{{ $P['tache_terminee'] }} pts</strong></li>
            <li><span>Publication, événement organisé</span><strong>{{ $P['publication'] }} pts</strong></li>
            <li><span>Document partagé, courrier traité</span><strong>{{ $P['document'] }} pts</strong></li>
            <li><span>Commentaire, contact CRM</span><strong>{{ $P['commentaire'] }} pts</strong></li>
            <li><span>Consultation ({{ $P['pages_par_point'] }} pages)</span><strong>1 pt, {{ $P['pages_max_jour'] }} max/jour</strong></li>
        </ul>
        <div class="cl-badges">@foreach($B as $code => $b)<span title="{{ $b[0] }}"><i class="fas {{ $b[1] }}"></i> {{ $b[0] }}</span>@endforeach</div>
    </section>
</div>
@endsection

@push('styles')
<style>
.cl-entete { display:flex; flex-wrap:wrap; justify-content:space-between; align-items:flex-end; gap:1rem; margin-bottom:1.5rem; }
.cl-sur { font-size:.72rem; text-transform:uppercase; letter-spacing:.08em; font-weight:700; color:#D97706; }
.cl-titre { font-size:1.6rem; font-weight:800; color:#0F172A; margin:.15rem 0 .3rem; }
.cl-sous { color:#64748B; font-size:.88rem; max-width:720px; margin:0; }
.cl-mois .form-select { min-width:170px; }
.cl-vide { text-align:center; padding:3rem 1rem; color:#64748B; background:#fff; border-radius:16px; border:1px dashed #CBD5E1; }
.cl-vide i { font-size:2rem; color:#10B981; margin-bottom:.5rem; }
/* Podium */
.cl-podium { display:flex; justify-content:center; align-items:flex-end; gap:1rem; margin:1rem 0 1.75rem; }
.cl-marche { display:flex; flex-direction:column; align-items:center; text-align:center; width:200px; position:relative; }
.cl-medaille { position:absolute; top:-10px; left:calc(50% + 22px); z-index:2; width:30px; height:30px; border-radius:50%; color:#fff; font-weight:800; display:flex; align-items:center; justify-content:center; box-shadow:0 3px 8px #0003; border:2px solid #fff; }
.cl-r1 .cl-medaille { background:linear-gradient(135deg,#FBBF24,#D97706); left:calc(50% + 30px); }
.cl-r2 .cl-medaille { background:linear-gradient(135deg,#CBD5E1,#64748B); }
.cl-r3 .cl-medaille { background:linear-gradient(135deg,#FDBA74,#B45309); }
.cl-av { border-radius:50%; background:linear-gradient(135deg,#4F46E5,#7C3AED); color:#fff; font-weight:700; display:inline-flex; align-items:center; justify-content:center; overflow:hidden; flex-shrink:0; border:3px solid #fff; box-shadow:0 2px 8px #0F172A1F; }
.cl-av img { width:100%; height:100%; object-fit:cover; }
.cl-nom { font-weight:700; color:#0F172A; margin-top:.45rem; line-height:1.2; }
.cl-poste { font-size:.72rem; color:#64748B; }
.cl-points { font-size:1.3rem; font-weight:800; color:#4F46E5; margin:.2rem 0 .5rem; font-variant-numeric:tabular-nums; }
.cl-points span { font-size:.7rem; color:#94A3B8; margin-left:.15rem; }
.cl-bloc { width:100%; border-radius:12px 12px 0 0; background:linear-gradient(180deg,#EEF2FF,#E0E7FF); }
.cl-r1 .cl-bloc { height:110px; background:linear-gradient(180deg,#FEF3C7,#FDE68A); }
.cl-r2 .cl-bloc { height:78px; }
.cl-r3 .cl-bloc { height:56px; background:linear-gradient(180deg,#FFEDD5,#FED7AA); }
/* Liste */
.cl-liste { background:#fff; border-radius:16px; border:1px solid #E2E8F0; overflow:hidden; }
.cl-ligne { display:flex; align-items:center; gap:.85rem; padding:.7rem 1rem; border-bottom:1px solid #F1F5F9; }
.cl-ligne:last-child { border-bottom:0; }
.cl-ligne.moi { background:#F5F3FF; }
.cl-rang { width:28px; text-align:center; font-weight:800; color:#94A3B8; font-variant-numeric:tabular-nums; }
.cl-qui { flex:1; min-width:0; }
.cl-qui-nom { font-weight:600; color:#0F172A; font-size:.9rem; }
.cl-rec { margin-left:.3rem; font-size:.8rem; color:#D97706; }
.cl-rec.gift { color:#DB2777; }
.cl-barre { height:6px; background:#F1F5F9; border-radius:999px; margin:.3rem 0 .2rem; overflow:hidden; }
.cl-barre span { display:block; height:100%; background:linear-gradient(90deg,#4F46E5,#7C3AED); border-radius:999px; }
.cl-detail { font-size:.74rem; color:#94A3B8; }
.cl-pts { font-weight:800; color:#0F172A; font-variant-numeric:tabular-nums; text-align:right; }
.cl-pts span { display:block; font-size:.65rem; color:#94A3B8; font-weight:600; }
/* Cartes du bas */
.cl-bas { display:grid; grid-template-columns:repeat(auto-fit, minmax(280px, 1fr)); gap:1rem; margin-top:1.5rem; }
.cl-carte { background:#fff; border:1px solid #E2E8F0; border-radius:16px; padding:1.1rem 1.2rem; }
.cl-carte h2 { font-size:.95rem; font-weight:700; color:#0F172A; margin:0 0 .75rem; }
.cl-moi { display:flex; align-items:center; gap:.85rem; margin-bottom:.75rem; }
.cl-moi-rang { font-size:2rem; font-weight:800; color:#4F46E5; line-height:1; }
.cl-decompte, .cl-regles { list-style:none; padding:0; margin:0; font-size:.83rem; }
.cl-decompte li, .cl-regles li { display:flex; justify-content:space-between; gap:.5rem; padding:.3rem 0; border-bottom:1px dashed #F1F5F9; }
.cl-gift { display:flex; gap:.6rem; align-items:flex-start; font-size:.86rem; margin-bottom:.5rem; }
.cl-gift > i { color:#DB2777; margin-top:.2rem; }
.cl-badges { display:flex; flex-wrap:wrap; gap:.4rem; margin-top:.75rem; }
.cl-badges span { font-size:.72rem; background:#FEF3C7; color:#92400E; border-radius:999px; padding:.15rem .55rem; }
@media (max-width: 640px) { .cl-marche { width:31%; } .cl-r1 .cl-bloc { height:80px; } .cl-r2 .cl-bloc { height:56px; } .cl-r3 .cl-bloc { height:40px; } .cl-titre { font-size:1.25rem; } }
</style>
@endpush
