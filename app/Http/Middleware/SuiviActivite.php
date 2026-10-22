<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Activité du jour (App\Services\Engagement) : chaque page consultée compte, et une minute active est
 * ajoutée quand la dernière page date d'au moins une minute. Les appels automatiques en arrière-plan
 * (compteurs, vérifications, JSON) ne comptent pas.
 */
class SuiviActivite
{
    public function handle(Request $request, Closure $next): Response
    {
        $reponse = $next($request);
        $user = $request->user();
        if ($user && $request->isMethod('GET') && !$request->ajax() && !$request->expectsJson() && $reponse->getStatusCode() < 400
            && str_contains((string) $reponse->headers->get('Content-Type'), 'text/html')) {
            try {
                // Heures fournies par l'application (même fuseau que le reste des données), pas NOW() de la base
                $maintenant = now();
                DB::statement(
                    "INSERT INTO activites_jours (user_id, jour, pages, minutes, derniere_activite) VALUES (?, ?, 1, 1, ?)
                     ON CONFLICT (user_id, jour) DO UPDATE SET pages = activites_jours.pages + 1,
                       minutes = activites_jours.minutes + CASE WHEN activites_jours.derniere_activite IS NULL OR activites_jours.derniere_activite < ? THEN 1 ELSE 0 END,
                       derniere_activite = ?",
                    [$user->id, $maintenant->toDateString(), $maintenant, $maintenant->copy()->subMinute(), $maintenant]
                );
            } catch (\Throwable) { /* le suivi ne doit jamais gêner la navigation */ }
        }
        return $reponse;
    }
}
