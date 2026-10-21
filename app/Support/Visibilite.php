<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Http\Request;

/**
 * Visibilité des contenus publiés (public / privé ciblé / brouillon, App\Traits\Intranet\HasPublication).
 *  - pages de liste (index, feed, calendrier…) : seuls les contenus visibles par l'utilisateur sont listés
 *    (portée globale, active seulement sur la liste principale de la page) ;
 *  - ouverture / téléchargement : contenu privé hors de portée → page introuvable (App\Http\Middleware\PermissionOuPropre).
 * Voit un contenu : son auteur, le super-admin, son public (personnes, équipes, entités ciblées) et
 * les personnes concernées (invités d'un événement, destinataire d'un courrier…).
 */
class Visibilite implements Scope
{
    /** Entités dont la visibilité est contrôlée. */
    public const ENTITES = ['annonce', 'news', 'evenement', 'courrier', 'ressource', 'media', 'archive', 'wiki', 'template', 'rapport'];
    private const ATTRIBUT = 'visibilite_entite';
    private const PAGES = ['index', 'feed', 'calendrier', 'kanban', 'gantt'];

    /** Appelé par le middleware de permission : la liste principale de la page porte sur $entite. */
    public static function marquer(Request $request, string $permission): void
    {
        [$action, $entite] = array_pad(explode(':', $permission, 3), 2, null);
        if ($action !== 'read' || !in_array($entite, self::ENTITES, true) || !$request->isMethod('GET')) return;
        $fin = strtolower(substr(strrchr('.'.$request->route()?->getName(), '.'), 1));
        if (in_array($fin, self::PAGES, true)) $request->attributes->set(self::ATTRIBUT, $entite);
    }

    public function apply(Builder $builder, Model $model): void
    {
        if (!app()->bound('request') || request()->attributes->get(self::ATTRIBUT) !== Proprietaire::entitePourModele($model)) return;
        $u = auth()->user();
        if (!$u || FiltreCollaborateur::estSuperviseur($u)) return;
        self::restreindre($builder, $u);
    }

    /** Contenus visibles par $u (hors super-admin). */
    public static function restreindre(Builder $q, User $u): void
    {
        $table = $q->getModel()->getTable();
        $modele = $q->getModel();
        $q->where(function (Builder $w) use ($u, $table, $modele) {
            $w->whereDoesntHave('publication')
              ->orWhere("{$table}.created_by", $u->id)
              ->orWhere(fn(Builder $x) => $x->visiblePar($u));
            if (method_exists($modele, 'visibiliteEnPlus')) $modele->visibiliteEnPlus($w, $u);
        });
    }

    /** L'utilisateur peut-il ouvrir ce contenu ? */
    public static function peutVoir(?User $u, Model $contenu): bool
    {
        if (!$u || !method_exists($contenu, 'publication')) return (bool) $u;
        if (FiltreCollaborateur::estSuperviseur($u) || (int) $contenu->getAttribute('created_by') === $u->id) return true;
        $pub = $contenu->publication()->first();
        if (!$pub) return true;
        if (method_exists($contenu, 'concerne') && $contenu->concerne($u)) return true;
        return $pub->estVisible($u);
    }
}
