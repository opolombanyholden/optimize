<?php

namespace App\Support;

use App\Models\Organisation;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * « Filtrer par collaborateur » : réduit les listes aux informations créées par une personne
 * ou qui la concernent (assignée, participante…), selon les règles de config/proprietes.php.
 *
 *  - super-admin : tous les collaborateurs ;
 *  - responsable d'entité (organisations.chefs) : les membres de ses entités et sous-entités.
 *
 * Le filtre ne donne aucun droit : il s'applique par-dessus ce que l'utilisateur voit déjà.
 * Il est gardé en session et ne touche que la liste principale de la page (entité de la
 * permission de la route), pas les listes annexes (filtres, compteurs d'autres modèles).
 */
class FiltreCollaborateur
{
    public const SESSION = 'filtre_collaborateur';
    private const ATTRIBUT_ENTITE = 'filtre_collaborateur_entite';
    private const ATTRIBUT_CIBLE = 'filtre_collaborateur_cible';

    /** Ce qui « concerne » la personne, en plus des règles de propriété. */
    public const CONCERNE = [
        'evenement' => ['rel:participants'],
        'courrier'  => ['col:assigne_a'],
    ];

    /** Pages filtrables (fin du nom de route), en consultation. */
    private const PAGES = ['index', 'feed', 'calendrier', 'kanban', 'gantt'];

    /** Modules concernés : Intranet (dont tâches et projets), RH. */
    private const MODULES = ['intranet.', 'rh.', 'projet.'];

    public static function estSuperviseur(?User $user): bool
    {
        return (bool) $user?->hasRole('super-admin');
    }

    /** Entités dont l'utilisateur est responsable, avec leurs sous-entités. */
    public static function entitesGerees(User $user): array
    {
        $ids = Organisation::actif()->where('chefs', $user->id)->pluck('id');
        return $ids->flatMap(fn($id) => Organisation::idsAvecSousEntites((int) $id))->unique()->values()->all();
    }

    public static function peutFiltrer(?User $user): bool
    {
        if (!$user) return false;
        static $memo = [];   // une requête : la barre de navigation et le bandeau le demandent tous deux
        $cle = $user->id.':'.spl_object_id(request());
        return $memo[$cle] ??= self::estSuperviseur($user) || self::entitesGerees($user);
    }

    /** Collaborateurs sur lesquels l'utilisateur peut filtrer (null = tous). */
    public static function idsAutorises(User $user): ?array
    {
        if (self::estSuperviseur($user)) return null;
        $entites = self::entitesGerees($user);
        if (!$entites) return [];
        return DB::table('organisation_user')
            ->whereIn('organisation_id', $entites)
            ->where(fn($q) => $q->whereNull('date_depart')->orWhere('date_depart', '>=', now()->toDateString()))
            ->distinct()->pluck('user_id')->map(fn($id) => (int) $id)->all();
    }

    public static function peutFiltrerSur(User $user, int $cibleId): bool
    {
        if (!self::peutFiltrer($user)) return false;
        $ids = self::idsAutorises($user);
        return $ids === null || in_array($cibleId, $ids, true);
    }

    /** Liste proposée dans le sélecteur, triée par prénom. */
    public static function collaborateurs(User $user): Collection
    {
        $ids = self::idsAutorises($user);
        return User::query()->withoutGlobalScopes()
            ->where('statut', 1)
            ->when($ids !== null, fn($q) => $q->whereIn('id', $ids ?: [0]))
            ->orderByRaw("lower(coalesce(nullif(prenoms, ''), name))")->orderBy('name')
            ->get(['id', 'name', 'prenoms', 'email', 'poste']);
    }

    /** Collaborateur filtré pour la requête en cours (revérifié à chaque requête). */
    public static function cible(): ?User
    {
        if (!app()->bound('request')) return null;
        $req = request();
        if ($req->attributes->has(self::ATTRIBUT_CIBLE)) return $req->attributes->get(self::ATTRIBUT_CIBLE);

        $cible = null;
        $user = auth()->user();
        $id = $req->hasSession() ? (int) $req->session()->get(self::SESSION, 0) : 0;
        if ($user && $id && self::peutFiltrerSur($user, $id)) {
            $cible = User::query()->withoutGlobalScopes()->find($id);
        }
        $req->attributes->set(self::ATTRIBUT_CIBLE, $cible);
        return $cible;
    }

    /** Appelé par le middleware de permission : la liste principale de la page porte sur $entite. */
    public static function marquer(\Illuminate\Http\Request $request, string $permission): void
    {
        [$action, $entite] = array_pad(explode(':', $permission, 3), 2, null);
        if ($action !== 'read' || !$entite || $entite === 'user' || !isset(Proprietaire::entites()[$entite])) return;
        if (!$request->isMethod('GET')) return;
        $nom = (string) $request->route()?->getName();
        $fin = strtolower(substr(strrchr('.'.$nom, '.'), 1));
        if (!in_array($fin, self::PAGES, true) || !\Illuminate\Support\Str::startsWith($nom, self::MODULES)) return;
        $request->attributes->set(self::ATTRIBUT_ENTITE, $entite);
    }

    public static function entiteFiltree(): ?string
    {
        return app()->bound('request') ? request()->attributes->get(self::ATTRIBUT_ENTITE) : null;
    }

    /** La page en cours est-elle réduite au collaborateur choisi ? */
    public static function actif(): bool
    {
        return self::entiteFiltree() !== null && self::cible() !== null;
    }

    public static function journaliser(User $cible, string $quoi, array $details = []): void
    {
        activity('supervision')
            ->causedBy(auth()->user())
            ->performedOn($cible)
            ->withProperties($details + ['ip' => request()->ip()])
            ->log($quoi);
    }
}
