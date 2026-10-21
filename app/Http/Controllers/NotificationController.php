<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/** Notifications intranet de l'utilisateur (cloche de la barre du haut, page « Notifications »). */
class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $filtre = $request->query('filtre') === 'non-lues' ? 'non-lues' : 'toutes';
        $notifications = ($filtre === 'non-lues' ? $request->user()->unreadNotifications() : $request->user()->notifications())
            ->paginate(30)->withQueryString();
        return view('notifications.index', compact('notifications', 'filtre'));
    }

    /** Ouvre le contenu d'une notification et la marque comme lue. */
    public function ouvrir(Request $request, string $id)
    {
        $n = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $n->markAsRead();
        $url = self::donnees($n)['url'];
        return $url ? redirect($url) : redirect()->route('notifications.index');
    }

    public function toutLu(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);
        return back()->with('success', 'Toutes les notifications sont marquées comme lues.');
    }

    /** Nombre de non lues (mise à jour de la cloche sans recharger la page). */
    public function compte(Request $request)
    {
        return response()->json(['non_lues' => $request->user()->unreadNotifications()->count()]);
    }

    /** Champs d'affichage, quel que soit le format de la notification (anciennes : « message »). */
    public static function donnees($n): array
    {
        $d = (array) $n->data;
        $url = $d['url'] ?? null;
        // Lien interne seulement (jamais de redirection vers un autre site) : chemin « /… » (pas « // » ni « /\ »),
        // ou adresse absolue dont l'hôte est exactement celui de l'application
        if ($url) {
            $url = trim($url);
            if (preg_match('#^/(?![/\\\\])#', $url)) {
                // chemin relatif au site : accepté
            } elseif (preg_match('#^https?://#i', $url) && strcasecmp((string) parse_url($url, PHP_URL_HOST), (string) parse_url(url('/'), PHP_URL_HOST)) === 0) {
                // même hôte : accepté
            } else {
                $url = null;
            }
        }
        return [
            'titre' => $d['titre'] ?? ($d['message'] ?? 'Notification'),
            'corps' => isset($d['titre']) ? ($d['corps'] ?? '') : '',
            'url'   => $url,
            'icone' => $d['icone'] ?? 'fa-bell',
            'auteur'=> $d['auteur'] ?? ($d['assignee_par'] ?? null),
        ];
    }
}
