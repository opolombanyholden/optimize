<?php

namespace App\Http\Controllers\Systeme;

use App\Http\Controllers\Controller;
use App\Models\Organisation;
use App\Models\TypeOrganisation;
use App\Models\User;
use Illuminate\Http\Request;

class OrganisationController extends Controller
{
    public function index(Request $request)
    {
        $organisations = Organisation::query()
            ->with(['type', 'chef', 'parent'])
            ->when($request->filled('search'), fn($q) => Organisation::rechercher($q, (string) $request->search))
            ->when($request->filled('type'), fn($q) => $q->where('typesorganisation_id', (int) $request->type))
            ->when($request->filled('statut'), fn($q) => $q->where('statut', (int) $request->statut))
            ->ordonne()
            ->paginate(15)
            ->withQueryString();

        $types = TypeOrganisation::orderBy('label')->get();

        return view('systeme.organisations.index', compact('organisations', 'types'));
    }

    public function create()
    {
        $types = TypeOrganisation::actif()->orderBy('ordre')->orderBy('label')->get();
        $parents = Organisation::where('statut', 1)->with(['type:id,label', 'parent:id,label'])->ordonne()->get();
        $users = User::actif()->orderBy('name')->get(['id', 'name', 'prenoms', 'poste', 'email']);

        return view('systeme.organisations.create', compact('types', 'parents', 'users'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'label' => 'required|string|max:255',
            'introduction' => 'nullable|string',
            'description' => 'nullable|string',
            'typesorganisation_id' => 'required|exists:typesorganisations,id',
            'chefs' => 'nullable|exists:users,id',
            'peres' => 'nullable|exists:organisations,id',
            'statut' => 'nullable|integer|in:0,1',
            'code' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'telephone' => 'nullable|string|max:50',
            'localisation' => 'nullable|string|max:255',
            'batiment' => 'nullable|string|max:100',
            'etage' => 'nullable|string|max:30',
            'porte' => 'nullable|string|max:30',
            'tel_interne' => 'nullable|string|max:30',
            'ordre' => 'nullable|integer|min:0|max:9999',
            'latitude' => 'nullable|required_with:longitude|numeric|between:-90,90',
            'longitude' => 'nullable|required_with:latitude|numeric|between:-180,180',
            'croquis' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:10240',
            'supprimer_croquis' => 'nullable|boolean',
        ], [
            'croquis.mimes' => 'Le croquis doit être une image (JPG, PNG, WebP) ou un PDF.',
            'croquis.max' => 'Le croquis ne doit pas dépasser 10 Mo.',
            'latitude.required_with' => 'Indiquez la latitude et la longitude, ou placez le repère sur la carte.',
            'longitude.required_with' => 'Indiquez la latitude et la longitude, ou placez le repère sur la carte.',
        ]);

        $validated['statut'] = $validated['statut'] ?? 1;
        $organisation = Organisation::create(collect($validated)->except(['croquis', 'supprimer_croquis'])->all());
        $this->enregistrerCroquis($request, $organisation);

        return redirect()->route('systeme.organisations.index')
            ->with('success', 'Organisation cr\u00e9\u00e9e avec succ\u00e8s.');
    }

    public function show(string $id)
    {
        $organisation = Organisation::with(['type', 'chef', 'parent', 'enfants'])->findOrFail($id);

        return view('systeme.organisations.show', compact('organisation'));
    }

    public function edit(string $id)
    {
        $organisation = Organisation::findOrFail($id);
        $types = TypeOrganisation::actifOu($organisation->typesorganisation_id)->orderBy('ordre')->orderBy('label')->get();
        // Parent possible : toute entité active, sauf l'organisation elle-même et ses sous-entités (pas de boucle)
        $parents = Organisation::where(fn($q) => $q->where('statut', 1)->orWhere('id', $organisation->peres))
            ->whereNotIn('id', Organisation::idsAvecSousEntites($organisation->id))
            ->with(['type:id,label', 'parent:id,label'])->ordonne()->get();
        $users = User::where(fn($q) => $q->actif()->orWhere('id', $organisation->chefs))->orderBy('name')->get(['id', 'name', 'prenoms', 'poste', 'email']);

        return view('systeme.organisations.edit', compact('organisation', 'types', 'parents', 'users'));
    }

    public function update(Request $request, string $id)
    {
        $organisation = Organisation::findOrFail($id);

        $validated = $request->validate([
            'label' => 'required|string|max:255',
            'introduction' => 'nullable|string',
            'description' => 'nullable|string',
            'typesorganisation_id' => 'required|exists:typesorganisations,id',
            'chefs' => 'nullable|exists:users,id',
            'peres' => 'nullable|exists:organisations,id',
            'statut' => 'nullable|integer|in:0,1',
            'code' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'telephone' => 'nullable|string|max:50',
            'localisation' => 'nullable|string|max:255',
            'batiment' => 'nullable|string|max:100',
            'etage' => 'nullable|string|max:30',
            'porte' => 'nullable|string|max:30',
            'tel_interne' => 'nullable|string|max:30',
            'ordre' => 'nullable|integer|min:0|max:9999',
            'latitude' => 'nullable|required_with:longitude|numeric|between:-90,90',
            'longitude' => 'nullable|required_with:latitude|numeric|between:-180,180',
            'croquis' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:10240',
            'supprimer_croquis' => 'nullable|boolean',
        ], [
            'croquis.mimes' => 'Le croquis doit être une image (JPG, PNG, WebP) ou un PDF.',
            'croquis.max' => 'Le croquis ne doit pas dépasser 10 Mo.',
            'latitude.required_with' => 'Indiquez la latitude et la longitude, ou placez le repère sur la carte.',
            'longitude.required_with' => 'Indiquez la latitude et la longitude, ou placez le repère sur la carte.',
        ]);

        if (!empty($validated['peres']) && in_array((int) $validated['peres'], Organisation::idsAvecSousEntites($organisation->id), true)) {
            return back()->withInput()->withErrors(['peres' => 'Une organisation ne peut pas être rattachée à elle-même ni à l\'une de ses sous-entités.']);
        }
        $organisation->update(collect($validated)->except(['croquis', 'supprimer_croquis'])->all());
        $this->enregistrerCroquis($request, $organisation);

        return redirect()->route('systeme.organisations.index')
            ->with('success', 'Organisation mise \u00e0 jour avec succ\u00e8s.');
    }

    public function destroy(string $id)
    {
        $organisation = Organisation::findOrFail($id);
        $organisation->delete();

        return redirect()->route('systeme.organisations.index')
            ->with('success', 'Organisation supprim\u00e9e avec succ\u00e8s.');
    }

    /** Croquis (plan d'accès) : nouveau fichier, remplacement ou suppression. */
    private function enregistrerCroquis(Request $request, Organisation $organisation): void
    {
        $ancien = $organisation->croquis;
        if ($request->hasFile('croquis')) {
            $f = $request->file('croquis');
            $organisation->update(['croquis' => $f->store('organisations/croquis', 'public'), 'croquis_nom' => mb_substr($f->getClientOriginalName(), 0, 255)]);
        } elseif ($request->boolean('supprimer_croquis')) {
            $organisation->update(['croquis' => null, 'croquis_nom' => null]);
        } else {
            return;
        }
        if ($ancien && $ancien !== $organisation->croquis) \Illuminate\Support\Facades\Storage::disk('public')->delete($ancien);
    }
}
