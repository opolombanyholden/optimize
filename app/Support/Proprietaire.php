<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;

/**
 * Droits « sur ses propres données » (config/proprietes.php).
 *
 * Quand une requête n'est autorisée que grâce à `action:entite:propre`, l'entité est
 * marquée « restreinte » pour cette requête : la portée globale ScopeProprietaire limite
 * alors toutes les lectures de ce modèle aux enregistrements de l'utilisateur.
 */
class Proprietaire
{
    public const SUFFIXE = ':propre';
    private const ATTRIBUT = 'proprietes_restreintes';

    public static function entites(): array
    {
        return config('proprietes.entites', []);
    }

    /** Règles de propriété de l'entité pour une action : les écritures peuvent n'appartenir qu'à l'auteur. */
    public static function regles(string $entite, string $action = 'read'): array
    {
        $e = self::entites()[$entite] ?? [null, []];
        return $action !== 'read' && isset($e[2]) ? $e[2] : $e[1];
    }

    public static function modele(string $entite): ?string
    {
        return self::entites()[$entite][0] ?? null;
    }

    /** Entité de permission correspondant à un modèle (ou null si non configurée). */
    public static function entitePourModele(Model|string $modele): ?string
    {
        $classe = is_string($modele) ? $modele : get_class($modele);
        foreach (self::entites() as $entite => [$c]) {
            if ($c === $classe) return $entite;
        }
        return null;
    }

    /** Permission existante et détenue (sans passer par la Gate, pour éviter toute récursion). */
    public static function possede(?User $user, string $permission): bool
    {
        if (!$user) return false;
        try {
            return $user->hasPermissionTo($permission);
        } catch (PermissionDoesNotExist) {
            return false;
        }
    }

    /** L'utilisateur a-t-il l'un de ces droits sur tout le monde (pas seulement sur ses données) ? Tableaux de bord d'ensemble. */
    public static function accesGlobal(?User $user, array $permissions): bool
    {
        foreach ($permissions as $p) if (self::possede($user, $p)) return true;
        return false;
    }

    /** Pour `action:entite` : l'utilisateur n'a que la version « propre » ? */
    public static function seulementPropre(?User $user, string $permission): bool
    {
        [$action, $entite] = array_pad(explode(':', $permission, 3), 2, null);
        if (!$entite || !isset(self::entites()[$entite]) || !in_array($action, config('proprietes.actions', []), true)) return false;
        return !self::possede($user, "{$action}:{$entite}") && self::possede($user, "{$action}:{$entite}".self::SUFFIXE);
    }

    public static function estProprietaire(?User $user, Model $modele, ?string $entite = null, string $action = 'read'): bool
    {
        $entite ??= self::entitePourModele($modele);
        if (!$user || !$entite) return false;
        foreach (self::regles($entite, $action) as $regle) {
            [$type, $valeur] = array_pad(explode(':', $regle, 2), 2, null);
            $ok = match ($type) {
                'soi'     => $modele->getKey() === $user->getKey(),
                'col'     => (int) $modele->getAttribute($valeur) === (int) $user->getKey(),
                'employe' => $modele->getAttribute('employee_id') !== null
                             && DB::table('employees')->where('id', $modele->getAttribute('employee_id'))->where('user_id', $user->getKey())->exists(),
                'rel'     => $modele->{$valeur}()->whereKey($user->getKey())->exists(),
                'commission' => $modele->dansCommission($user),
                'valideur' => method_exists($modele, 'estValideur') && $modele->estValideur($user),
                default   => false,
            };
            if ($ok) return true;
        }
        return false;
    }

    /**
     * Les champs de propriété envoyés (employee_id, created_by, user_id…) désignent bien l'utilisateur.
     * Un champ absent est accepté : seul un changement de propriétaire est refusé.
     */
    public static function donneesRestentAMoi(User $user, string $entite, array $donnees, string $action = 'update'): bool
    {
        foreach (self::regles($entite, $action) as $regle) {
            [$type, $valeur] = array_pad(explode(':', $regle, 2), 2, null);
            if ($type === 'employe' && array_key_exists('employee_id', $donnees)
                && !DB::table('employees')->where('id', $donnees['employee_id'])->where('user_id', $user->getKey())->exists()) {
                return false;
            }
            if ($type === 'col' && array_key_exists($valeur, $donnees) && (int) $donnees[$valeur] !== (int) $user->getKey()) {
                return false;
            }
        }
        return true;
    }

    /** Restreint la requête aux enregistrements de l'utilisateur ($plus : règles supplémentaires, même syntaxe). */
    public static function restreindreRequete(Builder $q, ?User $user, string $entite, array $plus = []): void
    {
        if (!$user) { $q->whereRaw('1 = 0'); return; }
        $id = $user->getKey();
        $table = $q->getModel()->getTable();
        $q->where(function (Builder $w) use ($entite, $id, $table, $plus) {
            foreach ([...self::entites()[$entite][1], ...$plus] as $regle) {
                [$type, $valeur] = array_pad(explode(':', $regle, 2), 2, null);
                match ($type) {
                    'soi'     => $w->orWhere($w->getModel()->qualifyColumn($w->getModel()->getKeyName()), $id),
                    'col'     => $w->orWhere("{$table}.{$valeur}", $id),
                    'employe' => $w->orWhereIn("{$table}.employee_id", DB::table('employees')->select('id')->where('user_id', $id)),
                    'rel'     => $w->orWhereHas($valeur, fn($r) => $r->whereKey($id)),
                    'commission' => $w->orWhere(fn($c) => $c->dansCommissionDe($id)),
                    'valideur' => $w->orWhereHas('valideurs', fn($v) => $v->where(fn($x) => $x->where('valideur_type', 'user')->where('valideur_id', $id))
                        ->orWhere(fn($x) => $x->where('valideur_type', 'groupe')->whereIn('valideur_id', DB::table('intranet_groupe_user')->select('groupe_id')->where('user_id', $id)))),
                    default   => null,
                };
            }
        });
    }

    // ── Entités restreintes pour la requête HTTP en cours ──

    public static function restreindre(string $entite): void
    {
        $req = request();
        $req->attributes->set(self::ATTRIBUT, array_unique([...$req->attributes->get(self::ATTRIBUT, []), $entite]));
    }

    public static function estRestreinte(string $entite): bool
    {
        return app()->bound('request') && in_array($entite, request()->attributes->get(self::ATTRIBUT, []), true);
    }
}
