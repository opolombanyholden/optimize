<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Volet API du verrou (middleware global : passe avant l'authentification des routes api/*). */
class VerrouAncienneAdresseApi
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('api/*') && VerrouAncienneAdresse::estVerrouille($request)) {
            return response()->json(['message' => 'Adresse fermée. Utilisez '.config('app.url')], 403);
        }
        return $next($request);
    }
}
