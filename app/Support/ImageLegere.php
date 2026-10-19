<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Photos de profil légères : 400 × 400 px au plus, JPEG de 100 Ko au plus (qualité puis taille réduites par paliers),
 * orientation EXIF des photos de téléphone corrigée. Sans l'extension GD, l'image est gardée telle quelle.
 */
class ImageLegere
{
    public const COTE = 400;
    public const OCTETS = 100_000;

    /** Enregistre une photo de profil allégée dans storage/app/public/avatars ; renvoie son chemin. */
    public static function stockerAvatar(UploadedFile $fichier): string
    {
        $jpeg = self::reduire((string) file_get_contents($fichier->getRealPath()), $fichier->getRealPath());
        if ($jpeg === null) return $fichier->store('avatars', 'public');
        $chemin = 'avatars/'.Str::random(40).'.jpg';
        Storage::disk('public')->put($chemin, $jpeg);
        return $chemin;
    }

    /** JPEG allégé, ou null si l'image ne peut pas être traitée (GD absent, format inconnu). */
    public static function reduire(string $binaire, ?string $cheminSource = null, int $cote = self::COTE, int $octets = self::OCTETS): ?string
    {
        if (!function_exists('imagecreatefromstring') || $binaire === '') return null;
        $img = @imagecreatefromstring($binaire);
        if (!$img) return null;
        $img = self::redresser($img, $cheminSource, $binaire);

        [$l, $h] = [imagesx($img), imagesy($img)];
        $echelle = min(1, $cote / max($l, $h));
        for ($essai = 0; $essai < 6; $essai++) {
            $nl = max(1, (int) round($l * $echelle)); $nh = max(1, (int) round($h * $echelle));
            $toile = imagecreatetruecolor($nl, $nh);
            imagefill($toile, 0, 0, imagecolorallocate($toile, 255, 255, 255));   // fond blanc (PNG transparent)
            imagecopyresampled($toile, $img, 0, 0, 0, 0, $nl, $nh, $l, $h);
            foreach ([85, 78, 70, 62, 55] as $qualite) {
                ob_start(); imagejpeg($toile, null, $qualite); $jpeg = ob_get_clean();
                if (strlen($jpeg) <= $octets) { imagedestroy($toile); imagedestroy($img); return $jpeg; }
            }
            imagedestroy($toile);
            $echelle *= 0.8;   // toujours trop lourd : on réduit encore la taille
        }
        imagedestroy($img);
        return $jpeg ?? null;
    }

    /** Photo prise au téléphone : applique l'orientation EXIF (sinon elle s'affiche couchée). */
    private static function redresser(\GdImage $img, ?string $chemin, string $binaire): \GdImage
    {
        if (!function_exists('exif_read_data') || !str_starts_with($binaire, "\xFF\xD8")) return $img;
        $exif = @exif_read_data($chemin ?: 'data://image/jpeg;base64,'.base64_encode($binaire));
        $angle = [3 => 180, 6 => -90, 8 => 90][(int) ($exif['Orientation'] ?? 1)] ?? 0;
        return $angle ? (imagerotate($img, $angle, 0) ?: $img) : $img;
    }
}
