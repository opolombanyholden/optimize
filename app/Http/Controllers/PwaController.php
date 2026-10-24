<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

/**
 * Application installable (PWA) : manifeste, et carte d'identité publique de l'instance
 * interrogée par le lanceur OptimiZe (écran « Adresse de votre serveur »).
 */
class PwaController extends Controller
{
    /** Fichiers d'icône servis par /pwa/icone/{fichier} (icônes de l'instance, sinon génériques). */
    public const ICONES = ['icone-192.png', 'icone-512.png', 'icone-maskable-192.png', 'icone-maskable-512.png',
        'apple-touch-icon.png', 'raccourci-96.png', 'favicon-32.png', 'favicon-48.png', 'badge-72.png'];

    /**
     * Adresse d'une icône de l'application. Le numéro de version (date du fichier) fait apparaître
     * tout de suite une nouvelle icône chargée dans Administration › Configuration.
     */
    public static function icone(string $fichier): string
    {
        $chemin = self::cheminIcone($fichier);
        return route('pwa.icone', $fichier).($chemin ? '?v='.filemtime($chemin) : '');
    }

    /** Fichier servi : icône chargée par l'admin, sinon celle de l'instance (BRAND_ICONES), sinon générique. */
    public static function cheminIcone(string $fichier): ?string
    {
        if (!in_array($fichier, self::ICONES, true)) return null;
        if ($p = \App\Services\IconeApplication::chemin($fichier)) return $p;
        $dossier = config('branding.icones');
        if ($dossier && preg_match('/^[a-z0-9_-]+$/', $dossier) && is_file($p = public_path("img/pwa/{$dossier}/{$fichier}"))) return $p;
        if (is_file($p = public_path("img/pwa/{$fichier}"))) return $p;
        return str_starts_with($fichier, 'favicon') && is_file($p = public_path('img/pwa/icone-192.png')) ? $p : null;
    }

    /**
     * Icône vectorielle de l'onglet : celle de l'instance (img/pwa/<BRAND_ICONES>/icone.svg), sinon la générique.
     * Null quand une icône a été chargée dans Administration › Configuration : elle prime, en PNG.
     */
    public static function iconeSvg(): ?string
    {
        if (\App\Services\IconeApplication::existe()) return null;
        $dossier = config('branding.icones');
        $rel = $dossier && preg_match('/^[a-z0-9_-]+$/', $dossier) && is_file(public_path("img/pwa/{$dossier}/icone.svg"))
            ? "img/pwa/{$dossier}/icone.svg" : 'img/pwa/icone.svg';
        return asset($rel).'?v='.@filemtime(public_path($rel));
    }

    /** Une icône propre à cette installation est en place (chargée ou BRAND_ICONES) : favicon en PNG. */
    public static function iconePersonnalisee(): bool
    {
        return \App\Services\IconeApplication::existe() || (bool) config('branding.icones');
    }

    public function servirIcone(string $fichier)
    {
        $chemin = self::cheminIcone($fichier);
        abort_unless($chemin, 404);
        return response()->file($chemin, ['Content-Type' => 'image/png', 'Cache-Control' => 'public, max-age=86400']);
    }

    public function manifest(): JsonResponse
    {
        $nom = config('branding.name');
        $icones = fn(string $prefixe, string $but) => array_map(fn($t) => [
            'src' => self::icone("{$prefixe}-{$t}.png"), 'sizes' => "{$t}x{$t}", 'type' => 'image/png', 'purpose' => $but,
        ], [192, 512]);
        $raccourci = fn(string $nom, string $court, string $url) => [
            'name' => $nom, 'short_name' => $court, 'url' => $url,
            'icons' => [['src' => self::icone('raccourci-96.png'), 'sizes' => '96x96', 'type' => 'image/png']],
        ];

        return response()->json([
            'id' => '/',
            'name' => $nom,
            'short_name' => mb_strimwidth($nom, 0, 12, ''),
            'description' => "{$nom} — intranet et gestion intégrée",
            'lang' => 'fr',
            'dir' => 'ltr',
            'start_url' => '/dashboard?source=pwa',
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'any',
            'background_color' => '#0F172A',
            'theme_color' => config('branding.theme'),
            'categories' => ['business', 'productivity'],
            'icons' => [...$icones('icone', 'any'), ...$icones('icone-maskable', 'maskable')],
            'shortcuts' => [
                $raccourci('Nouvelle tâche', 'Tâche', '/intranet/taches/create?source=raccourci'),
                $raccourci('Scanner une carte de visite', 'Carte', '/intranet/contacts/create?source=raccourci#cvScanner'),
                $raccourci('Parler à OKULA', 'OKULA', '/intranet/assistant?source=raccourci'),
                $raccourci('Mail pro', 'Mail', '/intranet/mails?source=raccourci'),
            ],
            // Partage depuis le téléphone (texte, lien, fichiers) : reçu par le service worker, voir public/sw.js
            'share_target' => [
                'action' => '/partager',
                'method' => 'POST',
                'enctype' => 'multipart/form-data',
                'params' => [
                    'title' => 'titre', 'text' => 'texte', 'url' => 'lien',
                    'files' => [['name' => 'fichiers', 'accept' => ['image/*', 'application/pdf', '.doc', '.docx', '.xls', '.xlsx', '.ppt', '.pptx', 'text/plain']]],
                ],
            ],
        ], 200, ['Content-Type' => 'application/manifest+json', 'Cache-Control' => 'public, max-age=3600']);
    }

    /**
     * Entrée depuis le lanceur : mémorise sur l'appareil l'adresse du lanceur (lien « Changer de serveur »),
     * puis ouvre l'accueil, ou la connexion si la session a expiré.
     */
    public function lanceur(\Illuminate\Http\Request $request)
    {
        $l = (string) $request->query('l');
        $valide = preg_match('#^(https://[^\s"<>]+|http://(localhost|127\.0\.0\.1)(:\d+)?/[^\s"<>]*)$#', $l) ? $l : null;
        return response()->view('pwa.lanceur', ['lanceur' => $valide, 'suite' => url('/dashboard?source=lanceur')])
            ->header('Cache-Control', 'no-store');
    }

    /** Lu par le lanceur (autre origine) pour vérifier qu'une adresse est bien un serveur OptimiZe. Données publiques seulement. */
    public function instance(): JsonResponse
    {
        return response()->json([
            'produit' => 'OptimiZe',
            'nom' => config('branding.name'),
            'couleur' => config('branding.color'),
            'icone' => self::icone('icone-192.png'),
            'connexion' => route('login'),
            'accueil' => url('/dashboard'),
            'entree' => route('pwa.lanceur'),
        ], 200, [
            'Access-Control-Allow-Origin' => '*',
            'Access-Control-Allow-Methods' => 'GET',
            'Cache-Control' => 'public, max-age=300',
        ]);
    }
}
