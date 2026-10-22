<?php

namespace App\Http\Controllers\MG;

use App\Http\Controllers\Controller;
use App\Models\ReservationSalle;
use App\Models\Salle;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Moyens généraux : référentiel des salles de réunion. */
class SalleController extends Controller
{
    public function index()
    {
        $salles = Salle::withCount(['reservations as a_venir' => fn($q) => $q->whereIn('statut', ReservationSalle::OCCUPANTS)->where('fin', '>=', now())])
            ->orderByDesc('actif')->orderBy('nom')->get();
        $enAttente = ReservationSalle::where('statut', 'en_attente')->where('fin', '>=', now())->count();
        return view('mg.salles.index', compact('salles', 'enAttente'));
    }

    public function create()
    {
        return view('mg.salles.form', ['salle' => new Salle(['actif' => true, 'couleur' => '#0D9488'])]);
    }

    public function store(Request $request)
    {
        $salle = Salle::create($this->valider($request) + ['created_by' => $request->user()->id]);
        return redirect()->route('mg.salles.index')->with('success', "Salle « {$salle->nom} » ajoutée.");
    }

    public function edit(Salle $salle)
    {
        return view('mg.salles.form', compact('salle'));
    }

    public function update(Request $request, Salle $salle)
    {
        $salle->update($this->valider($request, $salle));
        return redirect()->route('mg.salles.index')->with('success', "Salle « {$salle->nom} » mise à jour.");
    }

    public function destroy(Salle $salle)
    {
        $aVenir = $salle->reservations()->whereIn('statut', ReservationSalle::OCCUPANTS)->where('fin', '>=', now())->count();
        if ($aVenir) return back()->with('error', "La salle a encore {$aVenir} réservation(s) à venir : désactivez-la plutôt (elle ne sera plus proposée).");
        $salle->delete();
        return redirect()->route('mg.salles.index')->with('success', 'Salle supprimée (récupérable dans la corbeille).');
    }

    private function valider(Request $request, ?Salle $salle = null): array
    {
        $d = $request->validate([
            // Unicité sans tenir compte des majuscules (comme l'index de la base), corbeille exclue
            'nom' => ['required', 'string', 'max:150', function ($attr, $v, $fail) use ($salle) {
                if (Salle::whereRaw('lower(nom) = lower(?)', [trim((string) $v)])->when($salle, fn($q) => $q->whereKeyNot($salle->id))->exists()) {
                    $fail('Une salle porte déjà ce nom.');
                }
            }],
            'capacite' => 'nullable|integer|min:1|max:5000',
            'batiment' => 'nullable|string|max:100', 'etage' => 'nullable|string|max:50', 'localisation' => 'nullable|string|max:255',
            'equipements' => 'nullable|array', 'equipements.*' => ['string', Rule::in(array_keys(Salle::EQUIPEMENTS))],
            'description' => 'nullable|string|max:2000',
            'couleur' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'actif' => 'nullable|boolean',
        ]);
        $d['equipements'] = array_values($d['equipements'] ?? []);
        $d['actif'] = $request->boolean('actif');
        $d['couleur'] = $d['couleur'] ?? '#0D9488';
        return $d;
    }
}
