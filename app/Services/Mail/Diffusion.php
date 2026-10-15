<?php

namespace App\Services\Mail;

use App\Models\Intranet\Groupe;
use App\Models\Intranet\MailListe;
use App\Models\Intranet\Service;
use App\Models\User;
use Illuminate\Support\Collection;
use Symfony\Component\Mime\Address;

/**
 * Envoi groupé du Mail pro : listes de diffusion, entités (services de l'annuaire,
 * sous-entités comprises) et équipes. Dans les champs À / Cc / Cci, un groupe est
 * un jeton `liste:12`, `entite:3` ou `equipe:5`, remplacé par les adresses à l'envoi.
 */
class Diffusion
{
    public const MOTIF_JETON = '/^(liste|entite|equipe):(\d+)$/';

    /** Groupes proposés à l'utilisateur (autocomplétion / fenêtre Répertoire). */
    public static function groupes(User $user, string $q = '', int $limite = 100): Collection
    {
        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q).'%';
        $filtre = fn($b, string $col) => $q !== '' ? $b->where($col, 'ilike', $like) : $b;

        $listes = $filtre(MailListe::accessibles($user)->withCount('membres'), 'nom')->orderBy('nom')->limit($limite)->get()
            ->map(fn($l) => self::entree("liste:{$l->id}", $l->nom, 'liste',
                $l->membres_count.' membre(s)'.($l->proprietaire_id === $user->id ? '' : ' · liste de '.trim($l->proprietaire?->prenoms.' '.$l->proprietaire?->name))));

        $entites = $filtre(Service::actif(), 'nom')->orderBy('nom')->limit($limite)->get()
            ->map(function ($s) {
                $ids = self::idsEntite($s->id);
                $n = User::actif()->whereHas('services', fn($x) => $x->whereIn('intranet_services.id', $ids)->whereNull('intranet_service_user.date_depart'))->count();
                return self::entree("entite:{$s->id}", $s->nom, 'entite',
                    $s->type_entite_libelle.(count($ids) > 1 ? ' et sous-entités' : '').' · '.$n.' membre(s)');
            });

        $equipes = $filtre(Groupe::query()->withCount('membres'), 'nom')->orderBy('nom')->limit($limite)->get()
            ->map(fn($g) => self::entree("equipe:{$g->id}", $g->nom, 'equipe', $g->membres_count.' membre(s)'));

        return $listes->concat($entites)->concat($equipes)->values();
    }

    private static function entree(string $jeton, string $nom, string $type, string $info): array
    {
        return ['valeur' => $jeton, 'nom' => $nom, 'email' => '', 'info' => $info, 'type' => $type];
    }

    public static function estJeton(string $valeur): bool
    {
        return (bool) preg_match(self::MOTIF_JETON, trim($valeur));
    }

    /**
     * Adresses d'un groupe, si l'utilisateur y a accès (null sinon).
     * @return Address[]|null
     */
    public static function adresses(string $jeton, User $user): ?array
    {
        if (!preg_match(self::MOTIF_JETON, trim($jeton), $m)) return null;
        [, $type, $id] = $m;

        $paires = match ($type) {
            'liste'  => self::membresListe((int) $id, $user),
            'entite' => self::membresUtilisateurs(User::actif()->whereHas('services', fn($s) => $s
                            ->whereIn('intranet_services.id', self::idsEntite((int) $id))->whereNull('intranet_service_user.date_depart'))),
            'equipe' => Groupe::whereKey($id)->exists()
                            ? self::membresUtilisateurs(User::actif()->whereHas('groupesIntranet', fn($g) => $g->whereKey($id)))
                            : null,
        };
        if ($paires === null) return null;

        $res = [];
        foreach ($paires as [$email, $nom]) {
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) $res[mb_strtolower($email)] = new Address($email, (string) $nom);
        }
        return array_values($res);
    }

    /** Libellé lisible d'un jeton (affichage d'un brouillon, messages d'erreur). */
    public static function libelle(string $jeton): string
    {
        if (!preg_match(self::MOTIF_JETON, $jeton, $m)) return $jeton;
        $nom = match ($m[1]) {
            'liste'  => MailListe::whereKey($m[2])->value('nom'),
            'entite' => Service::whereKey($m[2])->value('nom'),
            'equipe' => Groupe::whereKey($m[2])->value('nom'),
        };
        return $nom ?? $jeton;
    }

    private static function membresListe(int $id, User $user): ?array
    {
        $liste = MailListe::accessibles($user)->whereKey($id)->with('membres.utilisateur', 'membres.contact')->first();
        if (!$liste) return null;
        return $liste->membres->map(function ($m) {
            // Adresse à jour : celle du compte ou du contact s'il existe encore, sinon celle enregistrée
            if ($m->type === 'collaborateur') {
                return $m->utilisateur && $m->utilisateur->statut ? [$m->utilisateur->email, trim($m->utilisateur->prenoms.' '.$m->utilisateur->name)] : null;
            }
            if ($m->type === 'contact' && $m->contact) {
                return [$m->contact->email ?: $m->email, trim($m->contact->prenoms.' '.$m->contact->nom)];
            }
            return [$m->email, $m->nom];
        })->filter()->values()->all();
    }

    private static function membresUtilisateurs($requete): array
    {
        return $requete->get(['id', 'email', 'name', 'prenoms'])
            ->map(fn($u) => [$u->email, trim($u->prenoms.' '.$u->name)])->all();
    }

    /** L'entité et toutes ses sous-entités actives. */
    public static function idsEntite(int $id): array
    {
        static $enfants = null;
        $enfants ??= Service::actif()->whereNotNull('parent_id')->get(['id', 'parent_id'])->groupBy('parent_id')->map->pluck('id');
        $ids = [$id];
        for ($i = 0; $i < count($ids) && $i < 500; $i++) {
            foreach ($enfants[$ids[$i]] ?? [] as $e) if (!in_array($e, $ids, true)) $ids[] = $e;
        }
        return $ids;
    }
}
