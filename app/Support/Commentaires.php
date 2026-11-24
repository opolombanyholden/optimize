<?php

namespace App\Support;

use App\Http\Middleware\AccesProjet;
use App\Models\Intranet;
use App\Models\Intranet\Commentaire;
use App\Models\Social\Post;
use App\Models\User;
use App\Services\Notifier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Commentaires sur les contenus de l'intranet, des projets et de la stratégie (pas sur les données métier : RH, finance, achats, MG).
 * Qui peut ouvrir un contenu peut le commenter, sauf si son auteur a fermé les commentaires (HasPublication).
 * Vue : @include('_partials.commentaires', ['modele' => $x]).
 */
class Commentaires
{
    /** Type (adresse) => [modèle, entité de permission, route de la fiche, catégorie de notification] */
    public const TYPES = [
        'annonce'      => [Intranet\Annonce::class, 'annonce', 'intranet.annonces.show', 'contenus'],
        'actualite'    => [Intranet\News::class, 'news', 'intranet.news.show', 'contenus'],
        'evenement'    => [Intranet\Evenement::class, 'evenement', 'intranet.evenements.show', 'agenda'],
        'courrier'     => [Intranet\Courrier::class, 'courrier', 'intranet.courriers.show', 'courrier'],
        'document'     => [Intranet\Ressource::class, 'ressource', 'intranet.ressources.show', 'contenus'],
        'media'        => [Intranet\Media::class, 'media', 'intranet.mediatheque.show', 'contenus'],
        'archive'      => [Intranet\Archive::class, 'archive', 'intranet.archives.show', 'contenus'],
        'modele'       => [Intranet\Template::class, 'template', 'intranet.templates.show', 'contenus'],
        'wiki'         => [Intranet\WikiArticle::class, 'wiki', 'intranet.wiki.show', 'contenus'],
        'rapport'      => [Intranet\Rapport::class, 'rapport', 'intranet.rapports.show', 'contenus'],
        'contact'      => [Intranet\Contact::class, 'contact', 'intranet.contacts.show', 'contenus'],
        'organisation' => [Intranet\ContactOrganisation::class, 'organisation_crm', 'intranet.organisations.show', 'contenus'],
        'opportunite'  => [Intranet\Opportunite::class, 'opportunite', 'intranet.opportunites.show', 'contenus'],
        'idee'         => [Intranet\Idee::class, 'idee', 'intranet.idees.show', 'contenus'],
        'sondage'      => [Intranet\Sondage::class, 'sondage', 'intranet.sondages.show', 'contenus'],
        'newsletter'   => [Intranet\Newsletter::class, 'newsletter', 'intranet.newsletters.show', 'contenus'],
        'tache'        => [Intranet\Tache::class, 'tache_intranet', 'intranet.taches.show', 'taches'],
        'projet'       => [Intranet\Projet::class, 'projet_intranet', 'projet.overview', 'projets'],
        'phase'        => [Intranet\ProjetPhase::class, null, 'projet.wbs.show', 'projets'],
        'jalon'        => [Intranet\Jalon::class, null, 'projet.jalons.show', 'projets'],
        'objectif'     => [Intranet\Objectif::class, 'objectif', 'objectifs.objectifs.show', 'contenus'],
        'kpi'          => [Intranet\Kpi::class, 'kpi', 'objectifs.kpi.show', 'contenus'],
        'plan'         => [Intranet\PlanAction::class, 'plan_action', 'objectifs.plans-action.show', 'contenus'],
        'evaluation'   => [Intranet\Evaluation::class, 'evaluation', 'objectifs.evaluations.show', 'contenus'],
        'publication'  => [Post::class, null, 'social.posts.show', 'contenus'],
    ];

    /** Au-delà, les participants précédents ne sont plus tous prévenus. */
    private const MAX_PREVENUS = 60;

    public static function type(Model $m): ?string
    {
        foreach (self::TYPES as $type => [$classe]) if ($m instanceof $classe) return $type;
        return null;
    }

