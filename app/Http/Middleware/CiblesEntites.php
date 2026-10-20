<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Champ « Groupes ciblés » des formulaires de publication : il propose les équipes de travail (valeur = id)
 * et les entités de l'organigramme (valeur = « entite:id »). Les entités sont mises à part dans `cibles_entites`
 * avant la validation, puis ajoutées aux cibles par HasPublication::publier().
 */
class CiblesEntites
{
    public function handle(Request $request, Closure $next): Response
    {
        $groupes = $request->input('cibles_groupes');
        if (is_array($groupes)) {
            $entites = [];
            $equipes = [];
            foreach ($groupes as $v) {
                if (is_string($v) && preg_match('/^entite:(\d+)$/', $v, $m)) $entites[] = (int) $m[1];
                else $equipes[] = $v;
            }
            if ($entites) $request->merge(['cibles_groupes' => $equipes, 'cibles_entites' => array_values(array_unique($entites))]);
        }
        return $next($request);
    }
}
