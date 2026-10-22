<?php

namespace App\Services;

use App\Models\PushAbonnement;
use App\Models\User;
use Illuminate\Support\Collection;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

/**
 * Notifications push sur les appareils des utilisateurs (application installée ou navigateur).
 * Envoi après la réponse HTTP (defer) pour ne pas ralentir l'action qui les déclenche.
 */
class Push
{
    /** Catégories que chacun peut couper dans Mon compte › Application. */
    public const CATEGORIES = [
        'taches' => ['Tâches', 'Tâche assignée, tâche à valider, tâche validée ou rejetée'],
        'agenda' => ['Agenda', 'Invitation à un événement, événement annulé ou reporté'],
        'contenus' => ['Contenus partagés', 'Annonce, actualité, document, événement… qui vous est destiné'],
        'courrier' => ['Courrier', 'Courrier qui vous est assigné'],
        'projets' => ['Projets', 'Ajout à un projet'],
        'validations' => ['Validations', 'Rapport à valider, résultat d\'une validation'],
        'rh' => ['Ressources humaines', "Demandes d'absence à traiter"],
        'incidents' => ['Incidents', 'Incident (moyens généraux) qui vous est assigné'],
        'salles' => ['Salles de réunion', "Demande d'occupation à traiter, décision sur votre demande"],
        'messages' => ['Messages', 'Messagerie instantanée et discussions de groupe'],
    ];

    /** Texte d'un message pour une notification : mentions « @[Titre](type:id) » réduites à « @Titre », sans balises. */
    public static function texte(string $contenu): string
    {
        return trim(preg_replace('/\s+/u', ' ', strip_tags(preg_replace('/@\[([^\[\]\n]{1,150})\]\([a-z_]+:\d+\)/u', '@$1', $contenu))));
    }

    public static function configure(): bool
    {
        return (bool) (config('services.webpush.public') && config('services.webpush.private'));
    }

    public static function accepte(User $u, string $categorie): bool
    {
        return (bool) data_get($u->extra_attributes, "push.$categorie", true);
    }

    /**
     * @param iterable<User|int> $destinataires
     * @param array{titre:string, corps?:string, url?:string, tag?:string} $message
     */
    public static function envoyer(iterable $destinataires, string $categorie, array $message): void
    {
        if (!self::configure()) return;
        $ids = collect($destinataires)->map(fn($u) => $u instanceof User ? $u->id : (int) $u)->filter()->unique()
            ->reject(fn($id) => empty($message['systeme']) && $id === auth()->id())->values();   // système : personne n'est exclu
        if ($ids->isEmpty()) return;
        defer(fn() => self::envoyerMaintenant($ids, $categorie, $message));
    }

    /** @return int nombre d'appareils joints */
    public static function envoyerMaintenant(Collection $ids, string $categorie, array $message): int
    {
        $users = User::whereIn('id', $ids)->where('statut', 1)->get(['id', 'extra_attributes'])->filter(fn($u) => self::accepte($u, $categorie));
        $abonnements = PushAbonnement::whereIn('user_id', $users->pluck('id'))->get();
        if ($abonnements->isEmpty()) return 0;

        $webPush = new WebPush(['VAPID' => [
            'subject' => config('services.webpush.subject'),
            'publicKey' => config('services.webpush.public'),
            'privateKey' => config('services.webpush.private'),
        ]], ['TTL' => 86400, 'urgency' => 'high']);
        $charge = json_encode([
            'titre' => mb_substr($message['titre'], 0, 120),
            'corps' => mb_substr(trim(strip_tags($message['corps'] ?? '')), 0, 240),
            'url' => $message['url'] ?? url('/dashboard'),
            'tag' => $message['tag'] ?? null,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        foreach ($abonnements as $a) {
            $webPush->queueNotification(Subscription::create([
                'endpoint' => $a->endpoint, 'publicKey' => $a->cle_p256dh, 'authToken' => $a->cle_auth, 'contentEncoding' => 'aes128gcm',
            ]), $charge);
        }
        $joints = 0;
        foreach ($webPush->flush() as $rapport) {
            $a = $abonnements->firstWhere('endpoint', $rapport->getEndpoint());
            if ($rapport->isSuccess()) { $joints++; $a?->update(['dernier_envoi_at' => now()]); }
            elseif ($rapport->isSubscriptionExpired()) $a?->delete();   // appareil désinstallé ou permission retirée
            else logger()->warning('Push non délivré : '.$rapport->getReason());
        }
        return $joints;
    }
}
