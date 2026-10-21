<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;

/**
 * Icône de l'application installable, chargée depuis Administration › Configuration.
 * À partir d'une seule image carrée, toutes les tailles sont générées (GD) dans storage/app/pwa-icones/,
 * puis servies par /pwa/icone/{fichier} (App\Http\Controllers\PwaController), avant les icônes de
 * l'instance (BRAND_ICONES) et les icônes génériques.
 */
class IconeApplication
{
    public const COTE_MIN = 256;

    /** fichier => [taille, version adaptative (marge de sécurité) ?, fond opaque ?] */
    private const TAILLES = [
        'icone-512.png'          => [512, false, false],
        'icone-192.png'          => [192, false, false],
        'icone-maskable-512.png' => [512, true, true],
        'icone-maskable-192.png' => [192, true, true],
        'apple-touch-icon.png'   => [180, false, true],
        'raccourci-96.png'       => [96, false, false],
        'favicon-48.png'         => [48, false, false],
        'favicon-32.png'         => [32, false, false],
    ];

    public static function dossier(): string
    {
        return storage_path('app/pwa-icones');
    }

    public static function chemin(string $fichier): ?string
    {
        $p = self::dossier().'/'.$fichier;
        return isset(self::TAILLES[$fichier]) && is_file($p) ? $p : null;
    }

    public static function existe(): bool
    {
        return (bool) self::chemin('icone-512.png');
    }

    /**
     * Génère toutes les tailles à partir de l'image envoyée.
     * @throws \RuntimeException message lisible si l'image ne convient pas
     */
    public static function generer(UploadedFile $fichier): void
    {
        if (!function_exists('imagecreatefromstring')) throw new \RuntimeException("L'extension GD de PHP est nécessaire pour générer les icônes.");
        $src = @imagecreatefromstring((string) file_get_contents($fichier->getRealPath()));
        if (!$src) throw new \RuntimeException("Image illisible : envoyez un fichier PNG, JPG ou WebP.");
        [$l, $h] = [imagesx($src), imagesy($src)];
        if (min($l, $h) < self::COTE_MIN) {
            throw new \RuntimeException("Image trop petite ({$l} × {$h} px) : ".self::COTE_MIN.' × '.self::COTE_MIN.' px au minimum, 512 × 512 conseillé.');
        }

        // Carré centré (une image rectangulaire est recadrée au centre)
        $cote = min($l, $h);
        $carre = self::toile($cote);
        imagecopy($carre, $src, 0, 0, (int) (($l - $cote) / 2), (int) (($h - $cote) / 2), $cote, $cote);
        imagedestroy($src);
        $fond = self::couleurDesBords($carre);

        $dossier = self::dossier();
        if (!is_dir($dossier) && !mkdir($dossier, 0755, true)) throw new \RuntimeException("Impossible de créer le dossier des icônes.");
        $tmp = $dossier.'/.generation';
        @mkdir($tmp, 0755);
        foreach (self::TAILLES as $nom => [$t, $adaptative, $opaque]) {
            $img = self::toile($t, $opaque ? $fond : null);
            // Version adaptative : Android découpe l'icône (cercle, goutte…) → contenu dans les 80 % centraux
            $zone = $adaptative ? (int) round($t * 0.8) : $t;
            $marge = (int) (($t - $zone) / 2);
            imagecopyresampled($img, $carre, $marge, $marge, 0, 0, $zone, $zone, $cote, $cote);
            if (!imagepng($img, "{$tmp}/{$nom}", 9)) throw new \RuntimeException("Écriture de l'icône {$nom} impossible.");
            imagedestroy($img);
        }
        imagedestroy($carre);
        // Remplacement d'un seul coup : jamais un mélange d'ancienne et de nouvelle icône
        foreach (array_keys(self::TAILLES) as $nom) rename("{$tmp}/{$nom}", "{$dossier}/{$nom}");
        @rmdir($tmp);
    }

    /** Retour aux icônes par défaut (instance, sinon génériques). */
    public static function supprimer(): void
    {
        foreach (array_keys(self::TAILLES) as $nom) @unlink(self::dossier().'/'.$nom);
    }

    /** Toile transparente, ou remplie d'une couleur [r, g, b]. */
    private static function toile(int $t, ?array $couleur = null): \GdImage
    {
        $img = imagecreatetruecolor($t, $t);
        imagealphablending($img, false);
        imagesavealpha($img, true);
        imagefill($img, 0, 0, $couleur ? imagecolorallocate($img, ...$couleur) : imagecolorallocatealpha($img, 0, 0, 0, 127));
        imagealphablending($img, true);
        return $img;
    }

    /** Couleur moyenne des bords opaques (fond des versions adaptative et iPhone), violet OptimiZe par défaut. */
    private static function couleurDesBords(\GdImage $img): array
    {
        $t = imagesx($img); $somme = [0, 0, 0]; $n = 0;
        for ($i = 0; $i < $t; $i += max(1, (int) ($t / 64))) {
            foreach ([[$i, 0], [$i, $t - 1], [0, $i], [$t - 1, $i]] as [$x, $y]) {
                $c = imagecolorat($img, $x, $y);
                if ((($c >> 24) & 127) > 64) continue;   // pixel transparent
                $somme[0] += ($c >> 16) & 255; $somme[1] += ($c >> 8) & 255; $somme[2] += $c & 255; $n++;
            }
        }
        return $n ? array_map(fn($v) => (int) round($v / $n), $somme) : [79, 70, 229];
    }
}
