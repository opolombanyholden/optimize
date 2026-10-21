<?php

namespace App\Support;

use App\Rules\FichierSur;

/**
 * Types de fichiers attendus par un champ d'envoi (config/fichiers.php).
 *   Validation : 'pieces.*' => Fichiers::regles(['piece'], 10240)
 *   Vue        : <input type="file" accept="{{ \App\Support\Fichiers::accept('image') }}">
 */
class Fichiers
{
    /** Extensions d'un ou plusieurs profils (« @groupe » développés), sans les interdites. */
    public static function extensions(array|string $profils): array
    {
        $tous = config('fichiers.profils', []);
        $res = [];
        $developper = function ($p) use (&$developper, &$res, $tous) {
            foreach ($tous[$p] ?? [] as $e) str_starts_with($e, '@') ? $developper(substr($e, 1)) : $res[] = $e;
        };
        foreach ((array) $profils as $p) $developper($p);
        return array_values(array_diff(array_unique($res), config('fichiers.interdites', [])));
    }

    /** Valeur de l'attribut accept : « .jpg,.jpeg,.png,… ». */
    public static function accept(string ...$profils): string
    {
        return implode(',', array_map(fn($e) => '.'.$e, self::extensions($profils)));
    }

    /** Règles Laravel pour un fichier de ces profils (taille max en Ko). */
    public static function regles(array|string $profils, int $maxKo = 10240): array
    {
        return ['file', 'mimes:'.implode(',', self::extensions($profils)), 'max:'.$maxKo, new FichierSur()];
    }

    /** Libellé lisible pour les messages : « JPG, PNG, PDF… ». */
    public static function libelle(array|string $profils): string
    {
        return strtoupper(implode(', ', self::extensions($profils)));
    }
}
