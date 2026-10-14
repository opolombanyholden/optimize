<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bloque l'application sur les anciennes adresses (config/verrou.php) :
 * page « Accès fermé » tant que le code d'accès n'a pas été saisi,
 * puis accès réservé aux rôles autorisés. Sans effet sur l'adresse principale.
 */
class VerrouAncienneAdresse
{
    public const COOKIE = 'verrou_acces';

    public function handle(Request $request, Closure $next): Response
    {
        if (!self::estVerrouille($request)) return $next($request);

        // Saisie du code et déconnexion toujours possibles
        if ($request->routeIs('verrou.deverrouiller', 'logout')) return $next($request);

        if (!self::codeValide($request->cookie(self::COOKIE))) {
            return $this->page($request, 'code');
        }

        $user = $request->user();
        if ($user && !$user->hasAnyRole(config('verrou.roles'))) {
            return $this->page($request, 'role');
        }

        return $next($request);
    }

    public static function estVerrouille(Request $request): bool
    {
        return in_array(strtolower($request->getHost()), config('verrou.hotes', []), true);
    }

    /** Vérifie le code saisi contre VERROU_CODE (empreinte bcrypt ou clair). */
    public static function codeCorrect(string $saisi): bool
    {
        $code = (string) config('verrou.code');
        if ($code === '') return false;
        return str_starts_with($code, '$2y$') ? Hash::check($saisi, $code) : hash_equals($code, $saisi);
    }

    /** Jeton stocké dans le cookie : lié au code courant, invalidé dès que le code change. */
    public static function jeton(): string
    {
        return hash_hmac('sha256', 'verrou|'.config('verrou.code'), (string) config('app.key'));
    }

    private static function codeValide(?string $cookie): bool
    {
        return $cookie !== null && config('verrou.code') && hash_equals(self::jeton(), $cookie);
    }

    private function page(Request $request, string $motif): Response
    {
        return response()->view('verrou.ferme', [
            'motif'     => $motif,
            'principale'=> rtrim((string) config('app.url'), '/'),
        ], 403)->header('X-Robots-Tag', 'noindex, nofollow')->header('Cache-Control', 'no-store');
    }
}
