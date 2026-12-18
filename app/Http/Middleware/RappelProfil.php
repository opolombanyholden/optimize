<?php

namespace App\Http\Middleware;

use App\Services\Profil;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Profil incomplet (photo, email secondaire ou contact d'urgence manquant) : à la première page
 * de chaque session, le collaborateur arrive sur « Mon profil ». Il peut choisir « Compléter plus tard ».
 */
class RappelProfil
{
    private const ROUTES_LIBRES = ['logout', 'password.force-change.show', 'password.force-change.update', 'verrou.formulaire', 'verrou.deverrouiller', 'pointage.point.*'];

    public function handle(Request $request, Closure $next): Response
    {
        $u = $request->user();
        if (!$u || !$request->isMethod('GET') || $request->expectsJson() || $request->ajax()
            || $request->session()->get('profil_rappel_fait')
            || $request->routeIs('mon-profil.*', 'mon-compte.*', ...self::ROUTES_LIBRES)
            || $u->must_change_password) {
            return $next($request);
        }
        $request->session()->put('profil_rappel_fait', true);
        if (Profil::completude($u)['obligatoires_ok']) return $next($request);

        $request->session()->put('url.intended', $request->fullUrl());
        return redirect()->route('mon-profil.index')->with('rappel_profil', true);
    }
}
