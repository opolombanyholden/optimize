{{-- Encart du fil : les 5 plus actifs du mois + ma position --}}
@php
    [$__d, $__f, $__p] = \App\Services\Engagement::mois();
    $__cl = \App\Services\Engagement::classement($__d, $__f);
    $__top = $__cl->take(5);
    $__u = \App\Models\User::query()->withoutGlobalScopes()->whereIn('id', $__top->pluck('user_id'))->get(['id', 'name', 'prenoms', 'profile_photo_path', 'photo_statut'])->keyBy('id');
    $__moi = \App\Services\Engagement::position($__cl, auth()->id());
@endphp
<div class="sc-side-card mb-3">
    <div class="sc-side-title"><i class="fas fa-trophy" style="color:#D97706;"></i> Les plus actifs du mois</div>
    @forelse($__top as $l)
        @php $u = $__u[$l['user_id']] ?? null; @endphp
        <a href="{{ route('social.classement') }}" class="d-flex align-items-center gap-2 text-decoration-none mb-2" style="color:#0F172A;font-size:.85rem;">
            <span style="width:20px;text-align:center;font-weight:800;color:{{ [1 => '#D97706', 2 => '#64748B', 3 => '#B45309'][$l['rang']] ?? '#94A3B8' }};">{{ $l['rang'] }}</span>
            @include('social._avatar-actif', ['u' => $u, 't' => 28])
            <span class="flex-grow-1 text-truncate">{{ trim(($u->prenoms ?? '').' '.($u->name ?? '')) }}</span>
            <strong style="font-variant-numeric:tabular-nums;color:#4F46E5;">{{ $l['points'] }}</strong>
        </a>
    @empty
        <p class="text-muted mb-2" style="font-size:.82rem;">Le podium est à prendre ce mois-ci !</p>
    @endforelse
    @if($__moi && $__moi['rang'] > 5)<div class="small text-muted mb-2">Vous êtes {{ $__moi['rang'] }}<sup>e</sup> avec {{ $__moi['points'] }} points.</div>@endif
    <a href="{{ route('social.classement') }}" class="small fw-semibold text-decoration-none">Voir le classement <i class="fas fa-arrow-right ms-1"></i></a>
</div>
<style>.cl-av { border-radius:50%; background:linear-gradient(135deg,#4F46E5,#7C3AED); color:#fff; font-weight:700; display:inline-flex; align-items:center; justify-content:center; overflow:hidden; flex-shrink:0; } .cl-av img { width:100%; height:100%; object-fit:cover; }</style>
