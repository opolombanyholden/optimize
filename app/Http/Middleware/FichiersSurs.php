<?php

namespace App\Http\Middleware;

use App\Rules\FichierSur;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Filet de sécurité global : tout fichier envoyé à l'application, par n'importe quel formulaire,
 * est contrôlé (App\Rules\FichierSur) avant d'atteindre le contrôleur. Chaque champ précise en plus
 * les types qu'il attend (App\Support\Fichiers).
 */
class FichiersSurs
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->files->count()) {
            $erreurs = [];
            foreach (self::aplatir($request->allFiles()) as $champ => $f) {
                if ($motif = FichierSur::motifRefus($f)) {
                    $erreurs[$champ] = $motif;
                    logger()->warning('Fichier refusé à l\'envoi', ['champ' => $champ, 'nom' => $f->getClientOriginalName(), 'type' => $f->getMimeType(), 'user' => $request->user()?->id, 'ip' => $request->ip(), 'url' => $request->path()]);
                }
            }
            if ($erreurs) throw ValidationException::withMessages($erreurs);
        }
        return $next($request);
    }

    /** @return array<string, UploadedFile> champ (notation pointée) → fichier */
    private static function aplatir(array $fichiers, string $prefixe = ''): array
    {
        $res = [];
        foreach ($fichiers as $cle => $v) {
            $champ = $prefixe === '' ? (string) $cle : "{$prefixe}.{$cle}";
            if ($v instanceof UploadedFile) $res[$champ] = $v;
            elseif (is_array($v)) $res += self::aplatir($v, $champ);
        }
        return $res;
    }
}
