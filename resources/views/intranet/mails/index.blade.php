@extends('layouts.app')

@php
    $dossierCourant = collect($dossiers)->firstWhere('nom', $dossier);
    $titre = $dossierCourant['libelle'] ?? $dossier;
    $estEnvoyes = ($dossierCourant['role'] ?? null) === 'sent' || ($dossierCourant['role'] ?? null) === 'drafts';
    $estBrouillons = ($dossierCourant['role'] ?? null) === 'drafts';   // un brouillon s'ouvre dans la rédaction
    // Dans la corbeille (ou sans corbeille sur le compte), supprimer efface définitivement
    $aCorbeille = collect($dossiers)->contains('role', 'trash');
    $estCorbeille = ($dossierCourant['role'] ?? null) === 'trash';
    $definitif = $estCorbeille || !$aCorbeille;
@endphp

@section('title', $titre.' — Mails')

@section('breadcrumb')
<ol class="breadcrumb mb-0">
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Intranet</a></li>
    <li class="breadcrumb-item"><a href="{{ route('intranet.mails.index', ['compte' => $compte->id]) }}">Mails professionnels</a></li>
    <li class="breadcrumb-item active">{{ $titre }}</li>
</ol>
@endsection

@include('intranet.mails._styles')

@section('content')
<div class="wm-wrap">
    @include('intranet.mails._side')

    <section class="wm-main">
        <div class="wm-toolbar">
            <h1 class="h6 mb-0 me-auto fw-bold" style="color:#1E293B;">{{ $titre }}
                <span class="text-muted fw-normal" style="font-size:.78rem;">· {{ $liste['total'] }} message(s)</span>
            </h1>
            <form method="GET" class="d-flex gap-1">
                <input type="hidden" name="compte" value="{{ $compte->id }}">
                <input type="hidden" name="dossier" value="{{ $dossier }}">
                <input type="search" name="q" value="{{ $q }}" class="form-control form-control-sm" style="width:220px;" placeholder="Rechercher…">
                <button class="btn btn-sm btn-outline-secondary" title="Rechercher"><i class="fas fa-search"></i></button>
            </form>
            <a href="{{ route('intranet.mails.index', ['compte' => $compte->id, 'dossier' => $dossier]) }}" class="btn btn-sm btn-outline-secondary" title="Actualiser"><i class="fas fa-rotate-right"></i></a>
            @if($estCorbeille && !empty($liste['messages']))
            <form action="{{ route('intranet.mails.vider-corbeille', $compte) }}" method="POST" onsubmit="return confirm('Vider la corbeille ? Ses {{ $liste['total'] }} message(s) seront supprimés définitivement.');">@csrf
                <button class="btn btn-sm btn-outline-danger"><i class="fas fa-dumpster me-1"></i>Vider la corbeille</button>
            </form>
            @endif
        </div>

        @if($erreur)
            <div class="alert alert-danger m-3" style="font-size:.85rem;">
                <strong><i class="fas fa-triangle-exclamation me-1"></i>Impossible d'accéder à la boîte {{ $compte->email }}.</strong>
                <div class="mt-1">{{ $erreur }}</div>
                <a href="{{ route('mon-profil.index') }}#comptes-mail" class="btn btn-sm btn-outline-danger mt-2">Vérifier les paramètres du compte</a>
            </div>
        @elseif(empty($liste['messages']))
            <div class="empty-state">
                <i class="fas {{ $q ? 'fa-magnifying-glass' : 'fa-inbox' }}"></i>
                <p>{{ $q ? 'Aucun message ne correspond à « '.$q.' ».' : 'Aucun message dans ce dossier.' }}</p>
            </div>
        @else
            <form id="wmSelection" action="{{ route('intranet.mails.supprimer', $compte) }}" method="POST" data-definitif="{{ $definitif ? 1 : 0 }}">@csrf
            <input type="hidden" name="dossier" value="{{ $dossier }}">
            <input type="hidden" name="page" value="{{ $page }}">
            @if($q)<input type="hidden" name="q" value="{{ $q }}">@endif
            <div class="wm-selbar">
                <input type="checkbox" class="form-check-input wm-check" id="wmTout" title="Tout sélectionner" aria-label="Sélectionner tous les messages de la page">
                <label for="wmTout" class="wm-selbar-info" id="wmSelInfo">Tout sélectionner</label>
                <button type="submit" class="btn btn-sm btn-outline-danger ms-auto" id="wmSupprimer" disabled>
                    <i class="fas fa-trash me-1"></i>{{ $definitif ? 'Supprimer définitivement' : 'Supprimer' }}
                </button>
            </div>
            @foreach($liste['messages'] as $m)
                @php
                    $personne = $estEnvoyes ? $m['a'] : $m['de'];
                    $sv = $m['message_id'] ? ($suivis[$m['message_id']] ?? null) : null;
                    $pr = $sv && $sv->priorite !== 'normale' ? \App\Models\Intranet\MailSuivi::PRIORITES[$sv->priorite] : null;
                @endphp
                <div class="wm-row {{ $m['vu'] ? '' : 'unread' }}">
                <input type="checkbox" class="form-check-input wm-check" name="uids[]" value="{{ $m['uid'] }}" aria-label="Sélectionner « {{ $m['sujet'] }} »">
                <a href="{{ $estBrouillons ? route('intranet.mails.create', ['compte' => $compte->id, 'mode' => 'brouillon', 'uid' => $m['uid'], 'dossier' => $dossier]) : route('intranet.mails.show', [$compte, $m['uid'], 'dossier' => $dossier]) }}" class="wm-lien">
                    <i class="fas fa-star wm-flag {{ $m['suivi'] ? 'on' : '' }}"></i>
                    <span class="wm-from" title="{{ $personne['email'] }}">{{ $estEnvoyes ? 'À : ' : '' }}{{ $personne['nom'] ?: $personne['email'] }}</span>
                    <span class="wm-subject">
                        @if($m['repondu'])<i class="fas fa-reply text-muted me-1" style="font-size:.7rem;" title="Répondu"></i>@endif
                        @if($pr)<span class="wm-prio" style="background:{{ $pr['fond'] }}; color:{{ $pr['couleur'] }};" title="Priorité {{ mb_strtolower($pr['libelle']) }}"><i class="fas {{ $pr['icone'] }}"></i></span>@endif
                        {{ $m['sujet'] }}
                        @if($m['pieces'])<i class="fas fa-paperclip text-muted ms-1" style="font-size:.72rem;" title="Pièce(s) jointe(s)"></i>@endif
                        @if($sv && $sv->liens_count)<span class="wm-tag" title="Lié à {{ $sv->liens_count }} élément(s)"><i class="fas fa-link me-1"></i>{{ $sv->liens_count }}</span>@endif
                        @if($sv?->categorie)<span class="wm-tag">{{ $sv->categorie }}</span>@endif
                        @if($sv?->echeance && $sv->statut !== 'traite')<span class="wm-tag {{ $sv->enRetard() ? 'retard' : '' }}" title="Échéance"><i class="fas fa-calendar-day me-1"></i>{{ $sv->echeance->translatedFormat('j M') }}</span>@endif
                    </span>
                    <span class="wm-date">{{ $m['date'] ? ($m['date']->isToday() ? $m['date']->format('H:i') : ($m['date']->isCurrentYear() ? $m['date']->translatedFormat('j M') : $m['date']->format('d/m/Y'))) : '' }}</span>
                </a>
                <button type="button" class="wm-row-suppr" data-uid="{{ $m['uid'] }}" title="{{ $definitif ? 'Supprimer définitivement' : 'Supprimer' }}" aria-label="Supprimer « {{ $m['sujet'] }} »"><i class="fas fa-trash"></i></button>
                </div>
            @endforeach
            </form>

            @if($pages > 1)
            <div class="d-flex justify-content-between align-items-center p-3" style="font-size:.8rem;">
                <span class="text-muted">Page {{ $page }} / {{ $pages }}</span>
                <div class="btn-group">
                    <a class="btn btn-sm btn-outline-secondary {{ $page <= 1 ? 'disabled' : '' }}" href="{{ route('intranet.mails.index', ['compte' => $compte->id, 'dossier' => $dossier, 'q' => $q ?: null, 'page' => $page - 1]) }}"><i class="fas fa-chevron-left"></i></a>
                    <a class="btn btn-sm btn-outline-secondary {{ $page >= $pages ? 'disabled' : '' }}" href="{{ route('intranet.mails.index', ['compte' => $compte->id, 'dossier' => $dossier, 'q' => $q ?: null, 'page' => $page + 1]) }}"><i class="fas fa-chevron-right"></i></a>
                </div>
            </div>
            @endif
        @endif
    </section>
