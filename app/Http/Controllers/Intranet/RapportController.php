<?php

namespace App\Http\Controllers\Intranet;

use App\Http\Controllers\Controller;
use App\Http\Requests\Intranet\RapportRequest;
use App\Models\Intranet\Activite;
use App\Models\Intranet\Evenement;
use App\Models\Intranet\Groupe;
use App\Models\Intranet\PieceJointe;
use App\Models\Intranet\Projet;
use App\Models\Intranet\ProjetPhase;
use App\Models\Intranet\Rapport;
use App\Models\Intranet\Tache;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class RapportController extends Controller
{
    private const FOLDER = 'intranet/rapports';

    public function index(Request $request)
    {
        $rapports = Rapport::with(['auteur', 'evenement', 'projet'])
            ->recherche($request->input('q'))
            ->when($request->filled('type'),   fn($q) => $q->where('type', $request->type))
            ->when($request->filled('statut'), fn($q) => $q->where('statut', $request->statut))
            ->when($request->boolean('mes_rapports'), fn($q) => $q->where('created_by', auth()->id()))
            ->filtresAvances('rapport')
            ->orderByDesc('date_document')
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'total'        => Rapport::count(),
            'brouillons'   => Rapport::where('statut', 'brouillon')->count(),
            'publies'      => Rapport::where('statut', 'publie')->count(),
            'a_valider'    => Rapport::where('valideur_id', auth()->id())->where('statut_validation', 'en_attente')->count(),
        ];

        return view('intranet.rapports.index', compact('rapports', 'stats'));
    }

    /**
     * Nouveau document. Depuis une réunion (?evenement=) ou une mission (?mission=) : type, titre, liens,
     * participants et modèle de rédaction pré-remplis (App\Services\ModelesRapport).
     */
    public function create(Request $request)
    {
        $evenement = $request->filled('evenement') ? Evenement::find($request->integer('evenement')) : null;
        $mission = $request->filled('mission') ? \App\Models\Mission::with('employee')->find($request->integer('mission')) : null;
        // Seulement une réunion / une mission que l'utilisateur a le droit de voir (rien n'est repris sinon)
        abort_if($evenement && !self::peutVoirEvenement($request->user(), $evenement), 403, "Vous n'avez pas accès à cette réunion.");
        abort_if($mission && !$request->user()->can('read:mission', $mission), 403, "Vous n'avez pas accès à cette mission.");
        $type = array_key_exists((string) $request->query('type'), Rapport::TYPES) ? (string) $request->query('type') : ($mission ? 'mission' : 'cr');

        $rapport = new Rapport([
            'type' => $type, 'statut' => 'brouillon',
            'date_document' => ($evenement?->date_debut ?? $mission?->fin ?? now())->toDateString(),
            'evenement_id' => $evenement?->id, 'mission_id' => $mission?->id,
            'titre' => \App\Services\ModelesRapport::titre($type, $evenement, $mission),
            'contenu' => \App\Services\ModelesRapport::contenu($type, $evenement, $mission) ?: null,
            'participants' => $evenement ? $evenement->participants()->wherePivotIn('statut', ['confirme', 'invite', 'peut_etre'])->pluck('users.id')->all() : [],
        ]);
        return view('intranet.rapports.create', $this->formData($rapport));
    }

    private static function peutVoirEvenement(User $u, Evenement $e): bool
    {
        return $u->can('read:evenement', $e) && \App\Support\Visibilite::peutVoir($u, $e);
    }

    /** Liens vers une réunion ou une mission : seulement si l'utilisateur y a accès. */
    private function verifierLiens(RapportRequest $request): void
    {
        $u = $request->user();
        if ($request->filled('evenement_id') && ($e = Evenement::find($request->integer('evenement_id'))) && !self::peutVoirEvenement($u, $e)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['evenement_id' => "Vous n'avez pas accès à cette réunion."]);
        }
        if ($request->filled('mission_id') && ($m = \App\Models\Mission::find($request->integer('mission_id'))) && !$u->can('read:mission', $m)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['mission_id' => "Vous n'avez pas accès à cette mission."]);
        }
    }

    /** Actions à mener du formulaire : lignes vides retirées, tâche déjà créée conservée. */
    private function actions(Request $request, ?Rapport $existant = null): array
    {
        $avant = collect($existant?->actions ?? [])->pluck('tache_id')->filter()->map(fn($v) => (int) $v)->all();
        return collect($request->input('actions', []))
            ->filter(fn($a) => trim((string) ($a['libelle'] ?? '')) !== '')
            ->map(fn($a) => [
                'libelle'        => trim((string) $a['libelle']),
                'responsable_id' => !empty($a['responsable_id']) ? (int) $a['responsable_id'] : null,
                'echeance'       => $a['echeance'] ?? null ?: null,
                // seule une tâche déjà rattachée à ce rapport peut être conservée
                'tache_id'       => !empty($a['tache_id']) && in_array((int) $a['tache_id'], $avant, true) ? (int) $a['tache_id'] : null,
            ])->values()->all();
    }

    /** Crée la tâche d'une action à mener (ou de toutes : $index = null). */
    public function creerTaches(Request $request, Rapport $rapport, ?int $index = null)
    {
        $actions = $rapport->actions ?? [];
        $statut = \App\Models\Intranet\Statut::orderBy('id')->value('id');
        $priorite = \App\Models\Intranet\Priorite::where('libelle', 'ilike', 'normal%')->value('id') ?? \App\Models\Intranet\Priorite::orderBy('id')->value('id');
        // Rapport lié à un projet : chaque tâche créée doit recevoir sa pondération
        $ponderations = [];
        if ($rapport->projet_id) {
            foreach ($actions as $i => $a) {
                if (($index !== null && $i !== $index) || !empty($a['tache_id']) || trim((string) ($a['libelle'] ?? '')) === '') continue;
                $p = str_replace(',', '.', (string) $request->input("ponderations.$i"));
                if (!is_numeric($p) || $p <= 0 || $p > 100) return back()->withInput()->with('error', 'Action « '.mb_substr($a['libelle'], 0, 80).' » : indiquez sa pondération dans le projet (supérieure à 0, 100 % au plus).');
                $ponderations[$i] = $p;
            }
        }
        $creees = 0;
        DB::transaction(function () use (&$actions, $index, $rapport, $statut, $priorite, $ponderations, &$creees) {
            foreach ($actions as $i => &$a) {
                if (($index !== null && $i !== $index) || !empty($a['tache_id']) || trim((string) ($a['libelle'] ?? '')) === '') continue;
                $tache = Tache::create([
                    'titre' => mb_substr($a['libelle'], 0, 255),
                    'description' => '<p>Action issue du document « '.e($rapport->titre).' » ('.e($rapport->reference).').</p>',
                    'responsable_id' => $a['responsable_id'] ?? null,
                    'date_fin' => $a['echeance'] ?? null,
                    'projet_id' => $rapport->projet_id,
                    'ponderation' => $ponderations[$i] ?? null,
                    'statut_id' => $statut, 'priorite_id' => $priorite,
                    'created_by' => auth()->id(),
                ]);
                if (!empty($a['responsable_id'])) {
                    $tache->assignes()->syncWithoutDetaching([$a['responsable_id']]);
                    \App\Services\Notifier::envoyer([$a['responsable_id']], 'taches', [
                        'titre' => 'Nouvelle tâche pour vous : '.$tache->titre,
                        'corps' => 'Action décidée dans « '.$rapport->titre.' »'.($tache->date_fin ? ', à faire avant le '.\Illuminate\Support\Carbon::parse($tache->date_fin)->format('d/m/Y') : '').'.',
                        'url' => route('intranet.taches.show', $tache), 'tag' => 'tache-'.$tache->id,
                    ]);
                }
                $a['tache_id'] = $tache->id;
                $creees++;
            }
            unset($a);
            $rapport->forceFill(['actions' => $actions])->save();
        });
        return back()->with($creees ? 'success' : 'error', $creees ? "{$creees} tâche(s) créée(s) et confiée(s) aux responsables." : 'Aucune action à transformer en tâche.');
    }

    private function formData(Rapport $rapport, array $extra = []): array
    {
        $rapport->loadMissing('publication.cibles');
        $ciblesUsers   = $rapport->publication?->cibles->where('cible_type', 'user')->pluck('cible_id')->all() ?? [];
        $ciblesGroupes = $rapport->publication?->cibles->where('cible_type', 'groupe')->pluck('cible_id')->all() ?? [];

        return array_merge([
            'rapport'      => $rapport,
            'evenements'   => Evenement::query()->tap(fn($q) => \App\Support\FiltreCollaborateur::estSuperviseur(auth()->user()) ? null : \App\Support\Visibilite::restreindre($q, auth()->user()))
                ->orderByDesc('date_debut')->limit(50)->get(['id', 'titre', 'date_debut'])
                ->when($rapport->evenement_id, fn($c) => $c->contains('id', $rapport->evenement_id) ? $c : $c->prepend(Evenement::find($rapport->evenement_id, ['id', 'titre', 'date_debut']))->filter()),
            // Missions proposées : toutes avec le droit de lecture RH, sinon seulement les siennes
            'missions'     => \App\Models\Mission::with('employee:id,noms,prenoms')
                ->when(!\App\Support\Proprietaire::possede(auth()->user(), 'read:mission') && !auth()->user()->hasRole('super-admin'),
                    fn($q) => $q->whereIn('employee_id', \App\Models\Employee::where('user_id', auth()->id())->select('id')))
                ->orderByDesc('debut')->limit(100)->get(['id', 'label', 'debut', 'employee_id'])
                ->when($rapport->mission_id, fn($c) => $c->contains('id', $rapport->mission_id) ? $c : $c->prepend(\App\Models\Mission::with('employee:id,noms,prenoms')->find($rapport->mission_id))->filter()),
            'projets'      => Projet::orderBy('nom')->get(['id', 'nom']),
            'phases'       => ProjetPhase::orderBy('nom')->get(['id', 'nom', 'projet_id']),
            'taches'       => Tache::orderBy('titre')->get(['id', 'titre', 'projet_id']),
            'activites'    => Activite::orderBy('titre')->get(['id', 'titre']),
            'utilisateurs' => User::actif()->orderBy('name')->get(['id', 'name', 'prenoms', 'email', 'email_interne']),
            'users'        => User::actif()->orderBy('name')->get(['id', 'name', 'prenoms', 'email', 'email_interne']),
            'groupes'      => Groupe::orderBy('nom')->get(['id', 'nom', 'couleur']),
            'ciblesUsers'  => $ciblesUsers,
            'ciblesGroupes'=> $ciblesGroupes,
        ], $extra);
    }

    public function store(RapportRequest $request)
    {
        $this->verifierLiens($request);
        $rapport = DB::transaction(function () use ($request) {
            $data = $request->safe()->except([
                'media_principal', 'pieces_jointes', 'tags', 'participants',
                'visibilite', 'likes_actifs', 'commentaires_actifs',
                'cibles_users', 'cibles_groupes',
            ]);
            $data['tags']         = $request->tagsArray();
            $data['participants'] = $request->input('participants', []);
            $data['created_by']   = auth()->id();
            $data['actions']      = $this->actions($request);

            if ($request->hasFile('media_principal')) {
                $file = $request->file('media_principal');
                $data['media_principal']      = $file->store(self::FOLDER, 'public');
                $data['media_principal_type'] = $this->categorieMedia($file->getMimeType());
            }

            $rapport = Rapport::create($data);

            if ($request->hasFile('pieces_jointes')) {
                $rapport->attacherFichiers($request->file('pieces_jointes'), self::FOLDER . '/' . $rapport->id);
            }

            $this->synchroniserPublication($rapport, $request);
            return $rapport;
        });

        return redirect()->route('intranet.rapports.show', $rapport)
            ->with('success', 'Rapport créé.');
    }

    public function show(Rapport $rapport)
    {
        $rapport->load(['auteur', 'evenement', 'mission.employee', 'projet', 'phase', 'tache', 'activite', 'valideur', 'publication.cibles', 'piecesJointes', 'commentaires.user']);
        if (auth()->check()) { $rapport->enregistrerVue(); $rapport->increment('vues_count'); }

        // Charger les participants (users)
        $participantsUsers = collect();
        if (!empty($rapport->participants)) {
            $participantsUsers = User::whereIn('id', $rapport->participants)->get();
        }

        return view('intranet.rapports.show', compact('rapport', 'participantsUsers'));
    }

    public function edit(Rapport $rapport)
    {
        $rapport->load(['publication.cibles', 'piecesJointes']);
        return view('intranet.rapports.edit', $this->formData($rapport));
    }

    public function update(RapportRequest $request, Rapport $rapport)
    {
        $this->verifierLiens($request);
        DB::transaction(function () use ($request, $rapport) {
            $data = $request->safe()->except([
                'media_principal', 'pieces_jointes', 'tags', 'participants',
                'visibilite', 'likes_actifs', 'commentaires_actifs',
                'cibles_users', 'cibles_groupes',
            ]);
            $data['tags']         = $request->tagsArray();
            $data['participants'] = $request->input('participants', []);
            $data['actions']      = $this->actions($request, $rapport);

            if ($request->hasFile('media_principal')) {
                if ($rapport->media_principal) Storage::disk('public')->delete($rapport->media_principal);
                $file = $request->file('media_principal');
                $data['media_principal']      = $file->store(self::FOLDER, 'public');
                $data['media_principal_type'] = $this->categorieMedia($file->getMimeType());
            }

            $rapport->update($data);

            if ($request->hasFile('pieces_jointes')) {
                $rapport->attacherFichiers($request->file('pieces_jointes'), self::FOLDER . '/' . $rapport->id);
            }

            $this->synchroniserPublication($rapport, $request);
        });

        return redirect()->route('intranet.rapports.show', $rapport)
            ->with('success', 'Rapport mis à jour.');
    }

    public function destroy(Rapport $rapport)
    {
        if ($rapport->media_principal) Storage::disk('public')->delete($rapport->media_principal);
        $rapport->delete();
        return redirect()->route('intranet.rapports.index')->with('success', 'Rapport supprimé.');
    }

    // ─── WORKFLOW DE VALIDATION ────────────────────────
    public function soumettre(Request $request, Rapport $rapport)
    {
        $request->validate(['valideur_id' => 'required|exists:users,id']);
        $valideur = User::find($request->valideur_id);
        $rapport->soumettre($valideur);
        \App\Services\Notifier::envoyer([$valideur->id], 'validations', [
            'titre' => 'Rapport à valider : '.$rapport->titre,
            'corps' => 'Soumis par '.trim(auth()->user()->prenoms.' '.auth()->user()->name).'.',
            'url' => route('intranet.rapports.show', $rapport), 'tag' => 'rapport-'.$rapport->id,
        ]);
        return back()->with('success', "Rapport soumis à {$valideur->prenoms} {$valideur->name} pour validation.");
    }

    public function approuver(Request $request, Rapport $rapport)
    {
        abort_unless($rapport->valideur_id === auth()->id(), 403, 'Vous n\'êtes pas le valideur désigné.');
        $rapport->approuver($request->input('commentaire'));
        $this->notifierAuteur($rapport, 'Rapport approuvé', $request->input('commentaire'));
        return back()->with('success', 'Rapport approuvé.');
    }

    public function rejeter(Request $request, Rapport $rapport)
    {
        abort_unless($rapport->valideur_id === auth()->id(), 403);
        $request->validate(['commentaire' => 'required|string']);
        $rapport->rejeter($request->input('commentaire'));
        $this->notifierAuteur($rapport, 'Rapport rejeté', $request->input('commentaire'));
        return back()->with('success', 'Rapport rejeté.');
    }

    public function demanderRevisions(Request $request, Rapport $rapport)
    {
        abort_unless($rapport->valideur_id === auth()->id(), 403);
        $request->validate(['commentaire' => 'required|string']);
        $rapport->demanderRevisions($request->input('commentaire'));
        $this->notifierAuteur($rapport, 'Révisions demandées', $request->input('commentaire'));
        return back()->with('success', 'Révisions demandées.');
    }

    public function destroyPieceJointe(Rapport $rapport, PieceJointe $piece)
    {
        abort_unless($piece->attachable_id === $rapport->id && $piece->attachable_type === Rapport::class, 404);
        $rapport->detacherFichier($piece->id);
        return back()->with('success', 'Pièce jointe supprimée.');
    }

    private function categorieMedia(?string $mime): string
    {
        if (! $mime) return 'document';
        if (str_starts_with($mime, 'image/')) return 'image';
        if (str_starts_with($mime, 'video/')) return 'video';
        return 'document';
    }

    private function synchroniserPublication(Rapport $rapport, RapportRequest $request): void
    {
        $cibles = [];
        foreach ((array) $request->input('cibles_users', []) as $userId) { $cibles[] = ['type' => 'user', 'id' => (int) $userId]; }
        foreach ((array) $request->input('cibles_groupes', []) as $groupeId) { $cibles[] = ['type' => 'groupe', 'id' => (int) $groupeId]; }
        $rapport->publier($request->input('visibilite', 'prive'), $cibles, [
            'likes_actifs' => $request->boolean('likes_actifs'),
            'commentaires_actifs' => $request->boolean('commentaires_actifs'),
            'publie_le' => now(),
        ]);
    }

    /** Résultat de la validation : prévient l'auteur du rapport. */
    private function notifierAuteur(Rapport $rapport, string $titre, ?string $commentaire): void
    {
        \App\Services\Notifier::envoyer([$rapport->created_by], 'validations', [
            'titre' => $titre.' : '.$rapport->titre,
            'corps' => (string) $commentaire,
            'url' => route('intranet.rapports.show', $rapport), 'tag' => 'rapport-'.$rapport->id,
        ]);
    }

}
