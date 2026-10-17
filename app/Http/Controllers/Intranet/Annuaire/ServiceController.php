<?php

namespace App\Http\Controllers\Intranet\Annuaire;

use App\Http\Controllers\Controller;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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
            ->orderBy('label')->get();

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
        $service->load(['type:id,label', 'chef', 'parent', 'enfants' => fn($q) => $q->where('statut', 1)->with('chef:id,name,prenoms')->withCount('membres')->orderBy('label'),
            'membres' => fn($q) => $q->orderBy('name')]);
        $candidats = auth()->user()->can('assign:organisation')
            ? User::actif()->whereNotIn('id', $service->membres->pluck('id'))->orderBy('name')->get(['id', 'name', 'prenoms'])
            : collect();

        return view('intranet.annuaire.services.show', ['service' => $service, 'candidats' => $candidats]);
    }

    public function attacherMembre(Request $request, Organisation $service)
    {
        $validated = $request->validate([
            'user_id'       => 'required|exists:users,id',
            'poste'         => 'nullable|string|max:150',
            'est_principal' => 'nullable|boolean',
            'date_arrivee'  => 'nullable|date',
        ]);

        // Une seule entité principale par collaborateur
        if ($request->boolean('est_principal')) {
            DB::table('organisation_user')->where('user_id', $validated['user_id'])->update(['est_principal' => false]);
        }

        $service->membres()->syncWithoutDetaching([
            $validated['user_id'] => [
                'poste'         => $validated['poste'] ?? null,
                'est_principal' => $request->boolean('est_principal'),
                'date_arrivee'  => $validated['date_arrivee'] ?? now()->toDateString(),
            ],
        ]);

        return back()->with('success', 'Collaborateur rattaché à l\'entité.');
    }

    public function detacherMembre(Organisation $service, User $user)
    {
        $service->membres()->detach($user->id);
        return back()->with('success', 'Collaborateur retiré de l\'entité.');
    }
}
