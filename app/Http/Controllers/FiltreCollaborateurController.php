<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Intranet\MailController;
use App\Models\Chat\Conversation;
use App\Models\Intranet\MailCompte;
use App\Models\User;
use App\Services\Mail\BoiteMail;
use App\Services\Mail\MailException;
use App\Support\FiltreCollaborateur;
use Illuminate\Http\Request;

/**
 * « Filtrer par collaborateur » (choix gardé en session) et supervision en lecture seule
 * de la messagerie et des mails d'un collaborateur (super-admin, chaque consultation journalisée).
 */
class FiltreCollaborateurController extends Controller
{
    private const PAR_PAGE = 30;

    /** Collaborateurs proposés (chargés à l'ouverture du sélecteur). */
    public function collaborateurs(Request $request)
    {
        $user = $request->user();
        abort_unless(FiltreCollaborateur::peutFiltrer($user), 403);
        return response()->json(FiltreCollaborateur::collaborateurs($user)
            ->reject(fn(User $u) => $u->id === $user->id)
            ->map(fn(User $u) => ['id' => $u->id, 'nom' => self::nom($u), 'poste' => $u->poste, 'email' => $u->email])
            ->values());
    }

    public function definir(Request $request)
    {
        $user = $request->user();
        abort_unless(FiltreCollaborateur::peutFiltrer($user), 403);
        $id = (int) $request->validate(['collaborateur' => 'required|integer'])['collaborateur'];
        abort_unless(FiltreCollaborateur::peutFiltrerSur($user, $id), 403, "Ce collaborateur n'appartient pas à vos entités.");

        $cible = User::query()->withoutGlobalScopes()->findOrFail($id);
        $request->session()->put(FiltreCollaborateur::SESSION, $cible->id);
        FiltreCollaborateur::journaliser($cible, 'Filtre par collaborateur activé');

        // Ouverture d'un module depuis la fiche du collaborateur : directement sa liste filtrée
        $vers = (string) $request->input('vers', '');
        if ($vers !== '' && in_array($vers, array_column(FiltreCollaborateur::MODULES_FICHE, 2), true)) {
            return redirect()->route($vers);
        }
        return back()->with('success', 'Les listes sont filtrées sur '.self::nom($cible).'.');
    }

    public function retirer(Request $request)
    {
        $request->session()->forget(FiltreCollaborateur::SESSION);
        return back()->with('success', 'Filtre par collaborateur retiré.');
    }

    // ═══ Supervision (super-admin) ═══════════════════════════

    public function messagerie(Request $request, int $collaborateur)
    {
        $cible = $this->cible($collaborateur);

        $conversations = Conversation::pour($cible)->whereNotNull('last_message_at')
            ->with(['userUn:id,name,prenoms,poste', 'userDeux:id,name,prenoms,poste', 'dernierMessage'])
            ->orderByDesc('last_message_at')->get()
            ->each(fn(Conversation $c) => $c->interlocuteur = $c->autre($cible));

        $active = $conversations->firstWhere('id', (int) $request->query('conversation'));
        $messages = $active ? $active->messages()->latest('id')->take(200)->get()->reverse()->values() : collect();

        FiltreCollaborateur::journaliser($cible, $active ? 'Consultation d\'une conversation' : 'Consultation de la messagerie',
            $active ? ['conversation_id' => $active->id, 'interlocuteur_id' => $active->interlocuteur?->id] : []);

        return view('supervision.messagerie', compact('cible', 'conversations', 'active', 'messages'));
    }

    public function mails(Request $request, int $collaborateur)
    {
        $cible = $this->cible($collaborateur);
        $comptes = $cible->comptesMail()->get();
        $compte = $comptes->firstWhere('id', (int) $request->query('compte')) ?? $comptes->first();
        $dossier = (string) $request->query('dossier', 'INBOX');
        $page = max(1, (int) $request->query('page', 1));
        $q = trim((string) $request->query('q', ''));

        $dossiers = [];
        $liste = ['total' => 0, 'messages' => []];
        $erreur = null;
        if ($compte) {
            try {
                $boite = app(BoiteMail::class, ['compte' => $compte]);
                $dossiers = $boite->dossiers();
                $liste = $boite->lister($dossier, $page, self::PAR_PAGE, $q ?: null);
            } catch (MailException $e) {
                $erreur = $e->getMessage();
            }
            FiltreCollaborateur::journaliser($cible, 'Consultation de la boîte mail', ['compte' => $compte->email, 'dossier' => $dossier]);
        }
        $pages = (int) max(1, ceil($liste['total'] / self::PAR_PAGE));

        return view('supervision.mails', compact('cible', 'comptes', 'compte', 'dossier', 'dossiers', 'liste', 'page', 'pages', 'q', 'erreur'));
    }

    public function mail(Request $request, int $collaborateur, int $compte, int $uid)
    {
        $cible = $this->cible($collaborateur);
        $compte = $this->compte($cible, $compte);
        $dossier = (string) $request->query('dossier', 'INBOX');

        try {
            $mail = app(BoiteMail::class, ['compte' => $compte])->lire($dossier, $uid, false);
        } catch (MailException $e) {
            return redirect()->route('supervision.mails', [$cible->id, 'compte' => $compte->id, 'dossier' => $dossier])->with('error', $e->getMessage());
        }
        FiltreCollaborateur::journaliser($cible, 'Lecture d\'un mail', ['compte' => $compte->email, 'dossier' => $dossier, 'sujet' => $mail['sujet']]);
        [$nbImages] = MailController::bilanImages($mail['html'] ?? null);

        return view('supervision.mail', compact('cible', 'compte', 'dossier', 'mail', 'nbImages'));
    }

    public function mailCorps(Request $request, int $collaborateur, int $compte, int $uid)
    {
        $cible = $this->cible($collaborateur);
        $compte = $this->compte($cible, $compte);
        try {
            $mail = app(BoiteMail::class, ['compte' => $compte])->lire((string) $request->query('dossier', 'INBOX'), $uid, false);
        } catch (MailException $e) {
            abort(404, $e->getMessage());
        }
        $html = $mail['html'] ?? '<pre style="white-space:pre-wrap;font-family:inherit;">'.e($mail['texte'] ?? '').'</pre>';
        return MailController::documentIsole($html, $request->boolean('images'));
    }

    // ═══ Helpers ═════════════════════════════════════════════

    private function cible(int $id): User
    {
        $cible = User::query()->withoutGlobalScopes()->findOrFail($id);
        abort_if($cible->id === auth()->id(), 404);
        return $cible;
    }

    private function compte(User $cible, int $id): MailCompte
    {
        $compte = MailCompte::findOrFail($id);
        abort_unless((int) $compte->user_id === $cible->id, 404);
        return $compte;
    }

    public static function nom(User $u): string
    {
        return trim(($u->prenoms ?? '').' '.$u->name);
    }
}