    /** La personne peut-elle ouvrir la fiche ? (mêmes règles que les routes) */
    public static function peutLire(?User $u, Model $m): bool
    {
        $type = self::type($m);
        if (!$u || !$type) return false;
        if ($u->hasRole('super-admin')) return true;
        if ($m instanceof Post) return $m->accessibleA($u);
        if ($m instanceof Intranet\ProjetPhase || $m instanceof Intranet\Jalon) {
            return $m->projet && AccesProjet::niveau($u, $m->projet) >= AccesProjet::LECTURE;
        }
        if ($m instanceof Intranet\Projet) return AccesProjet::niveau($u, $m) >= AccesProjet::LECTURE || self::droitLecture($u, $m, 'projet_intranet');
        if ($m instanceof Intranet\Newsletter) {
            return $m->estPubliee() || Proprietaire::possede($u, 'update:newsletter')
                || (Proprietaire::possede($u, 'update:newsletter:propre') && (int) $m->created_by === $u->id);
        }
        if ($m instanceof Intranet\Sondage && !$m->gere($u) && $m->publication?->visibilite === 'brouillon') return false;

        $entite = self::TYPES[$type][1];
        return self::droitLecture($u, $m, $entite)
            && (!(in_array($entite, Visibilite::ENTITES, true) || $entite === 'sondage') || Visibilite::peutVoir($u, $m));
    }

    private static function droitLecture(User $u, Model $m, string $entite): bool
    {
        return Proprietaire::possede($u, "read:{$entite}")
            || (Proprietaire::seulementPropre($u, "read:{$entite}") && Proprietaire::estProprietaire($u, $m, $entite));
    }

    public static function ouverts(Model $m): bool
    {
        return !method_exists($m, 'commentairesActifs') || $m->commentairesActifs();
    }

    public static function peutCommenter(?User $u, Model $m): bool
    {
        return self::ouverts($m) && self::peutLire($u, $m);
    }

    /** Son propre commentaire, tant que le contenu lui est ouvert. */
    public static function peutModifier(?User $u, Commentaire $c, Model $m): bool
    {
        return $u && (int) $c->user_id === $u->id && self::peutCommenter($u, $m);
    }

    public static function peutSupprimer(?User $u, Commentaire $c, Model $m): bool
    {
        return $u && ($u->hasRole('super-admin') || ((int) $c->user_id === $u->id && self::peutLire($u, $m)));
    }

    public static function adresse(Model $m, ?Commentaire $c = null): string
    {
        $route = self::TYPES[self::type($m)][2];
        $p = $m instanceof Intranet\ProjetPhase || $m instanceof Intranet\Jalon ? [$m->projet_id, $m] : [$m];
        return route($route, $p).'#'.($c ? 'commentaire-'.$c->id : 'commentaires');
    }

    public static function titre(Model $m): string
    {
        if ($m instanceof Post) return 'publication « '.Str::limit(trim(html_entity_decode(strip_tags(str_replace('<', ' <', $m->contenu)), ENT_QUOTES)), 60).' »';
        foreach (['titre', 'title', 'objet', 'nom', 'nom_complet', 'raison_sociale', 'label'] as $col) {
            $v = $m->getAttribute($col);
            if (is_string($v) && trim($v) !== '') return Str::limit(trim(($m instanceof Intranet\Contact ? $m->prenoms.' ' : '').strip_tags($v)), 120);
        }
        return 'n°'.$m->getKey();
    }

    /**
     * Prévient les personnes en charge, les participants à la discussion et les collègues signalés ;
     * jamais quelqu'un qui ne peut pas ouvrir le contenu.
     */
    public static function prevenir(Commentaire $c, Model $m, array $signales = []): void
    {
        $auteur = $c->auteur;
        $nom = trim($auteur->prenoms.' '.$auteur->name);
        $participants = collect(['created_by', 'responsable_id', 'chef_projet_id', 'assigne_a', 'valideur_id', 'user_id'])->map(fn($col) => $m->getAttribute($col))
            ->when($m instanceof Intranet\Tache, fn($x) => $x->merge($m->assignes()->pluck('users.id')))
            ->merge($m->commentaires()->latest('id')->limit(200)->pluck('user_id'))
            ->push($c->parent?->user_id);
        $signales = collect($signales)->map(fn($id) => (int) $id)->unique();
        $ids = $signales->merge($participants)->filter()->map(fn($id) => (int) $id)->unique()->reject(fn($id) => $id === (int) $c->user_id)->take(self::MAX_PREVENUS);
        $lecteurs = User::whereIn('id', $ids)->where('statut', 1)->get()->filter(fn($u) => self::peutLire($u, $m))->pluck('id');

        $message = [
            'corps' => $nom.' : '.Str::limit($c->contenu, 160),
            'url' => self::adresse($m, $c),
            'tag' => 'commentaires-'.self::type($m).'-'.$m->getKey(),
            'icone' => 'fa-comment',
        ];
        $categorie = self::TYPES[self::type($m)][3];
        Notifier::envoyer($lecteurs->intersect($signales), $categorie, ['titre' => $nom.' vous signale un commentaire : '.self::titre($m)] + $message);
        Notifier::envoyer($lecteurs->diff($signales), $categorie, ['titre' => 'Nouveau commentaire : '.self::titre($m)] + $message);
    }
}
