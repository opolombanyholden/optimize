<?php

namespace App\Http\Controllers\Intranet\Annuaire;

use App\Http\Controllers\Controller;
use App\Models\Organisation;
use App\Models\TypeOrganisation;
use App\Models\User;
use Illuminate\Http\Request;

class CollaborateurController extends Controller
{
    // Initiale sans accent (barre A–Z) : « Élodie » est rangée à E
    private const ACCENTS = 'ÀÂÄÉÈÊËÎÏÔÖÙÛÜÇàâäéèêëîïôöùûüç';
    private const SANS_ACCENTS = 'AAAEEEEIIOOUUUCaaaeeeeiioouuuc';

    public function index(Request $request)
    {
        $q          = trim((string) $request->input('q'));
        $serviceId  = $request->input('service');
        $typeEntite = $request->input('type_entite');
        $equipeId   = $request->input('equipe');
        $mode       = $request->input('mode');  // mes_entites | mes_equipes | en_ligne | sans_entite | null
        $vue        = $request->input('vue') === 'table' ? 'table' : 'cards';
        $lettre     = preg_match('/^[A-Z]$/', (string) $request->input('lettre')) ? $request->input('lettre') : null;
        $tri        = $request->input('tri') === 'prenom' ? 'prenom' : 'nom';

        $moi = $request->user();
        $mesServicesIds = $moi?->entites()->pluck('organisations.id') ?? collect();
        $mesEquipesIds  = $moi?->groupesIntranet()->pluck('intranet_groupes.id') ?? collect();
        $enLigneDepuis  = now()->subMinutes(2);

        $users = User::actif()
            ->with(['entites' => fn($r) => $r->select('organisations.id', 'organisations.label', 'organisations.typesorganisation_id', 'organisations.batiment', 'organisations.etage', 'organisations.porte', 'organisations.tel_interne')])
            ->when($q !== '', fn($qb) => $qb->where(function ($w) use ($q) {
                foreach (explode(' ', $q) as $mot) {
                    if ($mot === '') continue;
                    $w->where(fn($x) => $x->where('name', 'ilike', "%{$mot}%")->orWhere('prenoms', 'ilike', "%{$mot}%")
                        ->orWhere('email', 'ilike', "%{$mot}%")->orWhere('email_interne', 'ilike', "%{$mot}%")
                        ->orWhere('matricule', 'ilike', "%{$mot}%")->orWhere('poste', 'ilike', "%{$mot}%")
                        ->orWhere('contact', 'ilike', "%{$mot}%")->orWhere('bureau', 'ilike', "%{$mot}%"));
                }
            }))
            ->when($lettre, fn($qb) => $qb->whereRaw('upper(left(translate(coalesce('.($tri === 'prenom' ? 'prenoms' : 'name').", ''), ?, ?), 1)) = ?", [self::ACCENTS, self::SANS_ACCENTS, $lettre]))
            ->when($serviceId, fn($qb) => $qb->whereHas('entites', fn($s) => $s->whereIn('organisations.id', Organisation::idsAvecSousEntites((int) $serviceId))))
            ->when($typeEntite, fn($qb) => $qb->whereHas('entites', fn($s) => $s->where('typesorganisation_id', (int) $typeEntite)))
            ->when($equipeId, fn($qb) => $qb->whereHas('groupesIntranet', fn($g) => $g->where('intranet_groupes.id', $equipeId)))
            ->when($mode === 'mes_entites', fn($qb) => $qb->whereHas('entites', fn($s) => $s->whereIn('organisations.id', $mesServicesIds)))
            ->when($mode === 'mes_equipes', fn($qb) => $qb->whereHas('groupesIntranet', fn($g) => $g->whereIn('intranet_groupes.id', $mesEquipesIds)))
            ->when($mode === 'en_ligne', fn($qb) => $qb->where('last_seen_at', '>', $enLigneDepuis))
            ->when($mode === 'sans_entite', fn($qb) => $qb->whereDoesntHave('entites'))
            ->when($tri === 'prenom', fn($qb) => $qb->orderBy('prenoms')->orderBy('name'), fn($qb) => $qb->orderBy('name')->orderBy('prenoms'))
            ->paginate($vue === 'table' ? 50 : 24)
            ->withQueryString();

        $services = Organisation::actif()->ordonne()->get(['id', 'label', 'peres', 'typesorganisation_id']);
        $types    = TypeOrganisation::whereIn('id', $services->pluck('typesorganisation_id')->unique())->orderBy('label')->get(['id', 'label']);
        $equipes  = \App\Models\Intranet\Groupe::orderBy('nom')->get(['id', 'nom']);
        // Initiales présentes (barre A–Z)
        $col = $tri === 'prenom' ? 'prenoms' : 'name';
        $lettres = User::actif()->selectRaw("distinct upper(left(translate(coalesce({$col}, ''), ?, ?), 1)) as l", [self::ACCENTS, self::SANS_ACCENTS])
            ->pluck('l')->filter(fn($l) => preg_match('/^[A-Z]$/', (string) $l))->flip();

        $stats = [
            'total'       => User::actif()->count(),
            'en_ligne'    => User::actif()->where('last_seen_at', '>', $enLigneDepuis)->count(),
            'sans_entite' => User::actif()->whereDoesntHave('entites')->count(),
            'entites'     => $services->count(),
            'mes_entites' => $mesServicesIds->count(),
            'mes_equipes' => $mesEquipesIds->count(),
        ];
        $filtres = collect(['q' => $q ?: null, 'service' => $serviceId, 'type_entite' => $typeEntite, 'equipe' => $equipeId, 'lettre' => $lettre, 'mode' => $mode])->filter()->count();

        return view('intranet.annuaire.collaborateurs.index', compact(
            'users', 'services', 'types', 'equipes', 'stats', 'vue', 'mode', 'typeEntite', 'lettre', 'lettres', 'tri', 'filtres', 'q'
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
