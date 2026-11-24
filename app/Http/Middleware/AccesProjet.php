<?php

namespace App\Http\Middleware;

use App\Models\Intranet\Jalon;
use App\Models\Intranet\Projet;
use App\Models\Intranet\ProjetPhase;
use App\Models\Intranet\Tache;
use App\Support\Proprietaire;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Droits du module Projets (PMP, préfixe /projet) :
 *  - consulter un projet  : droit read:projet_intranet, ou faire partie du projet ;
 *  - le modifier          : droit update:projet_intranet, ou faire partie du projet ;
 *  - décider (approuver une feuille de temps, décider d'un changement, désigner les valideurs de clôture) :
 *    droit update:projet_intranet, ou être chef, sponsor ou créateur du projet ;
 *  - approuver / rejeter une demande de modification ou de suppression : super-admin.
 * « Faire partie du projet » : chef, sponsor, créateur, membre de l'équipe ou d'une commission.
 * Les éléments de la route (phase, jalon, coût…) doivent appartenir au projet de l'adresse.
 */
class AccesProjet
{
    public const AUCUN = 0, LECTURE = 1, MEMBRE = 2, GESTION = 3;

    /** Actions de décision (fin du nom de route). */
    private const DECISIONS = ['approuver', 'rejeter', 'decider', 'valideurs'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_unless($user, 403);
        $route = $request->route();
        $nom = (string) $route->getName();
        $fin = substr(strrchr('.'.$nom, '.'), 1);
        $ecriture = !in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true);

        // Demandes de modification / suppression : la décision revient au super-admin
        if (in_array($nom, ['projet.demandes.approuver', 'projet.demandes.rejeter'], true)) {
            abort_unless($user->hasRole('super-admin'), 403, 'Seul un super-administrateur peut décider de cette demande.');
            return $next($request);
        }

        // Validation de clôture : le projet se déduit de l'élément (projet, phase, jalon, tâche)
        if (str_starts_with($nom, 'projet.cloture.')) {
            $element = self::elementCloture((string) $route->parameter('type'), (int) $route->parameter('id'));
            abort_unless($element, 404);
            // Approuver / rejeter / réviser : réservé aux valideurs désignés (contrôlé par le contrôleur)
            if (in_array($fin, ['approuver', 'rejeter', 'revisions', 'historique'], true)) return $next($request);
            $requis = $fin === 'valideurs' ? self::GESTION : ($ecriture ? self::MEMBRE : self::LECTURE);
            abort_unless(self::niveauElement($user, $element) >= $requis, 403, 'Vous n\'avez pas les droits sur ce projet.');
            return $next($request);
        }

        $projet = $route->parameter('projet');
        if ($projet !== null && !$projet instanceof Projet) {
            $projet = Projet::find((int) $projet);
            abort_unless($projet, 404);
        }

        if ($projet) {
            // Chaque élément de l'adresse doit appartenir à ce projet (pas d'accès croisé par numéro)
            foreach ($route->parameters() as $valeur) {
                if ($valeur instanceof Model && !$valeur instanceof Projet && array_key_exists('projet_id', $valeur->getAttributes())) {
                    abort_unless((int) $valeur->getAttribute('projet_id') === (int) $projet->id, 404);
                }
            }
            $requis = !$ecriture ? self::LECTURE : (in_array($fin, self::DECISIONS, true) ? self::GESTION : self::MEMBRE);
            abort_unless(self::niveau($user, $projet) >= $requis, 403,
                $requis === self::GESTION ? 'Cette décision revient au chef de projet ou à un gestionnaire des projets.' : 'Vous n\'avez pas les droits sur ce projet.');
            return $next($request);
        }

        // Pages générales (tableau de bord, liste des demandes) : lecture des projets ou des tâches
        if (!$ecriture) {
            abort_unless($user->hasRole('super-admin') || Proprietaire::possede($user, 'read:projet_intranet') || Proprietaire::possede($user, 'read:projet_intranet:propre')
                || Proprietaire::possede($user, 'read:tache_intranet') || Proprietaire::possede($user, 'read:tache_intranet:propre'), 403);
            return $next($request);
        }
        // Écritures hors projet (demandes de modification…) : le contrôleur vérifie l'élément visé
        return $next($request);
    }

    /** Niveau d'accès d'un utilisateur à un projet. */
    public static function niveau($user, Projet $projet): int
    {
        if ($user->hasRole('super-admin') || Proprietaire::possede($user, 'update:projet_intranet')) return self::GESTION;
        $id = (int) $user->id;
        if (in_array($id, array_map('intval', [$projet->chef_projet_id, $projet->sponsor_id, $projet->created_by]), true)) return self::GESTION;
        if ($projet->membres()->whereKey($id)->exists() || $projet->dansCommission($user)) return self::MEMBRE;
        return Proprietaire::possede($user, 'read:projet_intranet') ? self::LECTURE : self::AUCUN;
    }

    /** Niveau sur un élément de clôture : celui de son projet ; tâche autonome : auteur / responsable / droits tâches. */
    public static function niveauElement($user, Model $element): int
    {
        $projet = $element instanceof Projet ? $element : ($element->projet_id ? Projet::find($element->projet_id) : null);
        if ($projet) return self::niveau($user, $projet);
        if ($element instanceof Tache) {
            if ($user->hasRole('super-admin') || Proprietaire::possede($user, 'update:tache_intranet')) return self::GESTION;
            if (in_array((int) $user->id, array_map('intval', [$element->created_by, $element->responsable_id]), true)) return self::GESTION;
            if ($element->assignes()->whereKey($user->id)->exists()) return self::MEMBRE;
            return Proprietaire::possede($user, 'read:tache_intranet') ? self::LECTURE : self::AUCUN;
        }
        return self::AUCUN;
    }

    private static function elementCloture(string $type, int $id): ?Model
    {
        return match ($type) {
            'projet' => Projet::find($id),
            'phase'  => ProjetPhase::find($id),
            'jalon'  => Jalon::find($id),
            'tache'  => Tache::find($id),
            default  => null,
        };
    }
}
