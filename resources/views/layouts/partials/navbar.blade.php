{{-- ============================================================
     TOP NAVBAR — Contextuel selon le module actif
     ============================================================ --}}

@php
    $navMod = 'portal';
    if      (request()->routeIs('intranet.assistant.*', 'admin.assistant.*')) $navMod = 'ia';
    elseif  (request()->routeIs('finance.*'))    $navMod = 'finance';
    elseif  (request()->routeIs('rh.*'))         $navMod = 'rh';
    elseif  (request()->routeIs('appro.*'))      $navMod = 'appro';
    elseif  (request()->routeIs('mg.*'))         $navMod = 'mg';
    elseif  (request()->routeIs('projet.*'))     $navMod = 'projet';
    elseif  (request()->routeIs('intranet.projets.*'))  $navMod = 'projet';
    elseif  (request()->routeIs('intranet.taches.*'))   $navMod = 'projet';
    elseif  (request()->routeIs('intranet.rapports.*')) $navMod = 'projet';
    elseif  (request()->routeIs('objectifs.*'))  $navMod = 'objectifs';
    elseif  (request()->routeIs('systeme.*'))    $navMod = 'admin';
    elseif  (request()->routeIs('admin.referentiel-rh.*'))
        $navMod = in_array(\App\Http\Controllers\Admin\ReferentielRhController::groupeDe((string) request()->route('type')), ['Référentiels RH', 'Localisation administrative'], true) ? 'rh' : 'admin';
    elseif  (request()->routeIs('admin.*'))      $navMod = 'admin';

    $navModules = [
        'finance'   => ['label' => 'Finance & Budget',          'color' => '#4F46E5', 'bg' => '#EEF2FF', 'icon' => 'fa-coins'],
        'rh'        => ['label' => 'RH & Paiement',             'color' => '#059669', 'bg' => '#ECFDF5', 'icon' => 'fa-users'],
        'appro'     => ['label' => 'Achat & Appro',             'color' => '#D97706', 'bg' => '#FFFBEB', 'icon' => 'fa-cart-flatbed'],
        'mg'        => ['label' => 'Moyens Généraux',           'color' => '#0891B2', 'bg' => '#ECFEFF', 'icon' => 'fa-building'],
        'projet'    => ['label' => 'Projets / Tâches',           'color' => '#0D9488', 'bg' => '#F0FDFA', 'icon' => 'fa-diagram-project'],
        'objectifs' => ['label' => 'Objectifs & KPI',           'color' => '#DB2777', 'bg' => '#FDF2F8', 'icon' => 'fa-bullseye'],
        'admin'     => ['label' => 'Administration',            'color' => '#475569', 'bg' => '#F8FAFC', 'icon' => 'fa-shield-halved'],
        'ia'        => ['label' => 'Mode IA',                   'color' => '#7C3AED', 'bg' => '#F5F3FF', 'icon' => 'fa-wand-magic-sparkles'],
        'portal'    => ['label' => 'Intranet · Portail',        'color' => '#7C3AED', 'bg' => '#F5F3FF', 'icon' => 'fa-home'],
    ];
    $currentMod = $navModules[$navMod];
@endphp

