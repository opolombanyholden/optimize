<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Verrou de l'auteur (config/proprietes.php, section `verrous`) : un utilisateur qui ne tient son droit
 * de modifier ou supprimer que de la version « propre » perd ce droit dès que l'enregistrement est
 * validé ou pris en main par quelqu'un d'autre. Un droit global (update:x / delete:x) n'est pas verrouillé.
 */
class Verrou
{
    /** Raison du verrou pour cet utilisateur, ou null si l'action reste possible. */
    public static function raison(?User $user, Model $modele, string $action = 'update'): ?string
    {
        $entite = Proprietaire::entitePourModele($modele);
        if (!$user || !$entite || !in_array($action, ['update', 'delete'], true)) return null;
        if (Proprietaire::possede($user, "{$action}:{$entite}")) return null;

        foreach (config("proprietes.verrous.{$entite}", []) as $cas) {
            if (self::casVerifie($modele, $entite, $cas)) {
                return $cas['_motif'] ?? 'l\'enregistrement a déjà été validé ou traité';
            }
        }
        return null;
    }

    public static function estVerrouille(?User $user, Model $modele, string $action = 'update'): bool
    {
        return self::raison($user, $modele, $action) !== null;
    }

    public static function message(string $raison, string $action = 'update'): string
    {
        $verbe = $action === 'delete' ? 'Suppression' : 'Modification';
        return "{$verbe} impossible : {$raison}.";
    }

    private static function casVerifie(Model $modele, string $entite, array $cas): bool
    {
        foreach ($cas as $colonne => $attendu) {
            if ($colonne === '_motif') continue;
            $valeur = $modele->getAttribute($colonne);

            $ok = match (true) {
                $attendu === '!null'   => $valeur !== null && $valeur !== '',
                $attendu === '!auteur' => $valeur !== null && $valeur !== '' && (int) $valeur !== self::auteur($modele, $entite),
                isset($attendu['sauf']) => $valeur !== null && $valeur !== '' && !in_array((string) $valeur, array_map('strval', $attendu['sauf']), true),
                is_array($attendu)     => $valeur !== null && in_array((string) $valeur, array_map('strval', $attendu), true),
                default                => false,
            };
            if (!$ok) return false;
        }
        return true;
    }

    /** Auteur : première colonne `col:` des règles d'écriture de l'entité (created_by, declarant_id…). */
    private static function auteur(Model $modele, string $entite): ?int
    {
        foreach (Proprietaire::regles($entite, 'update') as $regle) {
            if (str_starts_with($regle, 'col:')) {
                $v = $modele->getAttribute(substr($regle, 4));
                return $v === null ? null : (int) $v;
            }
        }
        return null;
    }
}
