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
    // Challenge en cours : missions de la semaine et échéances
    $__ch = \App\Models\Challenge\Challenge::courant();
    $__missions = $__ch ? \App\Models\Challenge\Mission::where('challenge_id', $__ch->id)->enCours()->orderBy('parcours')->orderBy('fin')->limit(3)->get() : collect();
    $__vendredi = today()->isAfter(today()->copy()->startOfWeek()->addDays(4)) ? today()->copy()->next(\Carbon\Carbon::FRIDAY) : today()->copy()->startOfWeek()->addDays(4);
@endphp
<div class="ic-card pd-card h-100">
    <div class="ic-card-header">
        <h6>
            <span class="ic-color-dot" style="background:#D97706; box-shadow:0 0 5px #D97706;"></span>
            Les plus actifs
            <small class="pd-mois">{{ mb_strtolower(\App\Services\Engagement::nomMois($__p)) }}</small>
        </h6>
        <a href="{{ $__ch ? route('challenge.index') : route('social.classement') }}" class="ic-view-all" style="background:#FFFBEB; color:#B45309; white-space:nowrap;">Classement <i class="fas fa-arrow-right ms-1"></i></a>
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
    @if($__ch)
        {{-- Encart du challenge : missions, règles, échéances --}}
        <div class="pd-challenge">
            <div class="d-flex align-items-center gap-2 mb-2">
                <span class="pd-ch-titre">{{ $__ch->nom }}</span>
                <span class="ms-auto small text-muted text-nowrap">{{ number_format($__ch->cagnotte, 0, ',', ' ') }} F / mois</span>
            </div>
            @forelse($__missions as $__m)
                <a href="{{ $__m->lien ?: route('challenge.moi') }}" class="pd-mission" @if($__m->lien && str_starts_with($__m->lien, 'http')) target="_blank" rel="noopener" @endif>
                    <i class="fas {{ $__m->parcours === 'externe' ? 'fa-bullhorn' : 'fa-flag-checkered' }}" style="color:{{ $__m->parcours === 'externe' ? '#DB2777' : '#4F46E5' }};"></i>
                    <span class="text-truncate">{{ $__m->titre }}</span>
                </a>
            @empty
                <div class="small text-muted mb-1">Missions publiées chaque lundi.</div>
            @endforelse
            <div class="d-flex flex-wrap gap-2 small mt-2 text-muted">
                <span><i class="far fa-calendar me-1"></i>Classement {{ $__vendredi->isToday() ? 'aujourd\'hui' : $__vendredi->translatedFormat('l') }}</span>
                <span>·</span><a href="{{ route('challenge.moi') }}">Mon challenge</a><span>·</span><a href="{{ route('challenge.reglement') }}">Règles</a>
            </div>
        </div>
    @endif
</div>
@include('social._podium-styles')
