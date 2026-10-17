<?php

namespace App\Http\Controllers\Intranet;

use App\Http\Controllers\Controller;
use App\Models\Assistant\Conversation;
use App\Models\Assistant\Message;
use App\Services\Assistant\Actions;
use App\Services\Assistant\Apprentissage;
use App\Services\Assistant\Dialogue;
use App\Services\Assistant\Redaction;
use App\Services\Assistant\Voix;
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
    /** Suggestions d'accueil ; « … » = modèle à compléter (placé dans le champ au lieu d'être envoyé). */
    public const SUGGESTIONS = [
        "Fais-moi le point de la journée", "Mes tâches en retard", "Qui est absent aujourd'hui ?", "Mes réunions de la semaine",
        "Crée une tâche : …", "Planifie une réunion avec … jeudi à 10 h", "Note que …", "Que sais-tu faire ?",
    ];

    public function index(Request $request)
    {
        $user = $request->user();
        $active = $request->filled('c') ? Conversation::where('user_id', $user->id)->find($request->integer('c')) : null;
        $voix = new Voix($user);
        return view('intranet.assistant.index', [
            'active'        => $active,
            'messages'      => $active ? $active->messages->map(fn($m) => $this->vue($m))->values() : collect(),
            'claude'        => ClaudeAssistant::disponible(),
            'suggestions'   => self::SUGGESTIONS,
            'tutoie'        => $voix->tutoie,
            'accueil'       => $active ? null : (new Dialogue($user, $voix))->accueil(),
        ]);
    }

    /**
     * Un message de l'utilisateur. Dans l'ordre : action en attente (« oui », « non », jour manquant),
     * échanges courants et point de la journée, actions, relance de la question précédente,
     * moteur local, puis proposition de recours à Claude.
     */
    public function envoyer(Request $request)
    {
        $user = $request->user();
        $data = $request->validate(['question' => 'required|string|max:1000', 'conversation_id' => 'nullable|integer']);
        $question = trim($data['question']);
        $conv = $this->conversation($request, $data['conversation_id'] ?? null, $question);
        $conv->messages()->create(['role' => 'utilisateur', 'contenu' => $question]);

        $voix = new Voix($user);
        $actions = new Actions($user, $voix);
        $n = Comprehension::normaliser($question);
        $reponse = null;

        // 1. Action en attente de confirmation
        $attente = $this->actionEnAttente($conv);
        if ($attente) {
            if ($this->reponseCourte($n, 'oui')) {
                $reponse = $this->traiterAction($attente, 'confirmer', $voix);
            } elseif ($this->reponseCourte($n, 'non')) {
                $reponse = $this->traiterAction($attente, 'annuler', $voix);
            } elseif ($complete = $actions->completer($attente->parametres['_action'], $question)) {
                $attente->update(['parametres' => array_merge($attente->parametres, ['_action' => array_merge($complete, ['statut' => 'remplacee'])])]);
                $reponse = $this->proposer($conv, $complete, $voix);
            }
        }

        // 2. Échanges courants (salutations, aide, point de la journée…)
        if (!$reponse && ($d = (new Dialogue($user, $voix))->courant($question))) {
            $reponse = $conv->messages()->create(['role' => 'assistant', 'contenu' => $d['texte'], 'moteur' => 'local', 'outil' => 'dialogue',
                'parametres' => ['_intention' => $d['intention']], 'donnees' => $d['donnees'] ?? []]);
        }

        // 3. Actions (tâche, réunion, note, mail) : proposition à confirmer
        if (!$reponse && ($a = $actions->detecter($question))) {
            $reponse = $a['type'] === 'aide'
                ? $conv->messages()->create(['role' => 'assistant', 'contenu' => $a['texte'], 'moteur' => 'local', 'outil' => 'dialogue'])
                : $this->proposer($conv, $a, $voix);
        }

        // 4. Relance de la question précédente, puis 5. moteur local
        if (!$reponse) {
            $compris = (new Dialogue($user, $voix))->relance($question, $conv) ?? (new Comprehension)->comprendre($question);
            if ($compris) {
                $resultat = Outils::executer($compris['outil'], $compris['parametres'], $user);
                $texte = !empty($compris['reponse'])
                    ? $this->phrase($resultat, $compris['reponse'])
                    : (new Redaction($voix))->reponse($compris['outil'], $resultat, $compris['parametres']);
                $reponse = $conv->messages()->create([
                    'role' => 'assistant', 'contenu' => $texte, 'moteur' => 'local',
                    'outil' => $compris['outil'], 'parametres' => $compris['parametres'] + (isset($compris['expression_id']) ? ['_expression' => $compris['expression_id']] : []),
                    'donnees' => [$resultat],
                ]);
                $conv->memoriser(['outil' => $compris['outil'], 'parametres' => array_diff_key($compris['parametres'], ['_expression' => 1])]);
            }
        }

        // 6. Pas compris
        if (!$reponse) {
            $reponse = $conv->messages()->create([
                'role' => 'assistant', 'moteur' => 'aucun', 'parametres' => ['_question' => $n],
                'contenu' => $voix->une(["Je n'ai pas bien saisi, ", 'Je ne suis pas sûr de comprendre, '])
                    .(ClaudeAssistant::disponible()
                        ? $voix->t('voulez-vous que je pose la question à Claude, ou pouvez-vous reformuler ?', 'tu veux que je pose la question à Claude, ou tu peux reformuler ?')
                        : $voix->t('pouvez-vous reformuler ? Par exemple :', 'tu peux reformuler ? Par exemple :')),
            ]);
        }
        $conv->touch();
        return response()->json(['conversation' => ['id' => $conv->id, 'titre' => $conv->titre], 'message' => $this->vue($reponse),
            // Carte d'action traitée par une réponse écrite (« oui », « non », « plutôt à 11 h ») : nouvel état à afficher
            'action_precedente' => isset($attente) && $attente ? $this->vue($attente->fresh()) : null]);
    }

    /** Confirmation ou annulation d'une action proposée (boutons de la carte). */
    public function action(Request $request, Message $message)
    {
        abort_unless($message->conversation && $message->conversation->user_id === $request->user()->id, 404);
        $decision = $request->validate(['decision' => 'required|in:confirmer,annuler'])['decision'];
        abort_unless(($message->parametres['_action']['statut'] ?? null) === 'en_attente', 422, 'Cette action a déjà été traitée.');
        $reponse = $this->traiterAction($message, $decision, new Voix($request->user()));
        $message->conversation->touch();
        return response()->json(['message' => $this->vue($reponse), 'action' => $this->vue($message->fresh())]);
    }

    /** Vouvoiement ou tutoiement, au choix de chacun. */
    public function preferences(Request $request)
    {
        $tutoie = $request->validate(['tutoiement' => 'required|boolean'])['tutoiement'];
        Voix::definirTutoiement($request->user(), (bool) $tutoie);
        $v = new Voix($request->user()->fresh());
        return response()->json(['ok' => true, 'tutoie' => $v->tutoie,
            'message' => $v->t('Entendu, '.$v->prenom.', je vous vouvoie.', 'Super, '.$v->prenom.' ! On se tutoie.')]);
    }

    /** Pose à Claude la question qui précède ce message (non comprise, ou réponse jugée insuffisante). */
    public function claude(Request $request, Message $message)
    {
        $user = $request->user();
        $conv = $message->conversation;
        abort_unless($conv && $conv->user_id === $user->id, 404);
        abort_unless(ClaudeAssistant::disponible(), 422, "Le recours à Claude n'est pas configuré sur ce serveur.");
        $cle = 'assistant-claude:'.$user->id;
        // Compteurs propres à Claude (le throttle générique est partagé avec les autres routes de l'utilisateur)
        abort_if(RateLimiter::tooManyAttempts($cle.':minute', 10), 429, 'Trop de questions à Claude en une minute : patientez un instant.');
        abort_if(RateLimiter::tooManyAttempts($cle, config('services.anthropic.max_par_heure', 30)), 429, 'Limite horaire de questions à Claude atteinte : réessayez plus tard.');
        RateLimiter::hit($cle.':minute', 60);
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

    /** « ok vas-y », « oui c'est parfait », « non merci, laisse tomber » : réponse brève d'acceptation ou de refus. */
    private function reponseCourte(string $n, string $sens): bool
    {
        $mots = array_filter(explode(' ', $n));
        if (!$mots || count($mots) > 7) return false;
        $neutres = ['je', 'tu', 'c', 'est', 'ca', 'le', 'la', 'les', 'y', 'a', 'moi', 'merci', 'okula', 'stp', 'svp', 'bien', 'tout', 'fait', 'donc', 'alors', 'finalement', 'plutot', 'pour', 'l', 'ce', 'n', 'pas', 'en', 'fin'];
        $forts = $sens === 'oui'
            ? ['oui', 'ok', 'okay', 'daccord', 'accord', 'd', 'vas', 'allez', 'go', 'bon', 'parfait', 'confirme', 'confirmer', 'valide', 'valider', 'exact', 'absolument', 'yes', 'ouais', 'sur', 'super', 'top', 'nickel', 'fais', 'cree', 'creer', 'planifie', 'envoie', 'enregistre', 'prepare', 'volontiers', 'evidemment', 'carrement']
            : ['non', 'annule', 'annuler', 'laisse', 'tomber', 'oublie', 'stop', 'abandonne', 'abandonner', 'maintenant', 'plus', 'tard', 'peine', 'nan', 'surtout'];
        $aUnFort = false;
        foreach ($mots as $m) {
            if (in_array($m, $forts, true)) { $aUnFort = $aUnFort || !in_array($m, ['d', 'sur', 'plus', 'maintenant', 'peine', 'tard'], true); continue; }
            if (!in_array($m, $neutres, true)) return false;
        }
        // « pas maintenant » / « ce n'est pas la peine » = refus ; « pas » seul ne suffit pas à confirmer
        if ($sens === 'oui' && in_array('pas', $mots, true)) return false;
        if ($sens === 'non' && !$aUnFort && (in_array('pas', $mots, true) && array_intersect($mots, ['maintenant', 'peine', 'tard']))) return true;
        return $aUnFort;
    }

    /** Propose une action : récapitulatif à confirmer (ou question si une information manque). */
    private function proposer(Conversation $conv, array $a, Voix $v): Message
    {
        $texte = !empty($a['manque'])
            ? $a['question']
            : $v->une([$v->t('Voici ce que je vous propose.', 'Voici ce que je te propose.'), 'Très bien, voici le récapitulatif.', 'Voici ce que je vais faire.'])
              .' '.$v->une(['Je confirme ?', $v->t('Je valide pour vous ?', 'Je valide ?'), 'C\'est bon pour '.$v->t('vous', 'toi').' ?']);
        $m = $conv->messages()->create(['role' => 'assistant', 'contenu' => $texte, 'moteur' => 'local', 'outil' => 'action',
            'parametres' => ['_action' => $a + ['statut' => 'en_attente']]]);
        $conv->memoriser(['action' => $m->id]);
        return $m;
    }

    private function actionEnAttente(Conversation $conv): ?Message
    {
        $id = $conv->memoire('action');
        $m = $id ? $conv->messages()->whereKey($id)->first() : null;
        return $m && ($m->parametres['_action']['statut'] ?? null) === 'en_attente' ? $m : null;
    }

    private function traiterAction(Message $m, string $decision, Voix $v): Message
    {
        $conv = $m->conversation;
        $action = $m->parametres['_action'];
        $actions = new Actions($conv->user ?? request()->user(), $v);
        if ($decision === 'annuler' || !empty($action['manque'])) {
            $m->update(['parametres' => array_merge($m->parametres, ['_action' => array_merge($action, ['statut' => 'annulee'])])]);
            $conv->memoriser(['action' => null]);
            return $conv->messages()->create(['role' => 'assistant', 'moteur' => 'local', 'outil' => 'dialogue',
                'contenu' => $v->une(['Très bien, j\'annule.', 'D\'accord, je laisse tomber.', 'C\'est annulé.']).' '.$v->t('Autre chose ?', 'Autre chose ?')]);
        }
        try {
            $r = $actions->executer($action);
            $statut = 'faite';
        } catch (\Illuminate\Auth\Access\AuthorizationException|\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $r = ['texte' => $v->t('Je suis désolé, vous n\'avez pas le droit de faire cela.', 'Désolé, tu n\'as pas le droit de faire cela.')];
            $statut = 'refusee';
        } catch (\Throwable $e) {
            report($e);
            $r = ['texte' => 'Je n\'ai pas pu terminer : '.Str::limit($e->getMessage(), 140)];
            $statut = 'echec';
        }
        $m->update(['parametres' => array_merge($m->parametres, ['_action' => array_merge($action, ['statut' => $statut])])]);
        $conv->memoriser(['action' => null]);
        return $conv->messages()->create(['role' => 'assistant', 'moteur' => 'local', 'outil' => 'dialogue', 'contenu' => $r['texte'],
            'parametres' => array_filter(['_lien' => isset($r['url']) ? ['url' => $r['url'], 'libelle' => $r['libelle'] ?? 'Ouvrir'] : null])]);
    }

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
            'action' => isset($m->parametres['_action']) ? collect($m->parametres['_action'])->only(['type', 'recap', 'note', 'statut', 'manque'])->all() : null,
            'lien' => $m->parametres['_lien'] ?? null,
            'heure' => $m->created_at->format('H:i'),
        ];
    }
}
