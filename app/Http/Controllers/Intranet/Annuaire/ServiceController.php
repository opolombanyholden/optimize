<?php

namespace App\Http\Controllers\Intranet\Annuaire;

use App\Http\Controllers\Controller;
use App\Models\Organisation;
use App\Models\Referentiel\Poste;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Annuaire — Entités : la structure de l'organisation telle que définie dans Système → Organisations
 * (une seule source), avec les collaborateurs rattachés à chaque entité.
 * La structure elle-même (création, renommage, hiérarchie) se gère dans Système → Organisations.
 */
class ServiceController extends Controller
{
    public function index()
    {
        $entites = Organisation::actif()->with(['type:id,label', 'chef:id,name,prenoms'])
            ->withCount(['membres' => fn($q) => $q->whereNull('organisation_user.date_depart'), 'enfants' => fn($q) => $q->where('statut', 1)])
            ->ordonne()->get();

        // Arbre : racines = sans parent actif
        $ids = $entites->pluck('id')->flip();
        $parEnfant = $entites->groupBy(fn($e) => $e->peres && isset($ids[$e->peres]) ? $e->peres : 0);

        return view('intranet.annuaire.services.index', [
            'entites' => $entites, 'parEnfant' => $parEnfant,
            'sansEntite' => User::actif()->whereDoesntHave('entites')->count(),
        ]);
    }

    public function show(Organisation $service)
    {
        abort_if((int) $service->statut !== 1 && !auth()->user()->can('read:organisation'), 404);
        $service->load(['type:id,label', 'chef', 'parent', 'enfants' => fn($q) => $q->where('statut', 1)->with('chef:id,name,prenoms')->withCount('membres')->ordonne(),
            'membres' => fn($q) => $q->orderBy('name')]);
        $peutRattacher = auth()->user()->can('assign:organisation');
        // Candidats triés par prénom (puis nom), avec leur poste et leur entité principale pour les reconnaître
        $candidats = $peutRattacher
            ? User::actif()->whereNotIn('id', $service->membres->pluck('id'))
                ->with(['entites' => fn($q) => $q->select('organisations.id', 'label')])
                ->get(['id', 'name', 'prenoms', 'poste', 'email'])
                ->sortBy(fn($u) => mb_strtolower(\Illuminate\Support\Str::ascii(trim(($u->prenoms ?: $u->name).' '.$u->name))))
                ->values()
            : collect();
        // Fonctions : référentiel RH des postes (RH › Référentiels › Postes)
        $fonctions = $peutRattacher ? Poste::actif()->orderBy('libelle')->pluck('libelle') : collect();

        return view('intranet.annuaire.services.show', ['service' => $service, 'candidats' => $candidats, 'fonctions' => $fonctions]);
    }

    /** Rattache un ou plusieurs collaborateurs, chacun avec sa fonction dans l'entité (référentiel RH des postes). */
    public function attacherMembre(Request $request, Organisation $service)
    {
        // Ancien formulaire (un seul collaborateur) toujours accepté
        if ($request->filled('user_id') && !$request->has('membres')) {
            $request->merge(['membres' => [['id' => $request->input('user_id'), 'poste' => $request->input('poste')]]]);
        }
        $validated = $request->validate([
            'membres' => 'required|array|min:1|max:200',
            'membres.*.id' => 'required|integer|distinct|exists:users,id',
            'membres.*.poste' => ['nullable', 'string', 'max:150', Rule::in(Poste::actif()->pluck('libelle')->all())],
            'est_principal' => 'nullable|boolean',
            'date_arrivee' => 'nullable|date',
        ], [
            'membres.required' => 'Choisissez au moins un collaborateur.',
            'membres.*.poste.in' => 'Choisissez une fonction de la liste (référentiel RH des postes).',
        ]);

        $ids = collect($validated['membres'])->pluck('id')->map(fn($id) => (int) $id);
        DB::transaction(function () use ($request, $service, $validated, $ids) {
            // Une seule entité principale par collaborateur
            if ($request->boolean('est_principal')) {
                DB::table('organisation_user')->whereIn('user_id', $ids)->update(['est_principal' => false]);
            }
            $service->membres()->syncWithoutDetaching(collect($validated['membres'])->mapWithKeys(fn($m) => [(int) $m['id'] => [
                'poste' => $m['poste'] ?? null,
                'est_principal' => $request->boolean('est_principal'),
                'date_arrivee' => $validated['date_arrivee'] ?? now()->toDateString(),
            ]])->all());
        });

        $n = $ids->count();
        return back()->with('success', $n > 1 ? "$n collaborateurs rattachés à l'entité." : "Collaborateur rattaché à l'entité.");
    }

    public function detacherMembre(Organisation $service, User $user)
    {
        $service->membres()->detach($user->id);
        return back()->with('success', 'Collaborateur retiré de l\'entité.');
    }

    /** Crée le dossier de l'entité dans Intranet › Ressources (s'il n'existe pas encore). */
    public function creerDossier(Organisation $service)
    {
        abort_unless(self::peutCreerDossier($service), 403);
        $d = \App\Services\DossiersGed::creerPourEntite($service);
        return redirect()->route('intranet.ressources.index', ['dossier' => $d->id])->with('success', "Dossier de l'entité « {$service->label} » prêt.");
    }

    public static function peutCreerDossier(Organisation $o): bool
    {
        $u = auth()->user();
        return $u && ($u->can('create:ressource') || $u->can('update:organisation') || (int) $o->chefs === $u->id);
    }
}