<header class="top-navbar" id="topNavbar" data-module="{{ $navMod }}">

    {{-- Toggle button mobile (ouverture overlay) --}}
    <button class="btn btn-link text-dark d-lg-none me-2 p-0" id="sidebarToggle" aria-label="Ouvrir le menu">
        <i class="fas fa-bars fa-lg"></i>
    </button>

    {{-- Toggle button desktop (réduire / étendre la sidebar) --}}
    <button type="button" class="navbar-icon-btn d-none d-lg-inline-flex me-2" id="sidebarDesktopToggle"
            title="Réduire ou étendre le menu latéral" aria-label="Réduire ou étendre le menu latéral">
        <i class="fas fa-chevron-left"></i>
    </button>

    {{-- Module badge + breadcrumb --}}
    <div class="navbar-context d-flex align-items-center gap-2">
        {{-- Module pill --}}
        <div class="navbar-module-pill" style="background:{{ $currentMod['bg'] }}; color:{{ $currentMod['color'] }};">
            <i class="fas {{ $currentMod['icon'] }}"></i>
            <span class="d-none d-sm-inline">{{ $currentMod['label'] }}</span>
        </div>
        {{-- Breadcrumb --}}
        <nav aria-label="breadcrumb" class="d-none d-md-block">
            @yield('breadcrumb')
        </nav>
    </div>

    {{-- Droite --}}
    <div class="ms-auto d-flex align-items-center gap-2 gap-md-3">

        {{-- Recherche --}}
        <div class="navbar-search-wrap d-none d-md-flex" id="navSearchWrap">
            <button class="navbar-icon-btn" id="navSearchToggle" title="Rechercher" aria-label="Rechercher">
                <i class="fas fa-magnifying-glass"></i>
            </button>
            <div class="navbar-search-box" id="navSearchBox">
                <i class="fas fa-magnifying-glass navbar-search-ico"></i>
                <input type="text" class="navbar-search-input" id="navSearchInput"
                       placeholder="Rechercher…" autocomplete="off">
                <kbd class="navbar-search-kbd">Esc</kbd>
            </div>
        </div>

        {{-- Pointer (personnes ayant une fiche employé) --}}
        @if(\App\Models\Pointage::peutPointer(auth()->user()))
            <a href="{{ route('pointage.self') }}" class="navbar-icon-btn d-none d-lg-inline-flex" title="Pointer" aria-label="Pointer mon arrivée ou mon départ"><i class="fas fa-user-clock"></i></a>
        @endif

        {{-- Création rapide --}}
        <div class="dropdown">
            <button class="navbar-icon-btn navbar-btn-create" data-bs-toggle="dropdown"
                    title="Création rapide" aria-label="Création rapide">
                <i class="fas fa-plus"></i>
            </button>
            <div class="dropdown-menu dropdown-menu-end navbar-dropdown navbar-create-menu" style="width:240px;">
                <div class="navbar-dropdown-header">Création rapide</div>

                <div class="navbar-create-section">Intranet</div>
                <a class="navbar-dropdown-item" href="{{ route('intranet.annonces.create') }}">
                    <span class="navbar-dropdown-icon" style="background:#F5F3FF;color:#7C3AED;"><i class="fas fa-bullhorn"></i></span>
                    <div><div class="navbar-dropdown-item-title">Nouvelle annonce</div></div>
                </a>
                <a class="navbar-dropdown-item" href="{{ route('intranet.evenements.create') }}">
                    <span class="navbar-dropdown-icon" style="background:#F5F3FF;color:#7C3AED;"><i class="fas fa-calendar-plus"></i></span>
                    <div><div class="navbar-dropdown-item-title">Nouvel événement</div></div>
                </a>
                <a class="navbar-dropdown-item" href="{{ route('intranet.projets.create') }}">
                    <span class="navbar-dropdown-icon" style="background:#F5F3FF;color:#7C3AED;"><i class="fas fa-diagram-project"></i></span>
                    <div><div class="navbar-dropdown-item-title">Nouveau projet</div></div>
                </a>
                <a class="navbar-dropdown-item" href="{{ route('intranet.taches.create') }}">
                    <span class="navbar-dropdown-icon" style="background:#F5F3FF;color:#7C3AED;"><i class="fas fa-list-check"></i></span>
                    <div><div class="navbar-dropdown-item-title">Nouvelle tâche</div></div>
                </a>

                <div style="height:1px;background:#F1F5F9;margin:.3rem .5rem;"></div>
                <div class="navbar-create-section">ERP</div>
                @canany(['read:exercice','read:budget'])
                <a class="navbar-dropdown-item" href="{{ route('finance.budgets.create') }}">
                    <span class="navbar-dropdown-icon" style="background:#EEF2FF;color:#4F46E5;"><i class="fas fa-file-invoice-dollar"></i></span>
                    <div><div class="navbar-dropdown-item-title">Saisie budgétaire</div></div>
                </a>
                @endcanany
                @can('read:employee')
                <a class="navbar-dropdown-item" href="{{ route('rh.employees.create') }}">
                    <span class="navbar-dropdown-icon" style="background:#ECFDF5;color:#059669;"><i class="fas fa-user-plus"></i></span>
                    <div><div class="navbar-dropdown-item-title">Nouvel employé</div></div>
                </a>
                @endcan
                @can('read:commande')
                <a class="navbar-dropdown-item" href="{{ route('appro.commandes.create') }}">
                    <span class="navbar-dropdown-icon" style="background:#FFFBEB;color:#D97706;"><i class="fas fa-file-invoice"></i></span>
                    <div><div class="navbar-dropdown-item-title">Nouvelle commande</div></div>
                </a>
                @endcan
            </div>
        </div>

        {{-- Messagerie (mails pro + messagerie instantanée) — compteurs rafraîchis en JS --}}
        <div class="dropdown d-none d-lg-block">{{-- sur mobile : Mail dans la barre du bas --}}
            <button class="navbar-icon-btn position-relative" data-bs-toggle="dropdown"
                    title="Messagerie" aria-label="Messagerie">
                <i class="fas fa-envelope"></i>
                <span class="navbar-notif-dot d-none" style="background:#F87171;" id="navMsgDot"></span>
            </button>
            <div class="dropdown-menu dropdown-menu-end navbar-dropdown" style="width:300px;">
                <div class="navbar-dropdown-header"><span>Messagerie</span></div>
                <a class="navbar-dropdown-item" href="{{ route('intranet.mails.index') }}">
                    <span class="navbar-dropdown-icon" style="background:#EEF2FF;color:#4F46E5;"><i class="fas fa-at"></i></span>
                    <div class="flex-grow-1">
                        <div class="navbar-dropdown-item-title">Mails pro</div>
                        <div class="navbar-dropdown-item-sub" id="navMailSub">Boîte de réception</div>
                    </div>
                    <span class="navbar-msg-count d-none" id="navMailCount">0</span>
                </a>
                <a class="navbar-dropdown-item" href="{{ route('intranet.messagerie.index') }}">
                    <span class="navbar-dropdown-icon" style="background:#F5F3FF;color:#7C3AED;"><i class="fas fa-message"></i></span>
                    <div class="flex-grow-1">
                        <div class="navbar-dropdown-item-title">Messagerie instantanée</div>
                        <div class="navbar-dropdown-item-sub" id="navChatSub">Conversations avec vos collègues</div>
                    </div>
                    <span class="navbar-msg-count d-none" id="navChatCount">0</span>
                </a>
                <div class="navbar-dropdown-footer">
                    <a href="{{ route('intranet.mails.create') }}" style="font-size:.75rem;"><i class="fas fa-pen me-1"></i>Nouveau mail</a>
                </div>
            </div>
        </div>

        {{-- Assistant IA --}}
        <a href="{{ route('intranet.assistant.index') }}" class="navbar-icon-btn d-none d-lg-inline-flex" title="OKULA — assistant IA" aria-label="OKULA, assistant IA">
            <img src="{{ asset('img/okula/okula-128.png') }}" class="okula-pastille" width="28" height="28" alt="">
        </a>

        {{-- Outils ERP — ouvre le workspace picker global --}}
        <button type="button" class="navbar-icon-btn"
                title="Changer d'espace de travail" aria-label="Changer d'espace de travail"
                onclick="if (window.openWorkspacePicker) window.openWorkspacePicker({ mandatory: false });">
            <i class="fas fa-grip"></i>
        </button>

        {{-- Filtrer par collaborateur : super-admin et responsables d'entité --}}
        @if(\App\Support\FiltreCollaborateur::peutFiltrer(auth()->user()))
            <button type="button" class="navbar-icon-btn {{ \App\Support\FiltreCollaborateur::cible() ? 'text-success' : '' }}" data-bs-toggle="modal" data-bs-target="#fcModale"
                    title="Filtrer par collaborateur : voir les données d'une personne" aria-label="Filtrer par collaborateur">
                <i class="fas fa-user-check"></i>
            </button>
        @endif

        {{-- Notifications : ce qui vous est assigné ou destiné (App\Services\Notifier) + demandes à traiter --}}
        @php
            $notifNonLues = auth()->user()->unreadNotifications()->count();
            $notifDernieres = auth()->user()->notifications()->limit(6)->get();
            $aTraiter = ($absencesEnCours ?? 0) + ($dysfonctionnementsOuverts ?? 0);
        @endphp
        <div class="dropdown">
            <button class="navbar-icon-btn position-relative" data-bs-toggle="dropdown" aria-label="Notifications{{ $notifNonLues ? ' ('.$notifNonLues.' non lues)' : '' }}">
                <i class="fas fa-bell"></i>
                <span class="navbar-notif-badge {{ $notifNonLues ? '' : 'd-none' }}" id="notifBadge">{{ $notifNonLues > 99 ? '99+' : $notifNonLues }}</span>
                @if(!$notifNonLues && $aTraiter)<span class="navbar-notif-dot"></span>@endif
            </button>
            <div class="dropdown-menu dropdown-menu-end navbar-dropdown" style="width:340px; min-width:340px;">
                <div class="navbar-dropdown-header">
                    <span>Notifications</span>
                    @if($notifNonLues)
                        <form action="{{ route('notifications.tout-lu') }}" method="POST" class="ms-auto">@csrf
                            <button class="btn btn-link btn-sm p-0 text-decoration-none" style="font-size:.72rem;">Tout marquer comme lu</button>
                        </form>
                    @endif
                </div>
                <div style="max-height:360px; overflow-y:auto;">
                    @foreach($notifDernieres as $n)
                        @php $nd = \App\Http\Controllers\NotificationController::donnees($n); @endphp
                        <a class="navbar-dropdown-item {{ $n->read_at ? '' : 'notif-non-lue' }}" href="{{ route('notifications.ouvrir', $n->id) }}">
                            <span class="navbar-dropdown-icon" style="background:#F0FDFA; color:#0D9488;"><i class="fas {{ $nd['icone'] }}"></i></span>
                            <div style="min-width:0;">
                                <div class="navbar-dropdown-item-title notif-titre">{{ $nd['titre'] }}</div>
                                <div class="navbar-dropdown-item-sub">{{ $n->created_at->diffForHumans() }}@if($nd['auteur']) · {{ $nd['auteur'] }}@endif</div>
                            </div>
                        </a>
                    @endforeach
                    @if(isset($absencesEnCours) && $absencesEnCours > 0)
                    <a class="navbar-dropdown-item" href="{{ route('rh.absences.index') }}">
                        <span class="navbar-dropdown-icon" style="background:#ECFDF5; color:#059669;"><i class="fas fa-user-clock"></i></span>
                        <div>
                            <div class="navbar-dropdown-item-title">Absences en attente</div>
                            <div class="navbar-dropdown-item-sub">{{ $absencesEnCours }} demande(s) à traiter</div>
                        </div>
                    </a>
                    @endif
                    @if(isset($dysfonctionnementsOuverts) && $dysfonctionnementsOuverts > 0)
                    <a class="navbar-dropdown-item" href="{{ route('mg.dysfonctionnements.index') }}">
                        <span class="navbar-dropdown-icon" style="background:#FEE2E2; color:#DC2626;"><i class="fas fa-triangle-exclamation"></i></span>
                        <div>
                            <div class="navbar-dropdown-item-title">Incidents ouverts</div>
                            <div class="navbar-dropdown-item-sub">{{ $dysfonctionnementsOuverts }} incident(s) non résolu(s)</div>
                        </div>
                    </a>
                    @endif
                    @if($notifDernieres->isEmpty() && !$aTraiter)
                    <div class="text-center py-3 text-muted" style="font-size:.82rem;">
                        <i class="fas fa-check-circle text-success mb-1 d-block" style="font-size:1.2rem;"></i>
                        Aucune notification
                    </div>
                    @endif
                </div>
                <div class="navbar-dropdown-footer">
                    <a href="{{ route('notifications.index') }}">Voir toutes les notifications</a>
                </div>
            </div>
        </div>
        <style>
            .navbar-notif-badge { position:absolute; top:2px; right:0; min-width:17px; height:17px; padding:0 4px; border-radius:9px; background:#DC2626; color:#fff; font-size:.62rem; font-weight:700; line-height:17px; text-align:center; }
            .notif-non-lue { background:#F0FDFA; }
            .notif-toasts { position:fixed; top:70px; right:16px; z-index:1090; display:flex; flex-direction:column; gap:.5rem; max-width:340px; }
            .notif-toast { display:flex; gap:.6rem; align-items:flex-start; background:#fff; border:1px solid #99F6E4; border-left:4px solid #0D9488; border-radius:10px; box-shadow:0 10px 30px rgba(15,23,42,.15); padding:.65rem .8rem; color:#0F172A; font-size:.84rem; font-weight:600; text-decoration:none; animation:notifEntree .3s ease-out; transition:opacity .4s, transform .4s; }
            .notif-toast i { color:#0D9488; margin-top:.15rem; }
            .notif-toast.sortie { opacity:0; transform:translateX(20px); }
            @keyframes notifEntree { from { opacity:0; transform:translateX(20px); } to { opacity:1; transform:none; } }
            @media (prefers-reduced-motion: reduce) { .notif-toast { animation:none; transition:none; } }
            .notif-titre { white-space:normal; overflow:hidden; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; }
        </style>
        <div class="notif-toasts" id="notifToasts" aria-live="polite"></div>
        <script>
        // Son de notification : carillon court synthétisé (pas de fichier). Les navigateurs n'autorisent le son
        // qu'après une première interaction avec la page : le contexte audio est débloqué au premier clic / touche.
        window.OptimizeSon = window.OptimizeSon || (function () {
            let ctx = null;
            function contexte() {
                const AC = window.AudioContext || window.webkitAudioContext;
                if (!AC) return null;
                ctx = ctx || new AC();
                if (ctx.state === 'suspended') ctx.resume().catch(function () {});
                return ctx;
            }
            ['pointerdown', 'keydown'].forEach(function (ev) { document.addEventListener(ev, contexte, { once: true, passive: true }); });
            return {
                jouer: function () {
                    const c = contexte(); if (!c) return false;
                    const t = c.currentTime;
                    [[880, 0], [1318.5, 0.14]].forEach(function ([f, d]) {
                        const o = c.createOscillator(), g = c.createGain();
                        o.type = 'sine'; o.frequency.value = f;
                        g.gain.setValueAtTime(0.0001, t + d);
                        g.gain.exponentialRampToValueAtTime(0.25, t + d + 0.02);
                        g.gain.exponentialRampToValueAtTime(0.0001, t + d + 0.45);
                        o.connect(g).connect(c.destination); o.start(t + d); o.stop(t + d + 0.5);
                    });
                    return true;
                },
            };
        })();
        (function () {
            // Nouvelles notifications vérifiées chaque minute : compteur, et pour les types choisis, son + bandeau
            const badge = document.getElementById('notifBadge'), zone = document.getElementById('notifToasts');
            const url = @json(route('notifications.compte'));
            let depuis = @json(now()->toIso8601String());
            function bandeau(n) {
                const a = document.createElement('a'); a.className = 'notif-toast'; a.href = n.url;
                const i = document.createElement('i'); i.className = 'fas fa-bell';
                const t = document.createElement('span'); t.textContent = n.titre;
                a.append(i, t); zone.appendChild(a);
                setTimeout(function () { a.classList.add('sortie'); setTimeout(function () { a.remove(); }, 400); }, 8000);
            }
            setInterval(function () {
                if (document.hidden) return;
                fetch(url + '?depuis=' + encodeURIComponent(depuis), { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
                    .then(r => r.ok ? r.json() : null).then(function (d) {
                        if (!d) return;
                        depuis = d.maintenant;
                        badge.textContent = d.non_lues > 99 ? '99+' : d.non_lues;
                        badge.classList.toggle('d-none', !d.non_lues);
                        const sonores = (d.nouvelles || []).filter(n => n.son);
                        if (sonores.length) { window.OptimizeSon.jouer(); sonores.slice(0, 3).forEach(bandeau); }
                    }).catch(function () {});
            }, 60000);
        })();
        </script>

        {{-- Divider --}}
        <div class="navbar-vdivider d-none d-md-block"></div>

        {{-- User --}}
        <div class="dropdown">
            <button class="navbar-user-btn" data-bs-toggle="dropdown">
                @php $maPhoto = auth()->user()->photoUrl(true); @endphp
                <div class="navbar-avatar" style="background:{{ $currentMod['color'] }};@if($maPhoto) overflow:hidden; padding:0;@endif">
                    @if($maPhoto)<img src="{{ $maPhoto }}" alt="" style="width:100%;height:100%;object-fit:cover;">@else{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}{{ strtoupper(substr(auth()->user()->prenoms ?? '', 0, 1)) }}@endif
                </div>
                <div class="d-none d-md-flex flex-column text-start" style="line-height:1.2;">
                    <span style="font-size:.82rem; font-weight:600; color:#1E293B;">{{ auth()->user()->prenoms ?? auth()->user()->name }}</span>
                    <span style="font-size:.7rem; color:#94A3B8;">{{ auth()->user()->getRoleNames()->first() ?? 'Utilisateur' }}</span>
                </div>
                <i class="fas fa-chevron-down d-none d-md-block" style="font-size:.6rem; color:#94A3B8;"></i>
            </button>
            <div class="dropdown-menu dropdown-menu-end navbar-dropdown" style="width:220px;">
                <div class="navbar-dropdown-header">Mon compte</div>
                <a class="navbar-dropdown-item" href="{{ route('mon-profil.index') }}">
                    <span class="navbar-dropdown-icon" style="background:#EEF2FF; color:#4F46E5;"><i class="fas fa-id-card-clip"></i></span>
                    <div><div class="navbar-dropdown-item-title">Mon compte</div></div>
                </a>
                <a class="navbar-dropdown-item" href="{{ route('mon-profil.index') }}#comptes-mail">
                    <span class="navbar-dropdown-icon" style="background:#F1F5F9; color:#475569;"><i class="fas fa-at"></i></span>
                    <div><div class="navbar-dropdown-item-title">Mes comptes mail</div></div>
                </a>
                @if(\App\Support\FiltreCollaborateur::peutFiltrer(auth()->user()))
                    <a class="navbar-dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#fcModale">
                        <span class="navbar-dropdown-icon" style="background:#F0FDFA; color:#0D9488;"><i class="fas fa-user-check"></i></span>
                        <div><div class="navbar-dropdown-item-title">Filtrer par collaborateur</div></div>
                    </a>
                @endif
                <a class="navbar-dropdown-item d-none" href="#" data-pwa-installer>
                    <span class="navbar-dropdown-icon" style="background:#EEF2FF; color:#4F46E5;"><i class="fas fa-download"></i></span>
                    <div><div class="navbar-dropdown-item-title">Installer l'application</div></div>
                </a>
                <a class="navbar-dropdown-item" href="{{ route('mon-profil.index') }}#securite">
                    <span class="navbar-dropdown-icon" style="background:#F1F5F9; color:#475569;"><i class="fas fa-key"></i></span>
                    <div><div class="navbar-dropdown-item-title">Changer le mot de passe</div></div>
                </a>
                <div style="height:1px; background:#F1F5F9; margin:.25rem 0;"></div>
                <form action="{{ route('logout') }}" method="POST" style="padding:0 .5rem .35rem;">
                    @csrf
                    <button type="submit" class="navbar-logout-item">
                        <span class="navbar-dropdown-icon" style="background:#FEE2E2; color:#DC2626;"><i class="fas fa-arrow-right-from-bracket"></i></span>
                        <div><div class="navbar-dropdown-item-title" style="color:#DC2626;">Déconnexion</div></div>
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>
