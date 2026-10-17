<?php

namespace App\Http\Controllers\Intranet;

use App\Http\Controllers\Controller;
use App\Models\Assistant\Conversation;
use App\Models\Assistant\Message;
use App\Services\Assistant\Apprentissage;
use App\Services\Assistant\ClaudeAssistant;
use App\Services\Assistant\Comprehension;
use App\Services\Assistant\Outils;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * OKULA, l'assistant IA d'OptimiZe : questions écrites ou dictées sur les données auxquelles l'utilisateur a accès.
 * Moteur local d'abord (instantané, rien n'est envoyé à l'extérieur) ; recours à Claude sur demande.
 */
class AssistantController extends Controller
{
    public const SUGGESTIONS = [
        "Quelles sont mes tâches à faire ?", "Mes tâches en retard", "Qui est absent aujourd'hui ?", "Mes réunions de la semaine",
        "Quels courriers dois-je traiter ?", "Mes mails à traiter", "Où en sont mes projets ?", "Factures impayées",
    ];

    public function index(Request $request)
    {
        $user = $request->user();
        $active = $request->filled('c') ? Conversation::where('user_id', $user->id)->find($request->integer('c')) : null;
        return view('intranet.assistant.index', [
            'active'        => $active,
            'messages'      => $active ? $active->messages->map(fn($m) => $this->vue($m))->values() : collect(),
            'claude'        => ClaudeAssistant::disponible(),
            'suggestions'   => self::SUGGESTIONS,
        ]);
    }

    public function envoyer(Request $request)
    {
        $user = $request->user();
        $data = $request->validate(['question' => 'required|string|max:1000', 'conversation_id' => 'nullable|integer']);
        $question = trim($data['question']);
        $conv = $this->conversation($request, $data['conversation_id'] ?? null, $question);
        $conv->messages()->create(['role' => 'utilisateur', 'contenu' => $question]);

        $compris = (new Comprehension)->comprendre($question);
        if ($compris) {
            $resultat = Outils::executer($compris['outil'], $compris['parametres'], $user);
            $reponse = $conv->messages()->create([
                'role' => 'assistant', 'contenu' => $this->phrase($resultat, $compris['reponse'] ?? null), 'moteur' => 'local',
                'outil' => $compris['outil'], 'parametres' => $compris['parametres'] + (isset($compris['expression_id']) ? ['_expression' => $compris['expression_id']] : []),
                'donnees' => [$resultat],
            ]);
        } else {
            $reponse = $conv->messages()->create([
                'role' => 'assistant', 'moteur' => 'aucun', 'parametres' => ['_question' => Comprehension::normaliser($question)],
                'contenu' => "Je n'ai pas compris cette demande avec le moteur local.".(ClaudeAssistant::disponible() ? ' Vous pouvez la poser à Claude, ou reformuler.' : ' Essayez de reformuler, par exemple :'),
            ]);
        }
        $conv->touch();
        return response()->json(['conversation' => ['id' => $conv->id, 'titre' => $conv->titre], 'message' => $this->vue($reponse)]);
    }

    /** Pose à Claude la question qui précède ce message (non comprise, ou réponse jugée insuffisante). */
    public function claude(Request $request, Message $message)
    {
        $user = $request->user();
        $conv = $message->conversation;
        abort_unless($conv && $conv->user_id === $user->id, 404);
        abort_unless(ClaudeAssistant::disponible(), 422, "Le recours à Claude n'est pas configuré sur ce serveur.");
        $cle = 'assistant-claude:'.$user->id;
        abort_if(RateLimiter::tooManyAttempts($cle, config('services.anthropic.max_par_heure', 30)), 429, 'Limite horaire de questions à Claude atteinte : réessayez plus tard.');
        RateLimiter::hit($cle, 3600);

        $questionMsg = $conv->messages()->where('role', 'utilisateur')->where('id', '<', $message->id)->orderByDesc('id')->first();
        abort_unless($questionMsg, 404);
        // Contexte : les 3 échanges précédents (texte seulement)
        $historique = $conv->messages()->where('id', '<', $questionMsg->id)->where(fn($w) => $w->whereNull('moteur')->orWhereIn('moteur', ['local', 'claude']))
            ->orderByDesc('id')->limit(6)->get()->reverse()
            ->map(fn($m) => ['role' => $m->role === 'utilisateur' ? 'user' : 'assistant', 'content' => Str::limit($m->contenu, 600)])->values()->all();
        while ($historique && $historique[0]['role'] !== 'user') array_shift($historique);

        try {
            $r = (new ClaudeAssistant)->repondre($user, $questionMsg->contenu, $historique);
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['message' => "Claude n'a pas pu répondre : ".Str::limit($e->getMessage(), 160)], 502);
        }

