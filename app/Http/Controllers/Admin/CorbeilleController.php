<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Corbeille;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Corbeille (super-admin) : éléments supprimés par les utilisateurs, avec auteur et date,
 * restauration ou suppression définitive.
 */
class CorbeilleController extends Controller
{
    public function index(Request $request)
    {
        $types = Corbeille::types();
        $comptes = [];
        foreach ($types as $cle => $classe) {
            try { $n = $classe::onlyTrashed()->count(); } catch (\Throwable) { $n = 0; }
            if ($n) $comptes[$cle] = ['nom' => Corbeille::nomType($classe), 'nombre' => $n];
        }
        uasort($comptes, fn($a, $b) => strcmp($a['nom'], $b['nom']));

        $type = $request->query('type');
        $q = trim((string) $request->query('q', ''));
        $elements = $type && isset($types[$type])
            ? $this->parType($types[$type], $q)
            : $this->recents($q);

        return view('admin.corbeille.index', [
            'comptes'  => $comptes,
            'total'    => array_sum(array_column($comptes, 'nombre')),
            'type'     => $type && isset($types[$type]) ? $type : null,
            'nomType'  => $type && isset($types[$type]) ? Corbeille::nomType($types[$type]) : null,
            'elements' => $elements,
            'q'        => $q,
        ]);
    }

    /** Éléments d'un type, du plus récemment supprimé au plus ancien. */
    private function parType(string $classe, string $q): LengthAwarePaginator
    {
        $requete = $classe::onlyTrashed()->latest('deleted_at');
        if ($q !== '' && ($col = Corbeille::colonneRecherche($classe))) {
            $requete->where($col, 'ilike', '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q).'%');
        }
        $page = $requete->paginate(30)->withQueryString();
        $journal = DB::table('corbeille_journal')->leftJoin('users', 'users.id', '=', 'corbeille_journal.supprime_par')
            ->where('modele', $classe)->whereIn('modele_id', $page->pluck((new $classe)->getKeyName()))
            ->get(['modele_id', 'users.name', 'users.prenoms'])->keyBy('modele_id');

        $page->setCollection($page->getCollection()->map(fn($m) => $this->ligne($classe, $m->getKey(), Corbeille::libelle($m), $m->deleted_at, $journal[$m->getKey()] ?? null)));
        return $page;
    }

    /** Toutes catégories : dernières suppressions journalisées. */
    private function recents(string $q): LengthAwarePaginator
    {
        $types = array_flip(Corbeille::types());
        $page = DB::table('corbeille_journal')->leftJoin('users', 'users.id', '=', 'corbeille_journal.supprime_par')
            ->whereIn('modele', array_keys($types))
            ->when($q !== '', fn($b) => $b->where('libelle', 'ilike', '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q).'%'))
            ->orderByDesc('supprime_le')
            ->paginate(30, ['corbeille_journal.*', 'users.name', 'users.prenoms'])->withQueryString();
        $page->setCollection($page->getCollection()->map(fn($j) => $this->ligne($j->modele, $j->modele_id, $j->libelle, $j->supprime_le, $j)));
        return $page;
    }

    private function ligne(string $classe, $id, string $libelle, $date, $auteur): array
    {
        return [
            'type'    => Corbeille::cle($classe),
            'nomType' => Corbeille::nomType($classe),
            'id'      => $id,
            'libelle' => $libelle,
            'date'    => $date ? \Illuminate\Support\Carbon::parse($date) : null,
            'par'     => $auteur && ($auteur->name ?? null) ? trim(($auteur->prenoms ?? '').' '.$auteur->name) : null,
        ];
    }

    /** Détail d'un élément (fenêtre « Voir ») : ses champs, sans les données sensibles. */
    public function show(string $type, string $id)
    {
        $classe = Corbeille::types()[$type] ?? abort(404);
        $m = $classe::onlyTrashed()->findOrFail($id);
        $champs = collect($m->attributesToArray())
            ->except(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes', 'mot_de_passe', 'apiclient'])
            ->map(fn($v) => is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : $v)
            ->filter(fn($v) => $v !== null && $v !== '')
            ->map(fn($v) => \Illuminate\Support\Str::limit(strip_tags((string) $v), 300));
        return response()->json(['type' => Corbeille::nomType($classe), 'libelle' => Corbeille::libelle($m), 'champs' => $champs]);
    }

    public function restaurer(Request $request)
    {
        [$classe, $ids] = $this->selection($request);
        $ok = 0;
        $refus = [];
        foreach ($classe::onlyTrashed()->whereKey($ids)->get() as $m) {
            try {
                DB::transaction(fn() => $m->restore());
                $ok++;
            } catch (UniqueConstraintViolationException) {
                $refus[] = Corbeille::libelle($m).' (une donnée active utilise déjà la même valeur, par exemple le même email ou code)';
            }
        }
        return $this->retour($ok ? "{$ok} élément(s) restauré(s)." : null, $refus, 'Restauration impossible');
    }

    public function supprimer(Request $request)
    {
        [$classe, $ids] = $this->selection($request);
        $ok = 0;
        $refus = [];
        foreach ($classe::onlyTrashed()->whereKey($ids)->get() as $m) {
            try {
                DB::transaction(fn() => $m->forceDelete());
                $ok++;
            } catch (QueryException $e) {
                // Clé étrangère : d'autres données (historique, pièces, écritures…) dépendent de cet élément
                $refus[] = Corbeille::libelle($m).($e->getCode() === '23503' ? ' (d\'autres données y sont rattachées)' : ' ('.$e->getCode().')');
            }
        }
        return $this->retour($ok ? "{$ok} élément(s) supprimé(s) définitivement." : null, $refus, 'Suppression définitive impossible');
    }

    /** Vide la corbeille d'un type (tous ses éléments). */
    public function vider(Request $request)
    {
        $request->merge(['ids' => ['*']]);
        return $this->supprimer($request);
    }

    private function selection(Request $request): array
    {
        $data = $request->validate(['type' => 'required|string', 'ids' => 'required|array|min:1|max:500', 'ids.*' => ['required', 'regex:/^[A-Za-z0-9*_-]{1,40}$/']]);
        $classe = Corbeille::types()[$data['type']] ?? abort(404);
        $ids = $data['ids'] === ['*'] ? $classe::onlyTrashed()->pluck((new $classe)->getKeyName())->all() : $data['ids'];
        return [$classe, $ids];
    }

    private function retour(?string $succes, array $refus, string $titreRefus)
    {
        \Illuminate\Support\Facades\Cache::forget('corbeille.total');
        $r = back();
        if ($succes) $r = $r->with('success', $succes);
        if ($refus) $r = $r->with('error', $titreRefus.' : '.implode(' ; ', array_slice($refus, 0, 8)).(count($refus) > 8 ? ' ; …' : ''));
        return $r;
    }
}
