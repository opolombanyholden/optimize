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
    // Filtres : le correspondant est l'expéditeur, ou le destinataire dans les dossiers d'envoi
    $libCorresp = $estEnvoyes ? 'Destinataire' : 'Expéditeur';
    $tris = ['date_desc' => 'Plus récents', 'date_asc' => 'Plus anciens',
             'de_asc' => $libCorresp.' A → Z', 'de_desc' => $libCorresp.' Z → A',
             'objet_asc' => 'Objet A → Z', 'objet_desc' => 'Objet Z → A'];
    $triCourant = $filtres['tri'] ?? 'date_desc';
    $nbFiltres = collect([$filtres['de'], $filtres['objet'], $filtres['du'] || $filtres['au'] ? 1 : null])->filter()->count();
    $chercheOuFiltre = $q || $nbFiltres;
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
            <div class="d-flex gap-1 flex-wrap wm-outils">
                <input type="search" name="q" form="wmFiltres" value="{{ $q }}" class="form-control form-control-sm wm-recherche" placeholder="Rechercher…" aria-label="Rechercher dans les mails">
                <button class="btn btn-sm btn-outline-secondary" form="wmFiltres" title="Rechercher"><i class="fas fa-search"></i></button>
                <select name="tri" form="wmFiltres" class="form-select form-select-sm wm-tri" aria-label="Trier les mails" onchange="this.form.submit()">
                    @foreach($tris as $cle => $lib)
                    <option value="{{ $cle }}" @selected($triCourant === $cle)>{{ $lib }}</option>
                    @endforeach
                </select>
                <button type="button" class="btn btn-sm {{ $nbFiltres ? 'btn-primary' : 'btn-outline-secondary' }}" data-bs-toggle="collapse" data-bs-target="#wmPanneauFiltres" aria-expanded="{{ $nbFiltres ? 'true' : 'false' }}" aria-controls="wmPanneauFiltres">
                    <i class="fas fa-filter me-1"></i>Filtres @if($nbFiltres)<span class="badge text-bg-light ms-1">{{ $nbFiltres }}</span>@endif
                </button>
            </div>
            <a href="{{ route('intranet.mails.index', ['compte' => $compte->id, 'dossier' => $dossier]) }}" class="btn btn-sm btn-outline-secondary" title="Actualiser"><i class="fas fa-rotate-right"></i></a>
            @if($estCorbeille && !empty($liste['messages']))
            <form action="{{ route('intranet.mails.vider-corbeille', $compte) }}" method="POST" onsubmit="return confirm('Vider la corbeille ? Ses {{ $liste['total'] }} message(s) seront supprimés définitivement.');">@csrf
                <button class="btn btn-sm btn-outline-danger"><i class="fas fa-dumpster me-1"></i>Vider la corbeille</button>
            </form>
            @endif
        </div>

        <div class="collapse {{ $nbFiltres ? 'show' : '' }}" id="wmPanneauFiltres">
            <form id="wmFiltres" method="GET" action="{{ route('intranet.mails.index') }}" class="wm-filtres">
                <input type="hidden" name="compte" value="{{ $compte->id }}">
                <input type="hidden" name="dossier" value="{{ $dossier }}">
                <div class="wm-filtre">
                    <label for="wmFDe">{{ $libCorresp }}</label>
                    <input type="text" id="wmFDe" name="de" value="{{ $filtres['de'] }}" class="form-control form-control-sm" placeholder="Nom ou adresse mail">
                </div>
                <div class="wm-filtre">
                    <label for="wmFObjet">Objet</label>
                    <input type="text" id="wmFObjet" name="objet" value="{{ $filtres['objet'] }}" class="form-control form-control-sm" placeholder="Mot de l'objet">
                </div>
                <div class="wm-filtre wm-filtre-date">
                    <label for="wmFDu">Du</label>
                    <input type="date" id="wmFDu" name="du" value="{{ $filtres['du'] }}" class="form-control form-control-sm">
                </div>
                <div class="wm-filtre wm-filtre-date">
                    <label for="wmFAu">Au</label>
                    <input type="date" id="wmFAu" name="au" value="{{ $filtres['au'] }}" class="form-control form-control-sm">
                </div>
                <div class="wm-filtre-actions">
                    <button class="btn btn-sm btn-primary"><i class="fas fa-check me-1"></i>Filtrer</button>
                    @if($nbFiltres)
                    <a href="{{ route('intranet.mails.index', array_filter(['compte' => $compte->id, 'dossier' => $dossier, 'q' => $q ?: null, 'tri' => $filtres['tri']])) }}" class="btn btn-sm btn-outline-secondary">Effacer les filtres</a>
                    @endif
                </div>
            </form>
        </div>

        @if(!empty($liste['tri_limite']))
            <div class="alert alert-warning mx-3 mt-2 mb-0 py-2" style="font-size:.8rem;">
                <i class="fas fa-circle-info me-1"></i>Trop de messages pour les trier par {{ str_starts_with($triCourant, 'objet') ? 'objet' : mb_strtolower($libCorresp) }} : ils sont affichés du plus récent au plus ancien. Affinez avec les filtres (période, {{ mb_strtolower($libCorresp) }}…) pour trier.
            </div>
        @endif

        @if($erreur)
            <div class="alert alert-danger m-3" style="font-size:.85rem;">
                <strong><i class="fas fa-triangle-exclamation me-1"></i>Impossible d'accéder à la boîte {{ $compte->email }}.</strong>
                <div class="mt-1">{{ $erreur }}</div>
                <a href="{{ route('mon-profil.index') }}#comptes-mail" class="btn btn-sm btn-outline-danger mt-2">Vérifier les paramètres du compte</a>
            </div>
        @elseif(empty($liste['messages']))
            <div class="empty-state">
                <i class="fas {{ $chercheOuFiltre ? 'fa-magnifying-glass' : 'fa-inbox' }}"></i>
                <p>{{ $nbFiltres ? 'Aucun message ne correspond à ces critères.' : ($q ? 'Aucun message ne correspond à « '.$q.' ».' : 'Aucun message dans ce dossier.') }}</p>
            </div>
        @else
            <form id="wmSelection" action="{{ route('intranet.mails.supprimer', $compte) }}" method="POST" data-definitif="{{ $definitif ? 1 : 0 }}">@csrf
            <input type="hidden" name="dossier" value="{{ $dossier }}">
            <input type="hidden" name="page" value="{{ $page }}">
            @foreach($etat as $cle => $val)<input type="hidden" name="{{ $cle }}" value="{{ $val }}">@endforeach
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
                    <a class="btn btn-sm btn-outline-secondary {{ $page <= 1 ? 'disabled' : '' }}" href="{{ route('intranet.mails.index', ['compte' => $compte->id, 'dossier' => $dossier, 'page' => $page - 1] + $etat) }}"><i class="fas fa-chevron-left"></i></a>
                    <a class="btn btn-sm btn-outline-secondary {{ $page >= $pages ? 'disabled' : '' }}" href="{{ route('intranet.mails.index', ['compte' => $compte->id, 'dossier' => $dossier, 'page' => $page + 1] + $etat) }}"><i class="fas fa-chevron-right"></i></a>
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
