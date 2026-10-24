{{-- Navigation du challenge (« Les plus actifs ») --}}
@php
    $__u = auth()->user();
    $__onglets = [['challenge.index', 'Classements', 'fa-trophy'], ['challenge.moi', 'Mon challenge', 'fa-user-astronaut'], ['challenge.reglement', 'Règlement', 'fa-scale-balanced']];
    if ($__u->can('update:challenge') || $__u->can('validate:challenge') || $__u->can('export:challenge')) $__onglets[] = ['challenge.gestion.index', 'Pilotage', 'fa-sliders'];
@endphp
<ul class="nav ch-nav mb-3">
    @foreach($__onglets as [$r, $lib, $ic])
        <li class="nav-item"><a class="nav-link {{ request()->routeIs($r === 'challenge.gestion.index' ? 'challenge.gestion.*' : $r) ? 'active' : '' }}" href="{{ route($r) }}"><i class="fas {{ $ic }} me-1"></i>{{ $lib }}</a></li>
    @endforeach
</ul>
@once
@push('styles')
<style>
.ch-nav { gap:.35rem; border-bottom:1px solid #E2E8F0; }
.ch-nav .nav-link { color:#64748B; font-weight:600; font-size:.85rem; border-radius:10px 10px 0 0; padding:.55rem .9rem; border-bottom:2px solid transparent; }
.ch-nav .nav-link.active { color:#4F46E5; border-bottom-color:#4F46E5; background:#F5F3FF; }
.ch-hero { border-radius:18px; padding:1.25rem 1.4rem !important; /* le thème mobile annule le padding horizontal des blocs pleine largeur */ color:#fff; background:radial-gradient(circle at 85% 20%, rgba(255,255,255,.18), transparent 45%), linear-gradient(135deg,#4F46E5,#7C3AED 55%,#DB2777); position:relative; overflow:hidden; }
.ch-hero h1 { font-size:1.45rem; font-weight:800; margin:0; letter-spacing:-.01em; }
.ch-hero .sig { opacity:.9; font-style:italic; margin:.15rem 0 0; }
.ch-hero .ch-chips { display:flex; flex-wrap:wrap; gap:.5rem; margin-top:.9rem; }
.ch-hero .ch-chip { background:rgba(255,255,255,.16); border:1px solid rgba(255,255,255,.25); border-radius:999px; padding:.25rem .75rem; font-size:.78rem; font-weight:600; }
.cl-av { border-radius:50%; background:linear-gradient(135deg,#4F46E5,#7C3AED); color:#fff; font-weight:700; display:inline-flex; align-items:center; justify-content:center; overflow:hidden; flex-shrink:0; }
.cl-av img { width:100%; height:100%; object-fit:cover; }
.ch-jauge { height:8px; border-radius:8px; background:#EEF2FF; overflow:hidden; }
.ch-jauge i { display:block; height:100%; border-radius:8px; background:linear-gradient(90deg,#4F46E5,#7C3AED); }
.ch-jauge.ext i { background:linear-gradient(90deg,#DB2777,#F59E0B); }
.ch-pts { font-variant-numeric:tabular-nums; font-weight:800; color:#4F46E5; }
.ch-mission { display:flex; gap:.75rem; padding:.7rem .9rem; border:1px solid #EEF2FF; border-radius:12px; background:#FAFAFF; }
.ch-mission .ic { width:34px; height:34px; border-radius:10px; display:grid; place-items:center; flex-shrink:0; color:#fff; }
.ch-badge-parcours { font-size:.68rem; font-weight:700; padding:.12rem .5rem; border-radius:999px; }
.ch-int { background:#EEF2FF; color:#4338CA; } .ch-ext { background:#FCE7F3; color:#BE185D; }
</style>
@endpush
@endonce
