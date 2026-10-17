<?php

namespace App\Services\Assistant;

use App\Models\Assistant\Connexion;
use App\Models\User;
use Illuminate\Support\Facades\Http;

/**
 * Intelligences externes d'OKULA : Claude (Anthropic) ou ChatGPT (OpenAI).
 * Priorité à la connexion personnelle active de l'utilisateur (sa clé API, chiffrée),
 * sinon la clé du serveur (Claude) si elle est configurée.
 */
class Fournisseurs
{
    public const LIBELLES = ['anthropic' => 'Claude', 'openai' => 'ChatGPT'];
    public const MOTEURS = ['anthropic' => 'claude', 'openai' => 'chatgpt'];
    public const CONSOLES = ['anthropic' => 'https://console.anthropic.com/settings/keys', 'openai' => 'https://platform.openai.com/api-keys'];

    public static function personnellesAutorisees(): bool
    {
        return (bool) config('services.okula.connexions_personnelles', true);
    }

    /**
     * L'IA à utiliser pour cet utilisateur.
     * @return array{fournisseur:string, libelle:string, moteur:string, cle:string, modele:string, auto:bool, source:string}|null
     */
    public static function pour(User $u): ?array
    {
        if (self::personnellesAutorisees()) {
            $c = Connexion::where('user_id', $u->id)->where('actif', true)->first();
            if ($c) {
                try { $cle = $c->cle; } catch (\Throwable $e) { $cle = null; }   // clé illisible (APP_KEY changée)
                if ($cle) return ['fournisseur' => $c->fournisseur, 'libelle' => self::LIBELLES[$c->fournisseur], 'moteur' => self::MOTEURS[$c->fournisseur],
                                  'cle' => $cle, 'modele' => $c->modele, 'auto' => $c->auto, 'source' => 'personnelle'];
            }
        }
        if (ClaudeAssistant::disponible()) {
            return ['fournisseur' => 'anthropic', 'libelle' => 'Claude', 'moteur' => 'claude', 'cle' => (string) config('services.anthropic.cle'),
                    'modele' => (string) config('services.anthropic.modele'), 'auto' => false, 'source' => 'serveur'];
        }
        return null;
    }

    /** @return array{texte: string, appels: array} */
    public static function repondre(array $ia, User $u, string $question, array $historique = []): array
    {
        return $ia['fournisseur'] === 'openai'
            ? (new ChatGptAssistant($ia['cle'], $ia['modele']))->repondre($u, $question, $historique)
            : (new ClaudeAssistant($ia['cle'], $ia['modele']))->repondre($u, $question, $historique);
    }

    /**
     * Vérifie une clé et renvoie les modèles de conversation accessibles avec ce compte.
     * @return string[]
     * @throws \RuntimeException message lisible
     */
    public static function modeles(string $fournisseur, string $cle): array
    {
        if ($fournisseur === 'anthropic') {
            $r = Http::timeout(20)->withHeaders(['x-api-key' => $cle, 'anthropic-version' => '2023-06-01'])->get('https://api.anthropic.com/v1/models', ['limit' => 100]);
            if ($r->failed()) throw new \RuntimeException(self::erreur('Claude', $r->status(), $r->json('error.message')));
            return collect($r->json('data') ?? [])->pluck('id')->filter()->values()->all();
        }
        $r = Http::timeout(20)->withToken($cle)->get('https://api.openai.com/v1/models');
        if ($r->failed()) throw new \RuntimeException(self::erreur('ChatGPT', $r->status(), $r->json('error.message')));
        return collect($r->json('data') ?? [])->pluck('id')
            ->filter(fn($id) => preg_match('/^(gpt-|chatgpt-|o\d)/', $id) && !preg_match('/(audio|realtime|tts|transcribe|search|image|embedding|instruct|codex|moderation|-\d{4}-\d{2}-\d{2}$)/', $id))
            ->sort()->values()->all();
    }

    /** Modèle proposé par défaut parmi ceux du compte. */
    public static function modeleParDefaut(string $fournisseur, array $modeles): ?string
    {
        if (!$modeles) return null;
        $preferences = $fournisseur === 'anthropic'
            ? ['/^'.preg_quote((string) config('services.anthropic.modele'), '/').'$/', '/sonnet/', '/opus/', '/haiku/']
            : ['/^gpt-5(\.\d+)?$/', '/^gpt-5/', '/^gpt-4\.1$/', '/^gpt-4o$/', '/^gpt-4/', '/^o\d/'];
        foreach ($preferences as $motif) {
            $trouve = collect($modeles)->filter(fn($m) => preg_match($motif, $m))->sortDesc()->first();
            if ($trouve) return $trouve;
        }
        return $modeles[0];
    }

    /** Message d'erreur compréhensible à partir de la réponse du fournisseur. */
    public static function erreur(string $nom, int $statut, ?string $detail): string
    {
        return match (true) {
            $statut === 401 => "La clé {$nom} est refusée : vérifiez qu'elle est complète et toujours active.",
            $statut === 403 => "Ce compte {$nom} n'a pas accès à ce service ou à ce modèle.",
            $statut === 404 => "Le modèle demandé n'existe pas ou n'est pas accessible avec ce compte {$nom}.",
            $statut === 429 => "Le compte {$nom} a atteint sa limite (crédit épuisé ou trop de requêtes). Vérifiez la facturation chez le fournisseur.",
            $statut >= 500 => "{$nom} est momentanément indisponible. Réessayez dans quelques minutes.",
            default => "{$nom} a refusé la requête ({$statut})".($detail ? ' : '.\Illuminate\Support\Str::limit($detail, 140) : '.'),
        };
    }
}
