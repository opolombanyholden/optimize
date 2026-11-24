<?php

namespace App\Http\Controllers\Projet;

use App\Http\Controllers\Controller;
use App\Http\Middleware\AccesProjet;
use App\Models\Intranet\Projet;
use App\Models\Intranet\ProjetCommission;
use App\Models\User;
use App\Services\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Commissions d'un projet. Les créer, en désigner les responsables, leur confier des éléments, les supprimer :
 * chef, sponsor ou créateur du projet, ou gestionnaire des projets. Le responsable et l'adjoint tiennent la
 * mission et la liste des membres.
 */
class CommissionController extends Controller
{
    private const ELEMENTS = ['phases' => 'intranet_projet_phases', 'jalons' => 'intranet_jalons', 'taches' => 'intranet_taches'];

    public function index(Request $request, Projet $projet)
    {
        $projet->load(['phases.commission', 'jalons.commission', 'taches.commission']);
        $commissions = $projet->commissions()->with(['personnes', 'phases.statut', 'jalons', 'taches.statut'])->get();
        return view('projet.commissions.index', [
            'projet' => $projet,
            'commissions' => $commissions,
            'gestion' => self::gestion($request, $projet),
            'utilisateurs' => User::actif()->orderBy('prenoms')->orderBy('name')->get(['id', 'name', 'prenoms']),
        ]);
    }

    public function store(Request $request, Projet $projet)
    {
        abort_unless(self::gestion($request, $projet), 403, 'La création d\'une commission revient au chef de projet ou à un gestionnaire des projets.');
        $data = $this->valider($request, $projet);
        DB::transaction(function () use ($request, $projet, $data) {
            $c = $projet->commissions()->create(['nom' => $data['nom'], 'mission' => $data['mission'] ?? null, 'created_by' => $request->user()->id]);
            $this->personnes($c, $data);
            $this->elements($c, $data);
        });
        return back()->with('success', 'Commission créée.');
    }

    public function update(Request $request, Projet $projet, ProjetCommission $commission)
    {
        $gestion = self::gestion($request, $projet);
        abort_unless($gestion || $commission->estDirigeePar($request->user()), 403, 'Seuls le chef de projet et les responsables de la commission peuvent la modifier.');
        if (!$gestion) {
            // Responsable / adjoint : mission et membres seulement
            $request->merge(['nom' => $commission->nom, 'responsable_id' => $commission->responsable?->id, 'adjoint_id' => $commission->adjoint?->id, 'elements' => null]);
        }
        $data = $this->valider($request, $projet, $commission);
        DB::transaction(function () use ($commission, $data) {
            $commission->update(['nom' => $data['nom'], 'mission' => $data['mission'] ?? null]);
            $this->personnes($commission, $data);
            $this->elements($commission, $data);
        });
        return back()->with('success', 'Commission mise à jour.');
    }

    public function destroy(Request $request, Projet $projet, ProjetCommission $commission)
    {
        abort_unless(self::gestion($request, $projet), 403, 'La suppression d\'une commission revient au chef de projet ou à un gestionnaire des projets.');
        $commission->delete();   // les éléments gardent leur lien : une restauration les rend à la commission
        return back()->with('success', 'Commission supprimée. Ses phases, jalons et tâches restent dans le projet.');
    }

    private static function gestion(Request $request, Projet $projet): bool
    {
        return AccesProjet::niveau($request->user(), $projet) >= AccesProjet::GESTION;
    }

    private function valider(Request $request, Projet $projet, ?ProjetCommission $commission = null): array
    {
        $duProjet = fn(string $table) => Rule::exists($table, 'id')->where('projet_id', $projet->id);
        return $request->validate([
            'nom'            => ['required', 'string', 'max:150', Rule::unique('intranet_projet_commissions', 'nom')->where('projet_id', $projet->id)->ignore($commission?->id)],
            'mission'        => 'nullable|string|max:5000',
            'responsable_id' => 'nullable|integer|exists:users,id',
            'adjoint_id'     => 'nullable|integer|exists:users,id|different:responsable_id',
            'membres'        => 'nullable|array|max:500',
            'membres.*'      => 'integer|exists:users,id',
            'elements'       => 'nullable|boolean',
            'phases'         => 'nullable|array', 'phases.*' => ['integer', $duProjet('intranet_projet_phases')],
            'jalons'         => 'nullable|array', 'jalons.*' => ['integer', $duProjet('intranet_jalons')],
            'taches'         => 'nullable|array', 'taches.*' => ['integer', $duProjet('intranet_taches')],
        ], [
            'nom.unique' => 'Une commission de ce projet porte déjà ce nom.',
            'adjoint_id.different' => 'Le responsable et le responsable adjoint doivent être deux personnes différentes.',
        ]);
    }

    private function personnes(ProjetCommission $c, array $data): void
    {
        $roles = [];
        foreach ($data['membres'] ?? [] as $id) $roles[(int) $id] = ['role' => 'membre'];
        if (!empty($data['adjoint_id'])) $roles[(int) $data['adjoint_id']] = ['role' => 'adjoint'];
        if (!empty($data['responsable_id'])) $roles[(int) $data['responsable_id']] = ['role' => 'responsable'];

        $change = $c->personnes()->sync($roles);
        $c->unsetRelation('personnes');
        $noms = ['responsable' => 'Vous êtes responsable de la commission : ', 'adjoint' => 'Vous êtes responsable adjoint de la commission : ', 'membre' => 'Vous êtes membre de la commission : '];
        $touches = array_flip([...$change['attached'], ...$change['updated']]);
        foreach ($noms as $role => $titre) {
            Notifier::envoyer(array_keys(array_filter($roles, fn($r, $id) => $r['role'] === $role && isset($touches[$id]), ARRAY_FILTER_USE_BOTH)), 'projets', [
                'titre' => $titre.$c->nom,
                'corps' => 'Projet '.$c->projet->nom.'.',
                'url' => route('projet.commissions.index', $c->projet_id).'#commission-'.$c->id,
                'tag' => 'commission-'.$c->id,
            ]);
        }
    }

    /** Éléments confiés : y compris ceux verrouillés (leur contenu n'est pas touché) ; une seule notification pour l'ensemble. */
    private function elements(ProjetCommission $c, array $data): void
    {
        if (empty($data['elements'])) return;
        $nouveaux = 0;
        foreach (self::ELEMENTS as $cle => $table) {
            $ids = array_map('intval', $data[$cle] ?? []);
            $q = fn() => DB::table($table)->where('projet_id', $c->projet_id)->whereNull('deleted_at');
            $q()->where('commission_id', $c->id)->whereNotIn('id', $ids)->update(['commission_id' => null, 'updated_at' => now()]);
            $nouveaux += $q()->whereIn('id', $ids)->where(fn($w) => $w->whereNull('commission_id')->orWhere('commission_id', '!=', $c->id))
                ->update(['commission_id' => $c->id, 'updated_at' => now()]);
        }
        if ($nouveaux) {
            Notifier::envoyer($c->personnes()->get(), 'taches', [
                'titre' => 'Commission '.$c->nom.' : '.$nouveaux.($nouveaux > 1 ? ' nouveaux éléments confiés' : ' nouvel élément confié'),
                'corps' => 'Projet '.$c->projet->nom.'.',
                'url' => route('projet.commissions.index', $c->projet_id).'#commission-'.$c->id,
                'tag' => 'commission-elements-'.$c->id,
            ]);
        }
    }
}