</div>
@endsection

@push('scripts')
<script>
// Sélection et suppression des messages de la liste
(function () {
    const form = document.getElementById('wmSelection');
    if (!form) return;
    const tout = document.getElementById('wmTout'), info = document.getElementById('wmSelInfo'), bouton = document.getElementById('wmSupprimer');
    const cases = [...form.querySelectorAll('input[name="uids[]"]')];
    const definitif = form.dataset.definitif === '1';
    const maj = () => {
        const n = cases.filter(c => c.checked).length;
        tout.checked = n > 0 && n === cases.length;
        tout.indeterminate = n > 0 && n < cases.length;
        info.textContent = n ? n + ' sélectionné' + (n > 1 ? 's' : '') : 'Tout sélectionner';
        bouton.disabled = !n;
        cases.forEach(c => c.closest('.wm-row').classList.toggle('choisi', c.checked));
    };
    tout.addEventListener('change', () => { cases.forEach(c => c.checked = tout.checked); maj(); });
    cases.forEach(c => c.addEventListener('change', maj));
    const question = n => definitif
        ? (n > 1 ? 'Supprimer définitivement ces ' + n + ' messages ? Cette action est irréversible.' : 'Supprimer définitivement ce message ? Cette action est irréversible.')
        : (n > 1 ? 'Déplacer ces ' + n + ' messages dans la corbeille ?' : 'Déplacer ce message dans la corbeille ?');
    form.addEventListener('submit', e => {
        const n = cases.filter(c => c.checked).length;
        if (!n || !confirm(question(n))) e.preventDefault();
    });
    // Corbeille d'une ligne : ce message seulement
    form.querySelectorAll('.wm-row-suppr').forEach(b => b.addEventListener('click', () => {
        if (!confirm(question(1))) return;
        cases.forEach(c => c.checked = c.value === b.dataset.uid);
        form.submit();
    }));
    maj();
})();
</script>
@endpush
