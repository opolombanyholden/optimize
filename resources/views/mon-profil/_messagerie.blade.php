{{-- Onglet « Messagerie » de Mon compte : comptes mail professionnels et signatures --}}
@push('styles')
<style>
.mc-mail { display:flex; gap:1rem; align-items:center; padding:1rem 1.25rem; border-bottom:1px solid #F1F5F9; }
.mc-mail:last-child { border-bottom:0; }
.mc-mail-icon { width:42px; height:42px; border-radius:10px; background:#EEF2FF; color:#4F46E5; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
.mc-mail-email { font-weight:600; color:#1E293B; font-size:.9rem; }
.mc-mail-meta { font-size:.75rem; color:#64748B; }
.mc-sig { padding:1rem 1.25rem; border-bottom:1px solid #F1F5F9; }
.mc-sig:last-child { border-bottom:0; }
.mc-sig-apercu { border-left:3px solid #E2E8F0; padding:.35rem .85rem; font-size:.85rem; color:#334155; overflow:hidden; }
.mc-sig-apercu img { max-width:220px; height:auto; }
.mc-sig-apercu p { margin:0; }
.mc-presets { display:grid; grid-template-columns:repeat(auto-fill, minmax(150px, 1fr)); gap:.5rem; }
.mc-preset { border:1px solid #E2E8F0; border-radius:8px; padding:.55rem .7rem; font-size:.8rem; background:#fff; text-align:left; }
.mc-preset:hover { border-color:#A5B4FC; }
.mc-preset.active { border-color:#4F46E5; background:#EEF2FF; color:#3730A3; font-weight:600; }
@media (max-width: 575.98px) { .mc-mail { flex-wrap:wrap; } .mc-mail-actions { width:100%; } }
</style>
@endpush

    {{-- ══ Comptes mail ══ --}}
    <div id="comptes-mail" class="mp-ancre">
        <div class="card data-card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h5><i class="fas fa-at me-2 text-muted"></i>Comptes mail professionnels</h5>
                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#mailModal-create"><i class="fas fa-plus me-1"></i>Connecter un compte</button>
            </div>

            @forelse($comptes as $c)
                <div class="mc-mail">
                    <div class="mc-mail-icon"><i class="fas fa-envelope"></i></div>
                    <div class="flex-grow-1 min-w-0">
                        <div class="mc-mail-email text-truncate">
                            {{ $c->email }}
                            @if($c->is_default)<span class="badge-status badge-valide ms-1">Par défaut</span>@endif
                        </div>
                        <div class="mc-mail-meta">
                            Envoi sous le nom « {{ $c->expediteur }} » · {{ $c->serveur_entrant }} / {{ $c->serveur_sortant }}
                        </div>
                        <div class="mc-mail-meta mt-1">
                            @if($c->derniere_erreur)
                                <span class="text-danger"><i class="fas fa-circle-exclamation me-1"></i>{{ $c->derniere_erreur }}</span>
                            @elseif($c->derniere_connexion_at)
                                <span class="text-success"><i class="fas fa-circle-check me-1"></i>Connecté — dernière synchronisation {{ $c->derniere_connexion_at->diffForHumans() }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="mc-mail-actions d-flex gap-1 flex-shrink-0">
                        <a href="{{ route('intranet.mails.index', ['compte' => $c->id]) }}" class="btn btn-sm btn-outline-primary" title="Ouvrir la boîte"><i class="fas fa-inbox"></i></a>
                        <form action="{{ route('mon-compte.mails.tester', $c) }}" method="POST">@csrf
                            <button class="btn btn-sm btn-outline-secondary" title="Tester la connexion"><i class="fas fa-plug-circle-check"></i></button>
                        </form>
                        @unless($c->is_default)
                        <form action="{{ route('mon-compte.mails.defaut', $c) }}" method="POST">@csrf
                            <button class="btn btn-sm btn-outline-secondary" title="Définir par défaut"><i class="fas fa-star"></i></button>
                        </form>
                        @endunless
                        <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#mailModal-edit-{{ $c->id }}" title="Modifier"><i class="fas fa-pen"></i></button>
                        <form action="{{ route('mon-compte.mails.destroy', $c) }}" method="POST" onsubmit="return confirm('Déconnecter {{ $c->email }} ? Les mails restent sur le serveur.');">@csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" title="Déconnecter"><i class="fas fa-link-slash"></i></button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="empty-state">
                    <i class="fas fa-at"></i>
                    <p class="mb-3">Aucun compte mail connecté. Connectez votre messagerie professionnelle pour lire et envoyer vos mails depuis OptimiZe.</p>
                    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#mailModal-create"><i class="fas fa-plus me-1"></i>Connecter un compte</button>
                </div>
            @endforelse

            <div class="card-footer bg-white text-muted" style="font-size:.75rem;">
                <i class="fas fa-lock me-1"></i>Les mots de passe sont chiffrés en base. Les mails ne sont pas copiés : ils sont lus directement sur votre serveur de messagerie.
            </div>
        </div>

        {{-- ══ Signatures ══ --}}
        <div class="card data-card mt-3 mp-ancre" id="signatures">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h5><i class="fas fa-signature me-2 text-muted"></i>Signatures</h5>
                <div class="d-flex gap-2">
                    @if($modeles->isNotEmpty())
                    <div class="dropdown">
                        <button class="btn btn-sm btn-outline-primary dropdown-toggle" data-bs-toggle="dropdown"><i class="fas fa-building me-1"></i>Modèles de l'entreprise</button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            @foreach($modeles as $mod)
                                <li><form action="{{ route('mon-compte.signatures.modele', $mod) }}" method="POST">@csrf<button class="dropdown-item">{{ $mod->nom }}</button></form></li>
                            @endforeach
                        </ul>
                    </div>
                    @endif
                    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#sigModal-create"><i class="fas fa-plus me-1"></i>Nouvelle signature</button>
                </div>
            </div>
            @forelse($signatures as $sig)
                <div class="mc-sig">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="fw-semibold" style="color:#1E293B; font-size:.9rem;">{{ $sig->nom }}</span>
                        @if($sig->par_defaut)<span class="badge-status badge-valide">Par défaut</span>@endif
                        @if($sig->modele_id)<span class="badge-status badge-brouillon" title="Mise à jour automatiquement quand l'administrateur modifie le modèle"><i class="fas fa-building me-1"></i>Modèle entreprise</span>@endif
                        @if($sig->estVerrouillee())<span class="badge-status badge-en-attente" title="Imposée par l'entreprise"><i class="fas fa-lock me-1"></i>Imposée</span>@endif
                        <div class="ms-auto d-flex gap-1">
                            @unless($sig->par_defaut)
                            <form action="{{ route('mon-compte.signatures.defaut', $sig) }}" method="POST">@csrf
                                <button class="btn btn-sm btn-outline-secondary" title="Définir par défaut"><i class="fas fa-star"></i></button>
                            </form>
                            @endunless
                            @unless($sig->modele_id)
                            <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#sigModal-edit-{{ $sig->id }}" title="Modifier"><i class="fas fa-pen"></i></button>
                            @endunless
                            @unless($sig->estVerrouillee())
                            <form action="{{ route('mon-compte.signatures.destroy', $sig) }}" method="POST" onsubmit="return confirm('Supprimer cette signature ?');">@csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger" title="Supprimer"><i class="fas fa-trash"></i></button>
                            </form>
                            @endunless
                        </div>
                    </div>
                    {{-- Contenu nettoyé par liste blanche à l'enregistrement (App\Support\HtmlSur) --}}
                    <div class="mc-sig-apercu">{!! $sig->html() !!}</div>
                </div>
            @empty
                <div class="empty-state">
                    <i class="fas fa-signature"></i>
                    <p class="mb-3">Aucune signature. Créez-en une ou plusieurs (professionnelle, courte, en anglais…) et choisissez-la au moment d'écrire.</p>
                    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#sigModal-create"><i class="fas fa-plus me-1"></i>Créer une signature</button>
                </div>
            @endforelse
        </div>
    </div>
