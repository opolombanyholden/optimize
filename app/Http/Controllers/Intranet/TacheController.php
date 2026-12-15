<?php

namespace App\Http\Controllers\Intranet;

use App\Http\Controllers\Controller;
use App\Http\Requests\Intranet\TacheRequest;
use App\Models\Intranet\Groupe;
use App\Models\Intranet\PieceJointe;
use App\Models\Intranet\Priorite;
use App\Models\Intranet\Projet;
use App\Models\Intranet\Statut;
use App\Models\Intranet\Tache;
use App\Models\Intranet\TacheValideur;
use App\Models\User;
use App\Services\Mail\MailException;
use App\Services\Mail\MailVersTache;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class TacheController extends Controller
{
    use \App\Traits\Intranet\AppliqueScopesVisibilite;

    private const FOLDER = 'intranet/taches';

    public function index(Request $request)
    {
        // Compat rétro : ?mes_taches=1 est équivalent à ?scopes[]=mes
        if ($request->boolean('mes_taches') && !$request->filled('scopes')) {
            $request->merge(['scopes' => ['mes']]);
        }

        $query = Tache::with(['statut', 'priorite', 'projet', 'responsable', 'auteur'])
            ->withCount('activites')
            ->recherche($request->input('q'))
            ->when($request->filled('projet'),   fn($q) => $q->where('projet_id', $request->projet))
            ->when($request->filled('statut'),   fn($q) => $q->where('statut_id', $request->statut))
            ->when($request->filled('priorite'), fn($q) => $q->where('priorite_id', $request->priorite))
            ->when($request->boolean('en_retard'),    fn($q) => $q->enRetard())
            ->when($request->boolean('a_valider'),    fn($q) => $q->aValider(auth()->id()));

        // Filtre unifié de visibilité (Mes / Groupes / Publiques)
        $this->appliqueScopesVisibilite($query, $request, [
            'mes_columns'   => ['responsable_id', 'created_by'],
            'mes_relations' => ['assignes'],
            'mes_scope'     => 'confieesACommissionDe',
        ]);

        $taches = $query->filtresAvances('tache_intranet')->orderByDesc('created_at')->paginate(20)->withQueryString();

        $stats = [
            'total'      => Tache::count(),
            'mes_taches' => Tache::query()->assigneesA(auth()->id())->enCours()->count(),
            'en_retard'  => Tache::query()->enRetard()->count(),
            'a_valider'  => Tache::query()->aValider(auth()->id())->count(),
        ];

        return view('intranet.taches.index', [
            'taches'    => $taches,
            'stats'     => $stats,
            'projets'   => Projet::orderBy('nom')->get(['id', 'nom']),
            'statuts'   => Statut::orderBy('id')->get(),
            'priorites' => Priorite::orderBy('id')->get(),
        ]);
    }

    public function create(Request $request)
    {
        // Préremplissage possible (partage depuis le téléphone, raccourcis) : ?titre=&description=
        $prerempli = array_filter([
            'titre' => mb_substr(trim((string) $request->query('titre')), 0, 255),
            'description' => nl2br(e(mb_substr(trim((string) $request->query('description')), 0, 5000))),
        ], fn($v) => $v !== '');

        // Conversion d'un mail (bouton « Convertir en tâche » de la messagerie) : ?mail_compte=&mail_uid=&mail_dossier=
        $conversion = null;
        if ($request->filled('mail_compte')) {
            $m = $request->validate(MailVersTache::regles());
            $compte = MailVersTache::compte($request->user(), (int) $m['mail_compte']);
            try {
                $conversion = MailVersTache::ouvrir($compte, $m['mail_dossier'], (int) $m['mail_uid']);
            } catch (MailException $e) {
                return redirect()->route('intranet.mails.index', ['compte' => $compte->id, 'dossier' => $m['mail_dossier']])->with('error', $e->getMessage());
            }
            $prerempli = $conversion->valeurs($request->user());
        }

        return view('intranet.taches.create', $this->formData(new Tache(['avancement' => 0, 'statut_validation' => 'non_soumis'] + $prerempli))
            + ['conversion' => $conversion, 'mailCompteId' => $conversion ? $compte->id : null]);
    }

    public function store(TacheRequest $request)
    {
        // Tâche issue d'un mail : compte vérifié avant toute création
        $m = $request->filled('mail_compte') ? $request->validate(MailVersTache::regles()) : null;
        $compteMail = $m ? MailVersTache::compte($request->user(), (int) $m['mail_compte']) : null;

        $tache = DB::transaction(function () use ($request) {
            $data = $request->safe()->except([
                'assignes', 'valideurs_users', 'valideurs_groupes',
                'media_principal', 'pieces_jointes', 'justificatifs',
                'visibilite', 'likes_actifs', 'commentaires_actifs',
                'cibles_users', 'cibles_groupes',
            ]);
            $data['created_by'] = auth()->id();

            if ($request->hasFile('media_principal')) {
                $file = $request->file('media_principal');
                $data['media_principal']      = $file->store(self::FOLDER, 'public');
                $data['media_principal_type'] = str_starts_with($file->getMimeType(), 'image/') ? 'image' : 'document';
            }

            $tache = Tache::create($data);
            $tache->ajouterHistorique('cree');
            if ($tache->responsable_id && !in_array((string) $tache->responsable_id, array_map('strval', (array) $request->input('assignes', [])), true)) {
                $this->notifierAssignes($tache, [$tache->responsable_id], 'responsable');
            }

            // Assignés
            if ($request->filled('assignes')) {
                $this->notifierAssignes($tache, $tache->assignes()->sync($request->input('assignes'))['attached']);
            }

            // Valideurs
            $this->synchroniserValideurs($tache, $request);

            // PJ
            if ($request->hasFile('pieces_jointes')) {
                $tache->attacherFichiers($request->file('pieces_jointes'), self::FOLDER . '/' . $tache->id);
            }

            $this->synchroniserPublication($tache, $request);

            // Cascade vers phase et projet
            $tache->refresh();
            $tache->phase?->recalculerAvancement();
            $tache->projet?->recalculerAvancement();

            return $tache;
        });

        $redirection = redirect()->route('intranet.taches.show', $tache);
        if (!$m) return $redirection->with('success', 'Tâche créée.');

        // Hors transaction : une boîte mail injoignable n'empêche pas la création de la tâche
        try {
            $alertes = MailVersTache::ouvrir($compteMail, $m['mail_dossier'], (int) $m['mail_uid'])
                ->rattacher($tache, $request->user(), $m['mail_pieces'] ?? [], self::FOLDER.'/'.$tache->id);
        } catch (MailException $e) {
            $alertes = ["Le mail n'a pas pu être lié à la tâche ni ses pièces jointes copiées : ".$e->getMessage()];
        }
        if ($alertes) $redirection->with('error', implode(' ', $alertes));
        return $redirection->with('success', 'Tâche créée à partir du mail.');
    }

    public function show(Tache $tache)
    {
        $tache->load([
            'statut', 'priorite', 'projet', 'phase', 'objectif', 'responsable', 'auteur', 'evaluateur',
            'assignes', 'activites', 'checklist', 'commission.personnes', 'jalon.commission.personnes', 'phase.commission.personnes',
            'valideurs', 'historique.user',
            'publication.cibles', 'piecesJointes', 'commentaires.user',
        ]);

        $tache->increment('vues_count');

        return view('intranet.taches.show', compact('tache'));
    }

    public function edit(Tache $tache)
    {
        $tache->load(['publication.cibles', 'piecesJointes', 'assignes', 'valideurs']);
        return view('intranet.taches.edit', $this->formData($tache));
    }

    public function update(TacheRequest $request, Tache $tache)
    {
        DB::transaction(function () use ($request, $tache) {
            $data = $request->safe()->except([
                'assignes', 'valideurs_users', 'valideurs_groupes',
                'media_principal', 'pieces_jointes', 'justificatifs',
                'visibilite', 'likes_actifs', 'commentaires_actifs',
                'cibles_users', 'cibles_groupes',
            ]);

            if ($request->hasFile('media_principal')) {
                if ($tache->media_principal) Storage::disk('public')->delete($tache->media_principal);
                $file = $request->file('media_principal');
                $data['media_principal']      = $file->store(self::FOLDER, 'public');
                $data['media_principal_type'] = str_starts_with($file->getMimeType(), 'image/') ? 'image' : 'document';
            }

            $ancienResponsable = $tache->responsable_id;
            $tache->update($data);
            $tache->ajouterHistorique('modifie');
            if ($tache->responsable_id && (int) $tache->responsable_id !== (int) $ancienResponsable) $this->notifierAssignes($tache, [$tache->responsable_id], 'responsable');

            if ($request->has('assignes')) {
                $this->notifierAssignes($tache, $tache->assignes()->sync($request->input('assignes', []))['attached']);
            }

            $this->synchroniserValideurs($tache, $request);

            if ($request->hasFile('pieces_jointes')) {
                $tache->attacherFichiers($request->file('pieces_jointes'), self::FOLDER . '/' . $tache->id);
            }

            $this->synchroniserPublication($tache, $request);

            // Répercuter sur la phase + projet (cascade avancement & coûts)
            $tache->refresh();
            $tache->phase?->recalculerAvancement();
            $tache->projet?->recalculerAvancement();
        });

        return redirect()->route('intranet.taches.show', $tache)->with('success', 'Tâche mise à jour.');
    }

    public function destroy(Tache $tache)
    {
        $tache->delete();
        return redirect()->route('intranet.taches.index')->with('success', 'Tâche supprimée.');
    }

    public function destroyPieceJointe(Tache $tache, PieceJointe $piece)
    {
        abort_unless($piece->attachable_id === $tache->id && $piece->attachable_type === Tache::class, 404);
        $tache->detacherFichier($piece->id);
        return back()->with('success', 'Pièce jointe supprimée.');
    }

    /**
     * Retourne phases + jalons d'un projet en JSON (pour le select dynamique).
     */
    public function phasesJalonsProjet(Projet $projet)
    {
        return response()->json([
            'phases' => \App\Models\Intranet\ProjetPhase::where('projet_id', $projet->id)
                ->orderBy('ordre')
                ->get(['id', 'nom', 'code_wbs']),
            'jalons' => \App\Models\Intranet\Jalon::where('projet_id', $projet->id)
                ->orderBy('date_prevue')
                ->get(['id', 'titre']),
            'commissions' => $projet->commissions()->get(['id', 'nom']),
        ]);
    }

    /** « Démarrer la tâche » : statut En cours (la date de début réelle suit, voir Tache::suivreDatesEtTemps). */
    public function demarrer(Request $request, Tache $tache)
    {
        $u = $request->user();
        abort_unless($tache->estConfieeA($u), 403, 'Cette tâche ne vous est pas confiée.');
        if (!$tache->peutDemarrer()) return back()->with('error', 'Cette tâche est déjà démarrée, soumise ou terminée.');
        $reprise = $tache->statut?->libelle === 'En pause';
        $tache->update(['statut_id' => Statut::where('libelle', 'En cours')->firstOrFail()->id]);
        $tache->ajouterHistorique('commentaire', $reprise ? 'Tâche reprise' : 'Tâche démarrée');
        if ($tache->created_by && (int) $tache->created_by !== $u->id) {
            \App\Services\Notifier::envoyer([$tache->created_by], 'taches', [
                'titre' => ($reprise ? 'Tâche reprise : ' : 'Tâche démarrée : ').$tache->titre,
                'corps' => 'Par '.trim($u->prenoms.' '.$u->name).'.',
                'url' => route('intranet.taches.show', $tache),
                'tag' => 'tache-'.$tache->id,
            ]);
        }
        return back()->with('success', $reprise ? 'Tâche reprise.' : 'Tâche démarrée : le début réel est enregistré.');
    }

    // ─── SOUMISSION POUR VALIDATION ────────────────────
    public function soumettre(Request $request, Tache $tache)
    {
        // Soumet sa tâche : la personne qui la réalise (responsable, assignée), son auteur ou un gestionnaire des tâches
        $u = $request->user();
        abort_unless($tache->estConfieeA($u), 403, 'Cette tâche ne vous est pas confiée.');

        // Justificatifs lors de la soumission
        $request->validate(['justificatifs' => 'nullable|array|max:20', 'justificatifs.*' => \App\Support\Fichiers::regles('piece', 51200)]);
        if ($request->hasFile('justificatifs')) {
            $tache->attacherFichiers($request->file('justificatifs'), self::FOLDER . '/' . $tache->id . '/justificatifs');
            $tache->ajouterHistorique('piece_jointe_ajoutee', 'Pièces justificatives ajoutées lors de la soumission');
        }

        $action = $tache->statut_validation === 'rejete' || $tache->statut_validation === 'revisions' ? 'resoumis' : 'soumis';
        $tache->update([
            'statut_validation' => 'soumis',
            'soumis_le'         => now(),
            'motif_rejet'       => null,
        ]);
        $tache->ajouterHistorique($action, $request->input('commentaire'));

        // Valideurs prévenus : personnes désignées et membres des équipes désignées
        $valideurs = $tache->valideurs()->get();
        $ids = $valideurs->where('valideur_type', 'user')->pluck('valideur_id')
            ->merge(\Illuminate\Support\Facades\DB::table('intranet_groupe_user')->whereIn('groupe_id', $valideurs->where('valideur_type', 'groupe')->pluck('valideur_id'))->pluck('user_id'));
        \App\Services\Notifier::envoyer($ids, 'taches', [
            'titre' => 'Tâche à valider : '.$tache->titre,
            'corps' => $tache->titre.' — soumise par '.trim(auth()->user()->prenoms.' '.auth()->user()->name),
            'url' => route('intranet.taches.show', $tache),
            'tag' => 'tache-'.$tache->id,
        ]);

        return back()->with('success', 'Tâche soumise pour validation.');
    }

    /** Prévient les personnes nouvellement assignées (ou le nouveau responsable). */
    private function notifierAssignes(Tache $tache, array $nouveaux, string $role = 'assigne'): void
    {
        \App\Services\Notifier::envoyer($nouveaux, 'taches', [
            'titre' => ($role === 'responsable' ? 'Vous êtes responsable de la tâche : ' : 'Nouvelle tâche pour vous : ').$tache->titre,
            'corps' => trim(($tache->projet ? 'Projet '.$tache->projet->nom.'. ' : '')
                .($tache->date_fin ? 'Échéance le '.\Illuminate\Support\Carbon::parse($tache->date_fin)->format('d/m/Y').'.' : '')),
            'url' => route('intranet.taches.show', $tache),
            'tag' => 'tache-'.$tache->id,
        ]);
    }

    /** Résultat d'une validation : prévient les personnes en charge de la tâche et son auteur. */
    private function notifierResultat(Tache $tache, string $titre, ?string $texte = null): void
    {
        $ids = $tache->assignes()->pluck('users.id')->push($tache->responsable_id, $tache->created_by)
            ->merge($tache->commission?->personnes()->pluck('users.id') ?? []);
        \App\Services\Notifier::envoyer($ids, 'taches', [
            'titre' => $titre.' : '.$tache->titre,
            'corps' => (string) $texte,
            'url' => route('intranet.taches.show', $tache),
            'tag' => 'tache-'.$tache->id,
        ]);
    }

    // ─── ACTIONS DU VALIDEUR ───────────────────────────
    public function approuver(Request $request, Tache $tache)
    {
        abort_unless($tache->estValideur(), 403, 'Vous n\'êtes pas valideur de cette tâche.');
        abort_unless($tache->statut_validation === 'soumis', 422, 'Cette tâche n\'est pas en attente de validation.');
        $tache->approuverTache($request->input('commentaire'));
        $this->notifierResultat($tache, 'Tâche approuvée', $request->input('commentaire'));
        return back()->with('success', 'Tâche approuvée.');
    }

    public function rejeter(Request $request, Tache $tache)
    {
        abort_unless($tache->estValideur(), 403);
        abort_unless($tache->statut_validation === 'soumis', 422, 'Cette tâche n\'est pas en attente de validation.');
        $request->validate(['motif' => 'required|string']);
        $tache->rejeterTache($request->input('motif'));
        $this->notifierResultat($tache, 'Tâche rejetée', 'Motif : '.$request->input('motif'));
        return back()->with('success', 'Tâche rejetée.');
    }

    public function demanderRevisions(Request $request, Tache $tache)
    {
        abort_unless($tache->estValideur(), 403);
        abort_unless($tache->statut_validation === 'soumis', 422, 'Cette tâche n\'est pas en attente de validation.');
        $request->validate(['commentaire' => 'required|string']);
        $tache->demanderRevisionsTache($request->input('commentaire'));
        $this->notifierResultat($tache, 'Révisions demandées', $request->input('commentaire'));
        return back()->with('success', 'Révisions demandées.');
    }

    public function evaluer(Request $request, Tache $tache)
    {
        abort_unless($tache->estValideur(), 403);
        abort_unless($tache->statut_validation === 'approuve', 422, 'Seule une tâche approuvée peut être évaluée.');
        $request->validate([
            'note'         => 'required|integer|min:1|max:5',
            'appreciation' => 'nullable|string',
        ]);
        $tache->evaluerTache($request->input('note'), $request->input('appreciation'));
        return back()->with('success', 'Évaluation enregistrée.');
    }

    // ══════════════════════════════════════════════════════
    private function formData(Tache $tache): array
    {
        $tache->loadMissing(['publication.cibles', 'valideurs']);
        $ciblesUsers   = $tache->publication?->cibles->where('cible_type', 'user')->pluck('cible_id')->all() ?? [];
        $ciblesGroupes = $tache->publication?->cibles->where('cible_type', 'groupe')->pluck('cible_id')->all() ?? [];

        // Phases et jalons du projet sélectionné (si applicable)
        $phases = collect();
        $jalons = collect();
        if ($tache->projet_id) {
            $phases = \App\Models\Intranet\ProjetPhase::where('projet_id', $tache->projet_id)
                ->orderBy('ordre')->get(['id', 'nom', 'code_wbs']);
            $jalons = \App\Models\Intranet\Jalon::where('projet_id', $tache->projet_id)
                ->orderBy('date_prevue')->get(['id', 'titre', 'date_prevue']);
        }

        return [
            'tache'             => $tache,
            'projets'           => Projet::orderBy('nom')->get(['id', 'nom']),
            'statuts'           => Statut::orderBy('id')->get(),
            'priorites'         => Priorite::orderBy('id')->get(),
            'phases'            => $phases,
            'jalons'            => $jalons,
            'commissions'       => ($p = old('projet_id', $tache->projet_id)) ? \App\Models\Intranet\ProjetCommission::where('projet_id', (int) $p)->orderBy('nom')->get(['id', 'nom']) : collect(),
            'utilisateurs'      => User::actif()->orderBy('name')->get(['id', 'name', 'prenoms', 'email', 'email_interne']),
            'users'             => User::actif()->orderBy('name')->get(['id', 'name', 'prenoms', 'email', 'email_interne']),
            'groupes'           => Groupe::orderBy('nom')->get(['id', 'nom', 'couleur']),
            'ciblesUsers'       => $ciblesUsers,
            'ciblesGroupes'     => $ciblesGroupes,
            'assignesIds'       => $tache->exists ? $tache->assignes->pluck('id')->all() : [],
            'validateursUsersIds'   => $tache->exists ? $tache->validateursUsers->pluck('valideur_id')->all() : [],
            'validateursGroupesIds' => $tache->exists ? $tache->validateursGroupes->pluck('valideur_id')->all() : [],
        ];
    }

    private function synchroniserValideurs(Tache $tache, TacheRequest $request): void
    {
        $tache->valideurs()->delete();

        foreach ((array) $request->input('valideurs_users', []) as $userId) {
            TacheValideur::create([
                'tache_id'      => $tache->id,
                'valideur_type' => 'user',
                'valideur_id'   => (int) $userId,
            ]);
        }
        foreach ((array) $request->input('valideurs_groupes', []) as $groupeId) {
            TacheValideur::create([
                'tache_id'      => $tache->id,
                'valideur_type' => 'groupe',
                'valideur_id'   => (int) $groupeId,
            ]);
        }
    }

    private function synchroniserPublication(Tache $tache, TacheRequest $request): void
    {
        $cibles = [];
        foreach ((array) $request->input('cibles_users', []) as $userId) { $cibles[] = ['type' => 'user', 'id' => (int) $userId]; }
        foreach ((array) $request->input('cibles_groupes', []) as $groupeId) { $cibles[] = ['type' => 'groupe', 'id' => (int) $groupeId]; }
        $tache->publier($request->input('visibilite', 'prive'), $cibles, [
            'likes_actifs' => $request->boolean('likes_actifs'),
            'commentaires_actifs' => $request->boolean('commentaires_actifs'),
            'publie_le' => now(),
        ]);
    }
}
