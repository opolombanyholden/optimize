@extends('layouts.app')
@section('title', 'Annuaire — Collaborateurs')

@section('breadcrumb')
<ol class="breadcrumb mb-0" style="font-size:.78rem;">
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Intranet</a></li>
    <li class="breadcrumb-item">Annuaire</li>
    <li class="breadcrumb-item active">Collaborateurs</li>
</ol>
@endsection

@php
    $palette = ['#7C3AED', '#059669', '#D97706', '#0891B2', '#0D9488', '#4F46E5', '#DB2777', '#16A34A'];
    $initiales = fn($u) => mb_strtoupper(mb_substr($u->prenoms ?: $u->name, 0, 1).mb_substr($u->name, 0, 1));
    $entite = fn($u) => $u->entites->firstWhere('pivot.est_principal', true) ?? $u->entites->first();
    $lieu = function ($u, $e) {
        $morceaux = array_filter([$u->bureau, $e?->batiment ? 'Bât. '.$e->batiment : null, $e?->etage !== null && $e?->etage !== '' ? 'Ét. '.$e->etage : null, $e?->porte ? 'Porte '.$e->porte : null]);
        return implode(' · ', $morceaux);
    };
    $url = fn(array $p) => route('intranet.annuaire.collaborateurs.index', array_filter(array_merge(request()->except('page'), $p), fn($v) => $v !== null && $v !== ''));
    $puces = [
        [null, 'Tous', $stats['total'], 'fa-users'],
        ['en_ligne', 'En ligne', $stats['en_ligne'], 'fa-circle'],
    ];
    if ($stats['mes_entites']) $puces[] = ['mes_entites', 'Mes entités', null, 'fa-building-user'];
    if ($stats['mes_equipes']) $puces[] = ['mes_equipes', 'Mes équipes', null, 'fa-people-group'];
    if ($stats['sans_entite'] && auth()->user()->can('update:employee')) $puces[] = ['sans_entite', 'Sans entité', $stats['sans_entite'], 'fa-circle-question'];
    $moiId = auth()->id();
@endphp

