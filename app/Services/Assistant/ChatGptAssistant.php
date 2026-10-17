<?php

namespace App\Services\Assistant;

use App\Models\User;
use Illuminate\Support\Facades\Http;

/**
 * Recours à ChatGPT (API OpenAI) avec la clé de l'utilisateur. Mêmes consignes et mêmes outils que
 * pour Claude : le serveur exécute les outils avec les droits de l'utilisateur et ne transmet que
 * les résultats autorisés, sans liens.
 */
class ChatGptAssistant
{
    private const URL = 'https://api.openai.com/v1/chat/completions';
    private const TOURS_MAX = 5;

    public function __construct(private string $cle, private string $modele) {}

    /** @return array{texte: string, appels: array<int, array{outil: string, parametres: array, resultat: array}>} */
    public function repondre(User $u, string $question, array $historique = []): array
    {
        $messages = [['role' => 'system', 'content' => ClaudeAssistant::consignes($u)], ...$historique, ['role' => 'user', 'content' => $question]];
        $outils = array_map(fn($o) => ['type' => 'function', 'function' => [
            'name' => $o['name'], 'description' => $o['description'], 'parameters' => $o['input_schema'],
        ]], Outils::definitions());
        $appels = [];
        $texte = '';

        for ($tour = 0; $tour < self::TOURS_MAX; $tour++) {
            $r = Http::timeout(60)->withToken($this->cle)->post(self::URL, [
                'model' => $this->modele,
                'messages' => $messages,
                'tools' => $outils,
                'tool_choice' => 'auto',
                'max_completion_tokens' => 1500,
            ]);
            if ($r->failed()) {
                throw new \RuntimeException(Fournisseurs::erreur('ChatGPT', $r->status(), $r->json('error.message')));
            }
            $msg = $r->json('choices.0.message') ?? [];
            $texte = trim((string) ($msg['content'] ?? ''));
            $demandes = $msg['tool_calls'] ?? [];
            if (!$demandes) break;

            // Exécution des outils demandés, avec les droits de l'utilisateur
            $messages[] = ['role' => 'assistant', 'content' => $msg['content'] ?? null, 'tool_calls' => $demandes];
            foreach ($demandes as $d) {
                $nom = (string) ($d['function']['name'] ?? '');
                $params = json_decode((string) ($d['function']['arguments'] ?? '{}'), true);
                $params = is_array($params) ? $params : [];
                $resultat = Outils::executer($nom, $params, $u);
                $appels[] = ['outil' => $nom, 'parametres' => $params, 'resultat' => $resultat];
                $messages[] = ['role' => 'tool', 'tool_call_id' => $d['id'], 'content' => json_encode(ClaudeAssistant::compact($resultat), JSON_UNESCAPED_UNICODE)];
            }
        }

        return ['texte' => $texte ?: "Je n'ai pas trouvé de réponse à cette demande.", 'appels' => $appels];
    }
}
