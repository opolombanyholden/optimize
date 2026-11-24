<?php

namespace App\Http\Middleware;

use App\Support\FiltreCollaborateur;
use App\Support\Proprietaire;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Spatie\Permission\Exceptions\UnauthorizedException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Remplace le middleware `permission` de Spatie (même syntaxe : `permission:read:affilie|read:paie`).
 *
 * Pour chaque permission demandée :
 *  - droit global `action:entite` → accès normal ;
 *  - sinon droit `action:entite:propre` → accès limité aux enregistrements de l'utilisateur :
 *    les modèles de la route doivent lui appartenir, et les listes sont filtrées.
 */
class PermissionOuPropre
{
    public function handle(Request $request, Closure $next, string $permissions, ?string $guard = null): Response
    {
        $user = $request->user($guard);
        if (!$user) throw UnauthorizedException::notLoggedIn();

        $liste = is_array($permissions) ? $permissions : explode('|', $permissions);

        // Un droit de lecture ne suffit pas pour écrire : `read:x` devient l'action réelle de la route
        if ($action = self::actionRequise($request->route(), $request->method())) {
            $liste = array_map(fn($p) => str_starts_with($p, 'read:') ? $action.substr($p, 4) : $p, $liste);
        }

        // Une seule permission = celle de la page : sa liste peut être filtrée par collaborateur,
        // et ne montre que les contenus visibles (privés ciblés)
        if (count($liste) === 1) {
            FiltreCollaborateur::marquer($request, $liste[0]);
            \App\Support\Visibilite::marquer($request, $liste[0]);
        }

        // Ouverture / téléchargement d'un contenu privé hors de portée : introuvable
        if ($request->isMethod('GET')) {
            foreach ($request->route()?->parameters() ?? [] as $v) {
                if ($v instanceof Model && in_array(Proprietaire::entitePourModele($v), \App\Support\Visibilite::ENTITES, true)
                    && !\App\Support\Visibilite::peutVoir($user, $v)) {
                    abort(404);
                }
            }
        }

        foreach ($liste as $p) {
            if (Proprietaire::possede($user, $p)) return $next($request);
        }

        foreach ($liste as $p) {
            if (!Proprietaire::seulementPropre($user, $p)) continue;
            [$act, $entite] = explode(':', $p);
            $classe = Proprietaire::modele($entite);

            // Les enregistrements ciblés par la route doivent appartenir à l'utilisateur
            $cibles = array_filter($request->route()?->parameters() ?? [], fn($v) => $v instanceof Model && $v instanceof $classe);
            foreach ($cibles as $m) {
                if (!Proprietaire::estProprietaire($user, $m, $entite, $act)) continue 2;
            }

            // Interdit de « donner » l'enregistrement à quelqu'un d'autre (employee_id, created_by…)
            if (!Proprietaire::donneesRestentAMoi($user, $entite, $request->all(), $act)) continue;

            // Son enregistrement, mais déjà validé ou pris en main par un autre : plus de modification ni de suppression
            if (in_array(strtolower(substr(strrchr('.'.$request->route()?->getName(), '.'), 1)), ['edit', 'update', 'destroy'], true)) {
                foreach ($cibles as $m) {
                    if ($raison = \App\Support\Verrou::raison($user, $m, $act)) {
                        $message = \App\Support\Verrou::message($raison, $act);
                        if ($request->expectsJson()) return response()->json(['message' => $message], 403);
                        $retour = url()->previous(url('/'));
                        return redirect()->to($retour === $request->fullUrl() ? url('/') : $retour)->with('error', $message);
                    }
                }
            }

            Proprietaire::restreindre($entite);
            return $next($request);
        }

        throw UnauthorizedException::forPermissions($liste);
    }

    /**
     * Action exigée par une route : null pour une consultation (le droit `read` suffit),
     * sinon create / update / delete / validate / publish / assign / process / export,
     * déduite du nom de la route puis de la méthode HTTP.
     */
    public static function actionRequise(?\Illuminate\Routing\Route $route, string $methode): ?string
    {
        if (!$route) return null;
        $nom = (string) $route->getName();
        $fin = strtolower(substr(strrchr('.'.$nom, '.'), 1));
        $ecriture = (bool) array_intersect(explode(',', strtoupper($methode)), ['POST', 'PUT', 'PATCH', 'DELETE']);

        $standard = ['create' => 'create', 'store' => 'create', 'edit' => 'update', 'update' => 'update', 'destroy' => 'delete'];
        if (isset($standard[$fin])) return $standard[$fin];
        if (!$ecriture) return null;
        // Écritures qui relèvent de la consultation ou de la participation : le droit `read` suffit
        if ($nom === 'intranet.taches.demarrer') return null;   // la personne en charge démarre sa tâche
        if (preg_match('/apercu|preview|rsvp|recherch|filtr|generer|soumettr/', $fin)) return null;

        foreach ([
            'validate' => '/valid|approuv|approb|rejet|refus|sign|visa/',
            'publish'  => '/publi/',
            'assign'   => '/assign|affect|attribu/',
            'export'   => '/export|imprim|pdf|telecharg/',
            'process'  => '/trait|process|clotur|calcul|lancer|execut|pay|regl/',
            'delete'   => '/supprim|retir|annul/',
            'create'   => '/ajout|add|import|dupliqu/',
        ] as $action => $motif) {
            if (preg_match($motif, $fin)) return $action;
        }
        return str_contains(strtoupper($methode), 'DELETE') ? 'delete' : 'update';
    }
}
