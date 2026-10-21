<?php

namespace App\Http\Controllers\Intranet\Annuaire;

use App\Http\Controllers\Controller;
use App\Models\Organisation;
use App\Models\TypeOrganisation;
use App\Models\User;
use Illuminate\Http\Request;

class CollaborateurController extends Controller
{
    public function index(Request $request)
    {
        $q          = $request->input('q');
        $serviceId  = $request->input('service');
        $typeEntite = $request->input('type_entite');
        $equipeId   = $request->input('equipe');
        $mode       = $request->input('mode');  // 'mes_entites' | 'mes_equipes' | null
        $vue        = $request->input('vue', 'cards');

        $monId = auth()->id();

        // IDs de mes services et mes équipes (pour filtres rapides)
        $mesServicesIds = collect();
        $mesEquipesIds  = collect();
        if ($monId) {
            $monUser = User::find($monId);
            $mesServicesIds = $monUser?->entites()->pluck('organisations.id') ?? collect();
            $mesEquipesIds  = $monUser?->groupesIntranet()->pluck('intranet_groupes.id') ?? collect();
        }

        $users = User::actif()
            ->with(['entites', 'roles', 'groupesIntranet'])
            ->when($q, fn($qb) => $qb->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")
                  ->orWhere('prenoms', 'like', "%{$q}%")
                  ->orWhere('email', 'like', "%{$q}%")
                  ->orWhere('matricule', 'like', "%{$q}%")
                  ->orWhere('poste', 'like', "%{$q}%");
            }))
            ->when($serviceId, fn($qb) => $qb->whereHas('entites', fn($s) => $s->whereIn('organisations.id', Organisation::idsAvecSousEntites((int) $serviceId))))
            ->when($typeEntite, fn($qb) => $qb->whereHas('entites', fn($s) => $s->where('typesorganisation_id', (int) $typeEntite)))
            ->when($equipeId, fn($qb) => $qb->whereHas('groupesIntranet', fn($g) => $g->where('intranet_groupes.id', $equipeId)))
            ->when($mode === 'mes_entites' && $mesServicesIds->isNotEmpty(),
                fn($qb) => $qb->whereHas('entites', fn($s) => $s->whereIn('organisations.id', $mesServicesIds)))
            ->when($mode === 'mes_equipes' && $mesEquipesIds->isNotEmpty(),
                fn($qb) => $qb->whereHas('groupesIntranet', fn($g) => $g->whereIn('intranet_groupes.id', $mesEquipesIds)))
            ->orderBy('name')
            ->paginate(24)
            ->withQueryString();

        $services = Organisation::actif()->ordonne()->get();
        $types    = TypeOrganisation::whereIn('id', $services->pluck('typesorganisation_id')->unique())->orderBy('label')->get(['id', 'label']);
        $equipes  = \App\Models\Intranet\Groupe::orderBy('nom')->get();

        $stats = [
            'total'           => User::actif()->count(),
            'avec_service'    => User::actif()->whereHas('entites')->count(),
            'sans_service'    => User::actif()->whereDoesntHave('entites')->count(),
            'services_actifs' => $services->count(),
            'mes_entites'     => $mesServicesIds->count(),
            'mes_equipes'     => $mesEquipesIds->count(),
        ];

        return view('intranet.annuaire.collaborateurs.index', compact(
            'users', 'services', 'types', 'equipes', 'stats', 'vue', 'mode', 'typeEntite'
        ));
    }

    public function show(User $collaborateur)
    {
        $collaborateur->load(['entites.type', 'roles', 'employee', 'groupesIntranet',
            'employee.experiencesProfessionnelles.piecesJointes', 'employee.qualifications.piecesJointes', 'employee.competences.piecesJointes']);
        // Preuves et contact d'urgence : réservés à l'intéressé et aux RH
        $prive = auth()->id() === $collaborateur->id || auth()->user()->can('update:employee');

        return view('intranet.annuaire.collaborateurs.show', [
            'user' => $collaborateur,
            'prive' => $prive,
            'urgences' => $prive ? \App\Services\Profil::contactsUrgence($collaborateur) : collect(),
            // Super-admin et responsables de ses entités : ses données, dans la limite de leurs droits
            'sesDonnees' => \App\Support\FiltreCollaborateur::peutFiltrerSur(auth()->user(), $collaborateur->id) && auth()->id() !== $collaborateur->id
                ? \App\Support\FiltreCollaborateur::modulesPour(auth()->user(), $collaborateur) : null,
        ]);
    }
}
