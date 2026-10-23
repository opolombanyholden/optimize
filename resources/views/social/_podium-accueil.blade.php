{{-- Accueil de l'intranet : podium des plus actifs du mois (3 marches, places 4-5, ma position) --}}
@php
    [$__d, $__f, $__p] = \App\Services\Engagement::mois();
    $__cl = \App\Services\Engagement::classement($__d, $__f);
    $__top = $__cl->take(5)->values();
    $__u = \App\Models\User::query()->withoutGlobalScopes()->whereIn('id', $__top->pluck('user_id'))->get(['id', 'name', 'prenoms', 'profile_photo_path', 'photo_statut'])->keyBy('id');
    $__moi = \App\Services\Engagement::position($__cl, auth()->id());
    $__nom = fn($u) => trim(($u->prenoms ?? '').' '.($u->name ?? '')) ?: 'Utilisateur';
    // Ordre visuel du podium : 2e, 1er, 3e
    $__podium = collect([1, 0, 2])->map(fn($i) => $__top->get($i))->filter();
    $__cinquieme = $__top->get(4)['points'] ?? null;
@endphp
<div class="ic-card pd-card h-100">
    <div class="ic-card-header">
        <h6>
            <span class="ic-color-dot" style="background:#D97706; box-shadow:0 0 5px #D97706;"></span>
            Les plus actifs
            <small class="pd-mois">{{ mb_strtolower(\App\Services\Engagement::nomMois($__p)) }}</small>
        </h6>
        <a href="{{ route('social.classement') }}" class="ic-view-all" style="background:#FFFBEB; color:#B45309; white-space:nowrap;">Classement <i class="fas fa-arrow-right ms-1"></i></a>
    </div>
    @if($__top->isEmpty())
        <div class="empty-state">
            <i class="fas fa-trophy"></i>
            <p>Le podium est à prendre ce mois-ci : chaque connexion et chaque contribution rapporte des points.</p>
        </div>
    @else
        <div class="pd-podium">
            @foreach($__podium as $l)
                @php $u = $__u[$l['user_id']] ?? null; $r = $l['rang']; @endphp
                <a href="{{ route('social.classement') }}" class="pd-marche pd-m{{ min($r, 3) }}" title="{{ $__nom($u) }} — {{ $l['points'] }} points">
                    @if($r === 1)<span class="pd-couronne"><i class="fas fa-crown"></i></span>@endif
                    @include('social._avatar-actif', ['u' => $u, 't' => $r === 1 ? 54 : ($r === 2 ? 46 : 42)])
                    <span class="pd-nom">{{ $__nom($u) }}</span>
                    <span class="pd-pts">{{ $l['points'] }} pts</span>
                    <span class="pd-socle">{{ $r }}</span>
                </a>
            @endforeach
        </div>
        @if($__top->count() > 3)
        <div class="pd-suite">
            @foreach($__top->slice(3) as $l)
                @php $u = $__u[$l['user_id']] ?? null; @endphp
                <a href="{{ route('social.classement') }}" class="pd-ligne">
                    <span class="pd-rg">{{ $l['rang'] }}</span>
                    @include('social._avatar-actif', ['u' => $u, 't' => 26])
                    <span class="pd-n">{{ $__nom($u) }}</span>
                    <span class="pd-pts">{{ $l['points'] }}</span>
                </a>
            @endforeach
        </div>
        @endif
        <div class="pd-moi">
            @if($__moi && $__moi['rang'] <= 5)
                <span><i class="fas fa-medal me-1"></i>Vous êtes <b>{{ $__moi['rang'] }}<sup>{{ $__moi['rang'] === 1 ? 'er' : 'e' }}</sup></b> avec <b>{{ $__moi['points'] }} points</b></span><span>Bravo, tenez bon !</span>
            @elseif($__moi)
                <span>Vous êtes <b>{{ $__moi['rang'] }}<sup>e</sup></b> avec <b>{{ $__moi['points'] }} points</b></span>
                @if($__cinquieme !== null)<span>Encore {{ max(1, $__cinquieme - $__moi['points'] + 1) }} pts pour le top 5</span>@endif
            @else
                <span>Pas encore de points ce mois-ci : publiez, commentez, rédigez un compte rendu…</span>
            @endif
        </div>
    @endif
</div>
@once
<style>
.cl-av { border-radius:50%; background:linear-gradient(135deg,#4F46E5,#7C3AED); color:#fff; font-weight:700; display:inline-flex; align-items:center; justify-content:center; overflow:hidden; flex-shrink:0; }
.cl-av img { width:100%; height:100%; object-fit:cover; }
.pd-mois { font-size:.7rem; font-weight:500; color:#94A3B8; white-space:nowrap; }
.pd-podium { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); align-items:end; gap:.6rem; padding:1.1rem 1.25rem 0; }
.pd-marche { display:flex; flex-direction:column; align-items:center; gap:.3rem; text-align:center; text-decoration:none; color:inherit; min-width:0; }
.pd-marche:hover .pd-nom { color:#4F46E5; }
.pd-nom { font-size:.78rem; font-weight:700; color:#0F172A; line-height:1.2; max-width:100%; overflow:hidden; text-overflow:ellipsis; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; }
.pd-pts { font-variant-numeric:tabular-nums; font-weight:800; color:#4F46E5; font-size:.8rem; }
.pd-socle { width:100%; border-radius:10px 10px 0 0; display:flex; justify-content:center; padding-top:.45rem; font-weight:800; font-size:1.25rem; color:#fff; margin-top:.2rem; }
.pd-m1 .pd-socle { height:80px; background:linear-gradient(180deg,#F59E0B,#D97706); }
.pd-m2 .pd-socle { height:58px; background:linear-gradient(180deg,#94A3B8,#64748B); }
.pd-m3 .pd-socle { height:44px; background:linear-gradient(180deg,#D6A06B,#B45309); }
.pd-m1 .cl-av { box-shadow:0 0 0 3px #FDE68A; }
.pd-couronne { color:#D97706; font-size:.85rem; line-height:1; }
.pd-suite { border-top:1px solid #F1F5F9; padding:.35rem 1.25rem; }
.pd-ligne { display:flex; align-items:center; gap:.6rem; padding:.4rem 0; font-size:.82rem; color:#1E293B; text-decoration:none; }
.pd-ligne:hover .pd-n { color:#4F46E5; }
.pd-rg { width:18px; text-align:center; font-weight:800; color:#94A3B8; }
.pd-n { flex:1; min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.pd-moi { margin:0 1.25rem 1rem; padding:.6rem .75rem; border-radius:12px; background:#F5F3FF; font-size:.78rem; color:#4C1D95; display:flex; justify-content:space-between; gap:.5rem; flex-wrap:wrap; }
</style>
@endonce