@section('content')
<div class="an-page">
    {{-- En-tête --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
        <div class="d-flex align-items-center gap-3">
            <span class="an-titre-ic"><i class="fas fa-address-book"></i></span>
            <div>
                <h1 class="an-titre">Annuaire des collaborateurs</h1>
                <div class="an-sous">{{ $stats['total'] }} collaborateurs · {{ $stats['entites'] }} entités · <span class="an-enligne-txt"><i class="fas fa-circle"></i> {{ $stats['en_ligne'] }} en ligne</span></div>
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('intranet.annuaire.services.index') }}" class="btn btn-light btn-sm"><i class="fas fa-sitemap me-1"></i>Entités</a>
            <a href="{{ route('intranet.annuaire.equipes.index') }}" class="btn btn-light btn-sm"><i class="fas fa-people-group me-1"></i>Équipes</a>
        </div>
    </div>

    {{-- Recherche et filtres --}}
    <form method="GET" class="an-recherche mb-3" role="search">
        @foreach(['mode' => $mode, 'lettre' => $lettre, 'tri' => $tri !== 'nom' ? $tri : null, 'vue' => $vue !== 'cards' ? $vue : null] as $k => $v)
            @if($v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif
        @endforeach
        <div class="an-champ">
            <i class="fas fa-magnifying-glass"></i>
            <input type="search" name="q" value="{{ $q }}" placeholder="Rechercher un nom, un poste, un email, un numéro, un bureau…" aria-label="Rechercher un collaborateur" autocomplete="off">
            <button class="btn an-btn"><i class="fas fa-magnifying-glass d-sm-none"></i><span class="d-none d-sm-inline">Rechercher</span></button>
        </div>
        @php $nbSelect = collect([request('service'), $typeEntite, request('equipe')])->filter()->count(); @endphp
        <button type="button" class="btn btn-sm btn-light w-100 mt-2 d-md-none" data-bs-toggle="collapse" data-bs-target="#anFiltres" aria-expanded="{{ $nbSelect ? 'true' : 'false' }}" aria-controls="anFiltres">
            <i class="fas fa-sliders me-1"></i>Filtres par entité, type, équipe @if($nbSelect)<span class="badge bg-info">{{ $nbSelect }}</span>@endif
        </button>
        <div class="row g-2 mt-1 collapse d-md-flex {{ $nbSelect ? 'show' : '' }}" id="anFiltres">
            <div class="col-md-5">
                <select name="service" class="form-select form-select-sm" aria-label="Entité" onchange="this.form.submit()">
                    <option value="">Toutes les entités</option>
                    @foreach($services as $s)<option value="{{ $s->id }}" @selected((string) request('service') === (string) $s->id)>{{ $s->label }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-3">
                <select name="type_entite" class="form-select form-select-sm" aria-label="Type d'entité" onchange="this.form.submit()">
                    <option value="">Tous les types d'entité</option>
                    @foreach($types as $t)<option value="{{ $t->id }}" @selected((string) $typeEntite === (string) $t->id)>{{ \Illuminate\Support\Str::ucfirst(mb_strtolower($t->label)) }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-4">
                <select name="equipe" class="form-select form-select-sm" aria-label="Équipe" onchange="this.form.submit()">
                    <option value="">Toutes les équipes</option>
                    @foreach($equipes as $eq)<option value="{{ $eq->id }}" @selected((string) request('equipe') === (string) $eq->id)>{{ $eq->nom }}</option>@endforeach
                </select>
            </div>
        </div>
    </form>

    {{-- Raccourcis --}}
    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
        @foreach($puces as [$m, $lib, $n, $ic])
            <a href="{{ $url(['mode' => $m]) }}" class="an-puce {{ $mode === $m ? 'actif' : '' }} {{ $m === 'en_ligne' ? 'enligne' : '' }}"><i class="fas {{ $ic }}"></i>{{ $lib }}@if($n !== null)<span>{{ $n }}</span>@endif</a>
        @endforeach
        @if($filtres)<a href="{{ route('intranet.annuaire.collaborateurs.index', array_filter(['vue' => $vue !== 'cards' ? $vue : null])) }}" class="an-effacer"><i class="fas fa-xmark me-1"></i>Effacer les filtres</a>@endif
    </div>

    {{-- Initiales --}}
    <nav class="an-az mb-3" aria-label="Initiale du {{ $tri === 'prenom' ? 'prénom' : 'nom' }}">
        <a href="{{ $url(['lettre' => null]) }}" class="{{ !$lettre ? 'actif' : '' }}">Tous</a>
        @foreach(range('A', 'Z') as $l)
            @if(isset($lettres[$l]))<a href="{{ $url(['lettre' => $l]) }}" class="{{ $lettre === $l ? 'actif' : '' }}">{{ $l }}</a>
            @else<span aria-hidden="true">{{ $l }}</span>@endif
        @endforeach
    </nav>

    {{-- Barre de résultats --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
        <div class="small text-muted">
            @if($users->total())<b class="text-dark">{{ $users->total() }}</b> collaborateur{{ $users->total() > 1 ? 's' : '' }}@if($users->lastPage() > 1) · {{ $users->firstItem() }}–{{ $users->lastItem() }}@endif
            @else Aucun résultat @endif
        </div>
        <div class="d-flex align-items-center gap-2">
            <div class="btn-group btn-group-sm" role="group" aria-label="Tri">
                <a href="{{ $url(['tri' => null, 'lettre' => null]) }}" class="btn {{ $tri === 'nom' ? 'btn-dark' : 'btn-light' }}">Nom</a>
                <a href="{{ $url(['tri' => 'prenom', 'lettre' => null]) }}" class="btn {{ $tri === 'prenom' ? 'btn-dark' : 'btn-light' }}">Prénom</a>
            </div>
            <div class="btn-group btn-group-sm" role="group" aria-label="Affichage">
                <a href="{{ $url(['vue' => null]) }}" class="btn {{ $vue === 'cards' ? 'btn-dark' : 'btn-light' }}" title="Fiches"><i class="fas fa-grip"></i></a>
                <a href="{{ $url(['vue' => 'table']) }}" class="btn {{ $vue === 'table' ? 'btn-dark' : 'btn-light' }}" title="Liste"><i class="fas fa-list"></i></a>
            </div>
        </div>
    </div>

    @if($users->count())
        @if($vue === 'cards')
        <div class="an-grille">
            @foreach($users as $u)
                @php $e = $entite($u); $lieuU = $lieu($u, $e); $tel = $u->contact ?: $e?->tel_interne; $mail = $u->email_interne ?: $u->email; @endphp
                <article class="an-carte">
                    <a href="{{ route('intranet.annuaire.collaborateurs.show', $u) }}" class="an-lien" aria-label="Profil de {{ trim($u->prenoms.' '.$u->name) }}"></a>
                    <div class="d-flex gap-3 align-items-start">
                        <div class="an-av-wrap">
                            @if($u->photoUrl())<img src="{{ $u->photoUrl() }}" alt="" class="an-av" loading="lazy">
                            @else<span class="an-av an-av-ini" style="background:{{ $palette[$u->id % 8] }};">{{ $initiales($u) }}</span>@endif
                            @if($u->estEnLigne())<span class="an-point" title="En ligne"></span>@endif
                        </div>
                        <div class="min-w-0 flex-grow-1">
                            <div class="an-prenom">{{ $u->prenoms }}</div>
                            <div class="an-nom">{{ $u->name }}</div>
                            @if($u->poste)<div class="an-poste">{{ $u->poste }}</div>@endif
                        </div>
                    </div>
                    <div class="an-infos">
                        @if($e)<div class="an-entite" title="{{ $e->label }}"><i class="fas fa-sitemap"></i><span>{{ $e->label }}</span></div>@endif
                        @if($lieuU)<div><i class="fas fa-location-dot"></i><span>{{ $lieuU }}</span></div>@endif
                        @if($tel)<div><i class="fas fa-phone"></i><span>{{ $tel }}</span></div>@endif
                    </div>
                    <div class="an-actions">
                        @if($mail)
                            <a href="{{ route('intranet.mails.create', ['a' => $mail]) }}" title="Écrire un mail à {{ $mail }}"><i class="fas fa-envelope"></i><span>Mail</span></a>
                        @endif
                        @if($u->id !== $moiId)
                            <form method="POST" action="{{ route('intranet.messagerie.demarrer', $u) }}">@csrf<button type="submit" title="Message instantané"><i class="fas fa-comment-dots"></i><span>Message</span></button></form>
                        @endif
                        @if($tel)<a href="tel:{{ preg_replace('/[^\d+]/', '', $tel) }}" title="Appeler le {{ $tel }}"><i class="fas fa-phone"></i><span>Appeler</span></a>@endif
                        @if($mail)<button type="button" class="an-copier" data-copier="{{ $mail }}" title="Copier l'adresse {{ $mail }}"><i class="far fa-copy"></i></button>@endif
                    </div>
                </article>
            @endforeach
        </div>
        @else
        <div class="card data-card"><div class="table-responsive">
            <table class="table table-hover align-middle mb-0 an-table">
                <thead><tr><th class="ps-3">Collaborateur</th><th>Entité</th><th>Contact</th><th class="d-none d-lg-table-cell">Bureau</th><th class="text-end pe-3">Actions</th></tr></thead>
                <tbody>
                @foreach($users as $u)
                    @php $e = $entite($u); $tel = $u->contact ?: $e?->tel_interne; $mail = $u->email_interne ?: $u->email; @endphp
                    <tr>
                        <td class="ps-3"><a href="{{ route('intranet.annuaire.collaborateurs.show', $u) }}" class="d-flex align-items-center gap-2 text-decoration-none text-reset">
                            <span class="an-av-wrap">@if($u->photoUrl())<img src="{{ $u->photoUrl() }}" alt="" class="an-av an-av-sm" loading="lazy">@else<span class="an-av an-av-sm an-av-ini" style="background:{{ $palette[$u->id % 8] }};">{{ $initiales($u) }}</span>@endif
                                @if($u->estEnLigne())<span class="an-point"></span>@endif</span>
                            <span class="min-w-0"><span class="fw-semibold d-block">{{ $u->prenoms }} <span class="text-uppercase">{{ $u->name }}</span></span><span class="small text-muted d-block text-truncate" style="max-width:280px;">{{ $u->poste ?: '—' }}</span></span>
                        </a></td>
                        <td class="small">{{ $e?->label ?? '—' }}</td>
                        <td class="small">@if($mail)<div class="text-truncate" style="max-width:240px;">{{ $mail }}</div>@endif @if($tel)<div class="text-muted">{{ $tel }}</div>@endif</td>
                        <td class="small d-none d-lg-table-cell">{{ $lieu($u, $e) ?: '—' }}</td>
                        <td class="text-end pe-3 text-nowrap an-table-actions">
                            @if($mail)<a href="{{ route('intranet.mails.create', ['a' => $mail]) }}" class="btn btn-sm btn-light" title="Mail"><i class="fas fa-envelope"></i></a>@endif
                            @if($u->id !== $moiId)<form method="POST" action="{{ route('intranet.messagerie.demarrer', $u) }}" class="d-inline">@csrf<button class="btn btn-sm btn-light" title="Message instantané"><i class="fas fa-comment-dots"></i></button></form>@endif
                            @if($tel)<a href="tel:{{ preg_replace('/[^\d+]/', '', $tel) }}" class="btn btn-sm btn-light" title="Appeler"><i class="fas fa-phone"></i></a>@endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div></div>
        @endif

        {{-- Pagination --}}
        @if($users->lastPage() > 1)
        <nav class="d-flex justify-content-center mt-4" aria-label="Pages">
            <ul class="pagination pagination-sm mb-0 flex-wrap">
                <li class="page-item {{ $users->onFirstPage() ? 'disabled' : '' }}"><a class="page-link" href="{{ $users->previousPageUrl() ?? '#' }}" aria-label="Page précédente">‹ Précédente</a></li>
                @foreach($users->getUrlRange(max(1, $users->currentPage() - 2), min($users->lastPage(), $users->currentPage() + 2)) as $page => $lien)
                    <li class="page-item {{ $page === $users->currentPage() ? 'active' : '' }}"><a class="page-link" href="{{ $lien }}">{{ $page }}</a></li>
                @endforeach
                <li class="page-item {{ $users->hasMorePages() ? '' : 'disabled' }}"><a class="page-link" href="{{ $users->nextPageUrl() ?? '#' }}" aria-label="Page suivante">Suivante ›</a></li>
            </ul>
        </nav>
        <div class="text-center small text-muted mt-2">Page {{ $users->currentPage() }} sur {{ $users->lastPage() }}</div>
        @endif
    @else
        <div class="card data-card"><div class="card-body text-center py-5">
            <span class="an-titre-ic mx-auto mb-3"><i class="fas fa-user-slash"></i></span>
            <h5 class="mb-1">Aucun collaborateur ne correspond</h5>
            <p class="text-muted mb-3">Vérifiez l'orthographe ou élargissez la recherche.</p>
            <a href="{{ route('intranet.annuaire.collaborateurs.index') }}" class="btn btn-light"><i class="fas fa-rotate-left me-1"></i>Effacer les filtres</a>
        </div></div>
    @endif
</div>
@endsection

@push('styles')
<style>
.an-page { --an:#0891B2; --an-fonce:#0E7490; --an-pale:#ECFEFF; }
.an-titre-ic { width:46px; height:46px; border-radius:14px; display:grid; place-items:center; color:#fff; font-size:1.15rem; background:linear-gradient(135deg,var(--an),var(--an-fonce)); box-shadow:0 6px 16px rgba(8,145,178,.25); }
.an-titre { font-size:1.35rem; font-weight:800; color:#0F172A; margin:0; letter-spacing:-.01em; }
.an-sous { font-size:.82rem; color:#64748B; }
.an-enligne-txt { color:#059669; font-weight:600; } .an-enligne-txt i { font-size:.5rem; vertical-align:middle; }

.an-recherche { background:#fff; border:1px solid #E2E8F0; border-radius:16px; padding:.9rem; box-shadow:0 1px 3px rgba(15,23,42,.04); }
.an-champ { display:flex; align-items:center; gap:.6rem; border:1.5px solid #CBD5E1; border-radius:12px; padding:.2rem .25rem .2rem .9rem; background:#fff; transition:border-color .15s, box-shadow .15s; }
.an-champ:focus-within { border-color:var(--an); box-shadow:0 0 0 4px rgba(8,145,178,.12); }
.an-champ > i { color:#94A3B8; }
.an-champ input { flex:1; min-width:0; border:0; outline:0; font-size:.95rem; padding:.45rem 0; background:transparent; }
.an-btn { background:var(--an); color:#fff; border-radius:9px; font-weight:600; padding:.42rem 1rem; }
.an-btn:hover { background:var(--an-fonce); color:#fff; }

.an-puce { display:inline-flex; align-items:center; gap:.4rem; padding:.32rem .75rem; border-radius:999px; font-size:.78rem; font-weight:600; color:#334155; background:#fff; border:1px solid #E2E8F0; text-decoration:none; }
.an-puce i { font-size:.75rem; color:#94A3B8; }
.an-puce span { background:#F1F5F9; border-radius:999px; padding:0 .45rem; font-size:.7rem; }
.an-puce:hover { border-color:var(--an); color:var(--an-fonce); }
.an-puce.actif { background:var(--an); border-color:var(--an); color:#fff; } .an-puce.actif i { color:#fff; } .an-puce.actif span { background:rgba(255,255,255,.25); }
.an-puce.enligne i { color:#10B981; font-size:.5rem; } .an-puce.enligne.actif i { color:#fff; }
.an-effacer { font-size:.78rem; color:#64748B; text-decoration:none; margin-left:.25rem; } .an-effacer:hover { color:#DC2626; }

.an-az { display:flex; flex-wrap:wrap; gap:.2rem; }
.an-az a, .an-az span { min-width:28px; height:28px; padding:0 .35rem; border-radius:8px; display:inline-grid; place-items:center; font-size:.76rem; font-weight:700; text-decoration:none; }
.an-az a { color:#0E7490; background:#fff; border:1px solid #E2E8F0; }
.an-az a:hover { border-color:var(--an); }
.an-az a.actif { background:var(--an); color:#fff; border-color:var(--an); }
.an-az span { color:#CBD5E1; }

.an-grille { display:grid; grid-template-columns:repeat(auto-fill, minmax(255px, 1fr)); gap:.9rem; }
.an-carte { position:relative; background:#fff; border:1px solid #E2E8F0; border-radius:16px; padding:1rem 1rem .75rem; display:flex; flex-direction:column; gap:.7rem; transition:box-shadow .15s, transform .15s, border-color .15s; }
.an-carte:hover { box-shadow:0 10px 24px rgba(15,23,42,.08); transform:translateY(-2px); border-color:#BAE6FD; }
.an-lien { position:absolute; inset:0; border-radius:16px; z-index:1; }
.an-lien:focus-visible { outline:3px solid var(--an); outline-offset:2px; }
.an-av-wrap { position:relative; flex-shrink:0; display:inline-block; }
.an-av { width:56px; height:56px; border-radius:50%; object-fit:cover; display:block; }
.an-av-sm { width:36px; height:36px; }
.an-av-ini { display:grid; place-items:center; color:#fff; font-weight:700; font-size:1.05rem; }
.an-av-sm.an-av-ini { font-size:.75rem; }
.an-point { position:absolute; right:1px; bottom:1px; width:13px; height:13px; border-radius:50%; background:#10B981; border:2.5px solid #fff; }
.an-av-sm + .an-point { width:10px; height:10px; border-width:2px; right:-1px; bottom:-1px; }
.an-prenom { font-size:.82rem; color:#475569; line-height:1.2; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.an-nom { font-size:.95rem; font-weight:800; color:#0F172A; text-transform:uppercase; letter-spacing:.01em; line-height:1.2; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; }
.an-poste { font-size:.76rem; color:#64748B; margin-top:.2rem; line-height:1.3; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; }
.an-infos { display:grid; gap:.3rem; font-size:.76rem; color:#475569; margin-top:auto; }
.an-infos > div { display:flex; gap:.45rem; align-items:baseline; min-width:0; }
.an-infos i { width:13px; color:#94A3B8; font-size:.72rem; flex-shrink:0; }
.an-infos span { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.an-entite { color:var(--an-fonce); font-weight:600; } .an-entite i { color:var(--an); }
.an-actions { position:relative; z-index:2; display:flex; gap:.35rem; border-top:1px solid #F1F5F9; padding-top:.6rem; }
.an-actions form { display:contents; }
.an-actions a, .an-actions button { flex:1; display:inline-flex; align-items:center; justify-content:center; gap:.35rem; height:32px; border-radius:9px; border:0; background:#F1F5F9; color:#334155; font-size:.74rem; font-weight:600; text-decoration:none; cursor:pointer; }
.an-actions a:hover, .an-actions button:hover { background:var(--an-pale); color:var(--an-fonce); }
.an-actions .an-copier { flex:0 0 34px; }
.an-actions .an-copier.ok { background:#DCFCE7; color:#047857; }
.an-table thead th { font-size:.72rem; text-transform:uppercase; letter-spacing:.05em; color:#64748B; font-weight:700; background:#F8FAFC; }
.an-table-actions .btn { width:32px; height:32px; padding:0; display:inline-grid; place-items:center; }
.an-table-actions form { display:inline; }
@media (max-width: 767.98px) {
    .an-az { flex-wrap:nowrap; overflow-x:auto; padding-bottom:.25rem; scrollbar-width:thin; }
    .an-az a, .an-az span { flex-shrink:0; }
}
@media (max-width: 575.98px) {
    .an-grille { grid-template-columns:1fr; }
    .an-titre { font-size:1.15rem; }
    .an-actions span { display:none; }
    .an-btn { padding:.42rem .7rem; }
}
@media (prefers-reduced-motion: reduce) { .an-carte { transition:none; } .an-carte:hover { transform:none; } }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('click', function (e) {
    const b = e.target.closest('[data-copier]'); if (!b) return;
    const t = b.dataset.copier, ic = b.querySelector('i');
    const fait = () => { b.classList.add('ok'); ic.className = 'fas fa-check'; setTimeout(() => { b.classList.remove('ok'); ic.className = 'far fa-copy'; }, 1500); };
    (navigator.clipboard ? navigator.clipboard.writeText(t) : Promise.reject()).then(fait).catch(() => { window.prompt('Adresse email :', t); });
});
</script>
@endpush
