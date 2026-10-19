<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

/**
 * Application installable (PWA) : manifeste, et carte d'identité publique de l'instance
 * interrogée par le lanceur OptimiZe (écran « Adresse de votre serveur »).
 */
class PwaController extends Controller
{
    public function manifest(): JsonResponse
    {
        $nom = config('branding.name');
        $icones = fn(string $prefixe, string $but) => array_map(fn($t) => [
            'src' => asset("img/pwa/{$prefixe}-{$t}.png"), 'sizes' => "{$t}x{$t}", 'type' => 'image/png', 'purpose' => $but,
        ], [192, 512]);
        $raccourci = fn(string $nom, string $court, string $url) => [
            'name' => $nom, 'short_name' => $court, 'url' => $url,
            'icons' => [['src' => asset('img/pwa/raccourci-96.png'), 'sizes' => '96x96', 'type' => 'image/png']],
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
            'theme_color' => '#4F46E5',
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
            'icone' => asset('img/pwa/icone-192.png'),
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