        $outils = collect($r['appels'])->unique(fn($a) => $a['outil'].json_encode($a['parametres']))->values();
        $reponse = $conv->messages()->create([
            'role' => 'assistant', 'contenu' => $r['texte'], 'moteur' => 'claude',
            'outil' => $outils->count() === 1 ? $outils[0]['outil'] : null,
            'parametres' => $outils->count() === 1 ? $outils[0]['parametres'] : null,
            'donnees' => $outils->map(fn($a) => $a['resultat'])->filter(fn($x) => empty($x['refus']))->values()->all(),
        ]);
        // Apprentissage : une question résolue par un seul outil devient une expression candidate
        if ($outils->count() === 1 && empty($outils[0]['resultat']['refus'])) {
            $e = Apprentissage::noter($questionMsg->contenu, $outils[0]['outil'], $outils[0]['parametres']);
            if ($e) $reponse->update(['parametres' => ($reponse->parametres ?? []) + ['_expression' => $e->id]]);
        }
        $conv->touch();
        return response()->json(['message' => $this->vue($reponse)]);
    }

    public function avis(Request $request, Message $message)
    {
        abort_unless($message->conversation && $message->conversation->user_id === $request->user()->id && $message->role === 'assistant', 404);
        $avis = (int) $request->validate(['avis' => 'required|in:1,-1'])['avis'];
        $avant = $message->avis;
        $message->update(['avis' => $avis]);
        if ($avis === -1 && $avant !== -1 && ($id = $message->parametres['_expression'] ?? null)) Apprentissage::avisNegatif((int) $id);
        return response()->json(['ok' => true]);
    }

    public function destroy(Request $request, Conversation $conversation)
    {
        abort_unless($conversation->user_id === $request->user()->id, 404);
        $conversation->delete();
        return response()->json(['ok' => true]);
    }

    // ── Outils ─────────────────────────────────────────────

    private function conversation(Request $request, ?int $id, string $question): Conversation
    {
        $c = $id ? Conversation::where('user_id', $request->user()->id)->find($id) : null;
        return $c ?? Conversation::create(['user_id' => $request->user()->id, 'titre' => Str::limit($question, 80)]);
    }

    /** Phrase de réponse du moteur local à partir d'un résultat. */
    private function phrase(array $r, ?string $formulation = null): string
    {
        if (!empty($r['refus'])) return $r['resume'];
        // Formulation définie par un administrateur (ex. « Coordonnées de paul ») suivie du résumé
        if ($formulation) return Str::ucfirst(rtrim($formulation, " :.")).' — '.Str::lcfirst($r['resume']);
        return ($r['total'] ?? 0) === 0 ? $r['titre'].' : '.Str::lcfirst($r['resume']) : $r['titre'].' — '.$r['resume'];
    }

    private function vue(Message $m): array
    {
        return [
            'id' => $m->id, 'role' => $m->role, 'contenu' => $m->contenu, 'moteur' => $m->moteur, 'outil' => $m->outil,
            'outil_libelle' => $m->outil ? Outils::libelle($m->outil) : null,
            'donnees' => $m->donnees ?? [], 'avis' => $m->avis,
            'heure' => $m->created_at->format('H:i'),
        ];
    }
}
