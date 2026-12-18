<?php

namespace App\Http\Middleware;

use App\Support\Proprietaire;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pages qui concernent tout le monde (gestion des points de pointage, présences, saisie des heures) : le droit
 * « propre » (action:entite:propre), accepté par `permission:`, ne suffit pas. S'ajoute à `permission:`.
 *   ->middleware(['permission:read:paie', 'global:read:paie'])
 */
class DroitGlobal
{
    public function handle(Request $request, Closure $next, string $permissions): Response
    {
        abort_unless(Proprietaire::accesGlobal($request->user(), explode('|', $permissions)), 403, 'Cette page est réservée à la RH.');
        return $next($request);
    }
}
