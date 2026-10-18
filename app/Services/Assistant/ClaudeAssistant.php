<?php

namespace App\Services\Assistant;

use App\Models\User;
use Illuminate\Support\Facades\Http;

/**
 * Recours à Claude (API Anthropic) pour les demandes que le moteur local ne comprend pas.
 * Claude choisit les outils ; le serveur les exécute avec les droits de l'utilisateur et ne lui
 * transmet que les résultats autorisés (titres, dates, statuts), jamais de données hors droits.
 */
class ClaudeAssistant
{
    private const URL = 'https://api.anthropic.com/v1/messages';
    private const TOURS_MAX = 5;

    public static function disponible(): bool
    {
        return (bool) config('services.anthropic.cle');
    }

    /** Clé et modèle : ceux de l'utilisateur (connexion personnelle) ou ceux du serveur. */
    public function __construct(private ?string $cle = null, private ?string $modele = null)
    {
        $this->cle ??= config('services.anthropic.cle');
        $this->modele ??= config('services.anthropic.modele');
    }

    /**
     * @param array $historique  derniers échanges [['role' => 'user'|'assistant', 'content' => '…'], …]
     * @return array{texte: string, appels: array<int, array{outil: string, parametres: array, resultat: array}>}
     */
    public function repondre(User $u, string $question, array $historique = []): array
    {
        $messages = [...$historique, ['role' => 'user', 'content' => $question]];
        $appels = [];
        $texte = '';

        for ($tour = 0; $tour < self::TOURS_MAX; $tour++) {
            $r = Http::timeout(60)->withHeaders([
                'x-api-key' => $this->cle,
                'anthropic-version' => '2023-06-01',
            ])->post(self::URL, [
                'model' => $this->modele,
                'max_tokens' => 1200,
                'system' => self::consignes($u),
                'tools' => Outils::definitions(),
                'messages' => $messages,
            ]);
            if ($r->failed()) {
                throw new \RuntimeException(Fournisseurs::erreur('Claude', $r->status(), $r->json('error.message')));
            }
            $contenu = $r->json('content') ?? [];
            $texte = trim(implode("\n", array_map(fn($b) => $b['text'] ?? '', array_filter($contenu, fn($b) => ($b['type'] ?? '') === 'text'))));
            if ($r->json('stop_reason') !== 'tool_use') break;

            // Exécution des outils demandés, avec les droits de l'utilisateur
            $retours = [];
            foreach (array_filter($contenu, fn($b) => ($b['type'] ?? '') === 'tool_use') as $b) {
                $params = is_array($b['input'] ?? null) ? $b['input'] : [];
                $resultat = Outils::executer((string) $b['name'], $params, $u);
                $appels[] = ['outil' => (string) $b['name'], 'parametres' => $params, 'resultat' => $resultat];
                $retours[] = ['type' => 'tool_result', 'tool_use_id' => $b['id'], 'content' => json_encode(self::compact($resultat), JSON_UNESCAPED_UNICODE)];
            }
            // Un appel d'outil sans paramètre arrive en « input: {} » ; relu par PHP, il deviendrait « [] », que Claude refuse
            $contenu = array_map(fn($b) => ($b['type'] ?? '') === 'tool_use' && empty($b['input']) ? ['input' => new \stdClass] + $b : $b, $contenu);
            $messages[] = ['role' => 'assistant', 'content' => $contenu];
            $messages[] = ['role' => 'user', 'content' => $retours];
        }

        return ['texte' => $texte ?: "Je n'ai pas trouvé de réponse à cette demande.", 'appels' => $appels];
    }

    /** Consignes communes à Claude et ChatGPT (identité, ton, règles). */
    public static function consignes(User $u): string
    {
        return "Tu es OKULA, l'agent d'intelligence artificielle d'OptimiZe, le logiciel de gestion de ".config('branding.name').'. '
            ."Si l'on te demande ton nom, réponds que tu es OKULA, l'assistant IA d'OptimiZe. "
            ."Tu parles comme une assistante de direction attentionnée : chaleureux, posé, concis, phrases complètes, et tu proposes la suite utile. "
            .((new Voix($u))->tutoie ? "Tu tutoies l'utilisateur. " : "Tu vouvoies l'utilisateur. ")
            ."Tu ne crées ni ne modifies rien toi-même : pour une tâche, une réunion, une note ou un mail, invite l'utilisateur à le demander directement (ex. « Crée une tâche… »), OKULA le proposera à confirmer. "
            ."Nous sommes le ".now()->translatedFormat('l j F Y').", il est ".now()->format('H\hi').'. '
            ."Tu parles à ".trim($u->prenoms.' '.$u->name).($u->poste ? ', '.$u->poste : '').'. '
            ."Réponds en français, brièvement et clairement. Pour toute donnée de l'entreprise, utilise les outils : n'invente jamais "
            ."de tâche, de date, de nom ni de montant. Les résultats des outils sont aussi affichés à l'utilisateur sous forme de liste "
            ."cliquable : ne recopie pas toute la liste, résume l'essentiel (nombre, urgences, prochaines échéances). "
            ."Si un outil répond « Accès non autorisé », dis-le simplement. Si la demande ne concerne pas les données d'OptimiZe, "
            ."réponds poliment en une phrase que tu ne peux aider que sur les données de l'entreprise.";
    }

    /** Version compacte d'un résultat pour Claude : sans liens, 20 éléments au plus. */
    public static function compact(array $r): array
    {
        return [
            'titre' => $r['titre'] ?? '', 'resume' => $r['resume'] ?? '', 'total' => $r['total'] ?? 0, 'refus' => $r['refus'] ?? false,
            'elements' => array_map(fn($e) => array_filter(['titre' => $e['titre'] ?? null, 'detail' => $e['sous_titre'] ?? null, 'info' => $e['meta'] ?? null, 'statut' => $e['badge'] ?? null]),
                array_slice($r['elements'] ?? [], 0, 20)),
        ];
    }
}
