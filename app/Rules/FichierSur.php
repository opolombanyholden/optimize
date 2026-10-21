<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * Refuse un fichier dangereux, quel que soit le champ : extension interdite (y compris en double
 * extension « photo.php.jpg »), type détecté interdit (PHP, HTML, SVG, script, exécutable),
 * ou contenu qui embarque du code PHP (image piégée).
 */
class FichierSur implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value instanceof UploadedFile && ($motif = self::motifRefus($value))) {
            $fail($motif);
        }
    }

    /** Raison du refus, ou null si le fichier est acceptable. */
    public static function motifRefus(UploadedFile $f): ?string
    {
        $nom = mb_strtolower(trim((string) $f->getClientOriginalName()));
        $interdites = config('fichiers.interdites', []);

        // Toutes les extensions du nom (« rapport.php.pdf » → php, pdf), et les noms réservés (.htaccess)
        $parties = array_slice(explode('.', $nom), 1);
        foreach ($parties as $ext) {
            $ext = preg_replace('/[^a-z0-9]/', '', $ext);
            if ($ext !== '' && in_array($ext, $interdites, true)) {
                return "Le fichier « {$f->getClientOriginalName()} » n'est pas accepté : les fichiers .{$ext} (code, script ou programme) sont interdits.";
            }
        }
        if ($nom === '' || str_starts_with($nom, '.')) {
            return "Le fichier « {$f->getClientOriginalName()} » n'est pas accepté : nom de fichier invalide.";
        }

        // Type réel détecté à partir du contenu
        $type = mb_strtolower((string) $f->getMimeType());
        if (in_array($type, config('fichiers.types_interdits', []), true)) {
            return "Le fichier « {$f->getClientOriginalName()} » n'est pas accepté : son contenu est du code ({$type}).";
        }

        // Code PHP caché dans le fichier (ex. image piégée). Balise complète « <?php » seulement : la forme courte
        // « <?= » (3 octets) apparaît par hasard dans les gros fichiers binaires ; elle n'est cherchée que dans le texte.
        $chemin = $f->getRealPath();
        $texte = str_starts_with($type, 'text/') || in_array($type, ['application/json', 'application/csv'], true);
        $motif = $texte ? '/<\?php|<\?=|<script\b[^>]*language\s*=\s*["\']?php/i' : '/<\?php[\s\/]/i';
        if ($chemin && is_readable($chemin) && filesize($chemin) <= 30 * 1048576 && ($h = @fopen($chemin, 'rb'))) {
            $trouve = false; $reste = '';
            while (!feof($h)) {
                $bloc = $reste.fread($h, 1 << 20);
                if (preg_match($motif, $bloc)) { $trouve = true; break; }
                $reste = substr($bloc, -64);
            }
            fclose($h);
            if ($trouve) return "Le fichier « {$f->getClientOriginalName()} » n'est pas accepté : il contient du code PHP.";
        }
        return null;
    }
}
