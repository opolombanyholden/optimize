<?php

namespace App\Http\Controllers;

use App\Models\Intranet\Ressource;
use Illuminate\Http\Request;

/**
 * Partage depuis le téléphone vers OptimiZe (cible de partage de l'application installée).
 * Le service worker reçoit le contenu partagé et le garde ; cette page propose quoi en faire.
 */
class PartageController extends Controller
{
    public function index(Request $request)
    {
        $u = $request->user();
        return view('pwa.partager', [
            'peutTache' => $u->can('create:tache_intranet'),
            'peutRessource' => $u->can('create:ressource'),
            'peutContact' => $u->can('create:contact'),
            'aMail' => $u->comptesMail()->exists(),
            'dossiers' => $u->can('create:ressource')
                ? Ressource::where('type', 'dossier')->orderBy('titre')->limit(500)->get(['id', 'titre', 'parent_id'])
                : collect(),
            'echec' => $request->boolean('echec'),
        ]);
    }

    /** Si le service worker n'était pas encore actif, le navigateur envoie le partage ici : on invite à recommencer. */
    public function secours()
    {
        return redirect()->route('partage.index', ['echec' => 1]);
    }

    /** Fichiers partagés rangés dans Intranet › Ressources (dossier choisi ou racine). */
    public function ressources(Request $request)
    {
        $d = $request->validate([
            'fichiers' => 'required|array|max:10',
            'fichiers.*' => 'file|max:51200|mimes:pdf,jpg,jpeg,png,webp,gif,heic,doc,docx,xls,xlsx,ppt,pptx,txt,csv,odt,ods,zip',
            'parent_id' => 'nullable|exists:intranet_ressources,id',
        ], ['fichiers.*.mimes' => 'Ce type de fichier ne peut pas être ajouté aux Ressources.', 'fichiers.*.max' => 'Fichier trop lourd (50 Mo au maximum).']);
        abort_if($request->filled('parent_id') && !Ressource::whereKey($d['parent_id'])->where('type', 'dossier')->exists(), 422, 'Dossier introuvable.');

        foreach ($request->file('fichiers') as $f) {
            $r = Ressource::create([
                'titre' => pathinfo($f->getClientOriginalName(), PATHINFO_FILENAME) ?: 'Fichier partagé',
                'type' => 'fichier',
                'chemin' => $f->store('intranet/ressources', 'public'),
                'nom_original' => $f->getClientOriginalName(),
                'mime_type' => $f->getMimeType(),
                'taille' => $f->getSize(),
                'parent_id' => $d['parent_id'] ?? null,
                'categorie' => 'Partage mobile',
                'created_by' => $request->user()->id,
            ]);
            $r->publier('prive', [['type' => 'user', 'id' => $request->user()->id]], ['publie_le' => now()]);
        }
        return response()->json(['url' => route('intranet.ressources.index', array_filter(['dossier' => $d['parent_id'] ?? null]))]);
    }
}
