<?php

namespace App\Http\Controllers;

use App\Models\FiltreEnregistre;
use App\Support\FiltresListe;
use Illuminate\Http\Request;

class FiltreEnregistreController extends Controller
{
    private const MAX_PAR_LISTE = 30;

    public function store(Request $request)
    {
        $d = $request->validate(['liste' => 'required|string|max:40', 'nom' => 'required|string|max:60'], ['nom.required' => 'Donnez un nom au filtre.']);
        abort_unless(FiltresListe::existe($d['liste']), 404);
        $f = FiltresListe::demandes($d['liste']);
        [$tri, $sens] = FiltresListe::tri($d['liste']);
        if (!$f && !$tri) return back()->with('error', 'Choisissez d\'abord un filtre ou un tri à enregistrer.');
        $mes = FiltreEnregistre::where('user_id', $request->user()->id)->where('liste', $d['liste']);
        $existe = (clone $mes)->where('nom', $d['nom'])->exists();
        if (!$existe && $mes->count() >= self::MAX_PAR_LISTE) return back()->with('error', 'Vous avez atteint '.self::MAX_PAR_LISTE.' filtres pour cette liste : supprimez-en un.');
        FiltreEnregistre::updateOrCreate(['user_id' => $request->user()->id, 'liste' => $d['liste'], 'nom' => $d['nom']], ['parametres' => ['f' => $f, 'tri' => $tri, 'sens' => $sens]]);
        return back()->with('success', 'Filtre « '.$d['nom'].' » enregistré.');
    }

    public function destroy(Request $request, int $filtre)
    {
        FiltreEnregistre::where('user_id', $request->user()->id)->findOrFail($filtre)->delete();
        return back()->with('success', 'Filtre supprimé.');
    }
}
