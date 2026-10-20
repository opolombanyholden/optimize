{{-- En-tête commun des pages de supervision (lecture seule, journalisée) --}}
@php $svNom = \App\Http\Controllers\FiltreCollaborateurController::nom($cible); @endphp
<div class="sv-entete">
    <div>
        <div class="sv-sur">Supervision · lecture seule</div>
        <h1 class="sv-titre">{{ $titre }} de {{ $svNom }}</h1>
        <p class="sv-note"><i class="fas fa-shield-halved me-1"></i>Consultation réservée au super-admin et inscrite au journal. Rien n'est envoyé ni marqué comme lu.</p>
    </div>
    <nav class="sv-onglets">
        <a href="{{ route('supervision.messagerie', $cible->id) }}" class="{{ request()->routeIs('supervision.messagerie') ? 'actif' : '' }}"><i class="fas fa-comments me-1"></i>Messagerie</a>
        <a href="{{ route('supervision.mails', $cible->id) }}" class="{{ request()->routeIs('supervision.mail*') ? 'actif' : '' }}"><i class="fas fa-envelope me-1"></i>Mails</a>
    </nav>
</div>

@push('styles')
<style>
.sv-entete { display:flex; flex-wrap:wrap; justify-content:space-between; align-items:flex-end; gap:1rem; margin-bottom:1rem; }
.sv-sur { font-size:.7rem; text-transform:uppercase; letter-spacing:.06em; font-weight:700; color:#0D9488; }
.sv-titre { font-size:1.35rem; font-weight:800; color:#0F172A; margin:.1rem 0 .25rem; }
.sv-note { font-size:.8rem; color:#64748B; margin:0; }
.sv-onglets { display:flex; gap:.35rem; }
.sv-onglets a { padding:.4rem .8rem; border-radius:8px; border:1px solid #E2E8F0; color:#475569; font-weight:600; font-size:.85rem; text-decoration:none; background:#fff; }
.sv-onglets a.actif { background:#0D9488; border-color:#0D9488; color:#fff; }
.sv-carte { background:#fff; border:1px solid #E2E8F0; border-radius:12px; overflow:hidden; }
.sv-vide { padding:2.5rem 1rem; text-align:center; color:#94A3B8; font-size:.9rem; }
</style>
@endpush
