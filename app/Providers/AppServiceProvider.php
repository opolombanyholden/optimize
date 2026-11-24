<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Validation unique / exists : les éléments en corbeille ne comptent pas
        $this->app->extend('validation.presence', fn($v, $app) => new \App\Support\VerificateurPresence($app['db']));

        // Serveur OAuth (Passport) non utilisé : ses routes publiques (/oauth/…) ne sont pas exposées
        if (class_exists(\Laravel\Passport\Passport::class)) \Laravel\Passport\Passport::ignoreRoutes();
    }

    public function boot(): void
    {
        // Frontal de l'hébergeur : vraie adresse IP des visiteurs (config app.proxies_confiance / TRUSTED_PROXIES)
        if ($proxies = config('app.proxies_confiance')) {
            \Illuminate\Http\Middleware\TrustProxies::at($proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }
        // Pagination : le projet utilise Bootstrap 5 (Laravel 12 utilise Tailwind par défaut).
        Paginator::useBootstrapFive();

        $this->droitsPropres();

        // Listes : ->filtresAvances('tache_intranet') (App\Support\FiltresListe), à placer avant les orderBy
        \Illuminate\Database\Eloquent\Builder::macro('filtresAvances', function (string $liste) {
            /** @var \Illuminate\Database\Eloquent\Builder $this */
            return \App\Support\FiltresListe::appliquer($this, $liste);
        });

        // @modifiable($modele) / @modifiable($modele, 'delete') : l'enregistrement n'est pas verrouillé pour l'auteur (App\Support\Verrou)
        \Illuminate\Support\Facades\Blade::if('modifiable', fn($modele, string $action = 'update') => !\App\Support\Verrou::estVerrouille(auth()->user(), $modele, $action));
        $this->corbeille();

        // Observer : cascade objectif → évaluation lors d'un changement de statut final
        \App\Models\Intranet\Objectif::observe(\App\Observers\ObjectifObserver::class);


        // Partage les compteurs intranet dans toutes les vues (badges sidebar)
        View::composer('layouts.partials.sidebar', function ($view) {
            if (!auth()->check()) return;

            try {
                $view->with([
                    // ── Communication
                    'totalAnnonces'         => \App\Models\Intranet\Annonce::count(),
                    'annoncesUrgentes'      => \App\Models\Intranet\Annonce::where('is_urgent', true)->count(),
                    // ── Agenda
                    'evenementsAVenir'      => \App\Models\Intranet\Evenement::aVenir()->count(),
                    // ── Documents & GED
                    'courriersEnAttente'    => \App\Models\Intranet\Courrier::enAttente()->count(),
                    'totalDocuments'        => \App\Models\Intranet\Ressource::count(),
                    'totalMedias'           => \App\Models\Intranet\Media::count(),
                    'totalArchives'         => \App\Models\Intranet\Archive::count(),
                    'totalTemplates'        => \App\Models\Intranet\Template::count(),
                    // ── Projets & Tâches
                    'projetsEnCours'        => \App\Models\Intranet\Projet::whereHas('statut', fn($q) => $q->where('libelle', 'En cours'))->count(),
                    'tachesEnCours'         => \App\Models\Intranet\Tache::whereHas('statut', fn($q) => $q->whereIn('libelle', ['En cours', 'Non démarré']))->count(),
                    'tachesUrgentes'        => \App\Models\Intranet\Tache::whereHas('priorite', fn($q) => $q->where('libelle', 'Urgente'))->count(),
                    // ── CRM
                    'totalContacts'         => \App\Models\Intranet\Contact::count(),
                    'totalOrganisations'    => \App\Models\Intranet\ContactOrganisation::count(),
                    'opportunitesOuvertes'  => \App\Models\Intranet\Opportunite::where('statut', 'ouvert')->count(),
                    // ── Objectifs & KPI
                    'objectifsActifs'       => \App\Models\Intranet\Objectif::where('statut', 'actif')->count(),
                    'totalKpi'              => \App\Models\Intranet\Kpi::count(),
                    // ── Wiki
                    'totalWikiArticles'     => \App\Models\Intranet\WikiArticle::count(),
                    // ── Rapports
                    'rapportsBrouillon'     => \App\Models\Intranet\Rapport::where('statut', 'brouillon')->count(),
                    // ── Messagerie instantanée + mails pro (par utilisateur ; les mails viennent du cache
                    //    alimenté par le webmail, jamais d'appel IMAP pendant le rendu)
                    'messagesNonLus'        => \App\Models\Chat\Message::query()
                        ->join('chat_conversations as c', 'c.id', '=', 'chat_messages.conversation_id')
                        ->where(fn($w) => $w->where('c.user_un_id', auth()->id())->orWhere('c.user_deux_id', auth()->id()))
                        ->where('chat_messages.sender_id', '!=', auth()->id())
                        ->whereNull('chat_messages.lu_at')->count(),
                    'mailsNonLus'           => \App\Models\Intranet\MailCompte::where('user_id', auth()->id())->pluck('id')
                        ->sum(fn($id) => (int) \Illuminate\Support\Facades\Cache::get("mail_non_lus_{$id}", 0)),
                    // ── ERP — badges sidebar (statuts legacy en INTEGER : 1 = en attente / en cours / ouvert)
                    'absencesEnCours'       => \App\Models\Absence::where('statut', 1)->count(),
                    'commandesEnCours'      => \App\Models\CommandeFournisseur::where('statut', 1)->count(),
                    'dysfonctionnementsOuverts' => \App\Models\Dysfonctionnement::where('statut', 1)->count(),
                ]);
            } catch (\Exception $e) {
                // Tables pas encore migrées → pas de badges
            }
        });
    }

    /**
     * Droits « sur ses propres données » (config/proprietes.php, App\Support\Proprietaire).
     *  - portée globale sur chaque modèle, active seulement si la requête a été autorisée en « propre » ;
     *  - Gate : `@can('update:affilie', $affilie)` / `authorize('update', $affilie)` acceptent le
     *    propriétaire qui n'a que `update:affilie:propre`. Sans modèle, `@can('read:affilie')` n'est
     *    accordé que si la page est déjà filtrée sur ses données.
     */
    private function droitsPropres(): void
    {
        foreach (\App\Support\Proprietaire::entites() as $entite => [$classe]) {
            $classe::addGlobalScope('proprietaire', new \App\Support\ScopeProprietaire($entite));
            if ($entite !== 'user') $classe::addGlobalScope('collaborateur', new \App\Support\ScopeCollaborateur($entite));
        }

        $actionsPolitique = ['view' => 'read', 'viewAny' => 'read', 'update' => 'update', 'delete' => 'delete', 'publish' => 'publish'];

        \Illuminate\Support\Facades\Gate::before(function ($user, string $ability, array $args = []) use ($actionsPolitique) {
            $modele = $args[0] ?? null;
            $modele = $modele instanceof \Illuminate\Database\Eloquent\Model ? $modele : null;

            if (substr_count($ability, ':') === 1) {
                $permission = $ability;
            } elseif (isset($actionsPolitique[$ability]) && $modele && ($e = \App\Support\Proprietaire::entitePourModele($modele))) {
                $permission = $actionsPolitique[$ability].':'.$e;
            } else {
                return null;
            }

            if (!\App\Support\Proprietaire::seulementPropre($user, $permission)) return null;
            [$action, $entite] = explode(':', $permission);

            if ($modele) return \App\Support\Proprietaire::estProprietaire($user, $modele, $entite, $action) ? true : null;
            return \App\Support\Proprietaire::estRestreinte($entite) ? true : null;
        });
    }

    /** Journal de corbeille : qui a supprimé quoi (suppression douce), effacé à la restauration ou à la suppression définitive. */
    private function corbeille(): void
    {
        \Illuminate\Support\Facades\Event::listen('eloquent.deleted: *', function (string $evenement, array $donnees) {
            $m = $donnees[0] ?? null;
            if ($m instanceof \Illuminate\Database\Eloquent\Model && method_exists($m, 'isForceDeleting') && !$m->isForceDeleting()
                && !$m instanceof \App\Models\Intranet\Note) {
                try { \App\Support\Corbeille::journaliser($m); } catch (\Throwable) {}
            }
        });
        foreach (['restored', 'forceDeleted'] as $e) {
            \Illuminate\Support\Facades\Event::listen("eloquent.{$e}: *", function (string $evenement, array $donnees) {
                if (($m = $donnees[0] ?? null) instanceof \Illuminate\Database\Eloquent\Model) {
                    try { \App\Support\Corbeille::oublier($m); } catch (\Throwable) {}
                }
            });
        }
    }
}
