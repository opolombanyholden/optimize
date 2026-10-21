<?php

namespace App\Http\Controllers;

use App\Models\PushAbonnement;
use App\Services\Push;
use Illuminate\Http\Request;

/** Abonnement de l'appareil courant aux notifications push, préférences et test (Mon compte › Application). */
class PushController extends Controller
{
    public function abonner(Request $request)
    {
        $d = $request->validate([
            'endpoint' => 'required|url|max:2000|starts_with:https://',
            'keys.p256dh' => 'required|string|max:255',
            'keys.auth' => 'required|string|max:255',
        ]);
        PushAbonnement::updateOrCreate(['endpoint_hash' => hash('sha256', $d['endpoint'])], [
            'user_id' => $request->user()->id,       // un appareil partagé passe au dernier compte connecté
            'endpoint' => $d['endpoint'],
            'cle_p256dh' => $d['keys']['p256dh'],
            'cle_auth' => $d['keys']['auth'],
            'appareil' => self::appareil((string) $request->userAgent()),
        ]);
        return response()->json(['ok' => true]);
    }

    public function desabonner(Request $request)
    {
        $request->validate(['endpoint' => 'required|string|max:2000']);
        PushAbonnement::where('user_id', $request->user()->id)->where('endpoint_hash', hash('sha256', $request->input('endpoint')))->delete();
        return response()->json(['ok' => true]);
    }

    public function retirer(Request $request, PushAbonnement $abonnement)
    {
        abort_unless($abonnement->user_id === $request->user()->id, 404);
        $abonnement->delete();
        return redirect()->to(route('mon-profil.index').'#application')->with('success', "L'appareil ne recevra plus de notifications.");
    }

    public function tester(Request $request)
    {
        abort_unless(Push::configure(), 503, "Les notifications ne sont pas configurées sur ce serveur.");
        $n = Push::envoyerMaintenant(collect([$request->user()->id]), 'test', [
            'titre' => 'Notifications activées',
            'corps' => 'Vous recevrez ici les messages, tâches et demandes qui vous concernent.',
            'url' => route('mon-profil.index').'#application',
            'tag' => 'test',
        ]);
        return response()->json(['appareils' => $n]);
    }

    public function preferences(Request $request)
    {
        $u = $request->user();
        $attrs = $u->extra_attributes ?? [];
        foreach (array_keys(Push::CATEGORIES) as $c) {
            $attrs['push'][$c] = $request->boolean("push.$c");
            if ($c !== 'messages') $attrs['son'][$c] = $request->boolean("son.$c");
            if ($c !== 'messages') $attrs['mail'][$c] = $request->boolean("mail.$c");
        }
        $u->forceFill(['extra_attributes' => $attrs])->save();
        return redirect()->to(route('mon-profil.index').'#application')->with('success', 'Préférences de notification enregistrées.');
    }

    /** « Chrome · Android », « Safari · iPhone »… pour reconnaître l'appareil dans la liste. */
    public static function appareil(string $ua): string
    {
        $nav = match (true) {
            str_contains($ua, 'Edg/') => 'Edge', str_contains($ua, 'OPR/') => 'Opera', str_contains($ua, 'SamsungBrowser') => 'Samsung Internet',
            str_contains($ua, 'Firefox/') => 'Firefox', str_contains($ua, 'Chrome/') => 'Chrome', str_contains($ua, 'Safari/') => 'Safari', default => 'Navigateur',
        };
        $sys = match (true) {
            str_contains($ua, 'iPhone') => 'iPhone', str_contains($ua, 'iPad') => 'iPad', str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'Windows') => 'Windows', str_contains($ua, 'Mac OS') => 'Mac', str_contains($ua, 'Linux') => 'Linux', default => 'appareil',
        };
        return "$nav · $sys";
    }
}
